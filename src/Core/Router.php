<?php

declare(strict_types=1);

namespace Astronet\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, params: array<int, string>, handler: callable|array, middlewares: array}> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$params): string {
            $params[] = $m[1];
            return '([^/]+)';
        }, $normalized);

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'params' => $params,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function get(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('GET', $pattern, $handler, $middlewares);
    }

    public function post(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('POST', $pattern, $handler, $middlewares);
    }

    public function put(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('PUT', $pattern, $handler, $middlewares);
    }

    public function patch(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('PATCH', $pattern, $handler, $middlewares);
    }

    public function delete(string $pattern, callable|array $handler, array $middlewares = []): void
    {
        $this->add('DELETE', $pattern, $handler, $middlewares);
    }

    public function dispatch(Request $request): void
    {
        $method = $request->getMethod();
        $path = $request->getPath();
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            if ($route['method'] !== $method) {
                $allowedMethods[] = $route['method'];
                continue;
            }

            array_shift($matches);
            $routeParams = [];
            foreach ($route['params'] as $index => $paramName) {
                $routeParams[$paramName] = urldecode($matches[$index] ?? '');
            }

            foreach ($route['middlewares'] as $middleware) {
                if (is_array($middleware)) {
                    [$mwClass, $mwArgs] = [$middleware[0], $middleware[1] ?? []];
                    $mwInstance = new $mwClass(...$mwArgs);
                    $mwInstance->handle($request);
                } elseif (is_object($middleware)) {
                    $middleware->handle($request);
                } else {
                    $mwInstance = new $middleware();
                    $mwInstance->handle($request);
                }
            }

            $handler = $route['handler'];
            if (is_array($handler)) {
                [$class, $action] = $handler;
                $controller = new $class();
                $controller->$action($request, $routeParams);
                return;
            }

            $handler($request, $routeParams);
            return;
        }

        if (!empty($allowedMethods)) {
            $unique = array_values(array_unique($allowedMethods));
            Response::error(
                'HTTP method tidak diizinkan untuk endpoint ini.',
                405,
                'METHOD_NOT_ALLOWED',
                ['allowed_methods' => $unique]
            );
        }

        Response::error('Endpoint tidak ditemukan.', 404, 'NOT_FOUND');
    }
}
