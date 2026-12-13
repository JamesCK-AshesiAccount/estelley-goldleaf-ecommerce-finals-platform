<?php
declare(strict_types=1);
/** I used AI explanations and suggestions to help with this part: bootstrap. Shared by web requests and CLI checks. */
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) return;
    $file = __DIR__ . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) require $file;
});
App\Core\Config::load(__DIR__ . '/.env');
date_default_timezone_set('Africa/Accra');
