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
     * Đăng ký tài khoản mới KHÔNG yêu cầu xác thực email:
     * - Nếu có SUPABASE_SECRET_KEY trong .env: tạo qua Admin API với `email_confirm = true` rồi đăng nhập lấy JWT học viên ngay.
     * - Nếu chạy bằng Publishable Key thuần: gọi `/auth/v1/signup` (tự đăng nhập ngay khi tắt Confirm email trên Supabase Dashboard).
     *
     * @return array{ok: bool, needs_confirm: bool, auth_uid: string, access_token: string, error: string}
     */
    public static function signUp(string $email, string $password, string $name): array
    {
        $cfg = self::config();
        $normalizedEmail = strtolower(trim($email));
        $secretKey = trim((string) ($cfg['secret_key'] ?? ''));

        // Ưu tiên tạo và tự kích hoạt ngay (email_confirm: true) qua Admin API nếu máy cấu hình secret_key
        if ($secretKey !== '') {
            $adminRes = self::callAuth('POST', $cfg['auth_url'] . '/admin/users', $secretKey, [
                'email' => $normalizedEmail,
                'password' => $password,
                'email_confirm' => true,
                'user_metadata' => ['name' => $name],
            ], $secretKey);

            if ($adminRes['code'] >= 200 && $adminRes['code'] < 300 && !empty($adminRes['data']['id'])) {
                $uid = (string) $adminRes['data']['id'];
                $session = self::signInWithPassword($normalizedEmail, $password);
                if ($session !== null && !empty($session['access_token'])) {
                    return [
                        'ok' => true,
                        'needs_confirm' => false,
                        'auth_uid' => $uid,
                        'access_token' => (string) $session['access_token'],
                        'error' => '',
                    ];
                }
                return [
                    'ok' => false,
                    'needs_confirm' => false,
                    'auth_uid' => $uid,
                    'access_token' => '',
                    'error' => 'Tài khoản đã tạo nhưng không lấy được phiên đăng nhập. Vui lòng thử đăng nhập lại.',
                ];
            }

            $rawErr = strtolower((string) ($adminRes['data']['msg'] ?? $adminRes['data']['message'] ?? $adminRes['data']['error_code'] ?? ''));
            if (str_contains($rawErr, 'already') || str_contains($rawErr, 'exists')) {
                return [
                    'ok' => false,
                    'needs_confirm' => false,
                    'auth_uid' => '',
                    'access_token' => '',
                    'error' => 'Email này đã được đăng ký. Vui lòng đăng nhập hoặc dùng email khác.',
                ];
            }
        }

        // Luồng Publishable Key chuẩn (hoạt động không cần xác thực email khi tắt "Confirm email" trên Supabase Dashboard)
        $res = self::callAuth('POST', $cfg['auth_url'] . '/signup', $cfg['publishable_key'], [
            'email' => $normalizedEmail,
            'password' => $password,
            'data' => ['name' => $name],
        ]);

        if ($res['code'] < 200 || $res['code'] >= 300) {
            $rawErr = (string) ($res['data']['msg'] ?? $res['data']['error_description'] ?? $res['data']['message'] ?? '');
            $lower = strtolower($rawErr);
            if (str_contains($lower, 'already') || str_contains($lower, 'exists')) {
                $err = 'Email này đã được đăng ký. Vui lòng đăng nhập hoặc dùng email khác.';
            } else {
                $err = $rawErr !== '' ? $rawErr : 'Không thể đăng ký tài khoản trên Supabase Auth.';
            }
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

        // Thử đăng nhập trực tiếp phòng trường hợp Supabase tự kích hoạt nhưng không trả session trong /signup
        $session = self::signInWithPassword($normalizedEmail, $password);
        if ($session !== null && !empty($session['access_token'])) {
            return [
                'ok' => true,
                'needs_confirm' => false,
                'auth_uid' => (string) ($session['user']['id'] ?? $data['id'] ?? $data['user']['id'] ?? ''),
                'access_token' => (string) $session['access_token'],
                'error' => '',
            ];
        }

        return [
            'ok' => true,
            'needs_confirm' => true,
            'auth_uid' => (string) ($data['id'] ?? $data['user']['id'] ?? ''),
            'access_token' => '',
            'error' => 'Supabase Dashboard hiện vẫn đang bật "Confirm email". Vui lòng tắt mục này trong Authentication -> Providers -> Email.',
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
     * Kiểm tra nhà cung cấp OAuth (vd: 'google') đã bật trên Supabase Dashboard chưa (cache 1 giờ).
     */
    public static function isProviderEnabled(string $provider = 'google'): bool
    {
        $cacheKey = 'sb_auth_settings_v1';
        $settings = Cache::get($cacheKey);
        if (!is_array($settings)) {
            $cfg = self::config();
            if (($cfg['auth_url'] ?? '') === '' || ($cfg['publishable_key'] ?? '') === '') {
                return false;
            }
            $res = self::callAuth('GET', $cfg['auth_url'] . '/settings', (string) $cfg['publishable_key'], null, null, 5);
            if ($res['code'] >= 200 && $res['code'] < 300 && is_array($res['data'])) {
                $settings = $res['data'];
                Cache::set($cacheKey, $settings, 3600);
            } else {
                return false;
            }
        }
        return (bool) ($settings['external'][$provider] ?? false);
    }

    /**
     * URL khởi tạo Google OAuth qua Supabase Auth sử dụng PKCE (S256) — không cần GOOGLE_CLIENT_SECRET trong .env.
     */
    public static function googleOAuthUrl(string $redirectTo, ?string $codeChallenge = null): string
    {
        $cfg = self::config();
        $params = [
            'provider' => 'google',
            'redirect_to' => $redirectTo,
            'prompt' => 'select_account',
        ];
        if ($codeChallenge !== null && $codeChallenge !== '') {
            $params['code_challenge'] = $codeChallenge;
            $params['code_challenge_method'] = 's256';
        }
        return $cfg['auth_url'] . '/authorize?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Đổi mã PKCE (auth_code + code_verifier) từ Supabase Callback thành phiên JWT thật cho RLS.
     * @return array{ok: bool, auth_uid: string, email: string, name: string, error: string}
     */
    public static function exchangePkceCode(string $authCode, string $codeVerifier): array
    {
        $cfg = self::config();
        $res = self::callAuth('POST', $cfg['auth_url'] . '/token?grant_type=pkce', (string) $cfg['publishable_key'], [
            'auth_code' => $authCode,
            'code_verifier' => $codeVerifier,
        ]);

        return self::finalizeTokenResponse($res, 'Không thể đổi mã xác thực Google (PKCE) với Supabase Auth.');
    }

    /**
     * Đổi Google ID Token (từ Direct Google OAuth) thành phiên Supabase Auth JWT thật để RLS hoạt động đầy đủ.
     * @return array{ok: bool, auth_uid: string, email: string, name: string, error: string}
     */
    public static function signInWithIdToken(string $provider, string $idToken, ?string $nonce = null): array
    {
        $cfg = self::config();
        $payload = [
            'provider' => $provider,
            'id_token' => $idToken,
        ];
        if ($nonce !== null && $nonce !== '') {
            $payload['nonce'] = $nonce;
        }
        $res = self::callAuth('POST', $cfg['auth_url'] . '/token?grant_type=id_token', (string) $cfg['publishable_key'], $payload);

        return self::finalizeTokenResponse($res, 'Không thể đồng bộ Google ID Token với Supabase Auth (vui lòng kiểm tra Google Provider trên Supabase).');
    }

    /**
     * Xác minh access_token (trường hợp Supabase trả về qua Implicit URL hash #access_token=...) trực tiếp với /auth/v1/user.
     * Tuyệt đối không tin dữ liệu user do trình duyệt gửi lên.
     * @return array{ok: bool, auth_uid: string, email: string, name: string, error: string}
     */
    public static function establishFromAccessToken(string $accessToken, string $refreshToken = '', int $expiresIn = 3600): array
    {
        $token = trim($accessToken);
        if ($token === '') {
            return ['ok' => false, 'auth_uid' => '', 'email' => '', 'name' => '', 'error' => 'Thiếu access_token từ phiên đăng nhập Google.'];
        }
        $cfg = self::config();
        $res = self::callAuth('GET', $cfg['auth_url'] . '/user', (string) $cfg['publishable_key'], null, $token);
        if ($res['code'] < 200 || $res['code'] >= 300 || empty($res['data']['id']) || empty($res['data']['email'])) {
            $err = (string) ($res['data']['msg'] ?? $res['data']['error_description'] ?? $res['data']['message'] ?? 'Token đăng nhập Google không hợp lệ hoặc đã hết hạn.');
            return ['ok' => false, 'auth_uid' => '', 'email' => '', 'name' => '', 'error' => $err];
        }

        $user = $res['data'];
        self::storeSession([
            'access_token' => $token,
            'refresh_token' => trim($refreshToken),
            'expires_in' => $expiresIn > 0 ? $expiresIn : 3600,
            'user' => $user,
        ]);

        return [
            'ok' => true,
            'auth_uid' => (string) $user['id'],
            'email' => strtolower(trim((string) $user['email'])),
            'name' => self::extractDisplayName($user),
            'error' => '',
        ];
    }

    /**
     * @param array{code: int, data: array<string, mixed>} $res
     * @return array{ok: bool, auth_uid: string, email: string, name: string, error: string}
     */
    private static function finalizeTokenResponse(array $res, string $fallbackError): array
    {
        if ($res['code'] >= 200 && $res['code'] < 300 && !empty($res['data']['access_token']) && is_array($res['data']['user'] ?? null)) {
            self::storeSession($res['data']);
            $user = $res['data']['user'];
            return [
                'ok' => true,
                'auth_uid' => (string) ($user['id'] ?? ''),
                'email' => strtolower(trim((string) ($user['email'] ?? ''))),
                'name' => self::extractDisplayName($user),
                'error' => '',
            ];
        }

        $err = (string) ($res['data']['msg'] ?? $res['data']['error_description'] ?? $res['data']['message'] ?? $res['data']['error'] ?? $fallbackError);
        return ['ok' => false, 'auth_uid' => '', 'email' => '', 'name' => '', 'error' => $err];
    }

    /** @param array<string, mixed> $user */
    private static function extractDisplayName(array $user): string
    {
        $meta = is_array($user['user_metadata'] ?? null) ? $user['user_metadata'] : [];
        foreach (['full_name', 'name', 'preferred_username'] as $key) {
            if (!empty($meta[$key]) && is_string($meta[$key])) {
                return trim($meta[$key]);
            }
        }
        $email = (string) ($user['email'] ?? '');
        return $email !== '' ? explode('@', $email)[0] : 'Học viên HanPlay';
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
    private static function callAuth(string $method, string $url, string $apiKey, ?array $body = null, ?string $bearer = null, int $timeout = 8): array
    {
        $headers = [
            'apikey: ' . $apiKey,
            'Accept: application/json',
        ];
        if ($bearer !== null && $bearer !== '') {
            $headers[] = 'Authorization: Bearer ' . $bearer;
        }
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }

        $resp = false;
        $code = 0;
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = curl_init($url);
            if ($ch === false) {
                return ['code' => 0, 'data' => []];
            }

            $opts = [
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => min(4, $timeout),
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_ENCODING => '',
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_TCP_NODELAY => 1,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            ];
            if ($body !== null) {
                $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            curl_setopt_array($ch, $opts);
            $resp = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($resp !== false && !($code >= 502 && $code <= 504)) {
                break;
            }
            if ($attempt < 2) {
                usleep(150000);
            }
        }

        $decoded = is_string($resp) ? json_decode($resp, true) : null;
        return [
            'code' => $code,
            'data' => is_array($decoded) ? $decoded : [],
        ];
    }
}
