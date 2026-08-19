<?php
/**
 * NotificationService — Centralized notification dispatch system.
 */

namespace App\Services;

use App\Core\Database;

class NotificationService
{
    /**
     * Send a notification to a specific user
     */
    public static function notify(
        int $userId,
        string $type,
        string $title,
        string $message,
        ?string $link = null
    ): int {
        try {
            $db = Database::getInstance();
            return $db->insert('notifications', [
                'user_id' => $userId,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'link' => $link,
                'is_read' => 0,
            ]);
        } catch (\Throwable $e) {
            error_log("Notification failed to send: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Send notification to all users with a specific role (e.g. 'hr', 'admin', 'accountant')
     */
    public static function notifyRole(
        string $role,
        string $type,
        string $title,
        string $message,
        ?string $link = null
    ): void {
        try {
            $db = Database::getInstance();
            $users = $db->fetchAll("SELECT id FROM users WHERE role = ? AND status = 'active'", [$role]);

            foreach ($users as $user) {
                self::notify($user['id'], $type, $title, $message, $link);
            }
        } catch (\Throwable $e) {
            error_log("Notify role failed: " . $e->getMessage());
        }
    }

    /**
     * Send notification to all active users
     */
    public static function notifyAll(
        string $type,
        string $title,
        string $message,
        ?string $link = null
    ): void {
        try {
            $db = Database::getInstance();
            $users = $db->fetchAll("SELECT id FROM users WHERE status = 'active'");

            foreach ($users as $user) {
                self::notify($user['id'], $type, $title, $message, $link);
            }
        } catch (\Throwable $e) {
            error_log("Notify all failed: " . $e->getMessage());
        }
    }
}
