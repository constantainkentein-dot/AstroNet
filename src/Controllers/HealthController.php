<?php

declare(strict_types=1);

namespace Astronet\Controllers;

use Astronet\Core\Database;
use Astronet\Core\Request;
use Astronet\Core\Response;
use Throwable;

final class HealthController
{
    public function check(Request $request, array $params = []): void
    {
        $dbConnected = false;
        try {
            $pdo = Database::getConnection();
            $pdo->query('SELECT 1');
            $dbConnected = true;
        } catch (Throwable) {
            $dbConnected = false;
        }

        $statusCode = $dbConnected ? 200 : 503;

        Response::json([
            'success' => $dbConnected,
            'message' => $dbConnected ? 'ASTRONET API is operational.' : 'Database connection unavailable.',
            'data' => [
                'service' => 'ASTRONET Backend API',
                'php_version' => PHP_VERSION,
                'database' => $dbConnected ? 'connected' : 'disconnected',
                'timestamp' => date('c'),
            ],
        ], $statusCode);
    }
}
