<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if (str_starts_with($path, '/api/')) {
    require __DIR__ . '/index.php';
    return true;
}

if ($path === '/' || $path === '') {
    header('Location: /frontend/index.html', true, 302);
    return true;
}

$publicDir = realpath(__DIR__);
$target = realpath(__DIR__ . $path);
if ($target !== false && $publicDir !== false && str_starts_with($target, $publicDir)) {
    if (is_dir($target) && is_file($target . '/index.html')) {
        header('Location: ' . rtrim($path, '/') . '/index.html', true, 302);
        return true;
    }
    if (is_file($target)) {
        return false;
    }
}

require __DIR__ . '/index.php';
return true;
