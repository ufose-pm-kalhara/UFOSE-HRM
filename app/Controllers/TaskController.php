<?php
/**
 * TaskController — Admin task management (CRUD + status updates).
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\User;
use App\Services\AuditService;

class TaskController extends Controller
{
    /**
     * List all tasks
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $statusFilter = $this->input('status');

        $sql = "SELECT t.*, 
                u.name as assignee_name, u.avatar_path as assignee_avatar,
                g.name as group_name,
                c.name as creator_name
                FROM tasks t
                LEFT JOIN users u ON t.assigned_to_user_id = u.id
                LEFT JOIN `groups` g ON t.assigned_to_group_id = g.id
                LEFT JOIN users c ON t.created_by = c.id";
        $params = [];

        if ($statusFilter) {
            $sql .= " WHERE t.status = ?";
            $params[] = $statusFilter;
        }

        $sql .= " ORDER BY t.created_at DESC";
        $tasks = $db->fetchAll($sql, $params);

        // Count by status for summary cards
        $statusCounts = [
            'todo' => 0,
            'in_progress' => 0,
            'done' => 0,
            'overdue' => 0,
        ];
        $allTasks = $db->fetchAll("SELECT status FROM tasks");
        foreach ($allTasks as $t) {
            if (isset($statusCounts[$t['status']])) {
                $statusCounts[$t['status']]++;
            }
        }

        $layout = 'app';
        $title = 'Task Management';
        $page = 'tasks';

        $this->view('admin.tasks.index', compact('layout', 'title', 'page', 'tasks', 'statusFilter', 'statusCounts'));
    }

    /**
     * Show create task form
     */
    public function create(): void
    {
        $db = Database::getInstance();
        $userModel = new User();

        $employees = $db->fetchAll(
            "SELECT id, name, position, avatar_path FROM users WHERE status = 'active' AND role != 'admin' ORDER BY name ASC"
        );
        $groups = $db->fetchAll("SELECT id, name FROM `groups` ORDER BY name ASC");

        $layout = 'app';
        $title = 'Create Task';
        $page = 'tasks';

        $this->view('admin.tasks.create', compact('layout', 'title', 'page', 'employees', 'groups'));
    }

    /**
     * Store a new task
     */
    public function store(): void
    {
        $errors = $this->validate($_POST, [
            'title' => 'required|max:255',
            'priority' => 'required|in:low,medium,high,urgent',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $assignUserId = $this->input('assigned_to_user_id') ?: null;
        $assignGroupId = $this->input('assigned_to_group_id') ?: null;

        $taskId = $db->insert('tasks', [
            'title' => trim($this->input('title')),
            'description' => trim($this->input('description', '')),
            'assigned_to_user_id' => $assignUserId ? (int) $assignUserId : null,
            'assigned_to_group_id' => $assignGroupId ? (int) $assignGroupId : null,
            'created_by' => $this->auth()['id'],
            'priority' => $this->input('priority', 'medium'),
            'due_date' => $this->input('due_date') ?: null,
            'status' => 'todo',
        ]);

        AuditService::log($this->auth()['id'], 'task.created', 'tasks', $taskId);

        $this->withSuccess('Task created successfully.');
        $this->redirect(url('admin/tasks'));
    }

    /**
     * Show edit task form
     */
    public function edit(int $id): void
    {
        $db = Database::getInstance();
        $task = $db->fetch("SELECT * FROM tasks WHERE id = ?", [$id]);

        if (!$task) {
            $this->withError('Task not found.');
            $this->redirect(url('admin/tasks'));
            return;
        }

        $employees = $db->fetchAll(
            "SELECT id, name, position, avatar_path FROM users WHERE status = 'active' AND role != 'admin' ORDER BY name ASC"
        );
        $groups = $db->fetchAll("SELECT id, name FROM `groups` ORDER BY name ASC");

        $layout = 'app';
        $title = 'Edit Task';
        $page = 'tasks';

        $this->view('admin.tasks.edit', compact('layout', 'title', 'page', 'task', 'employees', 'groups'));
    }

    /**
     * Update an existing task
     */
    public function update(int $id): void
    {
        $db = Database::getInstance();
        $task = $db->fetch("SELECT * FROM tasks WHERE id = ?", [$id]);

        if (!$task) {
            $this->withError('Task not found.');
            $this->redirect(url('admin/tasks'));
            return;
        }

        $errors = $this->validate($_POST, [
            'title' => 'required|max:255',
            'priority' => 'required|in:low,medium,high,urgent',
            'status' => 'required|in:todo,in_progress,done,overdue',
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $assignUserId = $this->input('assigned_to_user_id') ?: null;
        $assignGroupId = $this->input('assigned_to_group_id') ?: null;
        $status = $this->input('status', 'todo');

        $data = [
            'title' => trim($this->input('title')),
            'description' => trim($this->input('description', '')),
            'assigned_to_user_id' => $assignUserId ? (int) $assignUserId : null,
            'assigned_to_group_id' => $assignGroupId ? (int) $assignGroupId : null,
            'priority' => $this->input('priority', 'medium'),
            'due_date' => $this->input('due_date') ?: null,
            'status' => $status,
        ];

        if ($status === 'done' && $task['status'] !== 'done') {
            $data['completed_at'] = date('Y-m-d H:i:s');
        }

        $db->update('tasks', $data, ['id' => $id]);

        AuditService::log($this->auth()['id'], 'task.updated', 'tasks', $id);

        $this->withSuccess('Task updated successfully.');
        $this->redirect(url('admin/tasks'));
    }

    /**
     * Delete a task
     */
    public function delete(int $id): void
    {
        $db = Database::getInstance();
        $task = $db->fetch("SELECT * FROM tasks WHERE id = ?", [$id]);

        if (!$task) {
            $this->withError('Task not found.');
            $this->redirect(url('admin/tasks'));
            return;
        }

        $db->delete('tasks', ['id' => $id]);
        AuditService::log($this->auth()['id'], 'task.deleted', 'tasks', $id, ['title' => $task['title']]);

        $this->withSuccess('Task deleted successfully.');
        $this->redirect(url('admin/tasks'));
    }

    /**
     * Update task status (AJAX or form POST)
     */
    public function updateStatus(int $id): void
    {
        $db = Database::getInstance();
        $task = $db->fetch("SELECT * FROM tasks WHERE id = ?", [$id]);

        if (!$task) {
            $this->json(['error' => 'Task not found'], 404);
            return;
        }

        $newStatus = $this->input('status');
        if (!in_array($newStatus, ['todo', 'in_progress', 'done', 'overdue'])) {
            $this->json(['error' => 'Invalid status'], 400);
            return;
        }

        $data = ['status' => $newStatus];
        if ($newStatus === 'done' && $task['status'] !== 'done') {
            $data['completed_at'] = date('Y-m-d H:i:s');
        }

        $db->update('tasks', $data, ['id' => $id]);
        AuditService::log($this->auth()['id'] ?? null, 'task.status_changed', 'tasks', $id, ['new_status' => $newStatus]);

        // Support both AJAX and form POST
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            $this->json(['success' => true, 'status' => $newStatus]);
        } else {
            $this->withSuccess('Task status updated.');
            $this->redirect(url('admin/tasks'));
        }
    }
}
