<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;

function app_base_dir(): string
{
    return dirname(__DIR__, 2);
}

function env_val(string $key, ?string $default = null): ?string
{
    return Env::get($key, $default);
}

function app_config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require app_base_dir() . '/config/app.php';
    }
    if ($key === null) {
        return $config;
    }
    $segments = explode('.', $key);
    $value = $config;
    foreach ($segments as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

function base_url_prefix(): string
{
    static $prefix = null;
    if ($prefix !== null) {
        return $prefix;
    }
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = str_replace('\\', '/', dirname($scriptName));
    $dir = rtrim($dir, '/');
    if ($dir === '.' || $dir === '') {
        $prefix = '';
        return $prefix;
    }
    if (str_ends_with($dir, '/public')) {
        $requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (!str_starts_with($requestUri, $dir)) {
            $dir = rtrim(substr($dir, 0, -strlen('/public')), '/');
        }
    }
    $prefix = $dir;
    return $prefix;
}

function url(string $path = '/'): string
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    $clean = '/' . ltrim($path, '/');
    $prefix = base_url_prefix();
    return $prefix === '' ? $clean : $prefix . $clean;
}

function absolute_url(string $path = '/'): string
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    $forwardedProto = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
    $isHttps = $forwardedProto === 'https'
        || (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
    $scheme = $isHttps ? 'https' : 'http';
    $host = trim((string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? '127.0.0.1:8088'));
    if (str_contains($host, ',')) {
        $host = trim(explode(',', $host)[0]);
    }
    // Chặn ký tự lạ phòng chống Host Header Injection
    $host = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', $host) ?: '127.0.0.1:8088';
    return $scheme . '://' . $host . url($path);
}

function asset(string $path): string
{
    $clean = ltrim($path, '/');
    $prefix = base_url_prefix();
    $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? '')) ?: '';
    $publicDir = realpath(app_base_dir() . '/public') ?: '';
    $isPublicDocRoot = $docRoot !== '' && $publicDir !== '' && strcasecmp($docRoot, $publicDir) === 0;
    $assetPrefix = $isPublicDocRoot ? '/assets/' : '/public/assets/';
    return ($prefix === '' ? '' : $prefix) . $assetPrefix . $clean;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now_iso(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'))))
        ->format(DateTimeInterface::ATOM);
}

function today_date(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'))))
        ->format('Y-m-d');
}

function id_generate(string $prefix): string
{
    return $prefix . '-' . bin2hex(random_bytes(4));
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
}

function flash_set(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flash_pull(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($messages) ? $messages : [];
}

function cefr_from_score(int $score): array
{
    $clamped = max(0, min(160, $score));
    $scale = app_config('cefr_scale', []);
    foreach ($scale as $band) {
        if ($clamped >= $band['min'] && $clamped <= $band['max']) {
            return $band;
        }
    }
    return $scale[0] ?? ['level' => 'TOPIK 1', 'min' => 0, 'max' => 29, 'label' => 'Sơ cấp 1', 'color' => 'sky'];
}

function cefr_badge_classes(string $level): string
{
    return match (strtoupper($level)) {
        'TOPIK 1', 'A1' => 'bg-sky-100 text-sky-800 border-sky-300',
        'TOPIK 2', 'A2' => 'bg-sky-200 text-sky-900 border-sky-400',
        'TOPIK 3', 'B1' => 'bg-sky-600 text-white border-sky-700',
        'TOPIK 4', 'B2' => 'bg-sky-700 text-white border-sky-800',
        'TOPIK 5', 'C1' => 'bg-sky-800 text-white border-sky-900',
        'TOPIK 6', 'C2' => 'bg-sky-900 text-white border-sky-950',
        default => 'bg-slate-100 text-slate-700 border-slate-300',
    };
}

function deck_color_theme(string $color): array
{
    return match ($color) {
        'sky' => ['bg' => 'bg-sky-50', 'border' => 'border-sky-300', 'badge' => 'bg-sky-500 text-white', 'accent' => 'text-sky-700', 'bar' => 'bg-sky-500'],
        'amber' => ['bg' => 'bg-amber-50', 'border' => 'border-amber-300', 'badge' => 'bg-amber-500 text-white', 'accent' => 'text-amber-700', 'bar' => 'bg-amber-500'],
        'rose' => ['bg' => 'bg-rose-50', 'border' => 'border-rose-300', 'badge' => 'bg-rose-500 text-white', 'accent' => 'text-rose-700', 'bar' => 'bg-rose-500'],
        'violet' => ['bg' => 'bg-violet-50', 'border' => 'border-violet-300', 'badge' => 'bg-violet-500 text-white', 'accent' => 'text-violet-700', 'bar' => 'bg-violet-500'],
        'indigo' => ['bg' => 'bg-indigo-50', 'border' => 'border-indigo-300', 'badge' => 'bg-indigo-500 text-white', 'accent' => 'text-indigo-700', 'bar' => 'bg-indigo-500'],
        default => ['bg' => 'bg-emerald-50', 'border' => 'border-emerald-300', 'badge' => 'bg-emerald-500 text-white', 'accent' => 'text-emerald-700', 'bar' => 'bg-emerald-500'],
    };
}

function speech_locale_for_lang(string $code): ?string
{
    $code = strtolower(trim($code));
    foreach (app_config('language_presets', []) as $preset) {
        if ($preset['code'] === $code) {
            return $preset['speech_locale'];
        }
    }
    return null;
}

function format_interval_vi(int $days): string
{
    if ($days <= 0) {
        return 'Hôm nay';
    }
    if ($days === 1) {
        return '1 ngày';
    }
    if ($days < 30) {
        return $days . ' ngày';
    }
    $months = (int) round($days / 30);
    return $months === 1 ? '1 tháng' : $months . ' tháng';
}

function is_nav_active(string $currentPath, string $targetPrefix): bool
{
    if ($targetPrefix === '/') {
        return $currentPath === '/';
    }
    return $currentPath === $targetPrefix || str_starts_with($currentPath, $targetPrefix . '/');
}

function avatar_emoji_for_suit(?string $suitId): string
{
    $id = trim((string) $suitId);
    foreach (app_config('avatar_suits', []) as $suit) {
        if (($suit['id'] ?? '') === $id) {
            return (string) ($suit['emoji'] ?? '🦉');
        }
    }
    return '🦉';
}

function league_tier_for_xp(int $xpTotal): string
{
    $tiers = app_config('league_tiers', []);
    $code = 'bronze';
    foreach ($tiers as $tier) {
        if ($xpTotal >= (int) ($tier['min_xp'] ?? 0)) {
            $code = (string) ($tier['code'] ?? 'bronze');
        }
    }
    return $code;
}

function format_vnd(int $amount): string
{
    return number_format(max(0, $amount), 0, ',', '.') . 'đ';
}
