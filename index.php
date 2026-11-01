<?php
/**
 * Front Controller — all HTTP requests route through here.
 */

// Allow PHP's built-in web server to serve static assets directly
if (php_sapi_name() === 'cli-server') {
    $uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($uri !== '/' && file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
        return false;
    }
}

// Composer autoloader
require_once __DIR__ . '/vendor/autoload.php';

// Boot the application
$app = \App\Core\App::getInstance();
$app->run();
