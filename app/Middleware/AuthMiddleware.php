<?php
/**
 * Auth Middleware — blocks unauthenticated or suspended users.
 */

namespace App\Middleware;

use App\Core\Session;

class AuthMiddleware
{
    public function handle(array $params = []): void
    {
        // Check if user is logged in
        if (!Session::get('user_id')) {
            Session::flash('error', 'Please log in to continue.');
            header('Location: ' . url('auth/login'));
            exit;
        }

        // Check if user is suspended
        $user = Session::get('user');
        if ($user && ($user['status'] ?? '') === 'suspended') {
            Session::destroy();
            Session::start();
            Session::flash('error', 'Your account has been suspended. Please contact HR.');
            header('Location: ' . url('auth/login'));
            exit;
        }
    }
}
