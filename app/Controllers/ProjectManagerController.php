<?php
/**
 * ProjectManagerController — Handles Group Manager & Project Manager capabilities.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\AuditService;

class ProjectManagerController extends Controller
{
    /**
     * Ensure user is logged in and is a manager of at least one group (or admin/hr)
     */
    private function getManagedGroups(): array
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();

        return $db->fetchAll("SELECT * FROM `groups` WHERE manager_id = ? ORDER BY name ASC", [$userId]);
    }

    private function enforceManagerAccess(): array
    {
        $managedGroups = $this->getManagedGroups();
        if (empty($managedGroups)) {
            $this->withError('Unauthorized: You are not assigned as a Project Manager for any group.');
            $this->redirect(url('shared/profile'));
            exit;
        }
        return $managedGroups;
    }

    /**
     * Project Manager Dashboard Overview
     */
    public function dashboard(): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $db = Database::getInstance();

        $groupIds = array_column($managedGroups, 'id');
        $inGroupsClause = implode(',', array_map('intval', $groupIds));

        // Group members
        $members = $db->fetchAll(
            "SELECT u.*, gm.group_id, g.name as group_name FROM users u
             INNER JOIN group_members gm ON u.id = gm.user_id
             INNER JOIN `groups` g ON gm.group_id = g.id
             WHERE gm.group_id IN ({$inGroupsClause})
             ORDER BY u.name ASC"
        );

        // Group Tasks
        $tasks = $db->fetchAll(
            "SELECT t.*, u.name as assignee_name, g.name as group_name FROM tasks t
             LEFT JOIN users u ON t.assigned_to_user_id = u.id
             LEFT JOIN `groups` g ON t.assigned_to_group_id = g.id
             WHERE t.assigned_to_group_id IN ({$inGroupsClause})
                OR t.assigned_to_user_id IN (SELECT user_id FROM group_members WHERE group_id IN ({$inGroupsClause}))
             ORDER BY t.created_at DESC LIMIT 15"
        );

        // Group Projects & Phases
        $projects = $db->fetchAll(
            "SELECT p.*, g.name as group_name FROM projects p
             LEFT JOIN `groups` g ON p.group_id = g.id
             WHERE p.group_id IN ({$inGroupsClause}) OR p.created_by = ?
             ORDER BY p.created_at DESC", [Session::get('user_id')]
        );

        $layout = 'app';
        $title = 'Project Manager Hub';
        $page = 'pm_hub';

        $this->view('pm.dashboard', compact('layout', 'title', 'page', 'managedGroups', 'members', 'tasks', 'projects'));
    }

    /**
     * Group Members Management
     */
    public function members(): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $db = Database::getInstance();

        $groupIds = array_column($managedGroups, 'id');
        $inGroupsClause = implode(',', array_map('intval', $groupIds));

        $members = $db->fetchAll(
            "SELECT u.*, gm.group_id, g.name as group_name, gm.joined_at,
             (SELECT COUNT(*) FROM tasks WHERE assigned_to_user_id = u.id AND assigned_to_group_id = gm.group_id) as total_tasks,
             (SELECT COUNT(*) FROM tasks WHERE assigned_to_user_id = u.id AND assigned_to_group_id = gm.group_id AND status = 'done') as completed_tasks
             FROM users u
             INNER JOIN group_members gm ON u.id = gm.user_id
             INNER JOIN `groups` g ON gm.group_id = g.id
             WHERE gm.group_id IN ({$inGroupsClause})
             ORDER BY u.name ASC"
        );

        $allEmployees = $db->fetchAll("SELECT id, name, email, position FROM users WHERE status = 'active' ORDER BY name ASC");

        $layout = 'app';
        $title = 'Manage Group Members';
        $page = 'pm_members';

        $this->view('pm.members', compact('layout', 'title', 'page', 'managedGroups', 'members', 'allEmployees'));
    }

    /**
     * Add member to group
     */
    public function addMember(): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $managedIds = array_column($managedGroups, 'id');

        $groupId = (int)$this->input('group_id');
        $userId = (int)$this->input('user_id');

        if (!in_array($groupId, $managedIds)) {
            $this->withError('Unauthorized group operation.');
            $this->redirect(url('project-manager/members'));
            return;
        }

        $db = Database::getInstance();
        $exists = $db->fetch("SELECT id FROM group_members WHERE group_id = ? AND user_id = ?", [$groupId, $userId]);

        if (!$exists) {
            $db->insert('group_members', [
                'group_id' => $groupId,
                'user_id' => $userId
            ]);
            AuditService::log(Session::get('user_id'), 'group.member_added_by_pm', 'group_members', $userId);
            $this->withSuccess('Employee added to your group successfully.');
        } else {
            $this->withError('Employee is already in this group.');
        }

        $this->redirect(url('project-manager/members'));
    }

    /**
     * Update employee position / role within development team
     */
    public function updateMemberPosition(int $userId): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $db = Database::getInstance();

        // Ensure user belongs to one of PM's managed groups
        $groupIds = array_column($managedGroups, 'id');
        $inGroupsClause = implode(',', array_map('intval', $groupIds));

        $exists = $db->fetchColumn(
            "SELECT COUNT(*) FROM group_members WHERE user_id = ? AND group_id IN ({$inGroupsClause})",
            [$userId]
        );

        if (!$exists) {
            $this->withError('Unauthorized: Employee is not in your managed group(s).');
            $this->redirect(url('project-manager/members'));
            return;
        }

        $position = trim($this->input('position', ''));
        if (empty($position)) {
            $this->withError('Position title cannot be empty.');
            $this->redirect(url('project-manager/members'));
            return;
        }

        $db->update('users', ['position' => $position], ['id' => $userId]);

        AuditService::log(Session::get('user_id'), 'user.position_updated_by_pm', 'users', $userId, ['position' => $position]);

        $this->withSuccess('Team member position updated successfully.');
        $this->redirect(url('project-manager/members'));
    }

    /**
     * Remove member from group
     */
    public function removeMember(int $userId, int $groupId): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $managedIds = array_column($managedGroups, 'id');

        if (!in_array($groupId, $managedIds)) {
            $this->withError('Unauthorized group operation.');
            $this->redirect(url('project-manager/members'));
            return;
        }

        $db = Database::getInstance();
        $db->delete('group_members', ['group_id' => $groupId, 'user_id' => $userId]);
        AuditService::log(Session::get('user_id'), 'group.member_removed_by_pm', 'group_members', $userId);

        $this->withSuccess('Employee removed from group.');
        $this->redirect(url('project-manager/members'));
    }

    /**
     * Manage Group Tasks
     */
    public function tasks(): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $db = Database::getInstance();

        $groupIds = array_column($managedGroups, 'id');
        $inGroupsClause = implode(',', array_map('intval', $groupIds));

        $members = $db->fetchAll(
            "SELECT DISTINCT u.id, u.name, u.position FROM users u
             INNER JOIN group_members gm ON u.id = gm.user_id
             WHERE gm.group_id IN ({$inGroupsClause})
             ORDER BY u.name ASC"
        );

        $tasks = $db->fetchAll(
            "SELECT t.*, u.name as assignee_name, g.name as group_name FROM tasks t
             LEFT JOIN users u ON t.assigned_to_user_id = u.id
             LEFT JOIN `groups` g ON t.assigned_to_group_id = g.id
             WHERE t.assigned_to_group_id IN ({$inGroupsClause})
                OR t.assigned_to_user_id IN (SELECT user_id FROM group_members WHERE group_id IN ({$inGroupsClause}))
             ORDER BY t.due_date ASC, t.id DESC"
        );

        $layout = 'app';
        $title = 'Assign & Manage Tasks';
        $page = 'pm_tasks';

        $this->view('pm.tasks', compact('layout', 'title', 'page', 'managedGroups', 'members', 'tasks'));
    }

    /**
     * Store Task for Group Member
     */
    public function storeTask(): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $managedIds = array_column($managedGroups, 'id');

        $inputs = $this->allInput();
        $errors = $this->validate($inputs, [
            'title' => 'required|max:255',
            'due_date' => 'required|date',
            'group_id' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $groupId = (int)$inputs['group_id'];
        if (!in_array($groupId, $managedIds)) {
            $this->withError('Unauthorized group.');
            $this->redirect(url('project-manager/tasks'));
            return;
        }

        $db = Database::getInstance();
        $taskId = $db->insert('tasks', [
            'title' => trim($inputs['title']),
            'description' => trim($inputs['description'] ?? ''),
            'assigned_to_user_id' => !empty($inputs['assigned_to_user_id']) ? (int)$inputs['assigned_to_user_id'] : null,
            'assigned_to_group_id' => $groupId,
            'created_by' => Session::get('user_id'),
            'priority' => $inputs['priority'] ?? 'medium',
            'due_date' => $inputs['due_date'],
            'status' => 'todo',
        ]);

        AuditService::log(Session::get('user_id'), 'task.created_by_pm', 'tasks', $taskId);

        $this->withSuccess('Task created and assigned successfully.');
        $this->redirect(url('project-manager/tasks'));
    }

    /**
     * Manage Projects & Development Phases
     */
    public function projects(): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $db = Database::getInstance();

        $groupIds = array_column($managedGroups, 'id');
        $inGroupsClause = implode(',', array_map('intval', $groupIds));

        $projects = $db->fetchAll(
            "SELECT p.*, g.name as group_name,
             (SELECT COUNT(*) FROM project_phases WHERE project_id = p.id) as phase_count,
             (SELECT COUNT(*) FROM project_phases WHERE project_id = p.id AND status = 'completed') as completed_phase_count
             FROM projects p
             LEFT JOIN `groups` g ON p.group_id = g.id
             WHERE p.group_id IN ({$inGroupsClause}) OR p.created_by = ?
             ORDER BY p.created_at DESC", [Session::get('user_id')]
        );

        $layout = 'app';
        $title = 'Project Plans & Development Phases';
        $page = 'pm_projects';

        $this->view('pm.projects', compact('layout', 'title', 'page', 'managedGroups', 'projects'));
    }

    /**
     * Store Project Plan
     */
    public function storeProject(): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $managedIds = array_column($managedGroups, 'id');

        $inputs = $this->allInput();
        $errors = $this->validate($inputs, [
            'name' => 'required|max:191',
            'group_id' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $groupId = (int)$inputs['group_id'];
        if (!in_array($groupId, $managedIds)) {
            $this->withError('Unauthorized group.');
            $this->redirect(url('project-manager/projects'));
            return;
        }

        $db = Database::getInstance();
        $projectId = $db->insert('projects', [
            'name' => trim($inputs['name']),
            'client_name' => trim($inputs['client_name'] ?? ''),
            'group_id' => $groupId,
            'budget' => (float)($inputs['budget'] ?? 0),
            'status' => $inputs['status'] ?? 'planning',
            'start_date' => !empty($inputs['start_date']) ? $inputs['start_date'] : null,
            'end_date' => !empty($inputs['end_date']) ? $inputs['end_date'] : null,
            'created_by' => Session::get('user_id'),
        ]);

        // Create default development phases
        $defaultPhases = [
            'Phase 1: Requirements & Architecture',
            'Phase 2: UI/UX Design & Prototyping',
            'Phase 3: Core Frontend & Backend Development',
            'Phase 4: QA Testing & Bug Fixes',
            'Phase 5: Final Review & Production Deployment'
        ];

        foreach ($defaultPhases as $idx => $phaseName) {
            $db->insert('project_phases', [
                'project_id' => $projectId,
                'name' => $phaseName,
                'status' => $idx === 0 ? 'in_progress' : 'planning',
                'order_index' => $idx + 1
            ]);
        }

        AuditService::log(Session::get('user_id'), 'project.created_by_pm', 'projects', $projectId);

        $this->withSuccess('Project created with initial development phases.');
        $this->redirect(url("project-manager/projects/{$projectId}"));
    }

    /**
     * Show Project Detail & Phases
     */
    public function showProject(int $id): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $db = Database::getInstance();

        $project = $db->fetch("SELECT p.*, g.name as group_name FROM projects p LEFT JOIN `groups` g ON p.group_id = g.id WHERE p.id = ?", [$id]);

        if (!$project) {
            $this->withError('Project not found.');
            $this->redirect(url('project-manager/projects'));
            return;
        }

        $phases = $db->fetchAll("SELECT * FROM project_phases WHERE project_id = ? ORDER BY order_index ASC, id ASC", [$id]);
        $tasks = $db->fetchAll("SELECT t.*, u.name as assignee_name FROM tasks t LEFT JOIN users u ON t.assigned_to_user_id = u.id WHERE t.assigned_to_group_id = ? ORDER BY t.due_date ASC", [$project['group_id']]);

        $layout = 'app';
        $title = $project['name'] . ' — Development Phases';
        $page = 'pm_projects';

        $this->view('pm.show_project', compact('layout', 'title', 'page', 'project', 'phases', 'tasks'));
    }

    /**
     * Store Phase
     */
    public function storePhase(int $projectId): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $inputs = $this->allInput();

        $errors = $this->validate($inputs, [
            'name' => 'required|max:191',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $db->insert('project_phases', [
            'project_id' => $projectId,
            'name' => trim($inputs['name']),
            'description' => trim($inputs['description'] ?? ''),
            'status' => $inputs['status'] ?? 'planning',
            'start_date' => !empty($inputs['start_date']) ? $inputs['start_date'] : null,
            'end_date' => !empty($inputs['end_date']) ? $inputs['end_date'] : null,
        ]);

        $this->withSuccess('Development phase added.');
        $this->redirect(url("project-manager/projects/{$projectId}"));
    }

    /**
     * Update Phase Status
     */
    public function updatePhase(int $phaseId): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $inputs = $this->allInput();

        $db = Database::getInstance();
        $phase = $db->fetch("SELECT * FROM project_phases WHERE id = ?", [$phaseId]);

        if ($phase) {
            $db->update('project_phases', [
                'name' => trim($inputs['name'] ?? $phase['name']),
                'status' => $inputs['status'] ?? $phase['status'],
                'description' => trim($inputs['description'] ?? $phase['description']),
                'start_date' => !empty($inputs['start_date']) ? $inputs['start_date'] : null,
                'end_date' => !empty($inputs['end_date']) ? $inputs['end_date'] : null,
            ], ['id' => $phaseId]);

            $this->withSuccess('Phase updated successfully.');
            $this->redirect(url("project-manager/projects/{$phase['project_id']}"));
            return;
        }

        $this->redirect(url('project-manager/projects'));
    }

    /**
     * Delete Phase
     */
    public function deletePhase(int $phaseId): void
    {
        $managedGroups = $this->enforceManagerAccess();
        $db = Database::getInstance();
        $phase = $db->fetch("SELECT * FROM project_phases WHERE id = ?", [$phaseId]);

        if ($phase) {
            $db->delete('project_phases', ['id' => $phaseId]);
            $this->withSuccess('Phase deleted.');
            $this->redirect(url("project-manager/projects/{$phase['project_id']}"));
            return;
        }

        $this->redirect(url('project-manager/projects'));
    }
}
