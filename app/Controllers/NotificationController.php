<?php
/**
 * NotificationController — Handles user notifications dashboard and AJAX polling.
 */

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Session;

class NotificationController extends Controller
{
    /**
     * View notifications inbox
     */
    public function index(): void
    {
        $db = Database::getInstance();
        $userId = Session::get('user_id');

        $notifications = $db->fetchAll(
            "SELECT * FROM notifications 
             WHERE user_id = ? 
             ORDER BY created_at DESC LIMIT 100",
            [$userId]
        );

        $layout = 'app';
        $title = 'Notifications';
        $page = 'notifications';

        $this->view('shared.notifications', compact('layout', 'title', 'page', 'notifications'));
    }

    /**
     * Mark notification as read via POST
     */
    public function markRead(int $id): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();

        $db->update('notifications', [
            'is_read' => 1,
            'read_at' => date('Y-m-d H:i:s')
        ], ['id' => $id, 'user_id' => $userId]);

        $this->json(['status' => 'success']);
    }

    /**
     * Mark all as read
     */
    public function markAllRead(): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();

        $db->exec(
            "UPDATE notifications 
             SET is_read = 1, read_at = NOW() 
             WHERE user_id = ? AND is_read = 0",
            [$userId]
        );

        $this->withSuccess('All notifications marked as read.');
        $this->redirect(url('shared/notifications'));
    }

    /**
     * API: Unread notification count
     */
    public function unreadCount(): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();

        $count = (int)$db->fetchColumn(
            "SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0",
            [$userId]
        );

        $this->json(['count' => $count]);
    }

    /**
     * API: Get recent notifications for the header dropdown
     */
    public function recent(): void
    {
        $userId = Session::get('user_id');
        $db = Database::getInstance();

        $recent = $db->fetchAll(
            "SELECT * FROM notifications 
             WHERE user_id = ? 
             ORDER BY created_at DESC LIMIT 5",
            [$userId]
        );

        $this->json(['notifications' => $recent]);
    }
}
