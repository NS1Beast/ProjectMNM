<?php

declare(strict_types=1);

/**
 * Công cụ CLI tự động tạo 20 bảng (schema.sql) và nạp dữ liệu mẫu (seed.sql) lên Supabase PostgreSQL.
 * Cách chạy:
 *   php database/migrate.php            (chạy cả schema.sql + seed.sql)
 *   php database/migrate.php --schema   (chỉ tạo bảng)
 *   php database/migrate.php --seed     (chỉ nạp dữ liệu mẫu)
 */

use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Env;

$baseDir = dirname(__DIR__);
require_once $baseDir . '/app/Core/Autoloader.php';
Autoloader::register($baseDir);
Env::load($baseDir);
require_once $baseDir . '/app/Core/Helpers.php';

$args = array_slice($argv ?? [], 1);
$onlySchema = in_array('--schema', $args, true);
$onlySeed = in_array('--seed', $args, true);
$runSchema = !$onlySeed;
$runSeed = !$onlySchema;

$schemaPath = __DIR__ . '/schema.sql';
$seedPath = __DIR__ . '/seed.sql';
$rlsPath = __DIR__ . '/rls_policies.sql';

if (!is_file($schemaPath) || !is_file($seedPath)) {
    fwrite(STDERR, "[LỖI] Không tìm thấy database/schema.sql hoặc database/seed.sql.\n");
    exit(1);
}

$tables = [
    'users', 'units', 'lessons', 'exercises', 'grammar_rules',
    'system_vocab', 'custom_decks', 'custom_cards', 'srs_cards', 'user_progress',
    'user_mistakes', 'reading_passages', 'dictation_tracks', 'ipa_chart', 'stories',
    'radio_episodes', 'adventures', 'friendships', 'friend_quests', 'comments', 'error_reports',
];

$accessToken = trim((string) Env::get('SUPABASE_ACCESS_TOKEN', ''));
$supabaseUrl = trim((string) Env::get('SUPABASE_URL', ''));
$projectRef = '';
if (preg_match('#https?://([a-z0-9-]+)\.supabase\.co#i', $supabaseUrl, $m)) {
    $projectRef = $m[1];
}

if (Database::isConfigured()) {
    echo "=== Kết nối trực tiếp tới Supabase PostgreSQL qua PDO (pdo_pgsql) ===\n";
    try {
        $pdo = Database::pdo();
        if ($runSchema) {
            echo "-> Đang thực thi database/schema.sql (20 bảng + indexes)...\n";
            $pdo->exec((string) file_get_contents($schemaPath));
            echo "   [OK] Tạo cấu trúc 20 bảng thành công.\n";
            if (is_file($rlsPath)) {
                echo "-> Đang áp dụng database/rls_policies.sql (Row Level Security)...\n";
                $pdo->exec((string) file_get_contents($rlsPath));
                echo "   [OK] Đã bật RLS & chính sách bảo mật cho 20 bảng.\n";
            }
        }
        if ($runSeed) {
            echo "-> Đang thực thi database/seed.sql...\n";
            $pdo->exec((string) file_get_contents($seedPath));
            echo "   [OK] Nạp dữ liệu mẫu thành công.\n";
        }

        echo "\n=== Thống kê số bản ghi trên Supabase PostgreSQL (20 bảng) ===\n";
        foreach ($tables as $idx => $tbl) {
            $count = (int) $pdo->query('SELECT COUNT(*) FROM public.' . $tbl)->fetchColumn();
            printf("  %2d. %-20s : %d dòng\n", $idx + 1, $tbl, $count);
        }
        echo "\n[HOÀN TẤT] Cơ sở dữ liệu Supabase đã sẵn sàng hoạt động!\n";
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, "[LỖI KẾT NỐI PDO] " . $e->getMessage() . "\n");
        if ($accessToken === '' || $projectRef === '') {
            exit(1);
        }
        echo "-> Chuyển sang thử qua Supabase Management HTTPS API...\n";
    }
}

if ($accessToken !== '' && $projectRef !== '') {
    echo "=== Thực thi qua Supabase Management HTTPS API (project: {$projectRef}) ===\n";
    $runSqlViaApi = static function (string $sql) use ($projectRef, $accessToken): array {
        $ch = curl_init("https://api.supabase.com/v1/projects/{$projectRef}/database/query");
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode(['query' => $sql], JSON_UNESCAPED_UNICODE),
            CURLOPT_TIMEOUT => 60,
        ]);
        $resp = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($resp === false || $code >= 300) {
            throw new RuntimeException("HTTP {$code}: " . ($err !== '' ? $err : (string) $resp));
        }
        $decoded = json_decode((string) $resp, true);
        return is_array($decoded) ? $decoded : [];
    };

    try {
        if ($runSchema) {
            echo "-> Đang gửi database/schema.sql lên Supabase...\n";
            $runSqlViaApi((string) file_get_contents($schemaPath));
            echo "   [OK] Tạo cấu trúc 20 bảng thành công.\n";
            if (is_file($rlsPath)) {
                echo "-> Đang áp dụng database/rls_policies.sql (Row Level Security)...\n";
                $runSqlViaApi((string) file_get_contents($rlsPath));
                echo "   [OK] Đã bật RLS & chính sách bảo mật cho 20 bảng.\n";
            }
        }
        if ($runSeed) {
            echo "-> Đang gửi database/seed.sql lên Supabase...\n";
            $runSqlViaApi((string) file_get_contents($seedPath));
            echo "   [OK] Nạp dữ liệu mẫu thành công.\n";
        }

        $unionParts = [];
        foreach ($tables as $tbl) {
            $unionParts[] = "SELECT '{$tbl}' AS table_name, COUNT(*)::int AS row_count FROM public.{$tbl}";
        }
        $counts = $runSqlViaApi(implode(' UNION ALL ', $unionParts));
        echo "\n=== Thống kê số bản ghi trên Supabase (20 bảng) ===\n";
        foreach ($counts as $idx => $row) {
            printf("  %2d. %-20s : %d dòng\n", $idx + 1, (string) ($row['table_name'] ?? ''), (int) ($row['row_count'] ?? 0));
        }
        echo "\n[HOÀN TẤT] Cơ sở dữ liệu Supabase đã được khởi tạo thành công!\n";
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, "[LỖI MANAGEMENT API] " . $e->getMessage() . "\n");
        exit(1);
    }
}

fwrite(STDERR, <<<MSG
[THIẾU THÔNG TIN KẾT NỐI POSTGRESQL ĐỂ CHẠY DDL TỰ ĐỘNG]
Supabase Data API (SUPABASE_SECRET_KEY) không cho phép chạy lệnh CREATE TABLE từ xa.
Để tự động tạo 20 bảng & dữ liệu và kích hoạt 4 Postgres*Repository, hãy điền 1 trong 2 thông tin sau vào file .env:

  Cách 1 (Khuyên dùng - kết nối trực tiếp cho cả migrate lẫn web app):
    Mở https://supabase.com/dashboard/project/{$projectRef} -> Bấm nút "Connect" ở thanh trên cùng
    -> Chọn tab "ORMs" hoặc "Transaction pooler" / "Session pooler" -> Copy chuỗi URI dán vào .env:
    DATABASE_URL=postgresql://postgres.{$projectRef}:[MAT_KHAU_DB]@aws-0-ap-southeast-1.pooler.supabase.com:6543/postgres

  Sau đó chạy lại:
    php database/migrate.php

MSG);
exit(1);
