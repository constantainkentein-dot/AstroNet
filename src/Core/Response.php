<?php

declare(strict_types=1);

namespace Astronet\Core;

final class Response
{
    public static function json(array $payload, int $statusCode = 200, array $headers = []): never
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: DENY');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

            foreach ($headers as $key => $value) {
                header("{$key}: {$value}");
            }
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(
        mixed $data = null,
        string $message = 'Request successful.',
        int $statusCode = 200,
        array $meta = []
    ): never {
        $payload = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if (!empty($meta)) {
            $payload['meta'] = $meta;
        }

        self::json($payload, $statusCode);
    }

    public static function error(
        string $message,
        int $statusCode = 400,
        string $errorCode = 'BAD_REQUEST',
        array $errors = []
    ): never {
        $payload = [
            'success' => false,
            'message' => $message,
            'error_code' => $errorCode,
        ];

        if (!empty($errors)) {
            $payload['errors'] = $errors;
        }

        self::json($payload, $statusCode);
    }

    public static function validationError(array $errors, string $message = 'Validasi input gagal.'): never
    {
        self::error($message, 422, 'VALIDATION_ERROR', $errors);
    }
}
