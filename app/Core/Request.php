<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $method;
    private string $path;
    private array $query;
    private array $post;
    private ?array $jsonBody = null;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $prefix = base_url_prefix();
        if ($prefix !== '' && str_starts_with($rawPath, $prefix)) {
            $rawPath = substr($rawPath, strlen($prefix));
        }
        $normalized = '/' . trim($rawPath, '/');
        $this->path = $normalized === '//' ? '/' : $normalized;
        $this->query = $_GET;
        $this->post = $_POST;
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    public function allQuery(): array
    {
        return $this->query;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $json = $this->json();
        if ($json !== null && array_key_exists($key, $json)) {
            return $json[$key];
        }
        if (array_key_exists($key, $this->post)) {
            return $this->post[$key];
        }
        if (array_key_exists($key, $this->query)) {
            return $this->query[$key];
        }
        return $default;
    }

    public function allInput(): array
    {
        $json = $this->json();
        if ($json !== null) {
            return array_merge($this->query, $json);
        }
        return array_merge($this->query, $this->post);
    }

    public function json(): ?array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains(strtolower($contentType), 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw !== false && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->jsonBody = $decoded;
                    return $this->jsonBody;
                }
            }
        }
        return null;
    }

    public function file(string $key): ?array
    {
        if (!isset($_FILES[$key]) || !is_array($_FILES[$key])) {
            return null;
        }
        if (($_FILES[$key]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $_FILES[$key];
    }

    public function header(string $name, ?string $default = null): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return isset($_SERVER[$key]) ? (string) $_SERVER[$key] : $default;
    }

    public function expectsJson(): bool
    {
        $accept = strtolower($this->header('Accept', '') ?? '');
        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        return str_contains($accept, 'application/json')
            || str_contains($contentType, 'application/json')
            || strtolower($this->header('X-Requested-With', '') ?? '') === 'xmlhttprequest';
    }
}
