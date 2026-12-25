<?php

declare(strict_types=1);

namespace App\Core;

use App\Repositories\RepositoryFactory;
use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;
    /** @var array<string, bool> */
    private static array $syncedUsers = [];

    public static function isConfigured(): bool
    {
        $url = trim((string) Env::get('DATABASE_URL', ''));
        if ($url !== '') {
            return true;
        }
        $host = trim((string) Env::get('DB_HOST', ''));
        $pass = trim((string) Env::get('DB_PASSWORD', ''));
        return $host !== '' && $pass !== '';
    }

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        if (!extension_loaded('pdo_pgsql')) {
            throw new RuntimeException('PHP chưa bật extension pdo_pgsql. Hãy bật extension=pdo_pgsql trong php.ini của Laragon.');
        }

        $config = self::resolveConnectionParams();
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $config['host'],
            $config['port'],
            $config['dbname'],
            $config['sslmode']
        );

        self::$pdo = new PDO($dsn, $config['user'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Tương thích hoàn toàn với cả Supabase Transaction Pooler (:6543) & Session Pooler (:5432)
            PDO::ATTR_EMULATE_PREPARES => true,
            // Tái sử dụng kết nối TLS giữa các lượt tải trang trên Apache giúp phản hồi tức thì
            PDO::ATTR_PERSISTENT => true,
            PDO::ATTR_TIMEOUT => 10,
        ]);

        return self::$pdo;
    }

    /**
     * @return array{host: string, port: int, dbname: string, user: string, password: string, sslmode: string}
     */
    public static function resolveConnectionParams(): array
    {
        $databaseUrl = trim((string) Env::get('DATABASE_URL', ''));
        if ($databaseUrl !== '') {
            $parts = parse_url($databaseUrl);
            if (!is_array($parts) || empty($parts['host'])) {
                throw new RuntimeException('DATABASE_URL trong .env không đúng định dạng URI PostgreSQL.');
            }
            $query = [];
            if (!empty($parts['query'])) {
                parse_str($parts['query'], $query);
            }
            return [
                'host' => (string) $parts['host'],
                'port' => (int) ($parts['port'] ?? 5432),
                'dbname' => ltrim((string) ($parts['path'] ?? '/postgres'), '/') ?: 'postgres',
                'user' => isset($parts['user']) ? rawurldecode((string) $parts['user']) : 'postgres',
                'password' => isset($parts['pass']) ? rawurldecode((string) $parts['pass']) : '',
                'sslmode' => (string) ($query['sslmode'] ?? Env::get('DB_SSLMODE', 'require')),
            ];
        }

        $host = trim((string) Env::get('DB_HOST', ''));
        if ($host === '') {
            throw new RuntimeException('Chưa cấu hình DATABASE_URL hoặc DB_HOST trong file .env.');
        }

        return [
            'host' => $host,
            'port' => (int) (Env::get('DB_PORT', '5432') ?: 5432),
            'dbname' => trim((string) Env::get('DB_DATABASE', 'postgres')) ?: 'postgres',
            'user' => trim((string) Env::get('DB_USERNAME', 'postgres')) ?: 'postgres',
            'password' => (string) Env::get('DB_PASSWORD', ''),
            'sslmode' => trim((string) Env::get('DB_SSLMODE', 'require')) ?: 'require',
        ];
    }

    /**
     * Đảm bảo user tồn tại trong public.users trước khi ghi bảng con có khóa ngoại user_id
     * (giúp Phần 1 hoạt động trơn tru ngay cả khi UserRepository đang chạy qua Session trước Phần 2).
     */
    public static function ensureUserExists(string $userId): void
    {
        if ($userId === '' || isset(self::$syncedUsers[$userId])) {
            return;
        }

        $pdo = self::pdo();
        $check = $pdo->prepare('SELECT 1 FROM public.users WHERE id = :id LIMIT 1');
        $check->execute([':id' => $userId]);
        if ($check->fetchColumn() !== false) {
            self::$syncedUsers[$userId] = true;
            return;
        }

        $user = RepositoryFactory::users()->findById($userId);
        if ($user === null) {
            $user = [
                'id' => $userId,
                'name' => 'Học viên EngPlay',
                'email' => $userId . '@engplay.local',
                'password' => '',
                'role' => 'learner',
            ];
        }

        $stmt = $pdo->prepare(
            'INSERT INTO public.users (
                id, name, email, password, role, cefr_level, cefr_score,
                xp_total, weekly_xp, streak_days, streak_freezes, perfect_weeks,
                daily_goal_minutes, daily_goal_srs, avatar_suit_id, unlocked_suits,
                league_opt_in, free_unlock_mode, placement_completed, xp_boost_until,
                streak_history, daily_quests, skills, created_at
            ) VALUES (
                :id, :name, :email, :password, :role, :cefr_level, :cefr_score,
                :xp_total, :weekly_xp, :streak_days, :streak_freezes, :perfect_weeks,
                :daily_goal_minutes, :daily_goal_srs, :avatar_suit_id, :unlocked_suits::jsonb,
                :league_opt_in, :free_unlock_mode, :placement_completed, :xp_boost_until,
                :streak_history::jsonb, :daily_quests::jsonb, :skills::jsonb, :created_at
            ) ON CONFLICT (id) DO NOTHING'
        );

        $stmt->execute([
            ':id' => (string) $user['id'],
            ':name' => (string) ($user['name'] ?? 'Học viên'),
            ':email' => (string) ($user['email'] ?? ($userId . '@engplay.local')),
            ':password' => (string) ($user['password'] ?? ''),
            ':role' => in_array($user['role'] ?? 'learner', ['learner', 'admin'], true) ? $user['role'] : 'learner',
            ':cefr_level' => (string) ($user['cefr_level'] ?? 'A1'),
            ':cefr_score' => (int) ($user['cefr_score'] ?? 15),
            ':xp_total' => (int) ($user['xp_total'] ?? 0),
            ':weekly_xp' => (int) ($user['weekly_xp'] ?? 0),
            ':streak_days' => (int) ($user['streak_days'] ?? 0),
            ':streak_freezes' => (int) ($user['streak_freezes'] ?? 1),
            ':perfect_weeks' => (int) ($user['perfect_weeks'] ?? 0),
            ':daily_goal_minutes' => (int) ($user['daily_goal_minutes'] ?? 15),
            ':daily_goal_srs' => (int) ($user['daily_goal_srs'] ?? 15),
            ':avatar_suit_id' => (string) ($user['avatar_suit_id'] ?? 'starter-owl'),
            ':unlocked_suits' => self::toJson($user['unlocked_suits'] ?? ['starter-owl']),
            ':league_opt_in' => self::toBool($user['league_opt_in'] ?? true),
            ':free_unlock_mode' => self::toBool($user['free_unlock_mode'] ?? false),
            ':placement_completed' => self::toBool($user['placement_completed'] ?? false),
            ':xp_boost_until' => !empty($user['xp_boost_until']) ? (string) $user['xp_boost_until'] : null,
            ':streak_history' => self::toJson($user['streak_history'] ?? []),
            ':daily_quests' => self::toJson($user['daily_quests'] ?? []),
            ':skills' => self::toJson($user['skills'] ?? new \stdClass()),
            ':created_at' => (string) ($user['created_at'] ?? now_iso()),
        ]);

        self::$syncedUsers[$userId] = true;
    }

    public static function toJson(mixed $value): string
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $value;
            }
        }
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function fromJson(mixed $value, array $default = []): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return $default;
    }

    public static function toBool(mixed $value): string
    {
        return !empty($value) ? 'true' : 'false';
    }
}
