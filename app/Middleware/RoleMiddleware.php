<?php
/**
 * Role Middleware — restricts access to specific user roles.
 * Usage in routes: 'role:admin' or 'role:admin,hr'
 */

namespace App\Middleware;

use App\Core\Session;

class RoleMiddleware
{
    public function handle(array $params = []): void
    {
        $userRoles = Session::get('user')['roles'] ?? [Session::get('user')['role'] ?? 'employee'];

        // $params contains allowed roles, e.g. ['admin', 'hr']
        if (empty($params) || empty(array_intersect($userRoles, $params))) {
            http_response_code(403);
            $viewPath = dirname(__DIR__) . '/Views/errors/403.php';
            if (file_exists($viewPath)) {
                require $viewPath;
            } else {
                echo '<h1>403 — Forbidden</h1><p>You do not have permission to access this page.</p>';
            }
            exit;
        }
    }
}
