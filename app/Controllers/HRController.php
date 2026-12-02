<?php
/**
 * HRController — HR dashboard and HR-specific actions.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\AuditService;

class HRController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * HR Dashboard
     */
    public function dashboard(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $today = date('Y-m-d');

        $pendingLeaves = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'"
        );

        $pendingInvites = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM users WHERE status = 'pending_invite'"
        );

        $todayAttendance = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM attendance WHERE DATE(clock_in_at) = ?",
            [$today]
        );

        $totalEmployees = $this->userModel->count(['role' => 'employee', 'status' => 'active']);

        $recentEmployees = $db->fetchAll(
            "SELECT * FROM users WHERE role = 'employee' ORDER BY created_at DESC LIMIT 5"
        );

        // Fetch upcoming events (meetings & holidays) for the HR dashboard widget
        $upcomingEvents = [];
        try {
            $meetings = $db->fetchAll(
                "SELECT title, start_datetime, end_datetime, 'meeting' AS event_type
                 FROM meetings
                 WHERE start_datetime >= ? AND status != 'cancelled'
                 ORDER BY start_datetime ASC LIMIT 3",
                [$today . ' 00:00:00']
            );
            foreach ($meetings as $m) {
                $upcomingEvents[] = [
                    'title' => $m['title'],
                    'date' => date('Y-m-d', strtotime($m['start_datetime'])),
                    'time' => date('g:i A', strtotime($m['start_datetime'])) . ($m['end_datetime'] ? ' – ' . date('g:i A', strtotime($m['end_datetime'])) : ''),
                    'type' => 'meeting',
                ];
            }

            $holidays = $db->fetchAll(
                "SELECT name AS title, date FROM holidays WHERE date >= ? ORDER BY date ASC LIMIT 3",
                [$today]
            );
            foreach ($holidays as $h) {
                $upcomingEvents[] = [
                    'title' => $h['title'],
                    'date' => $h['date'],
                    'time' => 'All Day',
                    'type' => 'holiday',
                ];
            }

            usort($upcomingEvents, fn($a, $b) => strcmp($a['date'], $b['date']));
            $upcomingEvents = array_slice($upcomingEvents, 0, 3);
        } catch (\Throwable $e) {
            $upcomingEvents = [];
        }

        $layout = 'app';
        $title = 'HR Dashboard';
        $page = 'dashboard';

        $this->view('hr.dashboard', compact(
            'layout', 'title', 'page',
            'pendingLeaves', 'pendingInvites', 'todayAttendance',
            'totalEmployees', 'recentEmployees', 'upcomingEvents'
        ));
    }

    /**
     * List all employees with pagination and filters
     */
    public function employees(): void
    {
        $pageNo = (int) $this->input('page', 1);
        $statusFilter = $this->input('status');

        $usersData = $this->userModel->allWithGroups($pageNo, 15, 'employee', $statusFilter);
        $db = Database::getInstance();
        $allGroups = $db->fetchAll("SELECT id, name FROM `groups` ORDER BY name ASC");

        $userGroupMap = [];
        $userIds = array_column($usersData['data'] ?? [], 'id');
        if (!empty($userIds)) {
            $inIds = implode(',', array_map('intval', $userIds));
            foreach ($db->fetchAll("SELECT user_id, group_id FROM group_members WHERE user_id IN ({$inIds})") as $gm) {
                $userGroupMap[(int) $gm['user_id']][] = (int) $gm['group_id'];
            }
        }

        $layout = 'app';
        $title = 'Employee Directory';
        $page = 'employees';

        $this->view('hr.employees', compact(
            'layout', 'title', 'page', 'usersData', 'statusFilter', 'allGroups', 'userGroupMap'
        ));
    }

    /**
     * Show Invite Employee Page
     */
    public function showInvite(): void
    {
        $layout = 'app';
        $title = 'Invite Employee';
        $page = 'employees';

        $this->view('hr.invite', compact('layout', 'title', 'page'));
    }

    /**
     * Send Invitation (generate token, create user record)
     */
    public function sendInvite(): void
    {
        $email = trim($this->input('email', ''));
        $name = trim($this->input('name', ''));
        $position = trim($this->input('position', ''));
        $employmentType = in_array($this->input('employment_type'), ['permanent', 'temporary'], true)
            ? $this->input('employment_type')
            : 'permanent';

        $errors = $this->validate($_POST, [
            'name' => 'required|max:100',
            'email' => 'required|email|max:191',
            'position' => 'required|max:100',
        ]);

        if (empty($errors['email']) && $this->userModel->findByEmail($email)) {
            $errors['email'] = 'This email is already in use.';
        }

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+48 hours'));

        $db = Database::getInstance();
        $hasEmpTypeCol = !empty($db->fetchAll("SHOW COLUMNS FROM `users` LIKE 'employment_type'"));

        $userData = [
            'name' => $name,
            'email' => $email,
            'role' => 'employee',
            'status' => 'pending_invite',
            'position' => $position,
            'invite_token' => $token,
            'invite_token_expires' => $expires,
            'invited_at' => date('Y-m-d H:i:s'),
            'created_by' => $this->auth()['id'] ?? null,
        ];
        if ($hasEmpTypeCol) {
            $userData['employment_type'] = $employmentType;
        }

        $userId = $this->userModel->create($userData);

        // Initialize leave balances (Permanent gets base annual quotas; Temporary starts at 0 until period leave allocated)
        $year = date('Y');
        $hasMedicalEnum = $this->hasMedicalLeaveEnum($db);
        $medKey = $hasMedicalEnum ? 'medical' : 'sick';
        if ($employmentType === 'permanent') {
            $db->insert('leave_balances', ['user_id' => $userId, 'leave_type' => $medKey, 'year' => $year, 'total_days' => 10.0, 'used_days' => 0.0]);
            $db->insert('leave_balances', ['user_id' => $userId, 'leave_type' => 'casual', 'year' => $year, 'total_days' => 15.0, 'used_days' => 0.0]);
            $db->insert('leave_balances', ['user_id' => $userId, 'leave_type' => 'annual', 'year' => $year, 'total_days' => 20.0, 'used_days' => 0.0]);
        }

        AuditService::log(
            $this->auth()['id'] ?? null,
            'user.invited',
            'users',
            $userId,
            ['email' => $email]
        );

        $inviteUrl = url("auth/accept-invite/{$token}");
        $this->withSuccess("Invitation created successfully! Invite link (copy for employee): {$inviteUrl}");
        $this->redirect(url('hr/employees'));
    }

    /**
     * Show edit employee form
     */
    public function editEmployee(int $id): void
    {
        $employee = $this->userModel->find($id);

        if (!$employee) {
            $this->withError('User not found.');
            $this->redirect(url('hr/employees'));
            return;
        }

        $db = Database::getInstance();
        $allGroups = $db->fetchAll("SELECT * FROM `groups` ORDER BY name ASC");
        
        $assignedGroups = array_column($db->fetchAll(
            "SELECT group_id FROM group_members WHERE user_id = ?",
            [$id]
        ), 'group_id');

        $layout = 'app';
        $title = 'Edit Employee';
        $page = 'employees';

        $this->view('hr.edit_employee', compact('layout', 'title', 'page', 'employee', 'allGroups', 'assignedGroups'));
    }

    /**
     * Update employee record
     */
    public function updateEmployee(int $id): void
    {
        $employee = $this->userModel->find($id);

        if (!$employee) {
            $this->withError('User not found.');
            $this->redirect(url('hr/employees'));
            return;
        }

        $errors = $this->validate($_POST, [
            'name' => 'required|max:100',
            'phone' => 'max:30',
            'position' => 'required|max:100',
            'hire_date' => 'date',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $hireDate = $this->input('hire_date');
        $db = Database::getInstance();
        $hasEmpTypeCol = !empty($db->fetchAll("SHOW COLUMNS FROM `users` LIKE 'employment_type'"));

        $updatePayload = [
            'name' => trim($this->input('name')),
            'phone' => trim($this->input('phone', '')),
            'address' => trim($this->input('address', '')),
            'position' => trim($this->input('position')),
            'hire_date' => !empty($hireDate) ? $hireDate : null,
        ];
        if ($hasEmpTypeCol) {
            $updatePayload['employment_type'] = in_array($this->input('employment_type'), ['permanent', 'temporary'], true)
                ? $this->input('employment_type')
                : 'permanent';
        }

        $this->userModel->update($id, $updatePayload);

        // Update groups
        $db->delete('group_members', ['user_id' => $id]);
        $groups = (array) $this->input('groups', []);
        foreach ($groups as $groupId) {
            $db->insert('group_members', [
                'user_id' => $id,
                'group_id' => (int)$groupId
            ]);
        }

        AuditService::log(
            $this->auth()['id'] ?? null,
            'user.updated_by_hr',
            'users',
            $id
        );

        $this->withSuccess('Employee details updated successfully.');
        $this->redirect(url('hr/employees'));
    }

    /**
     * Suspend employee
     */
    public function suspendEmployee(int $id): void
    {
        $employee = $this->userModel->find($id);
        if ($employee && $employee['role'] === 'employee') {
            $this->userModel->update($id, ['status' => 'suspended']);
            AuditService::log($this->auth()['id'] ?? null, 'user.suspended_by_hr', 'users', $id);
            $this->withSuccess('Employee suspended.');
        } else {
            $this->withError('Employee not found.');
        }
        $this->redirect(url('hr/employees'));
    }

    /**
     * Activate employee
     */
    public function activateEmployee(int $id): void
    {
        $employee = $this->userModel->find($id);
        if ($employee && $employee['role'] === 'employee') {
            $this->userModel->update($id, ['status' => 'active']);
            AuditService::log($this->auth()['id'] ?? null, 'user.activated_by_hr', 'users', $id);
            $this->withSuccess('Employee activated.');
        } else {
            $this->withError('Employee not found.');
        }
        $this->redirect(url('hr/employees'));
    }

    /**
     * Delete employee
     */
    public function deleteEmployee(int $id): void
    {
        $employee = $this->userModel->find($id);
        if ($employee && $employee['role'] === 'employee') {
            $this->userModel->delete($id);
            AuditService::log($this->auth()['id'] ?? null, 'user.deleted_by_hr', 'users', $id);
            $this->withSuccess('Employee deleted successfully.');
        } else {
            $this->withError('Employee not found.');
        }
        $this->redirect(url('hr/employees'));
    }

    /**
     * Groups directory
     */
    public function groups(): void
    {
        $db = Database::getInstance();
        $groups = $db->fetchAll(
            "SELECT g.*, COUNT(gm.user_id) as member_count, u.name as creator_name, mgr.name as manager_name, mgr.position as manager_position
             FROM `groups` g
             LEFT JOIN group_members gm ON g.id = gm.group_id
             LEFT JOIN users u ON g.created_by = u.id
             LEFT JOIN users mgr ON g.manager_id = mgr.id
             GROUP BY g.id
             ORDER BY g.name ASC"
        );

        $layout = 'app';
        $title = 'Groups & Teams';
        $page = 'groups';

        $this->view('hr.groups', compact('layout', 'title', 'page', 'groups'));
    }

    /**
     * Create group page
     */
    public function createGroup(): void
    {
        $db = Database::getInstance();
        $allUsers = $db->fetchAll("SELECT id, name, position, role FROM users WHERE status = 'active' ORDER BY name ASC");

        $layout = 'app';
        $title = 'Create Group';
        $page = 'groups';

        $this->view('hr.create_group', compact('layout', 'title', 'page', 'allUsers'));
    }

    /**
     * Store group
     */
    public function storeGroup(): void
    {
        $errors = $this->validate($_POST, [
            'name' => 'required|max:100',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $managerId = !empty($_POST['manager_id']) ? (int)$_POST['manager_id'] : null;

        $groupId = $db->insert('groups', [
            'name' => trim($this->input('name')),
            'description' => trim($this->input('description', '')),
            'manager_id' => $managerId,
            'created_by' => $this->auth()['id'] ?? null,
        ]);

        if ($managerId) {
            $exists = $db->fetch("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?", [$groupId, $managerId]);
            if (!$exists) {
                $db->insert('group_members', ['group_id' => $groupId, 'user_id' => $managerId]);
            }
        }

        AuditService::log($this->auth()['id'] ?? null, 'group.created', 'groups', $groupId);

        $this->withSuccess('Group created successfully and Project Manager assigned.');
        $this->redirect(url('hr/groups'));
    }

    /**
     * Edit group page
     */
    public function editGroup(int $id): void
    {
        $db = Database::getInstance();
        $group = $db->fetch("SELECT * FROM `groups` WHERE id = ?", [$id]);

        if (!$group) {
            $this->withError('Group not found.');
            $this->redirect(url('hr/groups'));
            return;
        }

        // Get members & available employees
        $members = $db->fetchAll(
            "SELECT u.* FROM users u 
             INNER JOIN group_members gm ON u.id = gm.user_id 
             WHERE gm.group_id = ?",
            [$id]
        );

        $allUsers = $db->fetchAll("SELECT id, name, position, role FROM users WHERE status = 'active' ORDER BY name ASC");
        $employees = $this->userModel->where(['role' => 'employee', 'status' => 'active'], 'name', 'ASC');

        $layout = 'app';
        $title = 'Edit Group';
        $page = 'groups';

        $this->view('hr.edit_group', compact('layout', 'title', 'page', 'group', 'members', 'employees', 'allUsers'));
    }

    /**
     * Update group basic info
     */
    public function updateGroup(int $id): void
    {
        $errors = $this->validate($_POST, [
            'name' => 'required|max:100',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $managerId = !empty($_POST['manager_id']) ? (int)$_POST['manager_id'] : null;

        $db->update('groups', [
            'name' => trim($this->input('name')),
            'description' => trim($this->input('description', '')),
            'manager_id' => $managerId,
        ], ['id' => $id]);

        if ($managerId) {
            $exists = $db->fetch("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?", [$id, $managerId]);
            if (!$exists) {
                $db->insert('group_members', ['group_id' => $id, 'user_id' => $managerId]);
            }
        }

        AuditService::log($this->auth()['id'] ?? null, 'group.updated', 'groups', $id);

        $this->withSuccess('Group details and Project Manager updated.');
        $this->redirect(url('hr/groups'));
    }

    /**
     * Update group members list
     */
    public function updateGroupMembers(int $id): void
    {
        $db = Database::getInstance();
        $db->delete('group_members', ['group_id' => $id]);

        $users = (array) $this->input('members', []);
        foreach ($users as $userId) {
            $db->insert('group_members', [
                'group_id' => $id,
                'user_id' => (int)$userId
            ]);
        }

        AuditService::log($this->auth()['id'] ?? null, 'group.members_updated', 'groups', $id);

        $this->withSuccess('Group members updated successfully.');
        $this->redirect(url("hr/groups/{$id}/edit"));
    }

    /**
     * Attendance log monitor
     */
    public function attendance(): void
    {
        $db = Database::getInstance();
        AttendanceService::autoClockOutExpired($db);
        $attendance = $db->fetchAll(
            "SELECT a.*, u.name as employee_name, u.email as employee_email, u.avatar_path FROM attendance a
             INNER JOIN users u ON a.user_id = u.id
             ORDER BY a.clock_in_at DESC LIMIT 100"
        );

        $layout = 'app';
        $title = 'Attendance Log';
        $page = 'attendance';

        $this->view('hr.attendance', compact('layout', 'title', 'page', 'attendance'));
    }

    /**
     * Roster scheduling page & CSV export
     */
    public function shifts(): void
    {
        $db = Database::getInstance();

        if ($this->input('export') === 'csv') {
            $shifts = $db->fetchAll(
                "SELECT ss.*, u.name as employee_name, u.email as employee_email, st.name as shift_name, st.start_time, st.end_time 
                 FROM shift_schedules ss
                 INNER JOIN users u ON ss.user_id = u.id
                 INNER JOIN shift_types st ON ss.shift_type_id = st.id
                 ORDER BY ss.scheduled_date DESC"
            );

            $filename = "shifts_export_" . date('Y-m-d') . ".csv";
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-cache');

            $output = fopen('php://output', 'w');
            fputcsv($output, ['Employee Name', 'Employee Email', 'Scheduled Date', 'Shift Name', 'Start Time', 'End Time', 'Status']);

            foreach ($shifts as $s) {
                fputcsv($output, [
                    $s['employee_name'],
                    $s['employee_email'],
                    $s['scheduled_date'],
                    $s['shift_name'],
                    date('h:i A', strtotime($s['start_time'])),
                    date('h:i A', strtotime($s['end_time'])),
                    ucfirst($s['status'])
                ]);
            }
            fclose($output);
            exit;
        }

        $shifts = $db->fetchAll(
            "SELECT ss.*, u.name as employee_name, st.name as shift_name, st.start_time, st.end_time FROM shift_schedules ss
             INNER JOIN users u ON ss.user_id = u.id
             INNER JOIN shift_types st ON ss.shift_type_id = st.id
             ORDER BY ss.scheduled_date DESC LIMIT 100"
        );

        $shiftTypes = $db->fetchAll("SELECT * FROM shift_types WHERE is_active = 1");
        $employees = $this->userModel->where(['role' => 'employee', 'status' => 'active'], 'name', 'ASC');

        $layout = 'app';
        $title = 'Shift Schedules';
        $page = 'shifts';

        $this->view('hr.shifts', compact('layout', 'title', 'page', 'shifts', 'shiftTypes', 'employees'));
    }

    /**
     * Assign shift
     */
    public function createShift(): void
    {
        $errors = $this->validate($_POST, [
            'user_id' => 'required',
            'shift_type_id' => 'required',
            'scheduled_date' => 'required|date',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $db->insert('shift_schedules', [
            'user_id' => (int) $this->input('user_id'),
            'shift_type_id' => (int) $this->input('shift_type_id'),
            'scheduled_date' => $this->input('scheduled_date'),
            'status' => 'scheduled',
            'created_by' => $this->auth()['id'] ?? null,
        ]);

        AuditService::log($this->auth()['id'] ?? null, 'shift.assigned', 'shift_schedules', $db->getConnection()->lastInsertId());

        $this->withSuccess('Shift scheduled successfully.');
        $this->redirect(url('hr/shifts'));
    }

    private function hasMedicalLeaveEnum(Database $db): bool
    {
        try {
            $col = $db->fetch("SHOW COLUMNS FROM `leave_balances` LIKE 'leave_type'");
            return $col && stripos((string) ($col['Type'] ?? ''), "'medical'") !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
