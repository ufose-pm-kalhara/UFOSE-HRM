<?php
/**
 * Global Helper Functions
 * Auto-loaded via Composer's "files" autoload.
 */

use App\Core\Session;
use App\Core\Csrf;

/**
 * Escape HTML output to prevent XSS
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate an asset URL
 */
function asset(string $path): string
{
    $base = rtrim($_ENV['APP_URL'] ?? '', '/');
    return $base . '/assets/' . ltrim($path, '/');
}

/**
 * Generate a URL relative to the app root
 */
function url(string $path = ''): string
{
    $base = rtrim($_ENV['APP_URL'] ?? '', '/');
    return $base . '/' . ltrim($path, '/');
}

/**
 * Get old form input value (after validation failure)
 */
function old(string $key, string $default = ''): string
{
    $old = Session::getFlash('old', []);
    return e($old[$key] ?? $default);
}

/**
 * Generate CSRF hidden input field
 */
function csrf_field(): string
{
    return Csrf::field();
}

/**
 * Get current CSRF token value
 */
function csrf_token(): string
{
    return Csrf::token();
}

/**
 * Get the currently authenticated user data
 */
function auth(): ?array
{
    return Session::get('user');
}

/**
 * Get all assigned roles for the current user
 */
function userRoles(): array
{
    return Session::get('user')['roles'] ?? [Session::get('user')['role'] ?? 'employee'];
}

/**
 * Get current active role view
 */
function activeRole(): string
{
    return Session::get('active_role') ?? Session::get('user')['role'] ?? 'employee';
}

/**
 * Check if user has a specific role assigned
 */
function hasRole(string $role): bool
{
    return in_array($role, userRoles(), true);
}

/**
 * Check if user is admin
 */
function isAdmin(): bool
{
    return hasRole('admin');
}

/**
 * Check if user is HR
 */
function isHR(): bool
{
    return hasRole('hr');
}

/**
 * Check if user is accountant
 */
function isAccountant(): bool
{
    return hasRole('accountant');
}

/**
 * Check if user is employee
 */
function isEmployee(): bool
{
    return hasRole('employee');
}

/**
 * Get a flash message
 */
function flash(string $key, mixed $default = null): mixed
{
    return Session::getFlash($key, $default);
}

/**
 * Check if a flash key exists
 */
function hasFlash(string $key): bool
{
    return Session::hasFlash($key);
}

/**
 * Get the user's avatar URL or a default placeholder
 */
function avatar(?string $path): string
{
    if (!empty($path)) {
        // Strip any duplicated leading slashes
        $cleanPath = ltrim($path, '/');

        $publicFilePath = dirname(__DIR__, 2) . '/public/assets/uploads/' . $cleanPath;
        $storageFilePath = dirname(__DIR__, 2) . '/storage/uploads/' . $cleanPath;

        // If file exists in public/assets/uploads, serve directly as static asset
        if (file_exists($publicFilePath)) {
            return asset('uploads/' . $cleanPath);
        }

        // If file exists in storage/uploads, sync copy to public/assets/uploads and serve
        if (file_exists($storageFilePath)) {
            $publicDir = dirname($publicFilePath);
            if (!is_dir($publicDir)) {
                @mkdir($publicDir, 0755, true);
            }
            @copy($storageFilePath, $publicFilePath);
            return asset('uploads/' . $cleanPath);
        }

        return url('storage/uploads/' . $cleanPath);
    }
    return asset('img/default-avatar.svg');
}

/**
 * Format a datetime string
 */
function formatDate(?string $date, string $format = 'M d, Y'): string
{
    if (!$date) return '—';
    return date($format, strtotime($date));
}

/**
 * Format a datetime string with time
 */
function formatDateTime(?string $date, string $format = 'M d, Y h:i A'): string
{
    if (!$date) return '—';
    return date($format, strtotime($date));
}

/**
 * Format hours as "Xh Ym"
 */
function formatHours(?float $hours): string
{
    if ($hours === null) return '—';
    $h = floor($hours);
    $m = round(($hours - $h) * 60);
    return "{$h}h {$m}m";
}

/**
 * Get a time-ago string
 */
function timeAgo(string $datetime): string
{
    $diff = time() - strtotime($datetime);

    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    if ($diff < 604800) return floor($diff / 86400) . 'd ago';

    return formatDate($datetime);
}

/**
 * Generate a random token
 */
function generateToken(int $length = 32): string
{
    return bin2hex(random_bytes($length));
}

/**
 * Get client IP address
 */
function getClientIp(): string
{
    $keys = ['HTTP_X_FORWARDED_FOR', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];
    foreach ($keys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = explode(',', $_SERVER[$key])[0];
            return trim($ip);
        }
    }
    return '0.0.0.0';
}

/**
 * Badge HTML for status values
 */
function statusBadge(string $status): string
{
    $map = [
        'active' => 'success',
        'suspended' => 'danger',
        'pending_invite' => 'warning',
        'pending' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
        'cancelled' => 'secondary',
        'on_time' => 'success',
        'late' => 'warning',
        'absent' => 'danger',
        'early_leave' => 'info',
        'half_day' => 'info',
        'clocked_in' => 'success',
        'on_break' => 'info',
        'clocked_out' => 'secondary',
        'scheduled' => 'primary',
        'live' => 'success',
        'ended' => 'secondary',
        'todo' => 'secondary',
        'in_progress' => 'primary',
        'done' => 'success',
        'overdue' => 'danger',
    ];

    $color = $map[$status] ?? 'secondary';
    $label = ucwords(str_replace('_', ' ', $status));

    return "<span class=\"badge bg-{$color}\">{$label}</span>";
}
