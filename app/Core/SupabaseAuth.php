<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Quản lý xác thực Supabase Auth (GoTrue REST API) bằng SUPABASE_PUBLISHABLE_KEY công khai.
 * Lưu JWT access_token + refresh_token vào $_SESSION để gửi kèm Bearer token cho RLS.
 */
final class SupabaseAuth
{
    private const SESSION_KEY = '_sb_auth';

    /** @return array<string, mixed> */
    public static function config(): array
    {
        return require app_base_dir() . '/config/supabase.php';
    }

    public static function accessToken(): ?string
    {
        $state = $_SESSION[self::SESSION_KEY] ?? null;
        if (!is_array($state) || empty($state['access_token'])) {
            return null;
        }
        $expiresAt = (int) ($state['expires_at'] ?? 0);
        if ($expiresAt > 0 && time() >= ($expiresAt - 60) && !empty($state['refresh_token'])) {
            self::refreshSession((string) $state['refresh_token']);
            $state = $_SESSION[self::SESSION_KEY] ?? null;
        }
        return is_array($state) && !empty($state['access_token']) ? (string) $state['access_token'] : null;
    }

    public static function authUid(): ?string
    {
        $state = $_SESSION[self::SESSION_KEY] ?? null;
        return is_array($state) && !empty($state['auth_uid']) ? (string) $state['auth_uid'] : null;
    }

    public static function signInWithPassword(string $email, string $password): ?array
    {
        $cfg = self::config();
        $res = self::callAuth('POST', $cfg['auth_url'] . '/token?grant_type=password', $cfg['publishable_key'], [
            'email' => strtolower(trim($email)),
            'password' => $password,
        ]);

        if ($res['code'] >= 200 && $res['code'] < 300 && !empty($res['data']['access_token'])) {
            self::storeSession($res['data']);
            return $res['data'];
        }
        return null;
    }

    /**
     * @return array{ok: bool, needs_confirm: bool, auth_uid: string, access_token: string, error: string}
     */
    public static function signUp(string $email, string $password, string $name): array
    {
        $cfg = self::config();
        $res = self::callAuth('POST', $cfg['auth_url'] . '/signup', $cfg['publishable_key'], [
            'email' => strtolower(trim($email)),
            'password' => $password,
            'data' => ['name' => $name],
        ]);

        if ($res['code'] < 200 || $res['code'] >= 300) {
            $err = (string) ($res['data']['msg'] ?? $res['data']['error_description'] ?? $res['data']['message'] ?? 'Không thể đăng ký tài khoản trên Supabase Auth.');
            return ['ok' => false, 'needs_confirm' => false, 'auth_uid' => '', 'access_token' => '', 'error' => $err];
        }

        $data = $res['data'];
        if (!empty($data['access_token'])) {
            self::storeSession($data);
            return [
                'ok' => true,
                'needs_confirm' => false,
                'auth_uid' => (string) ($data['user']['id'] ?? ''),
                'access_token' => (string) $data['access_token'],
                'error' => '',
            ];
        }

        return [
            'ok' => true,
            'needs_confirm' => true,
            'auth_uid' => (string) ($data['id'] ?? $data['user']['id'] ?? ''),
            'access_token' => '',
            'error' => '',
        ];
    }

    public static function refreshSession(string $refreshToken): bool
    {
        $cfg = self::config();
        $res = self::callAuth('POST', $cfg['auth_url'] . '/token?grant_type=refresh_token', $cfg['publishable_key'], [
            'refresh_token' => $refreshToken,
        ]);

        if ($res['code'] >= 200 && $res['code'] < 300 && !empty($res['data']['access_token'])) {
            self::storeSession($res['data']);
            return true;
        }
        unset($_SESSION[self::SESSION_KEY]);
        return false;
    }

    public static function signOut(): void
    {
        $token = $_SESSION[self::SESSION_KEY]['access_token'] ?? null;
        if (is_string($token) && $token !== '') {
            $cfg = self::config();
            self::callAuth('POST', $cfg['auth_url'] . '/logout', $cfg['publishable_key'], null, $token);
        }
        unset($_SESSION[self::SESSION_KEY]);
    }

    /**
     * URL khởi tạo Google OAuth (sẵn sàng khi bật Google Provider trên Supabase Dashboard).
     */
    public static function googleOAuthUrl(string $redirectTo): string
    {
        $cfg = self::config();
        return $cfg['auth_url'] . '/authorize?provider=google&redirect_to=' . rawurlencode($redirectTo);
    }

    private static function storeSession(array $data): void
    {
        $expiresIn = (int) ($data['expires_in'] ?? 3600);
        $_SESSION[self::SESSION_KEY] = [
            'access_token' => (string) ($data['access_token'] ?? ''),
            'refresh_token' => (string) ($data['refresh_token'] ?? ''),
            'expires_at' => time() + $expiresIn,
            'auth_uid' => (string) ($data['user']['id'] ?? ''),
            'email' => (string) ($data['user']['email'] ?? ''),
        ];
    }

    /**
     * @return array{code: int, data: array<string, mixed>}
     */
    private static function callAuth(string $method, string $url, string $apiKey, ?array $body = null, ?string $bearer = null): array
    {
        $headers = [
            'apikey: ' . $apiKey,
            'Accept: application/json',
        ];
        if ($bearer !== null && $bearer !== '') {
            $headers[] = 'Authorization: Bearer ' . $bearer;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return ['code' => 0, 'data' => []];
        }

        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_ENCODING => '',
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_TCP_NODELAY => 1,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0,
        ];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
            $opts[CURLOPT_HTTPHEADER] = $headers;
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        curl_setopt_array($ch, $opts);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decoded = is_string($resp) ? json_decode($resp, true) : null;
        return [
            'code' => $code,
            'data' => is_array($decoded) ? $decoded : [],
        ];
    }
}
