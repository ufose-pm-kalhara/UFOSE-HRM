<?php
/**
 * EmployeeController — Employee dashboard, clock in/out, and employee-specific actions.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\AttendanceService;
use App\Services\AuditService;

class EmployeeController extends Controller
{
    /**
     * Employee Dashboard
     */
    public function dashboard(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $userId = Session::get('user_id');
        $today = date('Y-m-d');

        // Get today's attendance record
        $todayAttendance = $db->fetch(
            "SELECT * FROM attendance WHERE user_id = ? AND DATE(clock_in_at) = ? ORDER BY id DESC LIMIT 1",
            [$userId, $today]
        );

        // Upcoming meetings
        $upcomingMeetings = $db->fetchAll(
            "SELECT m.* FROM meetings m
             INNER JOIN meeting_participants mp ON m.id = mp.meeting_id
             WHERE mp.user_id = ? AND m.start_datetime > NOW() AND m.status = 'scheduled'
             ORDER BY m.start_datetime ASC LIMIT 5",
            [$userId]
        );

        // Recent notices (company-wide + user's groups)
        $userGroups = $db->fetchAll(
            "SELECT group_id FROM group_members WHERE user_id = ?",
            [$userId]
        );
        $groupIds = array_column($userGroups, 'group_id');

        $notices = [];
        if (!empty($groupIds)) {
            $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
            $notices = $db->fetchAll(
                "SELECT n.*, u.name as author_name FROM notices n
                 LEFT JOIN users u ON n.created_by = u.id
                 WHERE n.scope = 'company' OR (n.scope = 'group' AND n.group_id IN ({$placeholders}))
                 ORDER BY n.created_at DESC LIMIT 5",
                $groupIds
            );
        } else {
            $notices = $db->fetchAll(
                "SELECT n.*, u.name as author_name FROM notices n
                 LEFT JOIN users u ON n.created_by = u.id
                 WHERE n.scope = 'company'
                 ORDER BY n.created_at DESC LIMIT 5"
            );
        }

        // Leave balance summary
        $year = date('Y');
        $leaveBalances = $db->fetchAll(
            "SELECT * FROM leave_balances WHERE user_id = ? AND year = ?",
            [$userId, $year]
        );

        // Pending tasks
        $pendingTasks = $db->fetchAll(
            "SELECT * FROM tasks WHERE assigned_to_user_id = ? AND status IN ('todo','in_progress') ORDER BY due_date ASC LIMIT 5",
            [$userId]
        );

        $layout = 'app';
        $title = 'Dashboard';
        $page = 'dashboard';

        $this->view('employee.dashboard', compact(
            'layout', 'title', 'page',
            'todayAttendance', 'upcomingMeetings', 'notices',
            'leaveBalances', 'pendingTasks'
        ));
    }

    /**
     * Show shift stopwatch clock page
     */
    public function shiftClock(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $userId = Session::get('user_id');
        $today = date('Y-m-d');

        // Check if there is a scheduled shift today
        $scheduledShift = $db->fetch(
            "SELECT ss.*, st.name as shift_name, st.start_time, st.end_time, st.grace_minutes 
             FROM shift_schedules ss
             INNER JOIN shift_types st ON ss.shift_type_id = st.id
             WHERE ss.user_id = ? AND ss.scheduled_date = ? LIMIT 1",
            [$userId, $today]
        );

        // Prefer any active open work session first, otherwise today's latest attendance log
        $attendance = $db->fetch(
            "SELECT * FROM attendance WHERE user_id = ? AND status IN ('clocked_in','on_break') ORDER BY id DESC LIMIT 1",
            [$userId]
        );
        if (!$attendance) {
            $attendance = $db->fetch(
                "SELECT * FROM attendance WHERE user_id = ? AND DATE(clock_in_at) = ? ORDER BY id DESC LIMIT 1",
                [$userId, $today]
            );
        }

        $nowTs = time();
        $workedSeconds = $attendance ? calculateWorkedSeconds($attendance, $nowTs) : 0;
        $breakSeconds  = $attendance ? calculateBreakSeconds($attendance, $nowTs) : 0;

        $layout = 'app';
        $title = 'Work Tracker';
        $page = 'shift';

        $this->view('employee.shift', compact(
            'layout', 'title', 'page',
            'scheduledShift', 'attendance', 'workedSeconds', 'breakSeconds', 'nowTs'
        ));
    }

    /**
     * Clock In
     */
    public function clockIn(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $userId = Session::get('user_id');
        $today = date('Y-m-d');

        // Check if already actively clocked in
        $attendance = $db->fetch(
            "SELECT * FROM attendance WHERE user_id = ? AND status IN ('clocked_in','on_break') ORDER BY id DESC LIMIT 1",
            [$userId]
        );

        if ($attendance) {
            $this->withError('You have already started work.');
            $this->redirect(url('employee/shift'));
            return;
        }

        // Get today's schedule
        $schedule = $db->fetch(
            "SELECT ss.*, st.start_time, st.grace_minutes FROM shift_schedules ss
             INNER JOIN shift_types st ON ss.shift_type_id = st.id
             WHERE ss.user_id = ? AND ss.scheduled_date = ? LIMIT 1",
            [$userId, $today]
        );

        $attendanceStatus = 'on_time';
        $scheduleId = null;

        if ($schedule) {
            $scheduleId = $schedule['id'];
            $nowTime = time();
            $shiftStartTime = strtotime($today . ' ' . $schedule['start_time']);
            $graceTime = $shiftStartTime + ($schedule['grace_minutes'] * 60);

            if ($nowTime > $graceTime) {
                $attendanceStatus = 'late';
            }
        }

        $db->insert('attendance', [
            'user_id' => $userId,
            'shift_schedule_id' => $scheduleId,
            'clock_in_at' => date('Y-m-d H:i:s'),
            'clock_in_ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'status' => 'clocked_in',
            'attendance_status' => $attendanceStatus,
            'notes' => $this->input('notes', ''),
        ]);

        if ($scheduleId) {
            $db->update('shift_schedules', ['status' => 'completed'], ['id' => $scheduleId]);
        }

        AuditService::log($userId, 'shift.clock_in', 'attendance', $db->getConnection()->lastInsertId());

        $this->withSuccess('Work started successfully!');
        $this->redirect(url('employee/shift'));
    }

    /**
     * Start Break
     */
    public function breakStart(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $userId = Session::get('user_id');
        $today = date('Y-m-d');

        $attendance = $db->fetch(
            "SELECT * FROM attendance WHERE user_id = ? AND status = 'clocked_in' ORDER BY id DESC LIMIT 1",
            [$userId]
        );

        if (!$attendance) {
            $this->withError('You must start work before taking a break.');
            $this->redirect(url('employee/shift'));
            return;
        }

        $db->update('attendance', [
            'status' => 'on_break',
            'break_start_at' => date('Y-m-d H:i:s'),
        ], ['id' => $attendance['id']]);

        AuditService::log($userId, 'shift.break_start', 'attendance', $attendance['id']);

        $this->withSuccess('Break started.');
        $this->redirect(url('employee/shift'));
    }

    /**
     * End Break
     */
    public function breakEnd(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $userId = Session::get('user_id');

        $attendance = $db->fetch(
            "SELECT * FROM attendance WHERE user_id = ? AND status = 'on_break' ORDER BY id DESC LIMIT 1",
            [$userId]
        );

        if (!$attendance) {
            $this->withError('You are not currently on a break.');
            $this->redirect(url('employee/shift'));
            return;
        }

        $breakStart = strtotime($attendance['break_start_at']);
        $breakEnd = time();
        $durationSeconds = max(0, $breakEnd - $breakStart);
        $durationMinutes = (int) round($durationSeconds / 60);

        $newBreakMinutes = (int) ($attendance['break_minutes'] ?? 0) + $durationMinutes;

        $db->update('attendance', [
            'status' => 'clocked_in',
            'break_end_at' => date('Y-m-d H:i:s'),
            'break_minutes' => $newBreakMinutes,
        ], ['id' => $attendance['id']]);

        AuditService::log($userId, 'shift.break_end', 'attendance', $attendance['id'], ['break_duration_seconds' => $durationSeconds, 'break_duration' => $durationMinutes]);

        $this->withSuccess('Break ended (' . formatDurationHuman($durationSeconds, true) . '). Resuming work.');
        $this->redirect(url('employee/shift'));
    }

    /**
     * Clock Out
     */
    public function clockOut(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $userId = Session::get('user_id');
        $today = date('Y-m-d');

        $attendance = $db->fetch(
            "SELECT * FROM attendance WHERE user_id = ? AND status IN ('clocked_in','on_break') ORDER BY id DESC LIMIT 1",
            [$userId]
        );

        if (!$attendance) {
            $this->withError('No active work log found.');
            $this->redirect(url('employee/shift'));
            return;
        }

        $clockIn = strtotime($attendance['clock_in_at']);
        $clockOut = time();

        // Handle if clocked out while on break
        $breakMinutes = (int) ($attendance['break_minutes'] ?? 0);
        $activeBreakSeconds = 0;
        if ($attendance['status'] === 'on_break' && !empty($attendance['break_start_at'])) {
            $breakStart = strtotime($attendance['break_start_at']);
            $activeBreakSeconds = max(0, $clockOut - $breakStart);
            $breakMinutes += (int) round($activeBreakSeconds / 60);
        }

        $grossSeconds = max(0, $clockOut - $clockIn);
        $workedSeconds = max(0, $grossSeconds - ($breakMinutes * 60));
        $totalHours = round($workedSeconds / 3600, 2);

        // Check if early leave
        $attendanceStatus = $attendance['attendance_status'];
        $schedule = $db->fetch(
            "SELECT ss.*, st.end_time FROM shift_schedules ss
             INNER JOIN shift_types st ON ss.shift_type_id = st.id
             WHERE ss.id = ?",
            [$attendance['shift_schedule_id']]
        );

        if ($schedule) {
            $shiftEndTime = strtotime($today . ' ' . $schedule['end_time']);
            if ($clockOut < $shiftEndTime) {
                $attendanceStatus = 'early_leave';
            }
        }

        $db->update('attendance', [
            'status' => 'clocked_out',
            'clock_out_at' => date('Y-m-d H:i:s', $clockOut),
            'clock_out_ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'break_minutes' => $breakMinutes,
            'total_hours' => $totalHours,
            'attendance_status' => $attendanceStatus,
        ], ['id' => $attendance['id']]);

        AuditService::log($userId, 'shift.clock_out', 'attendance', $attendance['id'], [
            'total_hours' => $totalHours,
            'worked_seconds' => $workedSeconds,
        ]);

        $this->withSuccess('Work ended! Time worked: ' . formatDurationHuman($workedSeconds, true));
        $this->redirect(url('employee/shift'));
    }

    /**
     * View shift history log
     */
    public function shiftHistory(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $userId = Session::get('user_id');

        $history = $db->fetchAll(
            "SELECT a.*, st.name as shift_name FROM attendance a
             LEFT JOIN shift_schedules ss ON a.shift_schedule_id = ss.id
             LEFT JOIN shift_types st ON ss.shift_type_id = st.id
             WHERE a.user_id = ?
             ORDER BY a.clock_in_at DESC",
            [$userId]
        );

        $layout = 'app';
        $title = 'Shift History';
        $page = 'history';

        $this->view('employee.history', compact('layout', 'title', 'page', 'history'));
    }

    /**
     * View my group team details
     */
    public function myGroup(): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');

        $groups = $db->fetchAll(
            "SELECT g.* FROM `groups` g
             INNER JOIN group_members gm ON g.id = gm.group_id
             WHERE gm.user_id = ?",
            [$userId]
        );

        // Fetch team members in those groups
        $groupMembers = [];
        foreach ($groups as $group) {
            $groupMembers[$group['id']] = $db->fetchAll(
                "SELECT u.name, u.email, u.position, u.avatar_path, gm.joined_at FROM users u
                 INNER JOIN group_members gm ON u.id = gm.user_id
                 WHERE gm.group_id = ? AND u.status = 'active'
                 ORDER BY u.name ASC",
                [$group['id']]
            );
        }

        $layout = 'app';
        $title = 'My Group / Team';
        $page = 'mygroup';

        $this->view('employee.my_group', compact('layout', 'title', 'page', 'groups', 'groupMembers'));
    }

    /**
     * View my tasks
     */
    public function myTasks(): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');

        $tasks = $db->fetchAll(
            "SELECT * FROM tasks WHERE assigned_to_user_id = ? ORDER BY due_date ASC",
            [$userId]
        );

        $layout = 'app';
        $title = 'My Tasks';
        $page = 'tasks';

        $this->view('employee.tasks', compact('layout', 'title', 'page', 'tasks'));
    }
}
