<?php

declare(strict_types=1);

namespace App\Core;

use CurlHandle;
use RuntimeException;

/**
 * Supabase PostgREST HTTPS Client tối ưu hiệu năng cao (PHP cURL thuần — không cần pdo_pgsql):
 *  - Tái sử dụng kết nối TCP + TLS 1.3 (Keep-Alive + HTTP/2 + IPv4-first + nén gzip/br)
 *    thay vì bắt tay TLS lại từ đầu ở mỗi câu truy vấn.
 *  - Hỗ trợ `selectMany()` thực thi song song nhiều truy vấn REST cùng lúc bằng `curl_multi`.
 *  - Hỗ trợ cả 2 chế độ khóa an toàn: Publishable Key + RLS JWT (mặc định) và Secret Key (.env).
 */
final class SupabaseClient
{
    private string $restBaseUrl;
    private string $publishableKey;
    private string $secretKey;
    private int $timeout;

    /** @var CurlHandle|null Giữ kết nối Keep-Alive xuyên suốt cùng 1 PHP request */
    private static ?CurlHandle $sharedHandle = null;

    /** @var array<string, mixed>|null Cache cấu hình config/supabase.php trong memory */
    private static ?array $cachedConfig = null;

    public function __construct(?string $url = null, ?string $secretKey = null, ?int $timeout = null)
    {
        $cfg = self::loadConfig();
        $base = rtrim(trim($url ?? (string) ($cfg['url'] ?? '')), '/');
        $this->restBaseUrl = $base !== '' ? ($base . '/rest/v1') : '';
        $this->publishableKey = (string) ($cfg['publishable_key'] ?? '');
        $this->secretKey = $secretKey !== null ? trim($secretKey) : (string) ($cfg['secret_key'] ?? '');
        $this->timeout = $timeout ?? (int) ($cfg['timeout'] ?? 10);
    }

    /**
     * @return array<string, mixed>
     */
    private static function loadConfig(): array
    {
        if (self::$cachedConfig === null) {
            self::$cachedConfig = require app_base_dir() . '/config/supabase.php';
        }
        return self::$cachedConfig;
    }

    public static function isConfigured(): bool
    {
        if (!function_exists('curl_init')) {
            return false;
        }
        $cfg = self::loadConfig();
        $url = (string) ($cfg['url'] ?? '');
        $hasKey = !empty($cfg['secret_key']) || !empty($cfg['publishable_key']);
        return $url !== '' && $hasKey && (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'));
    }

    public static function keyMode(): string
    {
        $cfg = self::loadConfig();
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
     * Đọc theo phân trang PostgREST Range (vượt giới hạn 1.000 dòng mặc định của Supabase).
     *
     * @param array<string, string> $query
     * @return array<int, array<string, mixed>>
     */
    public function selectWithRange(string $table, array $query, int $from, int $to): array
    {
        if (!isset($query['select'])) {
            $query['select'] = '*';
        }
        $result = $this->request('GET', $table, $query, null, [
            'Range-Unit: items',
            'Range: ' . max(0, $from) . '-' . max($from, $to),
        ]);
        return is_array($result) ? $result : [];
    }

    /**
     * Đếm chính xác tổng số dòng của một bảng bằng Content-Range (chỉ tải 1 cột tối thiểu).
     *
     * @param array<string, string> $query
     */
    public function countRows(string $table, array $query = []): int
    {
        $query['select'] = 'id';
        $endpoint = $this->buildEndpoint($table, $query);
        [$apiKey, $bearer] = $this->resolveAuthHeaders();
        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $ch = curl_init($endpoint);
            if ($ch === false) {
                return 0;
            }
            $contentRange = '';
            curl_setopt_array($ch, [
                CURLOPT_CUSTOMREQUEST => 'HEAD',
                CURLOPT_NOBODY => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => min(8, $this->timeout),
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER => [
                    'apikey: ' . $apiKey,
                    'Authorization: Bearer ' . $bearer,
                    'Prefer: count=exact',
                ],
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_HEADERFUNCTION => static function ($curl, string $header) use (&$contentRange): int {
                    if (stripos($header, 'content-range:') === 0) {
                        $contentRange = trim(substr($header, 14));
                    }
                    return strlen($header);
                },
            ]);
            $ok = curl_exec($ch);
            curl_close($ch);
            if ($ok !== false && preg_match('#/(\d+)$#', $contentRange, $m)) {
                return (int) $m[1];
            }
            if ($attempt < 2) {
                usleep(120000);
            }
        }
        return 0;
    }

    /**
     * Thực thi SONG SONG nhiều truy vấn GET cùng lúc qua curl_multi_init().
     * Giảm thời gian tải lạnh nhiều bảng từ N × RTT xuống chỉ còn ~1 × RTT.
     *
     * @param array<string, array{table: string, query?: array<string, string>}> $batch
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function selectMany(array $batch): array
    {
        if ($batch === []) {
            return [];
        }
        if (count($batch) === 1) {
            $key = array_key_first($batch);
            $item = $batch[$key];
            return [$key => $this->select($item['table'], $item['query'] ?? [])];
        }

        [$apiKey, $bearer] = $this->resolveAuthHeaders();
        $baseHeaders = [
            'apikey: ' . $apiKey,
            'Authorization: Bearer ' . $bearer,
            'Accept: application/json',
        ];

        $mh = curl_multi_init();

        /** @var array<string, CurlHandle> $handles */
        $handles = [];
        foreach ($batch as $key => $spec) {
            $table = (string) $spec['table'];
            $query = is_array($spec['query'] ?? null) ? $spec['query'] : [];
            if (!isset($query['select'])) {
                $query['select'] = '*';
            }
            $endpoint = $this->buildEndpoint($table, $query);

            $ch = curl_init();
            if ($ch === false) {
                continue;
            }
            curl_setopt_array($ch, [
                CURLOPT_URL => $endpoint,
                CURLOPT_CUSTOMREQUEST => 'GET',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => min(10, $this->timeout),
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER => $baseHeaders,
                CURLOPT_ENCODING => '',
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_TCP_NODELAY => 1,
                CURLOPT_TCP_KEEPALIVE => 1,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$key] = $ch;
        }

        $running = 0;
        do {
            $status = curl_multi_exec($mh, $running);
            if ($running > 0) {
                curl_multi_select($mh, 0.2);
            }
        } while ($running > 0 && $status === CURLM_OK);

        $results = [];
        $failedKeys = [];
        foreach ($handles as $key => $ch) {
            $body = curl_multi_getcontent($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errno = curl_errno($ch);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);

            if ($errno === 0 && $code >= 200 && $code < 300 && is_string($body) && trim($body) !== '') {
                $decoded = json_decode($body, true);
                $results[$key] = is_array($decoded) ? $decoded : [];
            } elseif ($errno !== 0 || $code === 0 || $code >= 500) {
                $failedKeys[] = $key;
                $results[$key] = [];
            } else {
                $results[$key] = [];
            }
        }

        curl_multi_close($mh);

        // Tự động thử lại 1 lần cho các truy vấn lẻ bị rớt gói/timeout mạng trong batch song song
        foreach ($failedKeys as $key) {
            try {
                $spec = $batch[$key];
                $results[$key] = $this->select((string) $spec['table'], is_array($spec['query'] ?? null) ? $spec['query'] : []);
            } catch (\Throwable) {
                $results[$key] = [];
            }
        }

        return $results;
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
     * Chèn hàng loạt nhiều dòng chỉ trong 1 yêu cầu HTTP POST duy nhất.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    public function insertMany(string $table, array $rows): array
    {
        if ($rows === []) {
            return [];
        }
        $inserted = $this->request('POST', $table, [], array_values($rows), [
            'Prefer: return=representation',
        ]);
        return is_array($inserted) ? $inserted : $rows;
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

    /**
     * Gọi hàm PostgreSQL RPC (POST /rest/v1/rpc/<function>).
     *
     * @param array<string, mixed> $params
     */
    public function rpc(string $function, array $params = []): mixed
    {
        return $this->request('POST', 'rpc/' . $function, [], $params, []);
    }

    public static function eq(string|int $value): string
    {
        return 'eq.' . $value;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveAuthHeaders(): array
    {
        if ($this->restBaseUrl === '') {
            throw new RuntimeException('Chưa cấu hình SUPABASE_URL.');
        }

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

        return [$apiKey, $bearer];
    }

    /**
     * @param array<string, string> $query
     */
    private function buildEndpoint(string $table, array $query): string
    {
        $path = str_starts_with($table, 'rpc/')
            ? 'rpc/' . rawurlencode(substr($table, 4))
            : rawurlencode($table);
        $endpoint = $this->restBaseUrl . '/' . $path;
        if ($query !== []) {
            $pairs = [];
            foreach ($query as $k => $v) {
                $pairs[] = rawurlencode((string) $k) . '=' . rawurlencode((string) $v);
            }
            $endpoint .= '?' . implode('&', $pairs);
        }
        return $endpoint;
    }

    /**
     * @param array<string, string> $query
     * @param array<string, mixed>|null $body
     * @param string[] $extraHeaders
     * @return array<int|string, mixed>
     */
    private function request(string $method, string $table, array $query, ?array $body, array $extraHeaders): array
    {
        [$apiKey, $bearer] = $this->resolveAuthHeaders();
        $endpoint = $this->buildEndpoint($table, $query);

        $headers = array_merge([
            'apikey: ' . $apiKey,
            'Authorization: Bearer ' . $bearer,
            'Accept: application/json',
            'Connection: keep-alive',
        ], $extraHeaders);

        $methodUpper = strtoupper($method);
        $maxAttempts = ($methodUpper === 'GET' || $methodUpper === 'HEAD') ? 3 : 2;
        $transientErrnos = [6, 7, 16, 28, 35, 52, 55, 56];

        $response = false;
        $httpCode = 0;
        $curlErr = '';

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $reqHeaders = $headers;
            // Tái sử dụng CurlHandle HTTP/1.1 Keep-Alive (tránh treo stream HTTP/2 trên Windows)
            if (self::$sharedHandle === null) {
                $ch = curl_init();
                if ($ch === false) {
                    throw new RuntimeException('Không thể khởi tạo cURL để kết nối Supabase.');
                }
                self::$sharedHandle = $ch;
            } else {
                curl_reset(self::$sharedHandle);
                $ch = self::$sharedHandle;
            }

            $opts = [
                CURLOPT_URL => $endpoint,
                CURLOPT_CUSTOMREQUEST => $methodUpper,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => min(10, $this->timeout),
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER => $reqHeaders,
                CURLOPT_ENCODING => '',
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_TCP_NODELAY => 1,
                CURLOPT_TCP_KEEPALIVE => 1,
                CURLOPT_FORBID_REUSE => false,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            ];

            if ($body !== null) {
                $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $reqHeaders[] = 'Content-Type: application/json; charset=UTF-8';
                $opts[CURLOPT_HTTPHEADER] = $reqHeaders;
                $opts[CURLOPT_POSTFIELDS] = $json;
            }

            curl_setopt_array($ch, $opts);
            $response = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErrno = curl_errno($ch);
            $curlErr = curl_error($ch);

            if ($response !== false && !($httpCode >= 502 && $httpCode <= 504 && $attempt < $maxAttempts)) {
                break;
            }

            // Đóng hẳn socket cũ bị treo/đứt trước khi thử lại
            curl_close($ch);
            self::$sharedHandle = null;

            $canRetry = ($attempt < $maxAttempts) && (
                ($response === false && in_array($curlErrno, $transientErrnos, true))
                || ($httpCode >= 502 && $httpCode <= 504)
            );
            if (!$canRetry) {
                break;
            }
            usleep($attempt * 150000);
        }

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
