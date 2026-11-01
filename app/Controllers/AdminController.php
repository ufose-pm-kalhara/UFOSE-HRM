<?php
/**
 * AdminController — Admin dashboard and admin-specific actions.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Services\AuditService;

class AdminController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Admin Dashboard
     */
    public function dashboard(): void
    {
        $stats = $this->userModel->getStats();

        // Get today's attendance count
        $db = Database::getInstance();
        $today = date('Y-m-d');

        $activeShifts = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM attendance WHERE DATE(clock_in_at) = ? AND status = 'clocked_in'",
            [$today]
        );

        $pendingLeaves = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM leave_requests WHERE status = 'pending'"
        );

        $upcomingMeetings = (int) $db->fetchColumn(
            "SELECT COUNT(*) FROM meetings WHERE start_datetime > NOW() AND status = 'scheduled'"
        );

        // Recent audit logs
        $recentAudit = $db->fetchAll(
            "SELECT al.*, u.name as actor_name FROM audit_logs al 
             LEFT JOIN users u ON al.actor_id = u.id 
             ORDER BY al.created_at DESC LIMIT 10"
        );

        $layout = 'app';
        $title = 'Admin Dashboard';
        $page = 'dashboard';

        $this->view('admin.dashboard', compact(
            'layout', 'title', 'page', 'stats',
            'activeShifts', 'pendingLeaves', 'upcomingMeetings', 'recentAudit'
        ));
    }

    /**
     * List all users
     */
    public function users(): void
    {
        $pageNo = (int) $this->input('page', 1);
        $roleFilter = $this->input('role');
        $statusFilter = $this->input('status');

        $usersData = $this->userModel->allWithGroups($pageNo, 15, $roleFilter, $statusFilter);

        $layout = 'app';
        $title = 'User Management';
        $page = 'users';

        $this->view('admin.users.index', compact(
            'layout', 'title', 'page', 'usersData', 'roleFilter', 'statusFilter'
        ));
    }

    /**
     * Approve a self-registered user
     */
    public function activateUser(int $id): void
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            $this->withError('User not found.');
            $this->redirect(url('admin/users'));
            return;
        }

        $this->userModel->update($id, [
            'status' => 'active',
            'activated_at' => date('Y-m-d H:i:s'),
        ]);

        AuditService::log(
            auth()['id'],
            'user.approved',
            'user',
            $id,
            ['email' => $user['email']]
        );

        $this->withSuccess("User account for {$user['name']} has been approved and activated.");
        $this->redirect(url('admin/users'));
    }

    /**
     * Suspend a user
     */
    public function suspendUser(int $id): void
    {
        $user = $this->userModel->find($id);
        if (!$user) {
            $this->withError('User not found.');
            $this->redirect(url('admin/users'));
            return;
        }

        $this->userModel->update($id, ['status' => 'suspended']);

        AuditService::log(
            auth()['id'],
            'user.suspended',
            'user',
            $id,
            ['email' => $user['email']]
        );

        $this->withSuccess("User account for {$user['name']} has been suspended.");
        $this->redirect(url('admin/users'));
    }

    // ========================================
    // HR ROLE ASSIGNMENT (Admin only)
    // ========================================

    /**
     * Show HR assignment page
     */
    public function showAssignHR(): void
    {
        $db = Database::getInstance();

        // All non-admin users for assignment
        $users = $db->fetchAll(
            "SELECT id, name, email, role, status, position, avatar_path FROM users 
             WHERE role != 'admin' AND status = 'active'
             ORDER BY name ASC"
        );

        // Assignment history log
        $assignmentLog = $db->fetchAll(
            "SELECT ral.*, u.name as target_name, u.email as target_email, a.name as admin_name 
             FROM roles_assignment_log ral
             INNER JOIN users u ON ral.target_user_id = u.id
             INNER JOIN users a ON ral.assigned_by_admin_id = a.id
             ORDER BY ral.created_at DESC LIMIT 30"
        );

        $layout = 'app';
        $title = 'Assign HR Role';
        $page = 'assign_hr';

        $this->view('admin.users.assign_hr', compact('layout', 'title', 'page', 'users', 'assignmentLog'));
    }

    /**
     * Show Manage User Roles page
     */
    public function manageRoles(): void
    {
        $db = Database::getInstance();
        $users = $db->fetchAll(
            "SELECT id, name, email, role, status, position, avatar_path FROM users 
             WHERE role != 'admin' AND status = 'active'
             ORDER BY name ASC"
        );

        // Fetch assigned roles for each user
        $userRolesMap = [];
        $assignedRoles = $db->fetchAll("SELECT user_id, role FROM user_roles");
        foreach ($assignedRoles as $ur) {
            $userRolesMap[$ur['user_id']][] = $ur['role'];
        }

        foreach ($users as &$u) {
            $u['assigned_roles'] = $userRolesMap[$u['id']] ?? [];
        }
        unset($u);

        // Assignment history log
        $assignmentLog = $db->fetchAll(
            "SELECT ral.*, u.name as target_name, u.email as target_email, a.name as admin_name 
             FROM roles_assignment_log ral
             INNER JOIN users u ON ral.target_user_id = u.id
             INNER JOIN users a ON ral.assigned_by_admin_id = a.id
             ORDER BY ral.created_at DESC LIMIT 30"
        );

        $layout = 'app';
        $title = 'Manage User Roles';
        $page = 'manage_roles';

        $this->view('admin.users.manage_roles', compact('layout', 'title', 'page', 'users', 'assignmentLog'));
    }

    /**
     * Toggle a specific role (hr or accountant) for a user
     */
    public function toggleRole(int $id): void
    {
        $roleToToggle = $this->input('role');
        if (!in_array($roleToToggle, ['hr', 'accountant'], true)) {
            $this->withError('Invalid role specified.');
            $this->redirect(url('admin/users/manage-roles'));
            return;
        }

        $user = $this->userModel->find($id);
        if (!$user || $user['role'] === 'admin') {
            $this->withError('User not found or cannot be modified.');
            $this->redirect(url('admin/users/manage-roles'));
            return;
        }

        $db = Database::getInstance();
        $existing = $db->fetch("SELECT id FROM user_roles WHERE user_id = ? AND role = ?", [$id, $roleToToggle]);

        if ($existing) {
            // Revoke role
            $db->delete('user_roles', ['user_id' => $id, 'role' => $roleToToggle]);
            if ($user['role'] === $roleToToggle) {
                $this->userModel->update($id, ['role' => 'employee']);
            }
            $action = 'revoked_' . $roleToToggle;
            $msg = "Revoked {$roleToToggle} role from {$user['name']}.";
        } else {
            // Assign role
            $db->insert('user_roles', [
                'user_id' => $id,
                'role' => $roleToToggle,
                'assigned_by' => auth()['id'],
            ]);
            $action = 'assigned_' . $roleToToggle;
            $msg = "Assigned {$roleToToggle} role to {$user['name']}.";
        }

        // Log assignment
        $db->query(
            "INSERT INTO roles_assignment_log (target_user_id, assigned_by_admin_id, action) VALUES (?, ?, ?)",
            [$id, auth()['id'], in_array($action, ['assigned_hr','revoked_hr','assigned_accountant','revoked_accountant']) ? $action : 'assigned_hr']
        );

        AuditService::log(auth()['id'], 'user.role_toggled', 'user', $id, ['role' => $roleToToggle, 'action' => $action]);

        $this->withSuccess($msg);
        $this->redirect(url('admin/users/manage-roles'));
    }

    /**
     * Promote a user to HR role
     */
    public function assignHR(int $id): void
    {
        $user = $this->userModel->find($id);
        if (!$user || $user['role'] === 'admin') {
            $this->withError('User not found or cannot be modified.');
            $this->redirect(url('admin/users/assign-hr'));
            return;
        }

        $this->userModel->update($id, ['role' => 'hr']);

        $db = Database::getInstance();
        $existing = $db->fetch("SELECT id FROM user_roles WHERE user_id = ? AND role = 'hr'", [$id]);
        if (!$existing) {
            $db->insert('user_roles', [
                'user_id' => $id,
                'role' => 'hr',
                'assigned_by' => auth()['id'],
            ]);
        }

        $db->insert('roles_assignment_log', [
            'target_user_id' => $id,
            'assigned_by_admin_id' => auth()['id'],
            'action' => 'assigned_hr',
        ]);

        AuditService::log(auth()['id'], 'hr.assigned', 'user', $id, ['email' => $user['email']]);

        $this->withSuccess("{$user['name']} has been promoted to HR.");
        $this->redirect(url('admin/users/assign-hr'));
    }

    /**
     * Revoke HR role (demote back to employee)
     */
    public function revokeHR(int $id): void
    {
        $user = $this->userModel->find($id);
        if (!$user || $user['role'] !== 'hr') {
            $this->withError('User is not an HR or not found.');
            $this->redirect(url('admin/users/assign-hr'));
            return;
        }

        $this->userModel->update($id, ['role' => 'employee']);

        $db = Database::getInstance();
        $db->delete('user_roles', ['user_id' => $id, 'role' => 'hr']);

        $db->insert('roles_assignment_log', [
            'target_user_id' => $id,
            'assigned_by_admin_id' => auth()['id'],
            'action' => 'revoked_hr',
        ]);

        AuditService::log(auth()['id'], 'hr.revoked', 'user', $id, ['email' => $user['email']]);

        $this->withSuccess("{$user['name']} has been demoted to Employee.");
        $this->redirect(url('admin/users/assign-hr'));
    }

    /**
     * Promote a user to Accountant role
     */
    public function assignAccountant(int $id): void
    {
        $user = $this->userModel->find($id);
        if (!$user || $user['role'] === 'admin') {
            $this->withError('User not found or cannot be modified.');
            $this->redirect(url('admin/users/assign-hr'));
            return;
        }

        $this->userModel->update($id, ['role' => 'accountant']);

        $db = Database::getInstance();
        $existing = $db->fetch("SELECT id FROM user_roles WHERE user_id = ? AND role = 'accountant'", [$id]);
        if (!$existing) {
            $db->insert('user_roles', [
                'user_id' => $id,
                'role' => 'accountant',
                'assigned_by' => auth()['id'],
            ]);
        }

        $db->insert('roles_assignment_log', [
            'target_user_id' => $id,
            'assigned_by_admin_id' => auth()['id'],
            'action' => 'assigned_accountant',
        ]);

        AuditService::log(auth()['id'], 'accountant.assigned', 'user', $id, ['email' => $user['email']]);

        $this->withSuccess("{$user['name']} has been assigned Accountant role.");
        $this->redirect(url('admin/users/assign-hr'));
    }

    /**
     * Revoke Accountant role (demote back to employee)
     */
    public function revokeAccountant(int $id): void
    {
        $user = $this->userModel->find($id);
        if (!$user || $user['role'] !== 'accountant') {
            $this->withError('User is not an Accountant or not found.');
            $this->redirect(url('admin/users/assign-hr'));
            return;
        }

        $this->userModel->update($id, ['role' => 'employee']);

        $db = Database::getInstance();
        $db->delete('user_roles', ['user_id' => $id, 'role' => 'accountant']);

        $db->insert('roles_assignment_log', [
            'target_user_id' => $id,
            'assigned_by_admin_id' => auth()['id'],
            'action' => 'revoked_accountant',
        ]);

        AuditService::log(auth()['id'], 'accountant.revoked', 'user', $id, ['email' => $user['email']]);

        $this->withSuccess("{$user['name']} has been demoted to Employee.");
        $this->redirect(url('admin/users/assign-hr'));
    }

    // ========================================
    // GROUPS MANAGEMENT
    // ========================================

    /**
     * List all groups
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

        $this->view('admin.groups.index', compact('layout', 'title', 'page', 'groups'));
    }

    /**
     * Show create group form
     */
    public function createGroup(): void
    {
        $db = Database::getInstance();
        $allUsers = $db->fetchAll("SELECT id, name, position, role FROM users WHERE status = 'active' ORDER BY name ASC");

        $layout = 'app';
        $title = 'Create Group';
        $page = 'groups';

        $this->view('admin.groups.create', compact('layout', 'title', 'page', 'allUsers'));
    }

    /**
     * Store new group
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
        $this->redirect(url('admin/groups'));
    }

    /**
     * Show edit group page with members
     */
    public function editGroup(int $id): void
    {
        $db = Database::getInstance();
        $group = $db->fetch("SELECT * FROM `groups` WHERE id = ?", [$id]);

        if (!$group) {
            $this->withError('Group not found.');
            $this->redirect(url('admin/groups'));
            return;
        }

        $members = $db->fetchAll(
            "SELECT u.* FROM users u 
             INNER JOIN group_members gm ON u.id = gm.user_id 
             WHERE gm.group_id = ?",
            [$id]
        );

        $employees = $db->fetchAll(
            "SELECT * FROM users WHERE status = 'active' AND role != 'admin' ORDER BY name ASC"
        );
        $allUsers = $db->fetchAll("SELECT id, name, position, role FROM users WHERE status = 'active' ORDER BY name ASC");

        $layout = 'app';
        $title = 'Edit Group';
        $page = 'groups';

        $this->view('admin.groups.edit', compact('layout', 'title', 'page', 'group', 'members', 'employees', 'allUsers'));
    }

    /**
     * Update group details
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
        $this->redirect(url("admin/groups/{$id}/edit"));
    }

    /**
     * Delete a group
     */
    public function deleteGroup(int $id): void
    {
        $db = Database::getInstance();
        $group = $db->fetch("SELECT * FROM `groups` WHERE id = ?", [$id]);

        if (!$group) {
            $this->withError('Group not found.');
            $this->redirect(url('admin/groups'));
            return;
        }

        $db->delete('group_members', ['group_id' => $id]);
        $db->delete('groups', ['id' => $id]);

        AuditService::log($this->auth()['id'] ?? null, 'group.deleted', 'groups', $id, ['name' => $group['name']]);

        $this->withSuccess("Group \"{$group['name']}\" has been deleted.");
        $this->redirect(url('admin/groups'));
    }

    /**
     * Update group members
     */
    public function updateGroupMembers(int $id): void
    {
        $db = Database::getInstance();
        $db->delete('group_members', ['group_id' => $id]);

        $users = (array) $this->input('members', []);
        foreach ($users as $userId) {
            $db->insert('group_members', [
                'group_id' => $id,
                'user_id' => (int) $userId
            ]);
        }

        AuditService::log($this->auth()['id'] ?? null, 'group.members_updated', 'groups', $id);

        $this->withSuccess('Group members updated successfully.');
        $this->redirect(url("admin/groups/{$id}/edit"));
    }

    // ========================================
    // ATTENDANCE
    // ========================================

    /**
     * Attendance monitor
     */
    public function attendance(): void
    {
        $db = Database::getInstance();

        $dateFilter = $this->input('date', date('Y-m-d'));
        $statusFilter = $this->input('status');

        $sql = "SELECT a.*, u.name as employee_name, u.email as employee_email, u.avatar_path 
                FROM attendance a
                INNER JOIN users u ON a.user_id = u.id
                WHERE DATE(a.clock_in_at) = ?";
        $params = [$dateFilter];

        if ($statusFilter) {
            $sql .= " AND a.status = ?";
            $params[] = $statusFilter;
        }

        $sql .= " ORDER BY a.clock_in_at DESC";

        $attendance = $db->fetchAll($sql, $params);

        // Summary stats for the day
        $dayStats = [
            'total' => count($attendance),
            'clocked_in' => 0,
            'on_break' => 0,
            'clocked_out' => 0,
            'late' => 0,
        ];
        foreach ($attendance as $a) {
            if ($a['status'] === 'clocked_in') $dayStats['clocked_in']++;
            if ($a['status'] === 'on_break') $dayStats['on_break']++;
            if ($a['status'] === 'clocked_out') $dayStats['clocked_out']++;
            if ($a['attendance_status'] === 'late') $dayStats['late']++;
        }

        $layout = 'app';
        $title = 'Attendance Monitor';
        $page = 'attendance';

        $this->view('admin.attendance', compact('layout', 'title', 'page', 'attendance', 'dateFilter', 'statusFilter', 'dayStats'));
    }

    // ========================================
    // SHIFT SCHEDULES
    // ========================================

    /**
     * Shift schedules overview
     */
    public function shifts(): void
    {
        $db = Database::getInstance();

        $shifts = $db->fetchAll(
            "SELECT ss.*, u.name as employee_name, st.name as shift_name, st.start_time, st.end_time 
             FROM shift_schedules ss
             INNER JOIN users u ON ss.user_id = u.id
             INNER JOIN shift_types st ON ss.shift_type_id = st.id
             ORDER BY ss.scheduled_date DESC LIMIT 100"
        );

        $shiftTypes = $db->fetchAll("SELECT * FROM shift_types WHERE is_active = 1");
        $employees = $this->userModel->where(['role' => 'employee', 'status' => 'active'], 'name', 'ASC');

        $layout = 'app';
        $title = 'Shift Schedules';
        $page = 'shifts';

        $this->view('admin.shifts', compact('layout', 'title', 'page', 'shifts', 'shiftTypes', 'employees'));
    }

    /**
     * Create shift schedule (Admin)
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

        AuditService::log($this->auth()['id'] ?? null, 'shift.assigned', 'shift_schedules', $db->getConnection()->lastInsertId() ?? null);

        $this->withSuccess('Shift scheduled successfully.');
        $this->redirect(url('admin/shifts'));
    }

    /**
     * Delete shift schedule
     */
    public function deleteShift(int $id): void
    {
        $db = Database::getInstance();
        $shift = $db->fetch("SELECT * FROM shift_schedules WHERE id = ?", [$id]);

        if (!$shift) {
            $this->withError('Shift schedule not found.');
            $this->redirect(url('admin/shifts'));
            return;
        }

        $db->delete('shift_schedules', ['id' => $id]);
        AuditService::log($this->auth()['id'] ?? null, 'shift.deleted', 'shift_schedules', $id);

        $this->withSuccess('Shift schedule deleted successfully.');
        $this->redirect(url('admin/shifts'));
    }


    // ========================================
    // SYSTEM SETTINGS
    // ========================================

    /**
     * Show system settings
     */
    public function settings(): void
    {
        $db = Database::getInstance();
        $settingsRows = $db->fetchAll("SELECT * FROM system_settings ORDER BY setting_key ASC");

        // Convert rows to an associative array
        $settings = [];
        foreach ($settingsRows as $row) {
            $settings[$row['setting_key']] = $row;
        }

        $layout = 'app';
        $title = 'System Settings';
        $page = 'settings';

        $this->view('admin.settings', compact('layout', 'title', 'page', 'settings'));
    }

    /**
     * Update system settings
     */
    public function updateSettings(): void
    {
        $db = Database::getInstance();
        $keys = (array) $this->input('setting_key', []);
        $values = (array) $this->input('setting_value', []);

        foreach ($keys as $idx => $key) {
            $value = $values[$idx] ?? '';
            $existing = $db->fetch("SELECT id FROM system_settings WHERE setting_key = ?", [$key]);

            if ($existing) {
                $db->update('system_settings', ['setting_value' => $value], ['id' => $existing['id']]);
            } else {
                $db->insert('system_settings', [
                    'setting_key' => $key,
                    'setting_value' => $value,
                ]);
            }
        }

        AuditService::log($this->auth()['id'] ?? null, 'settings.updated', 'system_settings');

        $this->withSuccess('System settings updated successfully.');
        $this->redirect(url('admin/settings'));
    }

    // ========================================
    // AUDIT LOG
    // ========================================

    /**
     * Full audit log viewer
     */
    public function auditLog(): void
    {
        $db = Database::getInstance();
        $pageNo = max(1, (int) $this->input('page', 1));
        $perPage = 10;
        $offset = ($pageNo - 1) * $perPage;
        $actionFilter = $this->input('action');

        $countSql = "SELECT COUNT(*) FROM audit_logs";
        $sql = "SELECT al.*, u.name as actor_name FROM audit_logs al 
                LEFT JOIN users u ON al.actor_id = u.id";
        $params = [];

        if ($actionFilter) {
            $countSql .= " WHERE action LIKE ?";
            $sql .= " WHERE al.action LIKE ?";
            $params[] = "%{$actionFilter}%";
        }

        $total = (int) $db->fetchColumn($countSql, $params);
        $totalPages = (int) ceil($total / $perPage);

        $sql .= " ORDER BY al.created_at DESC LIMIT {$perPage} OFFSET {$offset}";
        $logs = $db->fetchAll($sql, $params);

        $layout = 'app';
        $title = 'Audit Log';
        $page = 'audit';

        $this->view('admin.audit_log', compact('layout', 'title', 'page', 'logs', 'pageNo', 'totalPages', 'total', 'actionFilter'));
    }

    /**
     * Show edit user form for admin
     */
    public function editUser(int $id): void
    {
        $user = $this->userModel->find($id);

        if (!$user) {
            $this->withError('User not found.');
            $this->redirect(url('admin/users'));
            return;
        }

        $db = Database::getInstance();
        $allGroups = $db->fetchAll("SELECT * FROM `groups` ORDER BY name ASC");
        
        $assignedGroups = array_column($db->fetchAll(
            "SELECT group_id FROM group_members WHERE user_id = ?",
            [$id]
        ), 'group_id');

        $layout = 'app';
        $title = 'Edit User';
        $page = 'users';

        $this->view('admin.users.edit', compact('layout', 'title', 'page', 'user', 'allGroups', 'assignedGroups'));
    }

    /**
     * Update user details by admin
     */
    public function updateUser(int $id): void
    {
        $user = $this->userModel->find($id);

        if (!$user) {
            $this->withError('User not found.');
            $this->redirect(url('admin/users'));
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

        $this->userModel->update($id, [
            'name' => trim($this->input('name')),
            'phone' => trim($this->input('phone', '')),
            'address' => trim($this->input('address', '')),
            'emergency_contact' => trim($this->input('emergency_contact', '')),
            'position' => trim($this->input('position')),
            'hire_date' => !empty($hireDate) ? $hireDate : null,
        ]);

        // Update groups
        $db = Database::getInstance();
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
            'user.updated_by_admin',
            'users',
            $id,
            ['name' => $this->input('name')]
        );

        $this->withSuccess('User updated successfully.');
        $this->redirect(url('admin/users'));
    }
}
