<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpClient;
use App\Core\SupabaseAuth;
use App\Repositories\RepositoryFactory;
use RuntimeException;

/**
 * Quản lý đăng nhập Google OAuth hỗ trợ đồng thời 2 chế độ an toàn với PKCE (S256):
 * 1) `supabase` (khuyên dùng — zero-secret): Đi qua Supabase Auth PKCE, trả về JWT thật dùng ngay với RLS.
 * 2) `direct`: Đi qua Google Cloud OAuth 2.0 (cần GOOGLE_CLIENT_ID + GOOGLE_CLIENT_SECRET),
 *    sau đó đổi `id_token` (+ `nonce`) sang Supabase Auth JWT qua `grant_type=id_token`.
 */
final class GoogleOAuthService
{
    public function mode(): string
    {
        $configuredMode = (string) app_config('google_oauth.mode', 'auto');
        $hasDirectCreds = (bool) app_config('google_oauth.enabled', false)
            && (string) app_config('google_oauth.client_id', '') !== ''
            && (string) app_config('google_oauth.client_secret', '') !== '';

        $supabaseAvailable = RepositoryFactory::useSupabaseRest()
            && SupabaseAuth::isProviderEnabled('google');

        if ($configuredMode === 'direct') {
            return $hasDirectCreds ? 'direct' : 'disabled';
        }
        if ($configuredMode === 'supabase') {
            return RepositoryFactory::useSupabaseRest() ? 'supabase' : 'disabled';
        }

        // Chế độ auto: ưu tiên Direct nếu người dùng đã cấu hình rõ trong .env, nếu không tự dùng Supabase Provider
        if ($hasDirectCreds) {
            return 'direct';
        }
        if ($supabaseAvailable) {
            return 'supabase';
        }
        return 'disabled';
    }

    public function isEnabled(): bool
    {
        return $this->mode() !== 'disabled';
    }

    public function resolveRedirectUri(): string
    {
        $configured = trim((string) app_config('google_oauth.redirect_uri', ''));
        if ($configured !== '') {
            return $configured;
        }
        return absolute_url('/auth/google/callback');
    }

    /**
     * Sinh cặp PKCE theo chuẩn RFC 7636 (S256).
     * @return array{verifier: string, challenge: string}
     */
    public function generatePkce(): array
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        return [
            'verifier' => $verifier,
            'challenge' => $challenge,
        ];
    }

    public function authorizationUrl(string $state, string $codeChallenge, string $nonce = ''): string
    {
        $mode = $this->mode();
        $redirectUri = $this->resolveRedirectUri();

        if ($mode === 'supabase') {
            // Đính kèm state vào redirect_to để tự kiểm tra chống CSRF khi Supabase gọi lại callback
            $sep = str_contains($redirectUri, '?') ? '&' : '?';
            $callbackWithState = $redirectUri . $sep . 'app_state=' . rawurlencode($state);
            return SupabaseAuth::googleOAuthUrl($callbackWithState, $codeChallenge);
        }

        if ($mode === 'direct') {
            $clientId = (string) app_config('google_oauth.client_id', '');
            if ($clientId === '') {
                throw new RuntimeException('Thiếu GOOGLE_CLIENT_ID cho chế độ Direct Google OAuth.');
            }
            $params = [
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => 'openid email profile',
                'state' => $state,
                'code_challenge' => $codeChallenge,
                'code_challenge_method' => 'S256',
                'prompt' => 'select_account',
            ];
            if ($nonce !== '') {
                $params['nonce'] = $nonce;
            }
            return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }

        throw new RuntimeException('Đăng nhập Google chưa được bật trên Supabase Dashboard hoặc trong tệp .env.');
    }

    /**
     * Đổi authorization code (Direct Google OAuth) lấy access_token + id_token.
     * @return array<string, mixed>
     */
    public function exchangeCode(string $code, string $codeVerifier = ''): array
    {
        $clientId = (string) app_config('google_oauth.client_id', '');
        $clientSecret = (string) app_config('google_oauth.client_secret', '');
        $redirectUri = $this->resolveRedirectUri();
        if ($clientId === '' || $clientSecret === '') {
            throw new RuntimeException('Google OAuth chưa được cấu hình đầy đủ Client ID / Client Secret.');
        }

        $fields = [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ];
        if ($codeVerifier !== '') {
            $fields['code_verifier'] = $codeVerifier;
        }

        $token = HttpClient::postForm('https://oauth2.googleapis.com/token', $fields);
        if (!is_string($token['access_token'] ?? null) || $token['access_token'] === '') {
            throw new RuntimeException('Google OAuth không trả về access token.');
        }
        return $token;
    }

    /**
     * Lấy và xác minh hồ sơ người dùng từ Google OIDC UserInfo endpoint.
     * @return array<string, mixed>
     */
    public function profile(string $accessToken): array
    {
        $profile = HttpClient::getJson(
            'https://www.googleapis.com/oauth2/v3/userinfo',
            ['Authorization: Bearer ' . $accessToken]
        );
        if (!is_string($profile['sub'] ?? null) || $profile['sub'] === '') {
            throw new RuntimeException('Google profile không có subject ID.');
        }
        if (!is_string($profile['email'] ?? null) || $profile['email'] === '') {
            throw new RuntimeException('Google profile không có email.');
        }
        if (($profile['email_verified'] ?? false) !== true) {
            throw new RuntimeException('Email Google chưa được xác minh.');
        }
        return $profile;
    }
}
