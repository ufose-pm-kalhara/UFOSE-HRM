<?php
/**
 * CSRF Middleware — validates CSRF token on state-changing requests.
 */

namespace App\Middleware;

use App\Core\Csrf;

class CsrfMiddleware
{
    public function handle(array $params = []): void
    {
        $method = $_SERVER['REQUEST_METHOD'];

        // Only validate on state-changing methods
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            return;
        }

        if (!Csrf::validate()) {
            http_response_code(419);
            $viewPath = dirname(__DIR__) . '/Views/errors/419.php';
            if (file_exists($viewPath)) {
                require $viewPath;
            } else {
                echo '<h1>419 — Page Expired</h1><p>Your session has expired. Please refresh and try again.</p>';
            }
            exit;
        }
    }
}
