<?php

declare(strict_types=1);

use App\Core\Env;

/**
 * Cấu hình Supabase công khai (Publishable Key + RLS):
 * - SUPABASE_URL và SUPABASE_PUBLISHABLE_KEY (sb_publishable_...) được Supabase thiết kế
 *   công khai an toàn khi bật Row Level Security (database/rls_policies.sql) -> giúp thành viên
 *   chỉ cần `git pull` là kết nối thẳng tới Supabase Cloud mà không cần tạo .env hay chạy lệnh.
 * - SUPABASE_SECRET_KEY tuyệt đối KHÔNG hardcode ở đây (chỉ đọc từ .env nếu máy cá nhân cấu hình).
 */
$defaultUrl = 'https://fksgcfolzaunptmofizv.supabase.co';
$defaultPublishableKey = 'sb_publishable_3frtYSKsFos1Xg0_MqCBIg_I2fYP-Pk';
$defaultJwksUrl = 'https://fksgcfolzaunptmofizv.supabase.co/auth/v1/.well-known/jwks.json';

$envUrl = trim((string) Env::get('SUPABASE_URL', ''));
$url = ($envUrl !== '' && !str_contains($envUrl, 'your-project-ref'))
    ? rtrim($envUrl, '/')
    : $defaultUrl;

$envPub = trim((string) Env::get('SUPABASE_PUBLISHABLE_KEY', ''));
$publishableKey = ($envPub !== '' && !str_contains($envPub, 'your_key_here'))
    ? $envPub
    : $defaultPublishableKey;

$envSecret = trim((string) Env::get('SUPABASE_SECRET_KEY', ''));
$secretKey = ($envSecret !== '' && !str_contains($envSecret, 'your_key_here'))
    ? $envSecret
    : '';

$envJwks = trim((string) Env::get('SUPABASE_JWKS_URL', ''));
$jwksUrl = ($envJwks !== '' && !str_contains($envJwks, 'your-project-ref'))
    ? $envJwks
    : $defaultJwksUrl;

return [
    'url' => $url,
    'publishable_key' => $publishableKey,
    'secret_key' => $secretKey,
    'jwks_url' => $jwksUrl,
    'rest_url' => $url . '/rest/v1',
    'auth_url' => $url . '/auth/v1',
    'storage_url' => $url . '/storage/v1',
    'timeout' => (int) (Env::get('SUPABASE_TIMEOUT', '10') ?: 10),
];
