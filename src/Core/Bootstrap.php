<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__, 2));

$vendorAutoload = BASE_PATH . '/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require_once $vendorAutoload;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = BASE_PATH . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

require_once BASE_PATH . '/src/Core/Helpers.php';
App\Core\Env::load(BASE_PATH);

$timezone = App\Core\Env::get('APP_TIMEZONE', 'Asia/Jakarta');
date_default_timezone_set($timezone !== '' ? $timezone : 'Asia/Jakarta');
