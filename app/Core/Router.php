<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: callable|array}> */
    private array $routes = [];

    public function get(string $pattern, callable|array $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable|array $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, callable|array $handler): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }
        $regex = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $normalized);
        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#u',
            'handler' => $handler,
        ];
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        if ($method === 'POST' && !Csrf::verify($request)) {
            if ($request->expectsJson()) {
                Response::json(['ok' => false, 'error' => 'Phiên làm việc hết hạn (CSRF token không hợp lệ). Vui lòng tải lại trang.'], 419);
                return;
            }
            Response::redirect($path, 'error', 'Phiên làm việc đã hết hạn. Vui lòng thử lại.');
            return;
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                $params = [];
                foreach ($matches as $key => $value) {
                    if (is_string($key)) {
                        $params[$key] = urldecode($value);
                    }
                }
                $handler = $route['handler'];
                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $controller = new $class();
                    $controller->$action($request, $params);
                    return;
                }
                $handler($request, $params);
                return;
            }
        }

        http_response_code(404);
        Response::view('errors/404', [
            'pageTitle' => 'Không tìm thấy trang',
            'currentPath' => $path,
        ], Auth::check() ? 'app' : 'guest');
    }
}
