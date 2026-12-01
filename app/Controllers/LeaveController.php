<?php
/**
 * LeaveController — Handles employee leave requests, Permanent/Temporary quotas,
 * specific period leave allocations (replacing general counts), and Medical Leave.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\AuditService;
use App\Services\NotificationService;

class LeaveController extends Controller
{
    /**
     * Employee: View my leave requests and balances
     */
    public function myIndex(): void
    {
        $db = Database::getInstance();
        $userId = (int) Session::get('user_id');
        $year = date('Y');
        $flags = $this->detectLeaveSchema($db);

        $userRow = $db->fetch("SELECT * FROM users WHERE id = ?", [$userId]);
        $employmentType = $flags['has_emp_type'] ? ($userRow['employment_type'] ?? 'permanent') : 'permanent';

        $leaveBalances = $db->fetchAll(
            "SELECT * FROM leave_balances WHERE user_id = ? AND year = ? ORDER BY leave_type ASC",
            [$userId, $year]
        );

        $allocations = $db->fetchAll(
            "SELECT * FROM hr_leave_allocations WHERE user_id = ? ORDER BY valid_to DESC",
            [$userId]
        );

        $leaveRequests = $db->fetchAll(
            "SELECT lr.*, u.name as reviewer_name FROM leave_requests lr
             LEFT JOIN users u ON lr.reviewed_by = u.id
             WHERE lr.user_id = ?
             ORDER BY lr.created_at DESC",
            [$userId]
        );
        $leaveRequests = $this->attachDatesToRequests($db, $leaveRequests, $flags['has_leave_dates']);

        $layout = 'app';
        $title = 'My Leave Requests';
        $page = 'leave';

        $this->view('employee.leave_index', compact(
            'layout', 'title', 'page',
            'leaveBalances', 'leaveRequests', 'employmentType', 'allocations'
        ));
    }

    /**
     * Employee: Show leave request form
     */
    public function create(): void
    {
        $layout = 'app';
        $title = 'Request Leave';
        $page = 'leave';

        $this->view('employee.leave_create', compact('layout', 'title', 'page'));
    }

    /**
     * Employee: Store leave request (supports selecting exact individual dates)
     */
    public function store(): void
    {
        $userId = (int) Session::get('user_id');
        $inputs = $this->allInput();

        $errors = $this->validate($inputs, [
            'leave_type' => 'required|in:medical,sick,casual,annual,special,unpaid',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        // Parse multiple individual selected dates (or legacy start_date..end_date range)
        $rawDates = $inputs['selected_dates'] ?? [];
        if (is_string($rawDates)) {
            $rawDates = array_filter(array_map('trim', explode(',', $rawDates)));
        }

        $selectedDates = [];
        if (is_array($rawDates) && !empty($rawDates)) {
            foreach ($rawDates as $d) {
                $d = trim((string) $d);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false) {
                    $selectedDates[] = $d;
                }
            }
        } elseif (!empty($inputs['start_date']) && !empty($inputs['end_date'])) {
            if (strtotime($inputs['start_date']) > strtotime($inputs['end_date'])) {
                $this->backWithErrors(['end_date' => 'End date cannot be before start date.']);
                return;
            }
            $cur = new \DateTime($inputs['start_date']);
            $endDt = new \DateTime($inputs['end_date']);
            while ($cur <= $endDt) {
                $selectedDates[] = $cur->format('Y-m-d');
                $cur->modify('+1 day');
            }
        }

        $selectedDates = array_values(array_unique($selectedDates));
        sort($selectedDates);

        if (empty($selectedDates)) {
            $this->backWithErrors(['selected_dates' => 'Please select at least one leave date.']);
            return;
        }

        $startDate = $selectedDates[0];
        $endDate   = $selectedDates[count($selectedDates) - 1];
        $totalDays = count($selectedDates);

        $db = Database::getInstance();
        $flags = $this->detectLeaveSchema($db);
        $dbLeaveType = $this->toDbLeaveType($inputs['leave_type'], $flags['has_medical']);
        $leaveLabel = leaveTypeLabel($inputs['leave_type']);

        $year = date('Y', strtotime($startDate));
        if ($dbLeaveType !== 'unpaid') {
            $balance = $db->fetch(
                "SELECT * FROM leave_balances WHERE user_id = ? AND leave_type = ? AND year = ?",
                [$userId, $dbLeaveType, $year]
            );

            if (!$balance || (float) $balance['total_days'] <= 0) {
                $this->backWithErrors(['leave_type' => "HR has not assigned any {$leaveLabel} leave quota to you yet. Please contact HR."]);
                return;
            }

            // Enforce specific period dates across EVERY selected individual date
            $pStart = $balance['period_start'] ?? null;
            $pEnd   = $balance['period_end'] ?? null;
            if (!$pStart || !$pEnd) {
                $activeAlloc = $db->fetch(
                    "SELECT valid_from, valid_to FROM hr_leave_allocations
                     WHERE user_id = ? AND leave_type = ? ORDER BY id DESC LIMIT 1",
                    [$userId, $dbLeaveType]
                );
                if ($activeAlloc && !empty($balance['is_custom_override'])) {
                    $pStart = $activeAlloc['valid_from'];
                    $pEnd   = $activeAlloc['valid_to'];
                }
            }

            if ($pStart && $pEnd) {
                foreach ($selectedDates as $sd) {
                    if ($sd < $pStart || $sd > $pEnd) {
                        $this->backWithErrors([
                            'selected_dates' => "Selected date " . formatDate($sd) . " is outside your valid {$leaveLabel} period (" . formatDate($pStart) . " to " . formatDate($pEnd) . ")."
                        ]);
                        return;
                    }
                }
            }

            if ((float) $balance['remaining_days'] < $totalDays) {
                $rem = (float) $balance['remaining_days'];
                $this->backWithErrors(['leave_type' => "Insufficient {$leaveLabel} leave balance. You have {$rem} day(s) remaining, but selected {$totalDays} date(s)."]);
                return;
            }
        }

        $db->beginTransaction();
        try {
            $reqId = $db->insert('leave_requests', [
                'user_id' => $userId,
                'leave_type' => $dbLeaveType,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'total_days' => $totalDays,
                'reason' => $inputs['reason'] ?? '',
                'status' => 'pending',
            ]);

            if ($flags['has_leave_dates']) {
                foreach ($selectedDates as $sd) {
                    $db->insert('leave_request_dates', [
                        'leave_request_id' => $reqId,
                        'leave_date' => $sd,
                        'status' => 'pending',
                    ]);
                }
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->backWithErrors(['selected_dates' => 'Failed to save leave request: ' . $e->getMessage()]);
            return;
        }

        $user = $db->fetch("SELECT name FROM users WHERE id = ?", [$userId]);
        $userName = $user['name'] ?? 'An employee';
        $dateListPretty = implode(', ', array_map(fn($d) => date('M d', strtotime($d)), $selectedDates));

        NotificationService::notifyRole(
            'hr',
            'leave_request',
            'New Leave Request Submitted',
            "{$userName} requested {$leaveLabel} leave ({$totalDays} day(s): {$dateListPretty}).",
            url('hr/leave-requests')
        );

        AuditService::log($userId, 'leave.request_created', 'leave_requests', $reqId, [
            'type' => $dbLeaveType,
            'days' => $totalDays,
            'dates' => $selectedDates,
        ]);

        $this->withSuccess("Leave request submitted for {$totalDays} selected date(s): {$dateListPretty}.");
        $this->redirect(url('employee/leave'));
    }

    /**
     * Employee: Cancel a pending leave request
     */
    public function cancel(int $id): void
    {
        $userId = (int) Session::get('user_id');
        $db = Database::getInstance();

        $request = $db->fetch(
            "SELECT * FROM leave_requests WHERE id = ? AND user_id = ?",
            [$id, $userId]
        );

        if (!$request || $request['status'] !== 'pending') {
            $this->withError('Leave request not found or cannot be cancelled.');
            $this->redirect(url('employee/leave'));
            return;
        }

        $db->update('leave_requests', ['status' => 'cancelled'], ['id' => $id]);

        AuditService::log($userId, 'leave.request_cancelled', 'leave_requests', $id);

        $this->withSuccess('Leave request has been cancelled.');
        $this->redirect(url('employee/leave'));
    }

    /**
     * HR: View all leave requests and management control panel
     */
    public function hrIndex(): void
    {
        $db = Database::getInstance();
        $year = date('Y');
        $flags = $this->detectLeaveSchema($db);
        $empTypeCol = $flags['has_emp_type'] ? "COALESCE(u.employment_type, 'permanent')" : "'permanent'";

        $requests = $db->fetchAll(
            "SELECT lr.*, u.name as employee_name, u.email as employee_email, {$empTypeCol} as employment_type, r.name as reviewer_name
             FROM leave_requests lr
             INNER JOIN users u ON lr.user_id = u.id
             LEFT JOIN users r ON lr.reviewed_by = r.id
             ORDER BY lr.created_at DESC"
        );
        $requests = $this->attachDatesToRequests($db, $requests, $flags['has_leave_dates']);

        $specificAllocations = $db->fetchAll(
            "SELECT hla.*, u.name as employee_name, {$empTypeCol} as employment_type, cb.name as creator_name
             FROM hr_leave_allocations hla
             INNER JOIN users u ON hla.user_id = u.id
             LEFT JOIN users cb ON hla.created_by = cb.id
             ORDER BY hla.created_at DESC"
        );

        $balances = $db->fetchAll(
            "SELECT lb.*, u.name as employee_name, u.email as employee_email, u.position, {$empTypeCol} as employment_type
             FROM leave_balances lb
             INNER JOIN users u ON lb.user_id = u.id
             WHERE lb.year = ?
             ORDER BY u.name ASC, lb.leave_type ASC",
            [$year]
        );

        $employees = $db->fetchAll(
            "SELECT u.id, u.name, u.position, {$empTypeCol} as employment_type
             FROM users u
             WHERE u.status = 'active'
             ORDER BY u.name ASC"
        );

        $layout = 'app';
        $title = 'Leave Management & Allocations';
        $page = 'leave';
        $leaveSchemaFlags = $flags;

        $this->view('hr.leave_requests', compact(
            'layout', 'title', 'page',
            'requests', 'specificAllocations', 'balances', 'employees', 'year', 'leaveSchemaFlags'
        ));
    }

    /**
     * HR: Set General Leave Allocation (segmented by Permanent / Temporary / All; skips custom period overrides)
     */
    public function setGeneralAllocation(): void
    {
        $hrId = (int) Session::get('user_id');
        $inputs = $this->allInput();

        $medRaw = $inputs['medical_days'] ?? ($inputs['sick_days'] ?? null);
        $inputs['medical_days'] = $medRaw;

        $errors = $this->validate($inputs, [
            'medical_days' => 'required|numeric',
            'casual_days' => 'required|numeric',
            'annual_days' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $flags = $this->detectLeaveSchema($db);
        $year = date('Y');
        $targetScope = in_array($inputs['target_employment_type'] ?? 'permanent', ['all', 'permanent', 'temporary'], true)
            ? ($inputs['target_employment_type'] ?? 'permanent')
            : 'permanent';
        $overwriteCustom = !empty($inputs['overwrite_custom']);

        $empSql = "SELECT id FROM users WHERE status = 'active'";
        $empParams = [];
        if ($flags['has_emp_type'] && in_array($targetScope, ['permanent', 'temporary'], true)) {
            $empSql .= " AND employment_type = ?";
            $empParams[] = $targetScope;
        }
        $activeEmployees = $db->fetchAll($empSql, $empParams);

        $medDays = max(0, (float) $inputs['medical_days']);
        $casualDays = max(0, (float) $inputs['casual_days']);
        $annualDays = max(0, (float) $inputs['annual_days']);

        $medKey = $flags['has_medical'] ? 'medical' : 'sick';
        $types = [
            $medKey => $medDays,
            'casual' => $casualDays,
            'annual' => $annualDays,
        ];

        $appliedCount = 0;
        $skippedCustomCount = 0;

        $db->beginTransaction();
        try {
            foreach ($activeEmployees as $emp) {
                $uid = (int) $emp['id'];

                // Check whether employee currently holds a specific period allocation / custom override
                $hasCustom = false;
                if ($flags['has_override']) {
                    $hasCustom = (int) $db->fetchColumn(
                        "SELECT COUNT(*) FROM leave_balances WHERE user_id = ? AND year = ? AND is_custom_override = 1",
                        [$uid, $year]
                    ) > 0;
                }
                if (!$hasCustom) {
                    $hasCustom = (int) $db->fetchColumn(
                        "SELECT COUNT(*) FROM hr_leave_allocations WHERE user_id = ? AND YEAR(valid_from) = ?",
                        [$uid, $year]
                    ) > 0;
                }

                if ($hasCustom && !$overwriteCustom) {
                    $skippedCustomCount++;
                    continue;
                }

                $appliedCount++;
                foreach ($types as $type => $days) {
                    $existing = $db->fetch(
                        "SELECT id FROM leave_balances WHERE user_id = ? AND leave_type = ? AND year = ?",
                        [$uid, $type, $year]
                    );

                    if ($existing) {
                        if ($flags['has_override']) {
                            $db->query(
                                "UPDATE leave_balances SET total_days = ?, is_custom_override = 0, period_start = NULL, period_end = NULL WHERE id = ?",
                                [$days, $existing['id']]
                            );
                        } else {
                            $db->query(
                                "UPDATE leave_balances SET total_days = ? WHERE id = ?",
                                [$days, $existing['id']]
                            );
                        }
                    } else {
                        $row = [
                            'user_id' => $uid,
                            'leave_type' => $type,
                            'year' => $year,
                            'total_days' => $days,
                            'used_days' => 0,
                        ];
                        if ($flags['has_override']) {
                            $row['is_custom_override'] = 0;
                        }
                        $db->insert('leave_balances', $row);
                    }
                }
            }

            $db->commit();
            AuditService::log($hrId, 'leave_allocation.general_updated', 'leave_balances', 0, [
                'scope' => $targetScope,
                'medical' => $medDays,
                'casual' => $casualDays,
                'annual' => $annualDays,
                'applied' => $appliedCount,
                'skipped_custom' => $skippedCustomCount,
            ]);

            $msg = "General quotas applied to {$appliedCount} {$targetScope} employee(s).";
            if ($skippedCustomCount > 0) {
                $msg .= " Skipped {$skippedCustomCount} employee(s) with active specific-period allocations.";
            }
            $this->withSuccess($msg);
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->withError('Failed to update general leave quotas: ' . $e->getMessage());
        }

        $this->redirect(url('hr/leave-requests'));
    }

    /**
     * HR: Assign Specific Leave Counts for a Selected Employee for a Specific Period.
     * Supports setting Medical, Casual, Annual, and Special counts together or individually.
     * Removes general leave counts from that employee when assigned.
     */
    public function setSpecificAllocation(): void
    {
        $hrId = (int) Session::get('user_id');
        $inputs = $this->allInput();

        $errors = $this->validate($inputs, [
            'user_id' => 'required|numeric',
            'valid_from' => 'required|date',
            'valid_to' => 'required|date',
            'reason' => 'required|max:255',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        if (strtotime($inputs['valid_from']) > strtotime($inputs['valid_to'])) {
            $this->backWithErrors(['valid_to' => 'Valid To date cannot be before Valid From date.']);
            return;
        }

        $db = Database::getInstance();
        $flags = $this->detectLeaveSchema($db);
        $targetUserId = (int) $inputs['user_id'];
        $year = date('Y', strtotime($inputs['valid_from']));
        $replaceGeneral = !array_key_exists('replace_general', $inputs) || !empty($inputs['replace_general']);

        // Build map of requested [db_leave_type => float days]
        $package = [];
        $packageFields = [
            'medical_days' => 'medical',
            'casual_days' => 'casual',
            'annual_days' => 'annual',
            'special_days' => 'special',
            'unpaid_days' => 'unpaid',
        ];
        foreach ($packageFields as $field => $rawType) {
            if (isset($inputs[$field]) && $inputs[$field] !== '' && (float) $inputs[$field] > 0) {
                $dbKey = $this->toDbLeaveType($rawType, $flags['has_medical']);
                $package[$dbKey] = ($package[$dbKey] ?? 0) + (float) $inputs[$field];
            }
        }

        // Backward-compatible single-category fallback
        if (empty($package) && !empty($inputs['leave_type']) && isset($inputs['allocated_days']) && (float) $inputs['allocated_days'] > 0) {
            $dbKey = $this->toDbLeaveType((string) $inputs['leave_type'], $flags['has_medical']);
            $package[$dbKey] = (float) $inputs['allocated_days'];
        }

        if (empty($package)) {
            $this->backWithErrors(['medical_days' => 'Please enter at least one leave count (> 0 days) for this employee.']);
            return;
        }

        $db->beginTransaction();
        try {
            // 1. Remove ALL general leave counts from this employee before applying custom counts
            if ($replaceGeneral) {
                if ($flags['has_override']) {
                    $db->query(
                        "DELETE FROM leave_balances WHERE user_id = ? AND year = ? AND is_custom_override = 0 AND used_days <= 0",
                        [$targetUserId, $year]
                    );
                    $db->query(
                        "UPDATE leave_balances SET total_days = used_days, is_custom_override = 1 WHERE user_id = ? AND year = ? AND is_custom_override = 0 AND used_days > 0",
                        [$targetUserId, $year]
                    );
                } else {
                    $db->query(
                        "DELETE FROM leave_balances WHERE user_id = ? AND year = ? AND used_days <= 0
                         AND leave_type NOT IN (SELECT DISTINCT leave_type FROM hr_leave_allocations WHERE user_id = ?)",
                        [$targetUserId, $year, $targetUserId]
                    );
                    $db->query(
                        "UPDATE leave_balances SET total_days = used_days WHERE user_id = ? AND year = ? AND used_days > 0
                         AND leave_type NOT IN (SELECT DISTINCT leave_type FROM hr_leave_allocations WHERE user_id = ?)",
                        [$targetUserId, $year, $targetUserId]
                    );
                }
            }

            $summaryParts = [];
            $lastAllocId = 0;

            // 2. Insert each custom category allocation & set employee balance
            foreach ($package as $dbLeaveType => $days) {
                $allocRow = [
                    'user_id' => $targetUserId,
                    'leave_type' => $dbLeaveType,
                    'allocated_days' => $days,
                    'reason' => trim($inputs['reason']),
                    'valid_from' => $inputs['valid_from'],
                    'valid_to' => $inputs['valid_to'],
                    'created_by' => $hrId,
                ];
                if ($flags['has_replace_general']) {
                    $allocRow['replace_general'] = $replaceGeneral ? 1 : 0;
                }
                $allocId = $db->insert('hr_leave_allocations', $allocRow);
                $lastAllocId = $allocId;

                $existing = $db->fetch(
                    "SELECT * FROM leave_balances WHERE user_id = ? AND leave_type = ? AND year = ?",
                    [$targetUserId, $dbLeaveType, $year]
                );

                $alreadyCustomCount = (int) $db->fetchColumn(
                    "SELECT COUNT(*) FROM hr_leave_allocations WHERE user_id = ? AND leave_type = ? AND id != ? AND YEAR(valid_from) = ?",
                    [$targetUserId, $dbLeaveType, $allocId, $year]
                );

                if ($existing) {
                    $isAlreadyCustom = ($flags['has_override'] && !empty($existing['is_custom_override'])) || $alreadyCustomCount > 0;
                    $newTotal = ($replaceGeneral && !$isAlreadyCustom)
                        ? ((float) $existing['used_days'] + $days)
                        : ((float) $existing['total_days'] + $days);

                    if ($flags['has_override']) {
                        $db->query(
                            "UPDATE leave_balances
                             SET total_days = ?, is_custom_override = 1, period_start = ?, period_end = ?
                             WHERE id = ?",
                            [$newTotal, $inputs['valid_from'], $inputs['valid_to'], $existing['id']]
                        );
                    } else {
                        $db->query("UPDATE leave_balances SET total_days = ? WHERE id = ?", [$newTotal, $existing['id']]);
                    }
                } else {
                    $balRow = [
                        'user_id' => $targetUserId,
                        'leave_type' => $dbLeaveType,
                        'year' => $year,
                        'total_days' => $days,
                        'used_days' => 0,
                    ];
                    if ($flags['has_override']) {
                        $balRow['is_custom_override'] = 1;
                        $balRow['period_start'] = $inputs['valid_from'];
                        $balRow['period_end'] = $inputs['valid_to'];
                    }
                    $db->insert('leave_balances', $balRow);
                }

                $summaryParts[] = leaveTypeLabel($dbLeaveType) . ": {$days}d";
            }

            $db->commit();

            $summaryStr = implode(', ', $summaryParts);
            NotificationService::notify(
                $targetUserId,
                'leave_allocated',
                'Custom Period Leave Allocated',
                "HR assigned {$summaryStr} valid from " . formatDate($inputs['valid_from']) . " to " . formatDate($inputs['valid_to']) . "." . ($replaceGeneral ? ' General leave quotas were replaced.' : ''),
                url('employee/leave')
            );

            AuditService::log($hrId, 'leave_allocation.specific_added', 'hr_leave_allocations', $lastAllocId, [
                'user_id' => $targetUserId,
                'allocations' => $package,
                'replace_general' => $replaceGeneral,
            ]);

            $this->withSuccess("Specific employee leaves assigned ({$summaryStr}). General counts removed from employee.");
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->withError('Failed to allocate custom leave: ' . $e->getMessage());
        }

        $this->redirect(url('hr/leave-requests'));
    }

    /**
     * HR: Delete Specific Leave Allocation
     */
    public function deleteSpecificAllocation(int $id): void
    {
        $hrId = (int) Session::get('user_id');
        $db = Database::getInstance();
        $flags = $this->detectLeaveSchema($db);

        $alloc = $db->fetch("SELECT * FROM hr_leave_allocations WHERE id = ?", [$id]);
        if (!$alloc) {
            $this->withError('Allocation record not found.');
            $this->redirect(url('hr/leave-requests'));
            return;
        }

        $db->beginTransaction();
        try {
            $year = date('Y', strtotime($alloc['valid_from']));

            $db->query(
                "UPDATE leave_balances SET total_days = GREATEST(used_days, total_days - ?) WHERE user_id = ? AND leave_type = ? AND year = ?",
                [$alloc['allocated_days'], $alloc['user_id'], $alloc['leave_type'], $year]
            );

            $db->delete('hr_leave_allocations', ['id' => $id]);

            if ($flags['has_override']) {
                $remainingOther = (int) $db->fetchColumn(
                    "SELECT COUNT(*) FROM hr_leave_allocations WHERE user_id = ? AND leave_type = ? AND YEAR(valid_from) = ?",
                    [$alloc['user_id'], $alloc['leave_type'], $year]
                );
                if ($remainingOther === 0) {
                    $db->query(
                        "UPDATE leave_balances SET is_custom_override = 0, period_start = NULL, period_end = NULL WHERE user_id = ? AND leave_type = ? AND year = ?",
                        [$alloc['user_id'], $alloc['leave_type'], $year]
                    );
                }
            }

            $db->commit();
            AuditService::log($hrId, 'leave_allocation.specific_deleted', 'hr_leave_allocations', $id);
            $this->withSuccess('Custom leave allocation revoked.');
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->withError('Failed to revoke allocation: ' . $e->getMessage());
        }

        $this->redirect(url('hr/leave-requests'));
    }

    /**
     * Admin: View all leave requests
     */
    public function adminIndex(): void
    {
        $this->hrIndex();
    }

    /**
     * HR/Admin: Review individual leave dates (approve valid dates, reject specific invalid date(s) with message)
     */
    public function reviewDates(int $id): void
    {
        $reviewerId = (int) Session::get('user_id');
        $db = Database::getInstance();
        $flags = $this->detectLeaveSchema($db);

        $request = $db->fetch("SELECT * FROM leave_requests WHERE id = ?", [$id]);
        if (!$request || $request['status'] !== 'pending') {
            $this->withError('Leave request not found or already processed.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? url('hr/leave-requests'));
            return;
        }

        $inputs = $this->allInput();
        $decisions = (array) ($inputs['date_decisions'] ?? []);
        $notesMap  = (array) ($inputs['date_notes'] ?? []);
        $generalNote = trim((string) ($inputs['review_notes'] ?? ''));

        // Fetch existing per-date rows or expand legacy range
        $dateRows = $flags['has_leave_dates']
            ? $db->fetchAll("SELECT * FROM leave_request_dates WHERE leave_request_id = ? ORDER BY leave_date ASC", [$id])
            : [];

        if (empty($dateRows)) {
            $cur = new \DateTime($request['start_date']);
            $endDt = new \DateTime($request['end_date']);
            while ($cur <= $endDt) {
                $dStr = $cur->format('Y-m-d');
                $dateRows[] = ['id' => $dStr, 'leave_date' => $dStr];
                $cur->modify('+1 day');
            }
        }

        $approvedDates = [];
        $rejectedDetails = [];
        $nowStr = date('Y-m-d H:i:s');

        $db->beginTransaction();
        try {
            foreach ($dateRows as $dr) {
                $key = (string) $dr['id'];
                $dStr = (string) $dr['leave_date'];
                $decision = ($decisions[$key] ?? ($decisions[$dStr] ?? 'approved')) === 'rejected' ? 'rejected' : 'approved';
                $rNote = trim((string) ($notesMap[$key] ?? ($notesMap[$dStr] ?? '')));

                if ($decision === 'rejected') {
                    if ($rNote === '') {
                        $rNote = $generalNote !== '' ? $generalNote : 'Date not available / rejected by HR';
                    }
                    $rejectedDetails[] = date('M d, Y', strtotime($dStr)) . " ({$rNote})";
                } else {
                    $approvedDates[] = $dStr;
                }

                if ($flags['has_leave_dates']) {
                    if (is_numeric($dr['id'])) {
                        $db->update('leave_request_dates', [
                            'status' => $decision,
                            'review_note' => $rNote !== '' ? $rNote : null,
                            'reviewed_by' => $reviewerId,
                            'reviewed_at' => $nowStr,
                        ], ['id' => (int) $dr['id']]);
                    } else {
                        $db->insert('leave_request_dates', [
                            'leave_request_id' => $id,
                            'leave_date' => $dStr,
                            'status' => $decision,
                            'review_note' => $rNote !== '' ? $rNote : null,
                            'reviewed_by' => $reviewerId,
                            'reviewed_at' => $nowStr,
                        ]);
                    }
                }
            }

            $approvedCount = count($approvedDates);
            $leaveLabel = leaveTypeLabel($request['leave_type']);
            $summaryParts = [];
            if ($approvedCount > 0) {
                $summaryParts[] = 'Approved: ' . implode(', ', array_map(fn($d) => date('M d', strtotime($d)), $approvedDates));
            }
            if (!empty($rejectedDetails)) {
                $summaryParts[] = 'Rejected: ' . implode('; ', $rejectedDetails);
            }
            $summaryText = trim(($generalNote !== '' ? $generalNote . ' | ' : '') . implode(' | ', $summaryParts));

            if ($approvedCount > 0) {
                sort($approvedDates);
                $db->update('leave_requests', [
                    'status' => 'approved',
                    'start_date' => $approvedDates[0],
                    'end_date' => $approvedDates[$approvedCount - 1],
                    'total_days' => $approvedCount,
                    'reviewed_by' => $reviewerId,
                    'reviewed_at' => $nowStr,
                    'review_notes' => $summaryText,
                ], ['id' => $id]);

                if ($request['leave_type'] !== 'unpaid') {
                    $year = date('Y', strtotime($approvedDates[0]));
                    $db->query(
                        "UPDATE leave_balances SET used_days = used_days + ? WHERE user_id = ? AND leave_type = ? AND year = ?",
                        [$approvedCount, $request['user_id'], $request['leave_type'], $year]
                    );
                }
            } else {
                $db->update('leave_requests', [
                    'status' => 'rejected',
                    'reviewed_by' => $reviewerId,
                    'reviewed_at' => $nowStr,
                    'review_notes' => $summaryText,
                ], ['id' => $id]);
            }

            $db->commit();

            // Send rich notification to employee explaining rejected & approved dates
            if (!empty($rejectedDetails) && $approvedCount > 0) {
                NotificationService::notify(
                    (int) $request['user_id'],
                    'leave_partial',
                    "{$leaveLabel} Leave Partially Approved",
                    "Approved: " . implode(', ', array_map(fn($d) => date('M d', strtotime($d)), $approvedDates)) . ". Rejected: " . implode('; ', $rejectedDetails),
                    url('employee/leave')
                );
            } elseif ($approvedCount > 0) {
                NotificationService::notify(
                    (int) $request['user_id'],
                    'leave_approved',
                    "{$leaveLabel} Leave Approved",
                    "Your {$leaveLabel} leave for " . implode(', ', array_map(fn($d) => date('M d', strtotime($d)), $approvedDates)) . " has been approved.",
                    url('employee/leave')
                );
            } else {
                NotificationService::notify(
                    (int) $request['user_id'],
                    'leave_rejected',
                    "{$leaveLabel} Leave Rejected",
                    "All requested dates were rejected: " . implode('; ', $rejectedDetails),
                    url('employee/leave')
                );
            }

            AuditService::log($reviewerId, 'leave.dates_reviewed', 'leave_requests', $id, [
                'approved_count' => $approvedCount,
                'rejected_count' => count($rejectedDetails),
            ]);

            $this->withSuccess('Leave dates reviewed and employee notified.');
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->withError('Failed to review leave dates: ' . $e->getMessage());
        }

        $this->redirect($_SERVER['HTTP_REFERER'] ?? url('hr/leave-requests'));
    }

    /**
     * Approve leave request (all dates)
     */
    public function approve(int $id): void
    {
        $reviewerId = (int) Session::get('user_id');
        $db = Database::getInstance();
        $flags = $this->detectLeaveSchema($db);

        $request = $db->fetch("SELECT * FROM leave_requests WHERE id = ?", [$id]);

        if (!$request || $request['status'] !== 'pending') {
            $this->withError('Leave request not found or already processed.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
            return;
        }

        $db->beginTransaction();
        try {
            $nowStr = date('Y-m-d H:i:s');
            $db->update('leave_requests', [
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => $nowStr,
                'review_notes' => $this->input('review_notes', ''),
            ], ['id' => $id]);

            if ($flags['has_leave_dates']) {
                $db->query(
                    "UPDATE leave_request_dates SET status = 'approved', reviewed_by = ?, reviewed_at = ? WHERE leave_request_id = ?",
                    [$reviewerId, $nowStr, $id]
                );
            }

            if ($request['leave_type'] !== 'unpaid') {
                $year = date('Y', strtotime($request['start_date']));
                $db->query(
                    "UPDATE leave_balances
                     SET used_days = used_days + ?
                     WHERE user_id = ? AND leave_type = ? AND year = ?",
                    [$request['total_days'], $request['user_id'], $request['leave_type'], $year]
                );
            }

            $db->commit();

            $lbl = leaveTypeLabel($request['leave_type']);
            NotificationService::notify(
                (int) $request['user_id'],
                'leave_approved',
                "{$lbl} Leave Approved",
                "Your {$lbl} leave request ({$request['total_days']} day(s)) was approved by HR.",
                url('employee/leave')
            );

            AuditService::log($reviewerId, 'leave.approved', 'leave_requests', $id, ['target_user_id' => $request['user_id']]);
            $this->withSuccess('Leave request approved.');
        } catch (\Exception $e) {
            $db->rollBack();
            $this->withError('An error occurred while approving the leave request.');
        }

        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }

    /**
     * Reject leave request (all dates)
     */
    public function reject(int $id): void
    {
        $reviewerId = (int) Session::get('user_id');
        $db = Database::getInstance();
        $flags = $this->detectLeaveSchema($db);

        $request = $db->fetch("SELECT * FROM leave_requests WHERE id = ?", [$id]);

        if (!$request || $request['status'] !== 'pending') {
            $this->withError('Leave request not found or already processed.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
            return;
        }

        $note = trim((string) $this->input('review_notes', ''));
        $nowStr = date('Y-m-d H:i:s');
        $db->update('leave_requests', [
            'status' => 'rejected',
            'reviewed_by' => $reviewerId,
            'reviewed_at' => $nowStr,
            'review_notes' => $note,
        ], ['id' => $id]);

        if ($flags['has_leave_dates']) {
            $db->query(
                "UPDATE leave_request_dates SET status = 'rejected', review_note = ?, reviewed_by = ?, reviewed_at = ? WHERE leave_request_id = ?",
                [$note !== '' ? $note : null, $reviewerId, $nowStr, $id]
            );
        }

        $lbl = leaveTypeLabel($request['leave_type']);
        NotificationService::notify(
            (int) $request['user_id'],
            'leave_rejected',
            "{$lbl} Leave Rejected",
            "Your {$lbl} leave request was rejected." . ($note !== '' ? " Reason: {$note}" : ''),
            url('employee/leave')
        );

        AuditService::log($reviewerId, 'leave.rejected', 'leave_requests', $id, ['target_user_id' => $request['user_id']]);
        $this->withSuccess('Leave request rejected.');
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }

    private function attachDatesToRequests(Database $db, array $requests, bool $hasLeaveDatesTable): array
    {
        if (empty($requests)) {
            return $requests;
        }
        $byReq = [];
        if ($hasLeaveDatesTable) {
            $ids = implode(',', array_map('intval', array_column($requests, 'id')));
            $rows = $db->fetchAll(
                "SELECT * FROM leave_request_dates WHERE leave_request_id IN ({$ids}) ORDER BY leave_date ASC"
            );
            foreach ($rows as $r) {
                $byReq[(int) $r['leave_request_id']][] = $r;
            }
        }

        foreach ($requests as &$req) {
            $rid = (int) $req['id'];
            if (!empty($byReq[$rid])) {
                $req['dates'] = $byReq[$rid];
            } else {
                // Expand legacy contiguous date range cleanly
                $fallback = [];
                if (!empty($req['start_date']) && !empty($req['end_date'])) {
                    $cur = new \DateTime($req['start_date']);
                    $end = new \DateTime($req['end_date']);
                    $guard = 0;
                    while ($cur <= $end && $guard < 60) {
                        $guard++;
                        $dStr = $cur->format('Y-m-d');
                        $fallback[] = [
                            'id' => $dStr,
                            'leave_date' => $dStr,
                            'status' => $req['status'],
                            'review_note' => $req['review_notes'] ?? '',
                        ];
                        $cur->modify('+1 day');
                    }
                }
                $req['dates'] = $fallback;
            }
        }
        return $requests;
    }

    private function detectLeaveSchema(Database $db): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $hasCol = function (string $t, string $c) use ($db): bool {
            try {
                return !empty($db->fetchAll("SHOW COLUMNS FROM `{$t}` LIKE '{$c}'"));
            } catch (\Throwable $e) {
                return false;
            }
        };
        $hasMed = false;
        try {
            $col = $db->fetch("SHOW COLUMNS FROM `leave_balances` LIKE 'leave_type'");
            $hasMed = $col && stripos((string) ($col['Type'] ?? ''), "'medical'") !== false;
        } catch (\Throwable $e) {
            $hasMed = false;
        }
        $hasDatesTable = false;
        try {
            $hasDatesTable = !empty($db->fetchAll("SHOW TABLES LIKE 'leave_request_dates'"));
        } catch (\Throwable $e) {
            $hasDatesTable = false;
        }

        $cache = [
            'has_medical' => $hasMed,
            'has_emp_type' => $hasCol('users', 'employment_type'),
            'has_override' => $hasCol('leave_balances', 'is_custom_override'),
            'has_replace_general' => $hasCol('hr_leave_allocations', 'replace_general'),
            'has_leave_dates' => $hasDatesTable,
        ];
        return $cache;
    }

    private function toDbLeaveType(string $input, bool $hasMedical): string
    {
        $clean = strtolower(trim($input));
        if ($clean === 'sick' || $clean === 'medical') {
            return $hasMedical ? 'medical' : 'sick';
        }
        return $clean;
    }
}
