<?php
/**
 * NoticeController — Handles creation and listing of notices.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\AuditService;

class NoticeController extends Controller
{
    /**
     * List notices
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');
        $role = Session::get('user')['role'] ?? 'employee';

        // Fetch notices matching scope
        if ($role === 'admin') {
            $notices = $db->fetchAll(
                "SELECT n.*, u.name as author_name, g.name as group_name FROM notices n
                 LEFT JOIN users u ON n.created_by = u.id
                 LEFT JOIN `groups` g ON n.group_id = g.id
                 ORDER BY n.created_at DESC"
            );
        } else {
            // Get user group IDs
            $userGroups = $db->fetchAll(
                "SELECT group_id FROM group_members WHERE user_id = ?",
                [$userId]
            );
            $groupIds = array_column($userGroups, 'group_id');
            $groupCondition = "";
            $queryParams = [
                $userId, // for nr.user_id = ?
                $userId, // for n.created_by = ?
                $role,    // for n.scope = ?
            ];

            if (!empty($groupIds)) {
                $placeholders = implode(',', array_fill(0, count($groupIds), '?'));
                $groupCondition = " OR (n.scope = 'group' AND n.group_id IN ({$placeholders}))";
                $queryParams = array_merge($queryParams, $groupIds);
            }

            $notices = $db->fetchAll(
                "SELECT n.*, u.name as author_name, g.name as group_name, nr.read_at IS NOT NULL as is_read 
                 FROM notices n
                 LEFT JOIN users u ON n.created_by = u.id
                 LEFT JOIN `groups` g ON n.group_id = g.id
                 LEFT JOIN notice_reads nr ON n.id = nr.notice_id AND nr.user_id = ?
                 WHERE n.created_by = ? OR n.scope = 'company' OR n.scope = ? {$groupCondition}
                 ORDER BY n.created_at DESC",
                $queryParams
            );
        }

        $layout = 'app';
        $title = 'Notice Board';
        $page = 'notices';

        $this->view('shared.notices.index', compact('layout', 'title', 'page', 'notices'));
    }

    /**
     * Create notice page
     */
    public function create(): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');

        // Check if PM
        $managedGroups = $db->fetchAll("SELECT * FROM `groups` WHERE manager_id = ? ORDER BY name ASC", [$userId]);
        $role = Session::get('user')['role'] ?? 'employee';

        if ($role === 'employee' && empty($managedGroups)) {
            $this->withError('Unauthorized action.');
            $this->redirect(url('shared/notices'));
            return;
        }

        $groups = (hasRole('admin') || hasRole('hr')) 
            ? $db->fetchAll("SELECT * FROM `groups` ORDER BY name ASC")
            : $managedGroups;

        // Fetch employees for direct individual notification option
        $employees = $db->fetchAll("SELECT id, name, email, position FROM users WHERE status = 'active' AND id != ? ORDER BY name ASC", [$userId]);

        $layout = 'app';
        $title = 'Create Notice';
        $page = 'notices';

        $this->view('shared.notices.create', compact('layout', 'title', 'page', 'groups', 'employees'));
    }

    /**
     * Store notice
     */
    public function store(): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();
        $managedGroups = $db->fetchAll("SELECT * FROM `groups` WHERE manager_id = ? ORDER BY name ASC", [$userId]);
        $role = Session::get('user')['role'] ?? 'employee';

        if ($role === 'employee' && empty($managedGroups)) {
            $this->withError('Unauthorized action.');
            $this->redirect(url('shared/notices'));
            return;
        }

        $inputs = $this->allInput();
        $errors = $this->validate($inputs, [
            'title' => 'required|max:255',
            'body' => 'required',
            'scope' => 'required|in:company,group,individual,hr,accountant',
        ]);

        if ($inputs['scope'] === 'group' && empty($inputs['group_id'])) {
            $errors['group_id'] = 'Target group is required when scope is set to group.';
        }

        if ($inputs['scope'] === 'individual' && empty($inputs['recipient_user_id'])) {
            $errors['recipient_user_id'] = 'Target employee is required when sending to a specific person.';
        }

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $db = Database::getInstance();
        $db->beginTransaction();
        try {
            $noticeId = $db->insert('notices', [
                'title' => trim($inputs['title']),
                'body' => trim($inputs['body']),
                'scope' => $inputs['scope'],
                'group_id' => $inputs['scope'] === 'group' ? (int)$inputs['group_id'] : null,
                'priority' => $inputs['priority'] ?? 'normal',
                'created_by' => $userId,
            ]);

            // Create notification for target users
            if ($inputs['scope'] === 'company') {
                $users = $db->fetchAll("SELECT id FROM users WHERE status = 'active' AND id != ?", [$userId]);
            } elseif ($inputs['scope'] === 'hr') {
                $users = $db->fetchAll("SELECT id FROM users WHERE status = 'active' AND role IN ('hr', 'admin') AND id != ?", [$userId]);
            } elseif ($inputs['scope'] === 'accountant') {
                $users = $db->fetchAll("SELECT id FROM users WHERE status = 'active' AND role IN ('accountant', 'admin') AND id != ?", [$userId]);
            } elseif ($inputs['scope'] === 'individual') {
                $users = [['id' => (int)$inputs['recipient_user_id']]];
            } else {
                $users = $db->fetchAll(
                    "SELECT user_id as id FROM group_members WHERE group_id = ? AND user_id != ?",
                    [(int)$inputs['group_id'], $userId]
                );
            }

            foreach ($users as $u) {
                $db->insert('notifications', [
                    'user_id' => $u['id'],
                    'type' => 'notice_posted',
                    'title' => 'New Notice: ' . trim($inputs['title']),
                    'message' => 'A new announcement has been published to the notice board.',
                    'link' => url("shared/notices/{$noticeId}"),
                    'is_read' => 0,
                ]);
            }

            $db->commit();
            AuditService::log($userId, 'notice.created', 'notices', $noticeId);
            $this->withSuccess('Notice published successfully.');
            $this->redirect(url('shared/notices'));
        } catch (\Exception $e) {
            $db->rollBack();
            $this->withError('Failed to publish notice.');
            $this->redirect(url('shared/notices'));
        }
    }

    /**
     * Show notice details
     */
    public function show(int $id): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');

        $notice = $db->fetch(
            "SELECT n.*, u.name as author_name, g.name as group_name FROM notices n
             LEFT JOIN users u ON n.created_by = u.id
             LEFT JOIN `groups` g ON n.group_id = g.id
             WHERE n.id = ?",
            [$id]
        );

        if (!$notice) {
            $this->withError('Notice not found.');
            $this->redirect(url('shared/notices'));
            return;
        }

        // Mark read
        $this->logRead($id, $userId);

        $layout = 'app';
        $title = $notice['title'];
        $page = 'notices';

        $this->view('shared.notices.show', compact('layout', 'title', 'page', 'notice'));
    }

    /**
     * Mark notice as read via AJAX
     */
    public function markRead(int $id): void
    {
        $userId = Session::get('user_id');
        $this->logRead($id, $userId);
        $this->json(['status' => 'success']);
    }

    /**
     * Helper to write notice_reads
     */
    private function logRead(int $noticeId, int $userId): void
    {
        $db = Database::getInstance();
        $exists = $db->fetchColumn(
            "SELECT COUNT(*) FROM notice_reads WHERE notice_id = ? AND user_id = ?",
            [$noticeId, $userId]
        );

        if (!$exists) {
            $db->insert('notice_reads', [
                'notice_id' => $noticeId,
                'user_id' => $userId,
            ]);
        }
    }

    /**
     * Delete notice
     */
    public function delete(int $id): void
    {
        $userId = Session::get('user_id');
        $role = Session::get('user')['role'] ?? 'employee';

        if ($role === 'employee') {
            $this->withError('Unauthorized action.');
            $this->redirect(url('shared/notices'));
            return;
        }

        $db = Database::getInstance();
        $notice = $db->fetch("SELECT * FROM notices WHERE id = ?", [$id]);

        if (!$notice) {
            $this->withError('Notice not found.');
            $this->redirect(url('shared/notices'));
            return;
        }

        $db->delete('notice_reads', ['notice_id' => $id]);
        $db->delete('notices', ['id' => $id]);

        AuditService::log($userId, 'notice.deleted', 'notices', $id, ['title' => $notice['title']]);

        $this->withSuccess('Notice deleted successfully.');
        $this->redirect(url('shared/notices'));
    }
}
