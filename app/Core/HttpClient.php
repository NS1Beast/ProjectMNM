<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class HttpClient
{
    public static function getJson(string $url, array $headers = []): array
    {
        [$status, $body] = self::request('GET', $url, '', $headers);
        return self::decodeJson($status, $body);
    }

    public static function postForm(string $url, array $fields, array $headers = []): array
    {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        [$status, $body] = self::request('POST', $url, http_build_query($fields, '', '&'), $headers);
        return self::decodeJson($status, $body);
    }

    public static function postRaw(string $url, string $body, array $headers): string
    {
        [$status, $response] = self::request('POST', $url, $body, $headers);
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('HTTP request failed with status ' . $status . '.');
        }
        return $response;
    }

    private static function decodeJson(int $status, string $body): array
    {
        $decoded = json_decode($body, true);
        if ($status < 200 || $status >= 300) {
            $detail = is_array($decoded)
                ? (string) ($decoded['error_description'] ?? $decoded['error']['message'] ?? $decoded['msg'] ?? $decoded['error'] ?? '')
                : '';
            $suffix = $detail !== '' ? ' (' . $detail . ')' : '';
            throw new RuntimeException('HTTP request failed with status ' . $status . $suffix . '.');
        }
        if (!is_array($decoded)) {
            throw new RuntimeException('Máy chủ trả về JSON không hợp lệ.');
        }
        return $decoded;
    }

    private static function request(string $method, string $url, string $body, array $headers): array
    {
        if (function_exists('curl_init')) {
            return self::curlRequest($method, $url, $body, $headers);
        }
        return self::streamRequest($method, $url, $body, $headers);
    }

    private static function curlRequest(string $method, string $url, string $body, array $headers): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('Không thể khởi tạo HTTP client.');
        }
        $opts = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_ENCODING => '',
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_TCP_NODELAY => 1,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_2_0,
        ];
        if (!in_array(strtoupper($method), ['GET', 'HEAD'], true) || $body !== '') {
            $opts[CURLOPT_POSTFIELDS] = $body;
        }
        curl_setopt_array($ch, $opts);
        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('HTTP request failed: ' . ($error !== '' ? $error : 'unknown error'));
        }
        return [$status, (string) $response];
    }

    private static function streamRequest(string $method, string $url, string $body, array $headers): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'ignore_errors' => true,
                'timeout' => 20,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            throw new RuntimeException('Không thể gọi HTTP endpoint.');
        }
        $status = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $line, $matches)) {
                $status = (int) $matches[1];
            }
        }
        return [$status, (string) $response];
    }
}
