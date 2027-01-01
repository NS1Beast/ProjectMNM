<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Bộ đệm đọc nhẹ 2 tầng (File Cache chia sẻ cho giáo trình + Session Cache cho hồ sơ người dùng hiện tại).
 * Mọi thao tác ghi (INSERT/UPDATE/DELETE) đều ghi thẳng lên Supabase trước rồi xóa ngay khóa đệm tương ứng,
 * đảm bảo dữ liệu luôn là dữ liệu thật 100% và không bị cũ sau khi thao tác.
 */
final class Cache
{
    /** @var array<string, mixed> Bộ đệm trong bộ nhớ của cùng 1 HTTP request */
    private static array $memory = [];

    private static function cacheDir(): string
    {
        $dir = app_base_dir() . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private static function filePath(string $key): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $key) ?? 'item';
        return self::cacheDir() . '/' . $safe . '.json';
    }

    // -------------------------------------------------------------------------
    // Tầng 1: Shared File Cache (cho dữ liệu giáo trình công khai & leaderboard)
    // -------------------------------------------------------------------------

    public static function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, self::$memory)) {
            return self::$memory[$key];
        }

        $path = self::filePath($key);
        if (!is_file($path)) {
            return $default;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return $default;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || !array_key_exists('exp', $decoded) || !array_key_exists('val', $decoded)) {
            @unlink($path);
            return $default;
        }

        if ((int) $decoded['exp'] > 0 && time() > (int) $decoded['exp']) {
            @unlink($path);
            return $default;
        }

        self::$memory[$key] = $decoded['val'];
        return $decoded['val'];
    }

    public static function has(string $key): bool
    {
        $sentinel = new \stdClass();
        return self::get($key, $sentinel) !== $sentinel;
    }

    public static function set(string $key, mixed $value, int $ttlSeconds = 300): void
    {
        self::$memory[$key] = $value;
        $path = self::filePath($key);
        $payload = json_encode([
            'exp' => $ttlSeconds > 0 ? (time() + $ttlSeconds) : 0,
            'val' => $value,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($payload === false) {
            return;
        }

        $tmp = $path . '.' . getmypid() . '.' . mt_rand(1000, 9999) . '.tmp';
        if (@file_put_contents($tmp, $payload, LOCK_EX) !== false) {
            @rename($tmp, $path);
        }
    }

    public static function remember(string $key, int $ttlSeconds, callable $loader): mixed
    {
        $sentinel = new \stdClass();
        $cached = self::get($key, $sentinel);
        if ($cached !== $sentinel) {
            return $cached;
        }
        $value = $loader();
        self::set($key, $value, $ttlSeconds);
        return $value;
    }

    public static function forget(string $key): void
    {
        unset(self::$memory[$key]);
        $path = self::filePath($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function forgetByPrefix(string $prefix): void
    {
        foreach (array_keys(self::$memory) as $k) {
            if (str_starts_with($k, $prefix)) {
                unset(self::$memory[$k]);
            }
        }
        $dir = self::cacheDir();
        $safePrefix = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $prefix) ?? $prefix;
        foreach (glob($dir . '/' . $safePrefix . '*.json') ?: [] as $file) {
            @unlink($file);
        }
    }

    public static function clearMemory(): void
    {
        self::$memory = [];
    }

    // -------------------------------------------------------------------------
    // Tầng 2: Session Read-Through Cache (cho dữ liệu riêng của người dùng đang đăng nhập)
    // -------------------------------------------------------------------------

    public static function sessionGet(string $key, mixed $default = null): mixed
    {
        $bucket = $_SESSION['_ep_rt_cache'] ?? null;
        if (!is_array($bucket) || !isset($bucket[$key]) || !is_array($bucket[$key])) {
            return $default;
        }
        $entry = $bucket[$key];
        if ((int) ($entry['exp'] ?? 0) > 0 && time() > (int) $entry['exp']) {
            unset($_SESSION['_ep_rt_cache'][$key]);
            return $default;
        }
        return array_key_exists('val', $entry) ? $entry['val'] : $default;
    }

    public static function sessionHas(string $key): bool
    {
        $sentinel = new \stdClass();
        return self::sessionGet($key, $sentinel) !== $sentinel;
    }

    public static function sessionSet(string $key, mixed $value, int $ttlSeconds = 60): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !isset($_SESSION)) {
            return;
        }
        if (!isset($_SESSION['_ep_rt_cache']) || !is_array($_SESSION['_ep_rt_cache'])) {
            $_SESSION['_ep_rt_cache'] = [];
        }
        $_SESSION['_ep_rt_cache'][$key] = [
            'exp' => $ttlSeconds > 0 ? (time() + $ttlSeconds) : 0,
            'val' => $value,
        ];
    }

    public static function sessionRemember(string $key, int $ttlSeconds, callable $loader): mixed
    {
        $sentinel = new \stdClass();
        $cached = self::sessionGet($key, $sentinel);
        if ($cached !== $sentinel) {
            return $cached;
        }
        $value = $loader();
        self::sessionSet($key, $value, $ttlSeconds);
        return $value;
    }

    public static function sessionForget(string $key): void
    {
        if (isset($_SESSION['_ep_rt_cache'][$key])) {
            unset($_SESSION['_ep_rt_cache'][$key]);
        }
    }

    public static function sessionFlush(): void
    {
        unset($_SESSION['_ep_rt_cache']);
    }
}
