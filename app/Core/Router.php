<?php
/**
 * Router — maps URI patterns to controller actions with middleware support.
 */

namespace App\Core;

class Router
{
    private array $routes = [];
    private array $groupMiddleware = [];
    private string $groupPrefix = '';

    /**
     * Register a GET route
     */
    public function get(string $uri, string $action, array $middleware = []): self
    {
        return $this->addRoute('GET', $uri, $action, $middleware);
    }

    /**
     * Register a POST route
     */
    public function post(string $uri, string $action, array $middleware = []): self
    {
        return $this->addRoute('POST', $uri, $action, $middleware);
    }

    /**
     * Group routes with shared prefix and middleware
     */
    public function group(array $options, callable $callback): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->groupPrefix .= ($options['prefix'] ?? '');
        $this->groupMiddleware = array_merge(
            $this->groupMiddleware,
            ($options['middleware'] ?? [])
        );

        $callback($this);

        $this->groupPrefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    /**
     * Add a route to the routing table
     */
    private function addRoute(string $method, string $uri, string $action, array $middleware = []): self
    {
        $uri = $this->groupPrefix . '/' . trim($uri, '/');
        $uri = '/' . trim($uri, '/');

        $this->routes[] = [
            'method' => $method,
            'uri' => $uri,
            'action' => $action,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];

        return $this;
    }

    /**
     * Dispatch the request to the matching route
     */
    public function dispatch(string $method, string $uri): void
    {
        $uri = '/' . trim($uri, '/');

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->matchRoute($route['uri'], $uri);

            if ($params !== false) {
                // Run middleware chain
                foreach ($route['middleware'] as $mw) {
                    $this->runMiddleware($mw);
                }

                // Parse controller@method
                [$controllerClass, $methodName] = explode('@', $route['action']);
                $controllerClass = "App\\Controllers\\{$controllerClass}";

                if (!class_exists($controllerClass)) {
                    $this->abort(500, "Controller {$controllerClass} not found.");
                    return;
                }

                $controller = new $controllerClass();

                if (!method_exists($controller, $methodName)) {
                    $this->abort(500, "Method {$methodName} not found in {$controllerClass}.");
                    return;
                }

                // Call controller method with route params
                call_user_func_array([$controller, $methodName], $params);
                return;
            }
        }

        // No route matched
        $this->abort(404, 'Page not found.');
    }

    /**
     * Match a route pattern against a URI, extracting parameters
     * Returns array of params on match, false on no match
     */
    private function matchRoute(string $pattern, string $uri): array|false
    {
        // Convert route pattern like /users/{id} to regex
        $regex = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        if (preg_match($regex, $uri, $matches)) {
            // Extract only named params
            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }
            return $params;
        }

        return false;
    }

    /**
     * Run a middleware by name
     */
    private function runMiddleware(string $middleware): void
    {
        // Handle parameterized middleware like "role:admin,hr"
        $parts = explode(':', $middleware, 2);
        $name = $parts[0];
        $params = isset($parts[1]) ? explode(',', $parts[1]) : [];

        $middlewareMap = [
            'auth' => \App\Middleware\AuthMiddleware::class,
            'role' => \App\Middleware\RoleMiddleware::class,
            'csrf' => \App\Middleware\CsrfMiddleware::class,
            'rate_limit' => \App\Middleware\RateLimitMiddleware::class,
        ];

        if (!isset($middlewareMap[$name])) {
            return;
        }

        $instance = new $middlewareMap[$name]();
        $instance->handle($params);
    }

    /**
     * Show an error page
     */
    public function abort(int $code, string $message = ''): void
    {
        http_response_code($code);
        $viewPath = dirname(__DIR__) . "/Views/errors/{$code}.php";
        if (file_exists($viewPath)) {
            extract(['message' => $message]);
            require $viewPath;
        } else {
            echo "<h1>{$code}</h1><p>{$message}</p>";
        }
        exit;
    }
}
