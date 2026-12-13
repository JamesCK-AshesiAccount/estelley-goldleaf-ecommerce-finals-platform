<?php
declare(strict_types=1);
/** I used AI explanations and suggestions to help with this part: local development server router; expose only public assets. */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$root = realpath(__DIR__ . '/assets');
$file = realpath(__DIR__ . $path);
if ($_SERVER['REQUEST_METHOD'] === 'GET' && str_starts_with($path, '/assets/')
    && $file !== false && $root !== false && str_starts_with($file, $root . DIRECTORY_SEPARATOR)
    && is_file($file) && in_array(pathinfo($file, PATHINFO_EXTENSION), ['css', 'js', 'svg', 'png', 'jpg', 'webp', 'woff2', 'ttf'], true)) return false;
require __DIR__ . '/index.php';
