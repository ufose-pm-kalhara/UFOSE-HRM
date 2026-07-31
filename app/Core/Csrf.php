<?php
/**
 * CSRF Protection — token generation and validation.
 */

namespace App\Core;

class Csrf
{
    /**
     * Generate or retrieve the current CSRF token
     */
    public static function token(): string
    {
        if (!Session::has('_csrf_token')) {
            Session::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('_csrf_token');
    }

    /**
     * Generate an HTML hidden input field with the CSRF token
     */
    public static function field(): string
    {
        $token = self::token();
        return '<input type="hidden" name="_csrf_token" value="' . $token . '">';
    }

    /**
     * Validate the submitted CSRF token
     */
    public static function validate(?string $submittedToken = null): bool
    {
        $submittedToken = $submittedToken ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $sessionToken = Session::get('_csrf_token', '');

        if (empty($sessionToken) || empty($submittedToken)) {
            return false;
        }

        return hash_equals($sessionToken, $submittedToken);
    }

    /**
     * Regenerate the CSRF token
     */
    public static function regenerate(): string
    {
        $token = bin2hex(random_bytes(32));
        Session::set('_csrf_token', $token);
        return $token;
    }
}
