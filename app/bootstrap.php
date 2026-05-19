<?php

declare(strict_types=1);

// Works on Windows (XAMPP) and Linux equally
define('BASE_PATH', realpath(__DIR__ . '/..') ?: dirname(__DIR__));
define('DS', DIRECTORY_SEPARATOR);

$config = require BASE_PATH . DS . 'app' . DS . 'Config' . DS . 'config.php';

date_default_timezone_set($config['timezone']);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require BASE_PATH . DS . 'app' . DS . 'helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
    $file = base_path('app/' . $relative . '.php');

    if (file_exists($file)) {
        require $file;
    }
});
