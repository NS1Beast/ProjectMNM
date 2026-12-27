<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpClient;
use RuntimeException;

final class GoogleOAuthService
{
    public function isEnabled(): bool
    {
        return (bool) app_config('google_oauth.enabled', false);
    }

    public function authorizationUrl(string $state): string
    {
        $clientId = (string) app_config('google_oauth.client_id', '');
        $redirectUri = (string) app_config('google_oauth.redirect_uri', '');
        if (!$this->isEnabled() || $clientId === '' || $redirectUri === '') {
            throw new RuntimeException('Google OAuth chưa được cấu hình.');
        }

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(string $code): array
    {
        $clientId = (string) app_config('google_oauth.client_id', '');
        $clientSecret = (string) app_config('google_oauth.client_secret', '');
        $redirectUri = (string) app_config('google_oauth.redirect_uri', '');
        if ($clientId === '' || $clientSecret === '' || $redirectUri === '') {
            throw new RuntimeException('Google OAuth chưa được cấu hình đầy đủ.');
        }

        $token = HttpClient::postForm('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
            'grant_type' => 'authorization_code',
        ]);
        if (!is_string($token['access_token'] ?? null) || $token['access_token'] === '') {
            throw new RuntimeException('Google OAuth không trả về access token.');
        }
        return $token;
    }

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
