<?php
/**
 * CalendarController — Handles display and API feeds for the team calendar.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;

class CalendarController extends Controller
{
    /**
     * Show calendar dashboard
     */
    public function show(): void
    {
        $db = Database::getInstance();
        $employees = $db->fetchAll(
            "SELECT id, name, position FROM users WHERE status = 'active' ORDER BY name ASC"
        );
        $shiftTypes = $db->fetchAll("SELECT id, name, start_time, end_time FROM shift_types ORDER BY name ASC");

        $layout = 'app';
        $title = 'Calendar';
        $page = 'calendar';

        $this->view('shared.calendar', compact('layout', 'title', 'page', 'employees', 'shiftTypes'));
    }

    /**
     * Events JSON feed for FullCalendar
     */
    public function events(): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');
        $role = Session::get('user')['role'] ?? 'employee';

        $start = $this->input('start'); // ISO Date from FullCalendar
        $end = $this->input('end');

        $events = [];

        // 1. Fetch Company Holidays
        $holidays = $db->fetchAll(
            "SELECT * FROM holidays WHERE date >= ? AND date <= ?",
            [$start, $end]
        );
        foreach ($holidays as $h) {
            $events[] = [
                'id' => 'holiday_' . $h['id'],
                'title' => 'Holiday: ' . $h['name'],
                'start' => $h['date'],
                'allDay' => true,
                'color' => '#ef4444',
                'extendedProps' => [
                    'category' => 'holiday',
                    'icon' => 'bi-tree-fill',
                    'typeLabel' => 'Public Holiday',
                    'description' => $h['name']
                ]
            ];
        }

        // 2. Fetch Shift Schedules (HR/Admin see all, Employees see their own)
        if ($role === 'admin' || $role === 'hr') {
            $shifts = $db->fetchAll(
                "SELECT ss.*, u.name as employee_name, st.name as shift_name, st.start_time, st.end_time 
                 FROM shift_schedules ss
                 INNER JOIN users u ON ss.user_id = u.id
                 INNER JOIN shift_types st ON ss.shift_type_id = st.id
                 WHERE ss.scheduled_date >= ? AND ss.scheduled_date <= ?",
                [$start, $end]
            );
        } else {
            $shifts = $db->fetchAll(
                "SELECT ss.*, st.name as shift_name, st.start_time, st.end_time 
                 FROM shift_schedules ss
                 INNER JOIN shift_types st ON ss.shift_type_id = st.id
                 WHERE ss.user_id = ? AND ss.scheduled_date >= ? AND ss.scheduled_date <= ?",
                [$userId, $start, $end]
            );
        }

        foreach ($shifts as $s) {
            $empName = $s['employee_name'] ?? '';
            $titlePrefix = ($role === 'admin' || $role === 'hr') && $empName ? $empName . ': ' : '';
            $events[] = [
                'id' => 'shift_' . $s['id'],
                'title' => $titlePrefix . $s['shift_name'],
                'start' => $s['scheduled_date'] . 'T' . $s['start_time'],
                'end' => $s['scheduled_date'] . 'T' . $s['end_time'],
                'color' => '#00ee00',
                'textColor' => '#000000',
                'extendedProps' => [
                    'category' => 'shift',
                    'icon' => 'bi-clock-history',
                    'typeLabel' => 'Shift Schedule',
                    'employeeName' => $empName,
                    'timeLabel' => date('h:i A', strtotime($s['start_time'])) . ' - ' . date('h:i A', strtotime($s['end_time']))
                ]
            ];
        }

        // 3. Fetch Meetings (where user is participant)
        $meetings = $db->fetchAll(
            "SELECT m.* FROM meetings m
             INNER JOIN meeting_participants mp ON m.id = mp.meeting_id
             WHERE mp.user_id = ? AND m.start_datetime >= ? AND m.start_datetime <= ? AND m.status != 'cancelled'",
            [$userId, $start, $end]
        );
        foreach ($meetings as $m) {
            $events[] = [
                'id' => 'meeting_' . $m['id'],
                'title' => 'Meeting: ' . $m['title'],
                'start' => $m['start_datetime'],
                'end' => $m['end_datetime'],
                'color' => '#3b82f6',
                'url' => url("shared/meetings/{$m['id']}/join"),
                'extendedProps' => [
                    'category' => 'meeting',
                    'icon' => 'bi-camera-video-fill',
                    'typeLabel' => 'Team Meeting',
                    'timeLabel' => date('h:i A', strtotime($m['start_datetime']))
                ]
            ];
        }

        // 4. Fetch Approved Leave Requests (HR/Admin see all, Employees see their own)
        if ($role === 'admin' || $role === 'hr') {
            $leaves = $db->fetchAll(
                "SELECT lr.*, u.name as employee_name FROM leave_requests lr
                 INNER JOIN users u ON lr.user_id = u.id
                 WHERE lr.status = 'approved' AND lr.start_date >= ? AND lr.end_date <= ?",
                [$start, $end]
            );
        } else {
            $leaves = $db->fetchAll(
                "SELECT lr.* FROM leave_requests lr
                 WHERE lr.user_id = ? AND lr.status = 'approved' AND lr.start_date >= ? AND lr.end_date <= ?",
                [$userId, $start, $end]
            );
        }
        foreach ($leaves as $l) {
            $empName = $l['employee_name'] ?? '';
            $titlePrefix = ($role === 'admin' || $role === 'hr') && $empName ? $empName . ': ' : '';
            $events[] = [
                'id' => 'leave_' . $l['id'],
                'title' => $titlePrefix . ucfirst($l['leave_type']) . ' Leave',
                'start' => $l['start_date'],
                'end' => date('Y-m-d', strtotime($l['end_date'] . ' +1 day')),
                'allDay' => true,
                'color' => '#f59e0b',
                'extendedProps' => [
                    'category' => 'leave',
                    'icon' => 'bi-airplane-fill',
                    'typeLabel' => 'Approved Leave',
                    'employeeName' => $empName
                ]
            ];
        }

        // 5. Fetch Tasks with due dates
        if ($role === 'admin' || $role === 'hr') {
            $tasks = $db->fetchAll(
                "SELECT t.*, u.name as assignee_name FROM tasks t
                 LEFT JOIN users u ON t.assigned_to_user_id = u.id
                 WHERE t.due_date IS NOT NULL AND t.due_date >= ? AND t.due_date <= ?",
                [$start, $end]
            );
        } else {
            $tasks = $db->fetchAll(
                "SELECT t.* FROM tasks t
                 WHERE t.assigned_to_user_id = ? AND t.due_date IS NOT NULL AND t.due_date >= ? AND t.due_date <= ?",
                [$userId, $start, $end]
            );
        }
        foreach ($tasks as $t) {
            $assignee = $t['assignee_name'] ?? '';
            $titlePrefix = ($role === 'admin' || $role === 'hr') && $assignee ? $assignee . ': ' : '';
            $events[] = [
                'id' => 'task_' . $t['id'],
                'title' => 'Task: ' . $titlePrefix . $t['title'],
                'start' => $t['due_date'],
                'allDay' => true,
                'color' => '#8b5cf6',
                'url' => url("admin/tasks/{$t['id']}/edit"),
                'extendedProps' => [
                    'category' => 'task',
                    'icon' => 'bi-check2-square',
                    'typeLabel' => 'Task Due',
                    'status' => $t['status']
                ]
            ];
        }

        $this->json($events);
    }
}
