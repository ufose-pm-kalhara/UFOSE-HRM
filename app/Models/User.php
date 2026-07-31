<?php
/**
 * User Model
 */

namespace App\Models;

use App\Core\Model;
use App\Core\Database;

class User extends Model
{
    protected string $table = 'users';

    /**
     * Authenticate user by email and password
     */
    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);

        if (!$user) {
            return null;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }

        return $user;
    }

    /**
     * Find user by email
     */
    public function findByEmail(string $email): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM `users` WHERE `email` = ?",
            [$email]
        );
    }

    /**
     * Find user by invite token
     */
    public function findByInviteToken(string $token): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM `users` WHERE `invite_token` = ? AND `invite_token_expires` > NOW()",
            [$token]
        );
    }

    /**
     * Find user by reset token
     */
    public function findByResetToken(string $token): ?array
    {
        return $this->db->fetch(
            "SELECT * FROM `users` WHERE `reset_token` = ? AND `reset_token_expires` > NOW()",
            [$token]
        );
    }

    /**
     * Get groups for this user
     */
    public function getGroups(int $userId): array
    {
        return $this->db->fetchAll(
            "SELECT g.* FROM `groups` g 
             INNER JOIN `group_members` gm ON g.id = gm.group_id 
             WHERE gm.user_id = ?
             ORDER BY g.name ASC",
            [$userId]
        );
    }

    /**
     * Get users by role
     */
    public function getByRole(string $role): array
    {
        return $this->where(['role' => $role], 'name', 'ASC');
    }

    /**
     * Get users in a specific group
     */
    public function getByGroup(int $groupId): array
    {
        return $this->db->fetchAll(
            "SELECT u.* FROM `users` u
             INNER JOIN `group_members` gm ON u.id = gm.user_id
             WHERE gm.group_id = ?
             ORDER BY u.name ASC",
            [$groupId]
        );
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(array $user): bool
    {
        return ($user['role'] ?? '') === 'admin';
    }

    /**
     * Check if user is HR
     */
    public function isHR(array $user): bool
    {
        return ($user['role'] ?? '') === 'hr';
    }

    /**
     * Check if user is suspended
     */
    public function isSuspended(array $user): bool
    {
        return ($user['status'] ?? '') === 'suspended';
    }

    /**
     * Update last login timestamp
     */
    public function updateLastLogin(int $userId): void
    {
        $this->update($userId, ['last_login_at' => date('Y-m-d H:i:s')]);
    }

    /**
     * Search users by name or email
     */
    public function search(string $query, ?string $role = null): array
    {
        $sql = "SELECT * FROM `users` WHERE (name LIKE ? OR email LIKE ?)";
        $params = ["%{$query}%", "%{$query}%"];

        if ($role) {
            $sql .= " AND role = ?";
            $params[] = $role;
        }

        $sql .= " ORDER BY name ASC LIMIT 50";
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get dashboard stats
     */
    public function getStats(): array
    {
        return [
            'total' => $this->count(),
            'active' => $this->count(['status' => 'active']),
            'suspended' => $this->count(['status' => 'suspended']),
            'pending' => $this->count(['status' => 'pending_invite']),
            'admins' => $this->count(['role' => 'admin']),
            'hr_count' => $this->count(['role' => 'hr']),
            'employees' => $this->count(['role' => 'employee']),
        ];
    }

    /**
     * Get all users with their group names (for admin listing)
     */
    public function allWithGroups(int $page = 1, int $perPage = 15, ?string $role = null, ?string $status = null): array
    {
        $conditions = [];
        $params = [];

        if ($role) {
            $conditions[] = "u.role = ?";
            $params[] = $role;
        }
        if ($status) {
            $conditions[] = "u.status = ?";
            $params[] = $status;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countSql = "SELECT COUNT(*) FROM `users` u {$whereClause}";
        $total = (int) $this->db->fetchColumn($countSql, $params);

        $offset = ($page - 1) * $perPage;
        $totalPages = (int) ceil($total / $perPage);

        $sql = "SELECT u.*, 
                GROUP_CONCAT(g.name SEPARATOR ', ') as group_names
                FROM `users` u
                LEFT JOIN `group_members` gm ON u.id = gm.user_id
                LEFT JOIN `groups` g ON gm.group_id = g.id
                {$whereClause}
                GROUP BY u.id
                ORDER BY u.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $data = $this->db->fetchAll($sql, $params);

        return [
            'data' => $data,
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
            'has_prev' => $page > 1,
            'has_next' => $page < $totalPages,
        ];
    }
}
