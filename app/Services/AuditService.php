<?php
/**
 * AuditService — logs every sensitive action for the audit trail.
 */

namespace App\Services;

use App\Core\Database;

class AuditService
{
    /**
     * Log an audit event
     */
    public static function log(
        ?int $actorId,
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?array $meta = null,
        ?array $before = null,
        ?array $after = null
    ): void {
        try {
            $db = Database::getInstance();
            $db->insert('audit_logs', [
                'actor_id' => $actorId,
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'before_value' => $before ? json_encode($before) : ($meta ? json_encode($meta) : null),
                'after_value' => $after ? json_encode($after) : null,
                'ip_address' => getClientIp(),
                'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
            ]);
        } catch (\Exception $e) {
            // Audit logging should never crash the app
            error_log("Audit log failed: " . $e->getMessage());
        }
    }
}
