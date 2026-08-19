<?php
/**
 * LeaveController — Handles leave requests for employees and HR/Admin approvals.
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
        $userId = Session::get('user_id');
        $year = date('Y');

        $leaveBalances = $db->fetchAll(
            "SELECT * FROM leave_balances WHERE user_id = ? AND year = ?",
            [$userId, $year]
        );

        $leaveRequests = $db->fetchAll(
            "SELECT lr.*, u.name as reviewer_name FROM leave_requests lr
             LEFT JOIN users u ON lr.reviewed_by = u.id
             WHERE lr.user_id = ?
             ORDER BY lr.created_at DESC",
            [$userId]
        );

        $layout = 'app';
        $title = 'My Leave Requests';
        $page = 'leave';

        $this->view('employee.leave_index', compact('layout', 'title', 'page', 'leaveBalances', 'leaveRequests'));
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
     * Employee: Store leave request
     */
    public function store(): void
    {
        $userId = Session::get('user_id');
        $inputs = $this->allInput();

        $errors = $this->validate($inputs, [
            'leave_type' => 'required|in:sick,casual,annual,unpaid',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $startDate = $inputs['start_date'];
        $endDate = $inputs['end_date'];

        if (strtotime($startDate) > strtotime($endDate)) {
            $this->backWithErrors(['end_date' => 'End date cannot be before start date.']);
            return;
        }

        // Calculate days
        $start = new \DateTime($startDate);
        $end = new \DateTime($endDate);
        // Include the last day
        $end->modify('+1 day');
        $interval = $start->diff($end);
        $totalDays = $interval->days;

        $db = Database::getInstance();

        // Check if employee has an allocated balance from HR
        $year = date('Y', strtotime($startDate));
        if ($inputs['leave_type'] !== 'unpaid') {
            $balance = $db->fetch(
                "SELECT * FROM leave_balances WHERE user_id = ? AND leave_type = ? AND year = ?",
                [$userId, $inputs['leave_type'], $year]
            );

            if (!$balance || (float)$balance['total_days'] <= 0) {
                $this->backWithErrors(['leave_type' => "HR has not assigned any leave quota for " . ucfirst($inputs['leave_type']) . " leave yet. Please contact HR."]);
                return;
            }

            if ((float)$balance['remaining_days'] < $totalDays) {
                $rem = (float)$balance['remaining_days'];
                $this->backWithErrors(['leave_type' => "Insufficient leave balance. You have {$rem} days remaining, but requested {$totalDays} days."]);
                return;
            }
        }

        $reqId = $db->insert('leave_requests', [
            'user_id' => $userId,
            'leave_type' => $inputs['leave_type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_days' => $totalDays,
            'reason' => $inputs['reason'] ?? '',
            'status' => 'pending',
        ]);

        $user = $db->fetch("SELECT name FROM users WHERE id = ?", [$userId]);
        $userName = $user['name'] ?? 'An employee';

        // Notify HR and Admin
        NotificationService::notifyRole(
            'hr',
            'leave_request',
            'New Leave Request Submitted',
            "{$userName} requested " . ucfirst($inputs['leave_type']) . " leave for {$totalDays} day(s) (" . date('M d', strtotime($startDate)) . " - " . date('M d', strtotime($endDate)) . ").",
            url('hr/leave-requests')
        );

        AuditService::log($userId, 'leave.request_created', 'leave_requests', $reqId, [
            'type' => $inputs['leave_type'],
            'days' => $totalDays
        ]);

        $this->withSuccess('Leave request submitted successfully.');
        $this->redirect(url('employee/leave'));
    }

    /**
     * Employee: Cancel a pending leave request
     */
    public function cancel(int $id): void
    {
        $userId = Session::get('user_id');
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

        // All Leave Requests
        $requests = $db->fetchAll(
            "SELECT lr.*, u.name as employee_name, u.email as employee_email, r.name as reviewer_name FROM leave_requests lr
             INNER JOIN users u ON lr.user_id = u.id
             LEFT JOIN users r ON lr.reviewed_by = r.id
             ORDER BY lr.created_at DESC"
        );

        // Specific Custom Allocations
        $specificAllocations = $db->fetchAll(
            "SELECT hla.*, u.name as employee_name, cb.name as creator_name 
             FROM hr_leave_allocations hla
             INNER JOIN users u ON hla.user_id = u.id
             LEFT JOIN users cb ON hla.created_by = cb.id
             ORDER BY hla.created_at DESC"
        );

        // Employee Balances Overview
        $balances = $db->fetchAll(
            "SELECT lb.*, u.name as employee_name, u.email as employee_email, u.position
             FROM leave_balances lb
             INNER JOIN users u ON lb.user_id = u.id
             WHERE lb.year = ?
             ORDER BY u.name ASC, lb.leave_type ASC",
            [$year]
        );

        // Active Employees List for dropdowns
        $employees = $db->fetchAll("SELECT id, name, position FROM users WHERE status = 'active' ORDER BY name ASC");

        $layout = 'app';
        $title = 'Leave Management & Allocations';
        $page = 'leave';

        $this->view('hr.leave_requests', compact(
            'layout', 'title', 'page',
            'requests', 'specificAllocations', 'balances', 'employees', 'year'
        ));
    }

    /**
     * HR: Set General Leave Allocation for All Active Employees
     */
    public function setGeneralAllocation(): void
    {
        $hrId = Session::get('user_id');
        $inputs = $this->allInput();

        $errors = $this->validate($inputs, [
            'sick_days' => 'required|numeric',
            'casual_days' => 'required|numeric',
            'annual_days' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $year = date('Y');
        $activeEmployees = $db->fetchAll("SELECT id FROM users WHERE status = 'active'");

        $sickDays = max(0, (float)$inputs['sick_days']);
        $casualDays = max(0, (float)$inputs['casual_days']);
        $annualDays = max(0, (float)$inputs['annual_days']);

        $types = [
            'sick' => $sickDays,
            'casual' => $casualDays,
            'annual' => $annualDays,
        ];

        $db->beginTransaction();
        try {
            foreach ($activeEmployees as $emp) {
                $uid = $emp['id'];
                foreach ($types as $type => $days) {
                    $existing = $db->fetch(
                        "SELECT id FROM leave_balances WHERE user_id = ? AND leave_type = ? AND year = ?",
                        [$uid, $type, $year]
                    );

                    if ($existing) {
                        $db->query(
                            "UPDATE leave_balances SET total_days = ? WHERE id = ?",
                            [$days, $existing['id']]
                        );
                    } else {
                        $db->insert('leave_balances', [
                            'user_id' => $uid,
                            'leave_type' => $type,
                            'year' => $year,
                            'total_days' => $days,
                            'used_days' => 0,
                        ]);
                    }
                }
            }

            $db->commit();
            AuditService::log($hrId, 'leave_allocation.general_updated', 'leave_balances', 0, [
                'sick' => $sickDays, 'casual' => $casualDays, 'annual' => $annualDays
            ]);
            $this->withSuccess('General leave quotas updated for all active employees.');
        } catch (\Throwable $e) {
            $db->rollBack();
            $this->withError('Failed to update general leave quotas: ' . $e->getMessage());
        }

        $this->redirect(url('hr/leave-requests'));
    }

    /**
     * HR: Assign Specific Leave Allocation to a Single Employee
     */
    public function setSpecificAllocation(): void
    {
        $hrId = Session::get('user_id');
        $inputs = $this->allInput();

        $errors = $this->validate($inputs, [
            'user_id' => 'required|numeric',
            'leave_type' => 'required|in:sick,casual,annual,special,unpaid',
            'allocated_days' => 'required|numeric',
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
        $year = date('Y', strtotime($inputs['valid_from']));
        $days = (float)$inputs['allocated_days'];

        $db->beginTransaction();
        try {
            // 1. Insert into hr_leave_allocations
            $allocId = $db->insert('hr_leave_allocations', [
                'user_id' => (int)$inputs['user_id'],
                'leave_type' => $inputs['leave_type'],
                'allocated_days' => $days,
                'reason' => trim($inputs['reason']),
                'valid_from' => $inputs['valid_from'],
                'valid_to' => $inputs['valid_to'],
                'created_by' => $hrId,
            ]);

            // 2. Increase leave_balances for the employee
            $existing = $db->fetch(
                "SELECT id, total_days FROM leave_balances WHERE user_id = ? AND leave_type = ? AND year = ?",
                [$inputs['user_id'], $inputs['leave_type'], $year]
            );

            if ($existing) {
                $db->query(
                    "UPDATE leave_balances SET total_days = total_days + ? WHERE id = ?",
                    [$days, $existing['id']]
                );
            } else {
                $db->insert('leave_balances', [
                    'user_id' => (int)$inputs['user_id'],
                    'leave_type' => $inputs['leave_type'],
                    'year' => $year,
                    'total_days' => $days,
                    'used_days' => 0,
                ]);
            }

            $db->commit();
            AuditService::log($hrId, 'leave_allocation.specific_added', 'hr_leave_allocations', $allocId);
            $this->withSuccess('Custom leave allocated successfully to employee.');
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
        $hrId = Session::get('user_id');
        $db = Database::getInstance();

        $alloc = $db->fetch("SELECT * FROM hr_leave_allocations WHERE id = ?", [$id]);
        if (!$alloc) {
            $this->withError('Allocation record not found.');
            $this->redirect(url('hr/leave-requests'));
            return;
        }

        $db->beginTransaction();
        try {
            $year = date('Y', strtotime($alloc['valid_from']));
            
            // Deduct days from leave_balances
            $db->query(
                "UPDATE leave_balances SET total_days = GREATEST(0, total_days - ?) WHERE user_id = ? AND leave_type = ? AND year = ?",
                [$alloc['allocated_days'], $alloc['user_id'], $alloc['leave_type'], $year]
            );

            // Delete allocation record
            $db->delete('hr_leave_allocations', ['id' => $id]);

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
     * Approve leave request
     */
    public function approve(int $id): void
    {
        $reviewerId = Session::get('user_id');
        $db = Database::getInstance();

        $request = $db->fetch(
            "SELECT * FROM leave_requests WHERE id = ?",
            [$id]
        );

        if (!$request || $request['status'] !== 'pending') {
            $this->withError('Leave request not found or already processed.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
            return;
        }

        $db->beginTransaction();
        try {
            // Update request status
            $db->update('leave_requests', [
                'status' => 'approved',
                'reviewed_by' => $reviewerId,
                'reviewed_at' => date('Y-m-d H:i:s'),
                'review_notes' => $this->input('review_notes', '')
            ], ['id' => $id]);

            // Deduct leave balance if not unpaid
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
            AuditService::log($reviewerId, 'leave.approved', 'leave_requests', $id, ['target_user_id' => $request['user_id']]);
            $this->withSuccess('Leave request approved.');
        } catch (\Exception $e) {
            $db->rollBack();
            $this->withError('An error occurred while approving the leave request.');
        }

        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }

    /**
     * Reject leave request
     */
    public function reject(int $id): void
    {
        $reviewerId = Session::get('user_id');
        $db = Database::getInstance();

        $request = $db->fetch(
            "SELECT * FROM leave_requests WHERE id = ?",
            [$id]
        );

        if (!$request || $request['status'] !== 'pending') {
            $this->withError('Leave request not found or already processed.');
            $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
            return;
        }

        $db->update('leave_requests', [
            'status' => 'rejected',
            'reviewed_by' => $reviewerId,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'review_notes' => $this->input('review_notes', '')
        ], ['id' => $id]);

        AuditService::log($reviewerId, 'leave.rejected', 'leave_requests', $id, ['target_user_id' => $request['user_id']]);
        $this->withSuccess('Leave request rejected.');
        $this->redirect($_SERVER['HTTP_REFERER'] ?? '/');
    }
}
