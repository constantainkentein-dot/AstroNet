<?php

declare(strict_types=1);

namespace Astronet\Core;

final class Request
{
    private ?array $authenticatedUser = null;
    private ?string $authToken = null;

    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query,
        private readonly array $body,
        private readonly array $headers,
        private readonly array $cookies,
        private readonly string $ipAddress,
        private readonly string $userAgent
    ) {
    }

    public static function capture(): self
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawUri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($rawUri, PHP_URL_PATH) ?: '/';

        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $publicDir = str_replace('\\', '/', dirname($scriptName));
        $projectBase = str_replace('\\', '/', dirname($publicDir));

        if ($publicDir !== '/' && $publicDir !== '.' && str_starts_with($path, $publicDir)) {
            $path = substr($path, strlen($publicDir));
        } elseif ($projectBase !== '/' && $projectBase !== '.' && str_starts_with($path, $projectBase)) {
            $path = substr($path, strlen($projectBase));
        }

        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = str_replace('_', '-', strtolower(substr($key, 5)));
                $headers[$headerName] = (string) $value;
            }
        }
        if (isset($_SERVER['CONTENT_TYPE'])) {
            $headers['content-type'] = (string) $_SERVER['CONTENT_TYPE'];
        }
        if (isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) && !isset($headers['authorization'])) {
            $headers['authorization'] = (string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
        }
        if (!isset($headers['authorization']) && function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                $headers[strtolower((string) $k)] = (string) $v;
            }
        }

        $body = $_POST;
        $contentType = strtolower($headers['content-type'] ?? '');
        $rawBody = file_get_contents('php://input');

        if ($rawBody !== false && trim($rawBody) !== '' && (str_contains($contentType, 'application/json') || empty($body))) {
            $decoded = json_decode($rawBody, true);
            if (is_array($decoded)) {
                $body = $decoded;
            }
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 255);

        return new self(
            $method,
            $path,
            $_GET,
            is_array($body) ? $body : [],
            $headers,
            $_COOKIE,
            $ip,
            $ua
        );
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }
        return $this->query[$key] ?? $default;
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->body;
        }
        return $this->body[$key] ?? $default;
    }

    public function all(): array
    {
        return $this->body;
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $normalized = strtolower($name);
        return $this->headers[$normalized] ?? $default;
    }

    public function cookie(string $name, ?string $default = null): ?string
    {
        return $this->cookies[$name] ?? $default;
    }

    public function getBearerToken(): ?string
    {
        $auth = $this->header('authorization');
        if ($auth !== null && preg_match('/^Bearer\s+(.+)$/i', trim($auth), $matches)) {
            return trim($matches[1]);
        }
        return null;
    }

    public function getIpAddress(): string
    {
        return $this->ipAddress;
    }

    public function getUserAgent(): string
    {
        return $this->userAgent;
    }

    public function setAuthenticatedUser(?array $user, ?string $token = null): void
    {
        $this->authenticatedUser = $user;
        $this->authToken = $token;
    }

    public function user(): ?array
    {
        return $this->authenticatedUser;
    }

    public function userId(): ?int
    {
        return $this->authenticatedUser !== null ? (int) $this->authenticatedUser['id'] : null;
    }

    public function getAuthToken(): ?string
    {
        return $this->authToken;
    }
}
