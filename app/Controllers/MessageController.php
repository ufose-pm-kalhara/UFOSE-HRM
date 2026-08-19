<?php
/**
 * MessageController — Handles two-way conversational messages in groups.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;
use App\Services\NotificationService;

class MessageController extends Controller
{
    /**
     * View messages inside a specific group
     */
    public function groupMessages(int $groupId): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();
        
        // Verify access to the group
        $isManager = (int)$db->fetchColumn("SELECT COUNT(*) FROM `groups` WHERE id = ? AND manager_id = ?", [$groupId, $userId]) > 0;
        $isMember = (int)$db->fetchColumn("SELECT COUNT(*) FROM group_members WHERE group_id = ? AND user_id = ?", [$groupId, $userId]) > 0;
        
        if (!$isManager && !$isMember && !hasRole('admin') && !hasRole('hr')) {
            $this->withError('Unauthorized access to group messages.');
            $this->redirect(url('shared/profile'));
            return;
        }

        $group = $db->fetch("SELECT * FROM `groups` WHERE id = ?", [$groupId]);

        // Fetch all parent messages for this group (threads)
        if ($isManager) {
            // Manager sees all threads they started or public rooms
            $threads = $db->fetchAll("
                SELECT m.*, u.name as sender_name, u.avatar_path, r.name as receiver_name 
                FROM group_messages m
                LEFT JOIN users u ON m.sender_id = u.id
                LEFT JOIN users r ON m.receiver_id = r.id
                WHERE m.group_id = ? AND m.parent_id IS NULL
                ORDER BY m.created_at DESC
            ", [$groupId]);
        } else {
            // Member sees threads they are explicitly part of, or public rooms, or broadcasts they received
            $threads = $db->fetchAll("
                SELECT m.*, u.name as sender_name, u.avatar_path, r.name as receiver_name 
                FROM group_messages m
                LEFT JOIN users u ON m.sender_id = u.id
                LEFT JOIN users r ON m.receiver_id = r.id
                WHERE m.group_id = ? AND m.parent_id IS NULL
                AND (m.is_public_room = 1 OR m.receiver_id = ? OR m.receiver_id IS NULL OR m.sender_id = ?)
                ORDER BY m.created_at DESC
            ", [$groupId, $userId, $userId]);
        }

        // Fetch replies for these threads that the user is allowed to see
        $threadIds = array_column($threads, 'id');
        $repliesByThread = [];
        if (!empty($threadIds)) {
            $inClause = implode(',', array_map('intval', $threadIds));
            
            if ($isManager) {
                $replies = $db->fetchAll("
                    SELECT m.*, u.name as sender_name, u.avatar_path 
                    FROM group_messages m
                    LEFT JOIN users u ON m.sender_id = u.id
                    WHERE m.parent_id IN ({$inClause})
                    ORDER BY m.created_at ASC
                ");
            } else {
                // Employees only see replies if they are the sender, receiver, or it's a public room
                $replies = $db->fetchAll("
                    SELECT m.*, u.name as sender_name, u.avatar_path 
                    FROM group_messages m
                    LEFT JOIN users u ON m.sender_id = u.id
                    JOIN group_messages p ON m.parent_id = p.id
                    WHERE m.parent_id IN ({$inClause})
                    AND (
                        p.is_public_room = 1 
                        OR m.sender_id = ? 
                        OR m.receiver_id = ? 
                        OR p.receiver_id = ?
                    )
                    ORDER BY m.created_at ASC
                ", [$userId, $userId, $userId]);
            }
            
            foreach ($replies as $reply) {
                $repliesByThread[$reply['parent_id']][] = $reply;
            }
        }

        $layout = 'app';
        $title = 'Group Discussions';
        $page = 'group_messages';

        $this->view('shared.group_messages', compact('layout', 'title', 'page', 'group', 'threads', 'repliesByThread', 'isManager', 'userId'));
    }

    /**
     * Send a new message or reply
     */
    public function sendMessage(): void
    {
        $userId = Session::get('user_id');
        $inputs = $this->allInput();
        $db = Database::getInstance();

        $errors = $this->validate($inputs, [
            'group_id' => 'required|numeric',
            'message' => 'required|max:2000'
        ]);

        if (!empty($errors)) {
            $this->backWithErrors($errors);
            return;
        }

        $groupId = (int)$inputs['group_id'];
        $body = trim($inputs['message']);
        $parentId = !empty($inputs['parent_id']) ? (int)$inputs['parent_id'] : null;
        
        $isManager = (int)$db->fetchColumn("SELECT COUNT(*) FROM `groups` WHERE id = ? AND manager_id = ?", [$groupId, $userId]) > 0;
        
        if ($parentId) {
            // It's a reply
            $parent = $db->fetch("SELECT * FROM group_messages WHERE id = ?", [$parentId]);
            if (!$parent) {
                $this->withError('Thread not found.');
                $this->redirect($_SERVER['HTTP_REFERER']);
                return;
            }
            
            // Determine receiver of the reply
            $receiverId = null;
            if ($isManager) {
                // If PM replies, and it was a direct message from someone, send back to them.
                if ($parent['sender_id'] !== $userId) {
                    $receiverId = $parent['sender_id'];
                } elseif ($parent['receiver_id']) {
                    $receiverId = $parent['receiver_id'];
                }
            } else {
                // If employee replies, it goes to the PM (manager_id of the group)
                $receiverId = $db->fetchColumn("SELECT manager_id FROM `groups` WHERE id = ?", [$groupId]);
            }

            $msgId = $db->insert('group_messages', [
                'group_id' => $groupId,
                'sender_id' => $userId,
                'receiver_id' => $receiverId,
                'parent_id' => $parentId,
                'body' => $body,
                'is_public_room' => $parent['is_public_room'] // Inherit public status
            ]);
            
            // Notify the receiver if it's a private reply
            if ($receiverId && !$parent['is_public_room']) {
                $senderName = Session::get('user')['name'];
                NotificationService::notify($receiverId, 'new_message', "New Reply from {$senderName}", "You have a new reply in your group discussion.", url("groups/{$groupId}/messages"));
            }

            $this->withSuccess('Reply sent.');
        } else {
            // It's a new thread (only PMs start threads per requirement)
            if (!$isManager) {
                $this->withError('Only the Project Manager can start a new discussion.');
                $this->redirect($_SERVER['HTTP_REFERER']);
                return;
            }

            $receiverId = !empty($inputs['user_id']) ? (int)$inputs['user_id'] : null;
            $isPublic = !empty($inputs['is_public']) ? 1 : 0;

            $msgId = $db->insert('group_messages', [
                'group_id' => $groupId,
                'sender_id' => $userId,
                'receiver_id' => $receiverId,
                'parent_id' => null,
                'body' => $body,
                'is_public_room' => $isPublic
            ]);

            // Notifications
            $pmName = Session::get('user')['name'];
            if ($receiverId) {
                NotificationService::notify($receiverId, 'new_message', "New Direct Message from PM", "Your Project Manager has sent you a direct message.", url("groups/{$groupId}/messages"));
            } else {
                // Notify whole group
                $members = $db->fetchAll("SELECT user_id FROM group_members WHERE group_id = ?", [$groupId]);
                foreach ($members as $mem) {
                    NotificationService::notify($mem['user_id'], 'new_message', "New Announcement from PM", "Your Project Manager posted a new message in the group.", url("groups/{$groupId}/messages"));
                }
            }

            $this->withSuccess('Message sent.');
        }

        $this->redirect(url("groups/{$groupId}/messages"));
    }
}
