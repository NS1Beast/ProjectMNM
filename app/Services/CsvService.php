<?php

declare(strict_types=1);

namespace App\Services;

final class CsvService
{
    /**
     * Đọc nội dung CSV UTF-8 (tự loại bỏ UTF-8 BOM nếu có) thành mảng associative theo dòng tiêu đề.
     *
     * @return array{headers: string[], rows: array<int, array<string, string>>}
     */
    public function parse(string $csvContent): array
    {
        // Loại bỏ UTF-8 BOM
        if (str_starts_with($csvContent, "\xEF\xBB\xBF")) {
            $csvContent = substr($csvContent, 3);
        }
        $csvContent = str_replace(["\r\n", "\r"], "\n", $csvContent);

        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return ['headers' => [], 'rows' => []];
        }
        fwrite($stream, $csvContent);
        rewind($stream);

        $headers = [];
        $rows = [];
        $lineIndex = 0;

        while (($cols = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            // Bỏ qua dòng trống
            $nonEmpty = array_filter($cols, static fn ($v) => trim((string) $v) !== '');
            if ($nonEmpty === []) {
                continue;
            }
            if ($lineIndex === 0) {
                $headers = array_map(static fn ($h) => strtolower(trim((string) $h)), $cols);
                $lineIndex++;
                continue;
            }

            $assoc = [];
            foreach ($headers as $i => $key) {
                if ($key === '') {
                    continue;
                }
                $assoc[$key] = trim((string) ($cols[$i] ?? ''));
            }
            $rows[] = $assoc;
            $lineIndex++;
        }

        fclose($stream);
        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * Xuất mảng dữ liệu thành chuỗi CSV có UTF-8 BOM (mở bằng Excel không lỗi tiếng Việt / Hàn / Nhật).
     *
     * @param string[] $headers
     * @param array<int, array<int, string>> $rows
     */
    public function generateWithBom(array $headers, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return "\xEF\xBB\xBF";
        }
        fputcsv($stream, $headers, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($stream, $row, ',', '"', '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return "\xEF\xBB\xBF" . $csv;
    }
}
