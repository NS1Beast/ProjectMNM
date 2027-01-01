<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\Cache;
use App\Core\SupabaseClient;
use App\Repositories\Contracts\UserRepositoryInterface;

final class SupabaseUserRepository implements UserRepositoryInterface
{
    private const USER_TTL = 300;
    private SupabaseClient $client;
    /** @var array<string, ?array> */
    private static array $byIdCache = [];
    private static ?array $allCache = null;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    public static function clearCache(?string $userId = null): void
    {
        self::$byIdCache = [];
        self::$allCache = null;
        if ($userId !== null && $userId !== '') {
            Cache::sessionForget('user.' . $userId);
        }
        $authId = $_SESSION['auth_user_id'] ?? null;
        if (is_string($authId) && $authId !== '') {
            Cache::sessionForget('user.' . $authId);
        }
    }

    public function all(): array
    {
        if (self::$allCache !== null) {
            return self::$allCache;
        }
        $rows = $this->client->select('users', ['order' => 'created_at.asc']);
        self::$allCache = array_map([$this, 'hydrate'], $rows);
        foreach (self::$allCache as $u) {
            if (!empty($u['id'])) {
                self::$byIdCache[(string) $u['id']] = $u;
            }
        }
        return self::$allCache;
    }

    public function findById(string $id): ?array
    {
        if (array_key_exists($id, self::$byIdCache)) {
            return self::$byIdCache[$id];
        }

        // Dùng session cache ngắn (60s) cho người dùng đang đăng nhập (xóa ngay khi update/logout)
        if (($_SESSION['auth_user_id'] ?? null) === $id) {
            $cached = Cache::sessionGet('user.' . $id);
            if (is_array($cached)) {
                self::$byIdCache[$id] = $cached;
                return $cached;
            }
        }

        $row = $this->client->findOne('users', ['id' => SupabaseClient::eq($id)]);
        $hydrated = $row !== null ? $this->hydrate($row) : null;
        self::$byIdCache[$id] = $hydrated;
        if ($hydrated !== null && ($_SESSION['auth_user_id'] ?? null) === $id) {
            Cache::sessionSet('user.' . $id, $hydrated, self::USER_TTL);
        }
        return $hydrated;
    }

    public function findByEmail(string $email): ?array
    {
        $needle = strtolower(trim($email));
        if ($needle === '') {
            return null;
        }
        $row = $this->client->findOne('users', ['email' => 'ilike.' . $needle]);
        if ($row === null) {
            return null;
        }
        $hydrated = $this->hydrate($row);
        self::$byIdCache[(string) $hydrated['id']] = $hydrated;
        return $hydrated;
    }

    public function findByAuthUid(string $authUid): ?array
    {
        if ($authUid === '') {
            return null;
        }
        $row = $this->client->findOne('users', ['auth_uid' => SupabaseClient::eq($authUid)]);
        if ($row === null) {
            return null;
        }
        $hydrated = $this->hydrate($row);
        self::$byIdCache[(string) $hydrated['id']] = $hydrated;
        return $hydrated;
    }

    public function create(array $data): array
    {
        $payload = [
            'id' => (string) ($data['id'] ?? id_generate('u')),
            'auth_uid' => !empty($data['auth_uid']) ? (string) $data['auth_uid'] : null,
            'name' => (string) ($data['name'] ?? 'Học viên'),
            'email' => strtolower(trim((string) ($data['email'] ?? ''))),
            'password' => (string) ($data['password'] ?? ''),
            'role' => in_array($data['role'] ?? 'learner', ['learner', 'admin'], true) ? $data['role'] : 'learner',
            'cefr_level' => (string) ($data['cefr_level'] ?? 'TOPIK 1'),
            'cefr_score' => (int) ($data['cefr_score'] ?? 0),
            'xp_total' => (int) ($data['xp_total'] ?? 0),
            'weekly_xp' => (int) ($data['weekly_xp'] ?? 0),
            'streak_days' => (int) ($data['streak_days'] ?? 0),
            'streak_freezes' => (int) ($data['streak_freezes'] ?? 1),
            'perfect_weeks' => (int) ($data['perfect_weeks'] ?? 0),
            'daily_goal_minutes' => (int) ($data['daily_goal_minutes'] ?? 15),
            'daily_goal_srs' => (int) ($data['daily_goal_srs'] ?? 15),
            'avatar_suit_id' => (string) ($data['avatar_suit_id'] ?? 'starter-owl'),
            'unlocked_suits' => is_array($data['unlocked_suits'] ?? null) ? array_values($data['unlocked_suits']) : ['starter-owl'],
            'league_opt_in' => (bool) ($data['league_opt_in'] ?? true),
            'free_unlock_mode' => (bool) ($data['free_unlock_mode'] ?? false),
            'placement_completed' => (bool) ($data['placement_completed'] ?? false),
            'xp_boost_until' => !empty($data['xp_boost_until']) ? (string) $data['xp_boost_until'] : null,
            'streak_history' => is_array($data['streak_history'] ?? null) ? array_values($data['streak_history']) : [],
            'daily_quests' => is_array($data['daily_quests'] ?? null) ? array_values($data['daily_quests']) : [],
            'skills' => is_array($data['skills'] ?? null) ? $data['skills'] : new \stdClass(),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ];

        $inserted = $this->client->insert('users', $payload);
        $hydrated = $this->hydrate($inserted);
        self::clearCache((string) $hydrated['id']);
        return $hydrated;
    }

    public function update(string $id, array $changes): ?array
    {
        $allowed = [
            'name', 'email', 'password', 'role', 'cefr_level', 'cefr_score',
            'xp_total', 'weekly_xp', 'streak_days', 'streak_freezes', 'perfect_weeks',
            'daily_goal_minutes', 'daily_goal_srs', 'avatar_suit_id', 'unlocked_suits',
            'league_opt_in', 'free_unlock_mode', 'placement_completed', 'xp_boost_until',
            'streak_history', 'daily_quests', 'skills',
        ];
        $intCols = ['cefr_score', 'xp_total', 'weekly_xp', 'streak_days', 'streak_freezes', 'perfect_weeks', 'daily_goal_minutes', 'daily_goal_srs'];
        $boolCols = ['league_opt_in', 'free_unlock_mode', 'placement_completed'];

        $payload = [];
        foreach ($allowed as $col) {
            if (!array_key_exists($col, $changes)) {
                continue;
            }
            if (in_array($col, $intCols, true)) {
                $payload[$col] = (int) $changes[$col];
            } elseif (in_array($col, $boolCols, true)) {
                $payload[$col] = (bool) $changes[$col];
            } elseif ($col === 'xp_boost_until') {
                $payload[$col] = !empty($changes[$col]) ? (string) $changes[$col] : null;
            } else {
                $payload[$col] = $changes[$col];
            }
        }

        $row = $this->client->update('users', ['id' => SupabaseClient::eq($id)], $payload);
        self::clearCache($id);
        if ($row === null) {
            return null;
        }
        $hydrated = $this->hydrate($row);
        self::$byIdCache[$id] = $hydrated;
        if (($_SESSION['auth_user_id'] ?? null) === $id) {
            Cache::sessionSet('user.' . $id, $hydrated, self::USER_TTL);
        }
        return $hydrated;
    }

    private function hydrate(array $row): array
    {
        $row['cefr_score'] = (int) ($row['cefr_score'] ?? 0);
        $row['xp_total'] = (int) ($row['xp_total'] ?? 0);
        $row['weekly_xp'] = (int) ($row['weekly_xp'] ?? 0);
        $row['streak_days'] = (int) ($row['streak_days'] ?? 0);
        $row['streak_freezes'] = (int) ($row['streak_freezes'] ?? 1);
        $row['perfect_weeks'] = (int) ($row['perfect_weeks'] ?? 0);
        $row['daily_goal_minutes'] = (int) ($row['daily_goal_minutes'] ?? 15);
        $row['daily_goal_srs'] = (int) ($row['daily_goal_srs'] ?? 15);
        $row['league_opt_in'] = (bool) ($row['league_opt_in'] ?? true);
        $row['free_unlock_mode'] = (bool) ($row['free_unlock_mode'] ?? false);
        $row['placement_completed'] = (bool) ($row['placement_completed'] ?? false);
        $row['unlocked_suits'] = is_array($row['unlocked_suits'] ?? null) ? $row['unlocked_suits'] : ['starter-owl'];
        $row['streak_history'] = is_array($row['streak_history'] ?? null) ? $row['streak_history'] : [];
        $row['daily_quests'] = is_array($row['daily_quests'] ?? null) ? $row['daily_quests'] : [];
        $row['skills'] = is_array($row['skills'] ?? null) ? $row['skills'] : [];
        $row['league_tier_code'] = (string) ($row['league_tier_code'] ?? league_tier_for_xp($row['xp_total']));
        return $row;
    }
}
