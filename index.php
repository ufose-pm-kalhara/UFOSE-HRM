<?php
/**
 * Front Controller — all HTTP requests route through here.
 */

// Composer autoloader
require_once __DIR__ . '/vendor/autoload.php';

// Boot the application
$app = \App\Core\App::getInstance();
$app->run();
