<?php
/**
 * Session Manager — secure session handling with flash messages.
 */

namespace App\Core;

class Session
{
    private static bool $started = false;

    /**
     * Start the session with secure settings
     */
    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $lifetime = (int)($_ENV['SESSION_LIFETIME'] ?? 7200);
        $secure = ($_ENV['APP_ENV'] ?? 'development') === 'production';

        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_name('ufose_session');
        session_start();
        self::$started = true;

        // Expire flash messages from previous request
        self::expireFlash();
    }

    /**
     * Set a session value
     */
    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    /**
     * Get a session value
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * Check if a session key exists
     */
    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    /**
     * Remove a session key
     */
    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /**
     * Set a flash message (available only for the next request)
     */
    public static function flash(string $key, mixed $value): void
    {
        $_SESSION['_flash'][$key] = $value;
        $_SESSION['_flash_keys'][] = $key;
    }

    /**
     * Get a flash message
     */
    public static function getFlash(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash'][$key] ?? $default;
    }

    /**
     * Check if a flash key exists
     */
    public static function hasFlash(string $key): bool
    {
        return isset($_SESSION['_flash'][$key]);
    }

    /**
     * Expire flash data from the previous request
     */
    private static function expireFlash(): void
    {
        // Remove flash data marked for expiry
        if (isset($_SESSION['_flash_expire'])) {
            foreach ($_SESSION['_flash_expire'] as $key) {
                unset($_SESSION['_flash'][$key]);
            }
            unset($_SESSION['_flash_expire']);
        }

        // Mark current flash data for expiry on next request
        if (isset($_SESSION['_flash_keys'])) {
            $_SESSION['_flash_expire'] = $_SESSION['_flash_keys'];
            unset($_SESSION['_flash_keys']);
        }
    }

    /**
     * Regenerate session ID (call after login)
     */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /**
     * Destroy the session completely
     */
    public static function destroy(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();
        self::$started = false;
    }
}
