<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Supabase PostgREST HTTPS Client (dùng PHP cURL thuần — không cần pdo_pgsql).
 *
 * Hỗ trợ 2 chế độ khóa an toàn:
 *  1. Publishable Key + RLS (mặc định khi thành viên pull về không có .env):
 *     Gửi `apikey: SUPABASE_PUBLISHABLE_KEY` + `Authorization: Bearer <User JWT từ SupabaseAuth>`.
 *     Mọi quyền đọc/ghi do Row Level Security (database/rls_policies.sql) bảo vệ trên PostgreSQL.
 *  2. Secret Key (tùy chọn khi có SUPABASE_SECRET_KEY trong .env cục bộ / server):
 *     Dùng trực tiếp khóa secret ở phía backend.
 */
final class SupabaseClient
{
    private string $restBaseUrl;
    private string $publishableKey;
    private string $secretKey;
    private int $timeout;

    public function __construct(?string $url = null, ?string $secretKey = null, ?int $timeout = null)
    {
        $cfg = require app_base_dir() . '/config/supabase.php';
        $base = rtrim(trim($url ?? (string) ($cfg['url'] ?? '')), '/');
        $this->restBaseUrl = $base !== '' ? ($base . '/rest/v1') : '';
        $this->publishableKey = (string) ($cfg['publishable_key'] ?? '');
        $this->secretKey = $secretKey !== null ? trim($secretKey) : (string) ($cfg['secret_key'] ?? '');
        $this->timeout = $timeout ?? (int) ($cfg['timeout'] ?? 15);
    }

    public static function isConfigured(): bool
    {
        if (!function_exists('curl_init')) {
            return false;
        }
        $cfg = require app_base_dir() . '/config/supabase.php';
        $url = (string) ($cfg['url'] ?? '');
        $hasKey = !empty($cfg['secret_key']) || !empty($cfg['publishable_key']);
        return $url !== '' && $hasKey && (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'));
    }

    public static function keyMode(): string
    {
        $cfg = require app_base_dir() . '/config/supabase.php';
        return !empty($cfg['secret_key']) ? 'secret' : 'publishable';
    }

    /**
     * @param array<string, string> $query
     * @return array<int, array<string, mixed>>
     */
    public function select(string $table, array $query = []): array
    {
        if (!isset($query['select'])) {
            $query['select'] = '*';
        }
        $result = $this->request('GET', $table, $query, null, []);
        return is_array($result) ? $result : [];
    }

    /**
     * @param array<string, string> $query
     * @return array<string, mixed>|null
     */
    public function findOne(string $table, array $query = []): ?array
    {
        $query['limit'] = '1';
        $rows = $this->select($table, $query);
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : null;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function insert(string $table, array $payload): array
    {
        $rows = $this->request('POST', $table, [], $payload, [
            'Prefer: return=representation',
        ]);
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : $payload;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function upsert(string $table, array $payload, ?string $onConflict = null): array
    {
        $query = [];
        if ($onConflict !== null && $onConflict !== '') {
            $query['on_conflict'] = $onConflict;
        }
        $rows = $this->request('POST', $table, $query, $payload, [
            'Prefer: resolution=merge-duplicates,return=representation',
        ]);
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : $payload;
    }

    /**
     * @param array<string, string> $filter
     * @param array<string, mixed> $changes
     * @return array<string, mixed>|null
     */
    public function update(string $table, array $filter, array $changes): ?array
    {
        if ($changes === []) {
            return $this->findOne($table, $filter);
        }
        $rows = $this->request('PATCH', $table, $filter, $changes, [
            'Prefer: return=representation',
        ]);
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : null;
    }

    /**
     * @param array<string, string> $filter
     */
    public function delete(string $table, array $filter): bool
    {
        $rows = $this->request('DELETE', $table, $filter, null, [
            'Prefer: return=representation',
        ]);
        return is_array($rows) && count($rows) > 0;
    }

    public static function eq(string|int $value): string
    {
        return 'eq.' . $value;
    }

    /**
     * @param array<string, string> $query
     * @param array<string, mixed>|null $body
     * @param string[] $extraHeaders
     * @return array<int|string, mixed>
     */
    private function request(string $method, string $table, array $query, ?array $body, array $extraHeaders): array
    {
        if ($this->restBaseUrl === '') {
            throw new RuntimeException('Chưa cấu hình SUPABASE_URL.');
        }

        // Chọn khóa phù hợp: nếu .env có SECRET_KEY thì dùng server key;
        // ngược lại dùng PUBLISHABLE_KEY công khai + JWT của người dùng (bảo vệ bằng RLS).
        if ($this->secretKey !== '') {
            $apiKey = $this->secretKey;
            $bearer = $this->secretKey;
        } else {
            $apiKey = $this->publishableKey;
            $bearer = SupabaseAuth::accessToken() ?? $this->publishableKey;
        }

        if ($apiKey === '') {
            throw new RuntimeException('Thiếu khóa kết nối Supabase (SUPABASE_PUBLISHABLE_KEY hoặc SUPABASE_SECRET_KEY).');
        }

        $endpoint = $this->restBaseUrl . '/' . rawurlencode($table);
        if ($query !== []) {
            $pairs = [];
            foreach ($query as $k => $v) {
                $pairs[] = rawurlencode((string) $k) . '=' . rawurlencode((string) $v);
            }
            $endpoint .= '?' . implode('&', $pairs);
        }

        $headers = array_merge([
            'apikey: ' . $apiKey,
            'Authorization: Bearer ' . $bearer,
            'Accept: application/json',
        ], $extraHeaders);

        $ch = curl_init($endpoint);
        if ($ch === false) {
            throw new RuntimeException('Không thể khởi tạo cURL để kết nối Supabase.');
        }

        $opts = [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TCP_KEEPALIVE => 1,
        ];

        if ($body !== null) {
            $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $headers[] = 'Content-Type: application/json; charset=UTF-8';
            $opts[CURLOPT_HTTPHEADER] = $headers;
            $opts[CURLOPT_POSTFIELDS] = $json;
        }

        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('Lỗi kết nối mạng tới Supabase: ' . $curlErr);
        }

        if ($httpCode >= 400) {
            $decodedErr = json_decode((string) $response, true);
            $msg = is_array($decodedErr)
                ? (string) ($decodedErr['message'] ?? $decodedErr['hint'] ?? $decodedErr['error'] ?? $response)
                : (string) $response;
            throw new RuntimeException("Supabase REST HTTP {$httpCode} ({$table}): {$msg}");
        }

        if (trim((string) $response) === '') {
            return [];
        }

        $decoded = json_decode((string) $response, true);
        return is_array($decoded) ? $decoded : [];
    }
}
