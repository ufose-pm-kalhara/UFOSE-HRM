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
function userRoles(bool $refresh = false): array
{
    static $cachedRoles = null;
    if ($cachedRoles !== null && !$refresh) {
        return $cachedRoles;
    }

    $userId = Session::get('user_id') ?? Session::get('user')['id'] ?? null;
    if (!$userId) {
        $cachedRoles = ['employee'];
        return $cachedRoles;
    }

    try {
        $db = \App\Core\Database::getInstance();
        $baseRole = $db->fetchColumn("SELECT role FROM users WHERE id = ?", [$userId]);

        if ($baseRole === 'admin') {
            $rolesList = ['admin'];
        } else {
            $assignedRoles = $db->fetchAll("SELECT role FROM user_roles WHERE user_id = ?", [$userId]);
            $rolesList = array_map(fn($r) => $r['role'], $assignedRoles);

            if ($baseRole && $baseRole !== 'employee' && !in_array($baseRole, $rolesList, true)) {
                $rolesList[] = $baseRole;
            }
            if (!in_array('employee', $rolesList, true)) {
                $rolesList[] = 'employee';
            }
        }
        $rolesList = array_values(array_unique($rolesList));

        // Sync session data only when actually changed to prevent redundant disk I/O
        if (Session::has('user')) {
            $sessionUser = Session::get('user');
            if (($sessionUser['roles'] ?? []) !== $rolesList || ($sessionUser['role'] ?? null) !== $baseRole) {
                $sessionUser['roles'] = $rolesList;
                if ($baseRole) {
                    $sessionUser['role'] = $baseRole;
                }
                Session::set('user', $sessionUser);
            }
        }

        $cachedRoles = $rolesList;
        return $cachedRoles;
    } catch (\Throwable $e) {
        $cachedRoles = Session::get('user')['roles'] ?? [Session::get('user')['role'] ?? 'employee'];
        return $cachedRoles;
    }
}

/**
 * Get current active role view
 */
function activeRole(): string
{
    $roles = userRoles();

    if (in_array('admin', $roles, true)) {
        return 'admin';
    }

    // Privileged roles (hr, accountant) take precedence over common employee role
    $privilegedRoles = array_values(array_filter($roles, fn($r) => $r !== 'employee'));

    if (!empty($privilegedRoles)) {
        $rawUri = $_SERVER['REQUEST_URI'] ?? '/';
        $uriPath = parse_url($rawUri, PHP_URL_PATH) ?: '/';
        $basePath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($basePath !== '/' && $basePath !== '.' && $basePath !== '' && stripos($uriPath, $basePath) === 0) {
            $uriPath = substr($uriPath, strlen($basePath));
        }
        $routePath = '/' . trim((string) $uriPath, '/');

        // Only auto-sync active_role when strictly visiting /hr* or /accountant* portal routes
        if (preg_match('#^/hr(?:/|$)#', $routePath) && in_array('hr', $privilegedRoles, true)) {
            Session::set('active_role', 'hr');
            return 'hr';
        }

        if (preg_match('#^/accountant(?:/|$)#', $routePath) && in_array('accountant', $privilegedRoles, true)) {
            Session::set('active_role', 'accountant');
            return 'accountant';
        }

        $sessionActive = Session::get('active_role');
        if ($sessionActive && in_array($sessionActive, $privilegedRoles, true)) {
            return $sessionActive;
        }

        // Default to the first privileged role (e.g. 'hr' or 'accountant')
        $defaultRole = $privilegedRoles[0];
        Session::set('active_role', $defaultRole);
        return $defaultRole;
    }

    Session::set('active_role', 'employee');
    return 'employee';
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
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        $publicFilePath = dirname(__DIR__, 2) . '/assets/uploads/' . $cleanPath;
        $storageFilePath = dirname(__DIR__, 2) . '/storage/uploads/' . $cleanPath;

        // If file exists in assets/uploads, ensure world-readable perms for Apache/Nginx and serve statically
        if (is_file($publicFilePath)) {
            if (PHP_OS_FAMILY === 'Windows') {
                return asset('uploads/' . $cleanPath);
            }
            $perms = @fileperms($publicFilePath);
            if ($perms !== false && ($perms & 0004) === 0) {
                @chmod($publicFilePath, 0644);
                $perms = @fileperms($publicFilePath);
            }
            if ($perms === false || ($perms & 0004) !== 0) {
                return asset('uploads/' . $cleanPath);
            }
            return url('media/avatar/' . rawurlencode(basename($cleanPath)));
        }

        // If file exists in storage/uploads, sync copy to assets/uploads with 0644 permissions
        if (is_file($storageFilePath)) {
            $publicDir = dirname($publicFilePath);
            if (!is_dir($publicDir)) {
                @mkdir($publicDir, 0755, true);
            }
            @chmod($publicDir, 0755);

            if (@copy($storageFilePath, $publicFilePath) && is_file($publicFilePath)) {
                @chmod($publicFilePath, 0644);
                if (PHP_OS_FAMILY === 'Windows') {
                    return asset('uploads/' . $cleanPath);
                }
                $perms = @fileperms($publicFilePath);
                if ($perms === false || ($perms & 0004) !== 0) {
                    return asset('uploads/' . $cleanPath);
                }
            }

            // Serve through PHP route that is never blocked by .htaccess ^storage/ rules
            return url('media/avatar/' . rawurlencode(basename($cleanPath)));
        }

        // Missing on disk — return default placeholder cleanly without triggering 404/403
        return asset('img/default-avatar.svg');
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
    $totalMinutes = (int) round(max(0, $hours) * 60);
    $h = intdiv($totalMinutes, 60);
    $m = $totalMinutes % 60;
    return "{$h}h {$m}m";
}

/**
 * Calculate exact net worked seconds from an attendance record.
 * Works accurately for active ('clocked_in', 'on_break') and completed shifts.
 */
function calculateWorkedSeconds(array $log, ?int $nowTs = null): int
{
    if (empty($log['clock_in_at'])) {
        return 0;
    }
    $now = $nowTs ?? time();
    $startTs = strtotime((string) $log['clock_in_at']);
    if (!$startTs) {
        return 0;
    }

    $status = (string) ($log['status'] ?? '');
    if ($status === 'clocked_out' && !empty($log['clock_out_at'])) {
        $endTs = strtotime((string) $log['clock_out_at']);
        $gross = max(0, ($endTs ?: $now) - $startTs);
        $breakSec = max(0, (int) ($log['break_minutes'] ?? 0) * 60);
        // Clamp break if brief test shift was rounded
        if ($breakSec > $gross && !empty($log['total_hours'])) {
            return (int) round((float) $log['total_hours'] * 3600);
        }
        return max(0, $gross - $breakSec);
    }

    if ($status === 'on_break' && !empty($log['break_start_at'])) {
        $breakStartTs = strtotime((string) $log['break_start_at']) ?: $now;
        $grossUntilBreak = max(0, $breakStartTs - $startTs);
        $prevBreakSec = max(0, (int) ($log['break_minutes'] ?? 0) * 60);
        return max(0, $grossUntilBreak - $prevBreakSec);
    }

    $gross = max(0, $now - $startTs);
    $breakSec = max(0, (int) ($log['break_minutes'] ?? 0) * 60);
    return max(0, $gross - $breakSec);
}

/**
 * Calculate current active break seconds if on_break, otherwise stored break seconds.
 */
function calculateBreakSeconds(array $log, ?int $nowTs = null): int
{
    $now = $nowTs ?? time();
    $baseSec = max(0, (int) ($log['break_minutes'] ?? 0) * 60);
    if (($log['status'] ?? '') === 'on_break' && !empty($log['break_start_at'])) {
        $bs = strtotime((string) $log['break_start_at']);
        if ($bs && $now > $bs) {
            $baseSec += ($now - $bs);
        }
    }
    return $baseSec;
}

/**
 * Format seconds as digital stopwatch "HH:MM:SS"
 */
function formatDurationClock(int $seconds): string
{
    $s = max(0, $seconds);
    $h = intdiv($s, 3600);
    $m = intdiv($s % 3600, 60);
    $sec = $s % 60;
    return sprintf('%02d:%02d:%02d', $h, $m, $sec);
}

/**
 * Format seconds as readable time e.g. "2h 15m 10s" or "15m 20s"
 */
function formatDurationHuman(int $seconds, bool $includeSeconds = false): string
{
    $s = max(0, $seconds);
    $h = intdiv($s, 3600);
    $m = intdiv($s % 3600, 60);
    $sec = $s % 60;

    if ($h > 0) {
        return $includeSeconds ? "{$h}h {$m}m {$sec}s" : "{$h}h {$m}m";
    }
    if ($m > 0) {
        return $includeSeconds ? "{$m}m {$sec}s" : ($sec > 0 ? "{$m}m {$sec}s" : "{$m}m");
    }
    return "{$sec}s";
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

/**
 * Display human-friendly leave type label ('sick' -> 'Medical')
 */
function leaveTypeLabel(?string $type): string
{
    $t = strtolower(trim((string) $type));
    if ($t === 'sick' || $t === 'medical') {
        return 'Medical';
    }
    if ($t === 'special') {
        return 'Special / Training';
    }
    return ucfirst($t ?: 'Leave');
}
