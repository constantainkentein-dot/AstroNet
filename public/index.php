<?php

declare(strict_types=1);

use Astronet\Core\Env;
use Astronet\Core\Request;
use Astronet\Core\Response;
use Astronet\Core\Router;

$rootDir = dirname(__DIR__);

require $rootDir . '/vendor/autoload.php';

Env::load($rootDir . '/.env');

$appConfig = require $rootDir . '/config/app.php';
date_default_timezone_set((string) ($appConfig['timezone'] ?? 'Asia/Jakarta'));

// Error & exception handling (never leak sensitive stack traces unless debug=true)
set_exception_handler(static function (Throwable $e) use ($appConfig, $rootDir): void {
    $logLine = sprintf(
        "[%s] %s: %s in %s:%d\n",
        date('Y-m-d H:i:s'),
        $e::class,
        $e->getMessage(),
        $e->getFile(),
        $e->getLine()
    );
    @file_put_contents($rootDir . '/storage/logs/app.log', $logLine, FILE_APPEND | LOCK_EX);

    $details = !empty($appConfig['debug']) ? ['exception' => $e->getMessage()] : [];
    Response::error('Terjadi kesalahan internal pada server.', 500, 'INTERNAL_SERVER_ERROR', $details);
});

// Strict CORS handling based on allowlisted origins
$origin = $_SERVER['HTTP_ORIGIN'] ?? null;
$allowedOrigins = $appConfig['cors']['allowed_origins'] ?? [];

if ($origin !== null && in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
}

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$request = Request::capture();
$router = new Router();

$registerRoutes = require $rootDir . '/routes/api.php';
$registerRoutes($router);

$router->dispatch($request);
