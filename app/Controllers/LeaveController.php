<?php
/**
 * LeaveController — Handles leave requests for employees and HR/Admin approvals.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\AuditService;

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

        // Check if there is enough remaining balance for the requested type (unless unpaid)
        if ($inputs['leave_type'] !== 'unpaid') {
            $year = date('Y', strtotime($startDate));
            $balance = $db->fetch(
                "SELECT * FROM leave_balances WHERE user_id = ? AND leave_type = ? AND year = ?",
                [$userId, $inputs['leave_type'], $year]
            );

            if (!$balance || $balance['remaining_days'] < $totalDays) {
                $rem = $balance ? $balance['remaining_days'] : 0;
                $this->backWithErrors(['leave_type' => "Insufficient leave balance. You have {$rem} days remaining, but requested {$totalDays} days."]);
                return;
            }
        }

        $db->insert('leave_requests', [
            'user_id' => $userId,
            'leave_type' => $inputs['leave_type'],
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_days' => $totalDays,
            'reason' => $inputs['reason'] ?? '',
            'status' => 'pending',
        ]);

        AuditService::log($userId, 'leave.request_created', 'leave_requests', $db->getConnection()->lastInsertId(), [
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
     * HR: View all leave requests
     */
    public function hrIndex(): void
    {
        $db = Database::getInstance();
        $requests = $db->fetchAll(
            "SELECT lr.*, u.name as employee_name, u.email as employee_email, r.name as reviewer_name FROM leave_requests lr
             INNER JOIN users u ON lr.user_id = u.id
             LEFT JOIN users r ON lr.reviewed_by = r.id
             ORDER BY lr.created_at DESC"
        );

        $layout = 'app';
        $title = 'Leave Requests';
        $page = 'leave';

        $this->view('hr.leave_requests', compact('layout', 'title', 'page', 'requests'));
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
                $db->exec(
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
