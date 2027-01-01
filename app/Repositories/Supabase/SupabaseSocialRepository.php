<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\Cache;
use App\Core\SupabaseClient;
use App\Repositories\Contracts\SocialRepositoryInterface;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class SupabaseSocialRepository implements SocialRepositoryInterface
{
    private const LEADERBOARD_TTL = 300;
    private const COMMENTS_TTL = 300;
    private SupabaseClient $client;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    public static function clearLeaderboardCache(): void
    {
        Cache::forgetByPrefix('social.lb.');
        $uid = $_SESSION['auth_user_id'] ?? null;
        if (is_string($uid) && $uid !== '') {
            Cache::sessionForget('social.lb.' . $uid);
            Cache::sessionForget('social.friends.' . $uid);
            Cache::sessionForget('social.fq.' . $uid);
        }
    }

    /**
     * Tải song song Bảng xếp hạng + Bạn bè + Nhiệm vụ đồng đội trong 1 vòng mạng (curl_multi).
     */
    public function warmSocialPage(string $userId): void
    {
        $batch = [];
        $lbMissing = Cache::get('schema.missing.leaderboard_view') === true;
        $frMissing = Cache::get('schema.missing.friendships') === true;
        $fqMissing = Cache::get('schema.missing.friend_quests') === true;

        if (!Cache::sessionHas('social.lb.' . $userId) && !$lbMissing) {
            $batch['lb'] = [
                'table' => 'leaderboard_view',
                'query' => ['order' => 'weekly_xp.desc,xp_total.desc,id.asc', 'limit' => '50'],
            ];
        }
        if (!Cache::sessionHas('social.friends.' . $userId) && !$frMissing) {
            $batch['friends'] = [
                'table' => 'friendships',
                'query' => [
                    'or' => '(user_id.eq.' . $userId . ',friend_id.eq.' . $userId . ')',
                    'status' => SupabaseClient::eq('accepted'),
                    'order' => 'streak_days.desc,created_at.asc',
                    'limit' => '5',
                ],
            ];
        }
        if (!Cache::sessionHas('social.fq.' . $userId) && !$fqMissing) {
            $batch['fq'] = [
                'table' => 'friend_quests',
                'query' => [
                    'or' => '(user_a_id.eq.' . $userId . ',user_b_id.eq.' . $userId . ')',
                    'order' => 'created_at.desc',
                    'limit' => '1',
                ],
            ];
        }

        if ($batch === []) {
            return;
        }

        $res = $this->client->selectMany($batch);

        $profileMap = [];
        if (isset($res['lb']) && $res['lb'] !== []) {
            $members = [];
            foreach ($res['lb'] as $r) {
                $xpTotal = (int) ($r['xp_total'] ?? 0);
                $id = (string) ($r['id'] ?? '');
                if ($id !== '') {
                    $profileMap[$id] = $r;
                }
                $members[] = [
                    'user_id' => $id,
                    'name' => (string) ($r['name'] ?? 'Học viên'),
                    'avatar' => avatar_emoji_for_suit((string) ($r['avatar_suit_id'] ?? 'starter-owl')),
                    'cefr' => (string) ($r['cefr_level'] ?? 'TOPIK 1'),
                    'weekly_xp' => (int) ($r['weekly_xp'] ?? 0),
                    'xp_total' => $xpTotal,
                    'league_tier_code' => (string) ($r['league_tier_code'] ?? league_tier_for_xp($xpTotal)),
                ];
            }
            Cache::sessionSet('social.lb.' . $userId, $members, self::LEADERBOARD_TTL);
        }

        if (isset($res['friends'])) {
            $rows = $res['friends'];
            if ($rows === []) {
                Cache::sessionSet('social.friends.' . $userId, [], self::LEADERBOARD_TTL);
            } else {
                if ($profileMap === []) {
                    $profileMap = $this->fetchPublicProfilesMap();
                }
                $today = today_date();
                $friends = [];
                foreach ($rows as $row) {
                    $otherId = ((string) ($row['user_id'] ?? '') === $userId)
                        ? (string) ($row['friend_id'] ?? '')
                        : (string) ($row['user_id'] ?? '');
                    if ($otherId === '') {
                        continue;
                    }
                    $profile = $profileMap[$otherId] ?? null;
                    $lastNudged = (string) ($row['last_nudged_at'] ?? '');
                    $nudgedToday = $lastNudged !== '' && str_starts_with($lastNudged, $today);
                    $streakHistory = is_array($profile['streak_history'] ?? null) ? $profile['streak_history'] : [];
                    $studiedToday = !empty($profile['studied_today']) || in_array($today, $streakHistory, true);
                    $friends[] = [
                        'id' => (string) ($row['id'] ?? ''),
                        'friend_user_id' => $otherId,
                        'name' => (string) ($profile['name'] ?? 'Bạn học HanPlay'),
                        'avatar' => avatar_emoji_for_suit((string) ($profile['avatar_suit_id'] ?? 'starter-owl')),
                        'friend_streak_days' => (int) ($row['streak_days'] ?? 0),
                        'studied_today' => $studiedToday,
                        'nudged_today' => $nudgedToday,
                    ];
                }
                Cache::sessionSet('social.friends.' . $userId, $friends, self::LEADERBOARD_TTL);
            }
        }

        if (isset($res['fq'])) {
            $rows = $res['fq'];
            if (empty($rows[0]) || !is_array($rows[0])) {
                Cache::sessionSet('social.fq.' . $userId, null, self::LEADERBOARD_TTL);
            } else {
                if ($profileMap === []) {
                    $profileMap = $this->fetchPublicProfilesMap();
                }
                $q = $rows[0];
                $partnerId = ((string) ($q['user_a_id'] ?? '') === $userId)
                    ? (string) ($q['user_b_id'] ?? '')
                    : (string) ($q['user_a_id'] ?? '');
                $partner = $profileMap[$partnerId] ?? null;
                $daysLeft = 0;
                if (!empty($q['ends_at'])) {
                    try {
                        $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
                        $diff = (new DateTimeImmutable('now', $tz))->diff(new DateTimeImmutable((string) $q['ends_at']));
                        $daysLeft = $diff->invert ? 0 : max(0, (int) $diff->days);
                    } catch (Throwable) {
                        $daysLeft = 0;
                    }
                }
                Cache::sessionSet('social.fq.' . $userId, [
                    'id' => (string) ($q['id'] ?? ''),
                    'title' => (string) ($q['title'] ?? 'Nhiệm vụ đồng đội tuần này'),
                    'partner_name' => (string) ($partner['name'] ?? 'Đồng đội HanPlay'),
                    'partner_avatar' => avatar_emoji_for_suit((string) ($partner['avatar_suit_id'] ?? 'starter-owl')),
                    'current_xp' => (int) ($q['current_xp'] ?? 0),
                    'target_xp' => max(1, (int) ($q['target_xp'] ?? 300)),
                    'days_left' => $daysLeft,
                    'reward' => (string) ($q['reward'] ?? 'Nhân đôi XP (30 phút)'),
                    'completed' => (bool) ($q['completed'] ?? false),
                ], self::LEADERBOARD_TTL);
            }
        }
    }

    /**
     * Bảng xếp hạng tuần lấy trực tiếp từ học viên thật (league_opt_in = true), KHÔNG có bot ảo.
     * Cache ngắn 45s và ghi nhớ trạng thái leaderboard_view để không lặp lỗi 404 gây chậm.
     */
    public function leaderboard(int $limit = 50): array
    {
        $uid = is_string($_SESSION['auth_user_id'] ?? null) ? (string) $_SESSION['auth_user_id'] : 'anon';
        // Cache theo user (khi RLS chưa mở view) hoặc chia sẻ chung
        $all = Cache::sessionRemember('social.lb.' . $uid, self::LEADERBOARD_TTL, function (): array {
            $rows = [];
            $viewMissing = Cache::get('schema.missing.leaderboard_view') === true;

            if (!$viewMissing) {
                try {
                    $rows = $this->client->select('leaderboard_view', [
                        'order' => 'weekly_xp.desc,xp_total.desc,id.asc',
                        'limit' => '50',
                    ]);
                } catch (Throwable $e) {
                    if (str_contains($e->getMessage(), 'HTTP 404')) {
                        Cache::set('schema.missing.leaderboard_view', true, 120);
                    }
                    $rows = [];
                }
            }

            if ($rows === []) {
                try {
                    $rows = $this->client->select('users', [
                        'select' => 'id,name,avatar_suit_id,cefr_level,weekly_xp,xp_total,league_opt_in',
                        'league_opt_in' => 'eq.true',
                        'order' => 'weekly_xp.desc,xp_total.desc,id.asc',
                        'limit' => '50',
                    ]);
                } catch (Throwable) {
                    $rows = [];
                }
            }

            $members = [];
            foreach ($rows as $r) {
                $xpTotal = (int) ($r['xp_total'] ?? 0);
                $members[] = [
                    'user_id' => (string) ($r['id'] ?? ''),
                    'name' => (string) ($r['name'] ?? 'Học viên'),
                    'avatar' => avatar_emoji_for_suit((string) ($r['avatar_suit_id'] ?? 'starter-owl')),
                    'cefr' => (string) ($r['cefr_level'] ?? 'A1'),
                    'weekly_xp' => (int) ($r['weekly_xp'] ?? 0),
                    'xp_total' => $xpTotal,
                    'league_tier_code' => (string) ($r['league_tier_code'] ?? league_tier_for_xp($xpTotal)),
                ];
            }
            return $members;
        });

        return array_slice($all, 0, max(1, $limit));
    }

    /**
     * Danh sách bạn bè thật của người dùng (tối đa 5 bạn) từ bảng public.friendships.
     */
    public function friendsForUser(string $userId): array
    {
        if (Cache::get('schema.missing.friendships') === true) {
            return [];
        }

        return Cache::sessionRemember('social.friends.' . $userId, self::LEADERBOARD_TTL, function () use ($userId): array {
            try {
                $rows = $this->client->select('friendships', [
                    'or' => '(user_id.eq.' . $userId . ',friend_id.eq.' . $userId . ')',
                    'status' => SupabaseClient::eq('accepted'),
                    'order' => 'streak_days.desc,created_at.asc',
                    'limit' => '5',
                ]);
            } catch (Throwable $e) {
                if (str_contains($e->getMessage(), 'HTTP 404')) {
                    Cache::set('schema.missing.friendships', true, 120);
                }
                return [];
            }

            if ($rows === []) {
                return [];
            }

            $profileMap = $this->fetchPublicProfilesMap();
            $today = today_date();
            $friends = [];

            foreach ($rows as $row) {
                $otherId = ((string) ($row['user_id'] ?? '') === $userId)
                    ? (string) ($row['friend_id'] ?? '')
                    : (string) ($row['user_id'] ?? '');
                if ($otherId === '') {
                    continue;
                }
                $profile = $profileMap[$otherId] ?? null;
                $lastNudged = (string) ($row['last_nudged_at'] ?? '');
                $nudgedToday = $lastNudged !== '' && str_starts_with($lastNudged, $today);
                $streakHistory = is_array($profile['streak_history'] ?? null) ? $profile['streak_history'] : [];
                $studiedToday = !empty($profile['studied_today']) || in_array($today, $streakHistory, true);

                $friends[] = [
                    'id' => (string) ($row['id'] ?? ''),
                    'friend_user_id' => $otherId,
                    'name' => (string) ($profile['name'] ?? 'Bạn học EngPlay'),
                    'avatar' => avatar_emoji_for_suit((string) ($profile['avatar_suit_id'] ?? 'starter-owl')),
                    'friend_streak_days' => (int) ($row['streak_days'] ?? 0),
                    'studied_today' => $studiedToday,
                    'nudged_today' => $nudgedToday,
                ];
            }

            return $friends;
        });
    }

    public function addFriendByEmail(string $userId, string $friendEmail): array
    {
        $needle = strtolower(trim($friendEmail));
        if ($needle === '' || !filter_var($needle, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Vui lòng nhập email hợp lệ của bạn học.'];
        }

        // Khi người dùng chủ động bấm Kết bạn, xóa cờ thiếu schema để thử lại ngay
        Cache::forget('schema.missing.friendships');
        Cache::forget('schema.missing.friend_quests');
        Cache::forget('schema.missing.leaderboard_view');

        $existing = $this->friendsForUser($userId);
        if (count($existing) >= 5) {
            return ['ok' => false, 'message' => 'Bạn đã đạt giới hạn tối đa 5 người bạn đồng hành.'];
        }

        $target = null;
        try {
            $res = $this->client->rpc('find_friend_by_email', ['target_email' => $needle]);
            if (is_array($res) && isset($res[0]) && is_array($res[0])) {
                $target = $res[0];
            }
        } catch (Throwable) {
            try {
                $target = $this->client->findOne('users', ['email' => 'ilike.' . $needle]);
            } catch (Throwable) {
                return ['ok' => false, 'message' => 'Tính năng kết bạn cần chạy file database/upgrade_v2_real_db.sql 1 lần trong Supabase SQL Editor.'];
            }
        }

        if ($target === null || empty($target['id'])) {
            return ['ok' => false, 'message' => 'Không tìm thấy học viên nào với email "' . $needle . '".'];
        }

        $targetId = (string) $target['id'];
        if ($targetId === $userId) {
            return ['ok' => false, 'message' => 'Bạn không thể tự kết bạn với chính mình.'];
        }

        foreach ($existing as $fr) {
            if (($fr['friend_user_id'] ?? '') === $targetId) {
                return ['ok' => false, 'message' => 'Bạn và ' . ($target['name'] ?? 'người này') . ' đã kết bạn rồi.'];
            }
        }

        try {
            $this->client->insert('friendships', [
                'id' => id_generate('fr'),
                'user_id' => $userId,
                'friend_id' => $targetId,
                'status' => 'accepted',
                'streak_days' => 1,
                'last_nudged_at' => null,
                'created_at' => now_iso(),
            ]);

            if ($this->activeFriendQuestForUser($userId) === null) {
                $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
                $now = new DateTimeImmutable('now', $tz);
                $endsAt = $now->modify('+7 days')->format(\DateTimeInterface::ATOM);
                try {
                    $this->client->insert('friend_quests', [
                        'id' => id_generate('fq'),
                        'user_a_id' => $userId,
                        'user_b_id' => $targetId,
                        'title' => 'Cùng nhau cán mốc 300 XP tuần này',
                        'current_xp' => 0,
                        'target_xp' => 300,
                        'reward' => 'Nhân đôi XP (30 phút) + Huy hiệu Đồng đội',
                        'week_start' => today_date(),
                        'ends_at' => $endsAt,
                        'completed' => false,
                        'created_at' => now_iso(),
                    ]);
                } catch (Throwable) {
                }
            }

            self::clearLeaderboardCache();
            return ['ok' => true, 'message' => 'Đã kết bạn cùng ' . (string) ($target['name'] ?? 'bạn học') . '!'];
        } catch (Throwable) {
            return ['ok' => false, 'message' => 'Không thể lưu kết bạn. Vui lòng đảm bảo đã chạy database/upgrade_v2_real_db.sql trên Supabase.'];
        }
    }

    public function nudgeFriend(string $userId, string $friendshipId): ?string
    {
        if ($friendshipId === '') {
            return null;
        }
        try {
            $row = $this->client->findOne('friendships', ['id' => SupabaseClient::eq($friendshipId)]);
            if ($row === null) {
                return null;
            }
            if (($row['user_id'] ?? '') !== $userId && ($row['friend_id'] ?? '') !== $userId) {
                return null;
            }
            $this->client->update('friendships', ['id' => SupabaseClient::eq($friendshipId)], [
                'last_nudged_at' => now_iso(),
            ]);
            Cache::sessionForget('social.friends.' . $userId);
            $otherId = ((string) $row['user_id'] === $userId) ? (string) $row['friend_id'] : (string) $row['user_id'];
            $profiles = $this->fetchPublicProfilesMap();
            return (string) ($profiles[$otherId]['name'] ?? 'bạn học');
        } catch (Throwable) {
            return null;
        }
    }

    public function activeFriendQuestForUser(string $userId): ?array
    {
        if (Cache::get('schema.missing.friend_quests') === true) {
            return null;
        }

        return Cache::sessionRemember('social.fq.' . $userId, self::LEADERBOARD_TTL, function () use ($userId): ?array {
            try {
                $rows = $this->client->select('friend_quests', [
                    'or' => '(user_a_id.eq.' . $userId . ',user_b_id.eq.' . $userId . ')',
                    'order' => 'created_at.desc',
                    'limit' => '1',
                ]);
            } catch (Throwable $e) {
                if (str_contains($e->getMessage(), 'HTTP 404')) {
                    Cache::set('schema.missing.friend_quests', true, 120);
                }
                return null;
            }

            if (empty($rows[0]) || !is_array($rows[0])) {
                return null;
            }

            $q = $rows[0];
            $partnerId = ((string) ($q['user_a_id'] ?? '') === $userId)
                ? (string) ($q['user_b_id'] ?? '')
                : (string) ($q['user_a_id'] ?? '');
            $profiles = $this->fetchPublicProfilesMap();
            $partner = $profiles[$partnerId] ?? null;

            $daysLeft = 0;
            if (!empty($q['ends_at'])) {
                try {
                    $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
                    $diff = (new DateTimeImmutable('now', $tz))->diff(new DateTimeImmutable((string) $q['ends_at']));
                    $daysLeft = $diff->invert ? 0 : max(0, (int) $diff->days);
                } catch (Throwable) {
                    $daysLeft = 0;
                }
            }

            return [
                'id' => (string) ($q['id'] ?? ''),
                'title' => (string) ($q['title'] ?? 'Nhiệm vụ đồng đội tuần này'),
                'partner_name' => (string) ($partner['name'] ?? 'Đồng đội EngPlay'),
                'partner_avatar' => avatar_emoji_for_suit((string) ($partner['avatar_suit_id'] ?? 'starter-owl')),
                'current_xp' => (int) ($q['current_xp'] ?? 0),
                'target_xp' => max(1, (int) ($q['target_xp'] ?? 300)),
                'days_left' => $daysLeft,
                'reward' => (string) ($q['reward'] ?? 'Nhân đôi XP (30 phút)'),
                'completed' => (bool) ($q['completed'] ?? false),
            ];
        });
    }

    public function addFriendQuestXp(string $userId, int $xpEarned): void
    {
        if ($xpEarned <= 0 || Cache::get('schema.missing.friend_quests') === true) {
            return;
        }
        try {
            $rows = $this->client->select('friend_quests', [
                'or' => '(user_a_id.eq.' . $userId . ',user_b_id.eq.' . $userId . ')',
                'completed' => 'eq.false',
                'order' => 'created_at.desc',
                'limit' => '1',
            ]);
            if (empty($rows[0]['id'])) {
                return;
            }
            $q = $rows[0];
            $target = max(1, (int) ($q['target_xp'] ?? 300));
            $nextXp = min($target, ((int) ($q['current_xp'] ?? 0)) + $xpEarned);
            $this->client->update('friend_quests', ['id' => SupabaseClient::eq((string) $q['id'])], [
                'current_xp' => $nextXp,
                'completed' => $nextXp >= $target,
            ]);
            Cache::sessionForget('social.fq.' . $userId);
        } catch (Throwable $e) {
            if (str_contains($e->getMessage(), 'HTTP 404')) {
                Cache::set('schema.missing.friend_quests', true, 120);
            }
        }
    }

    public function commentsForExercise(string $exerciseId): array
    {
        return $this->client->select('comments', [
            'exercise_id' => SupabaseClient::eq($exerciseId),
            'order' => 'created_at.asc,id.asc',
        ]);
    }

    /**
     * Tải toàn bộ bình luận của nhiều câu hỏi từ cache L2 (TTL 5 phút, xóa ngay khi đăng bình luận mới).
     *
     * @param string[] $exerciseIds
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function commentsGroupedByExercises(array $exerciseIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('strval', $exerciseIds))));
        if ($ids === []) {
            return [];
        }

        $allByEx = Cache::remember('social.comments.all', self::COMMENTS_TTL, function (): array {
            $rows = $this->client->select('comments', [
                'order' => 'created_at.asc,id.asc',
                'limit' => '500',
            ]);
            $grouped = [];
            foreach ($rows as $row) {
                $exId = (string) ($row['exercise_id'] ?? '');
                if ($exId !== '') {
                    $grouped[$exId][] = $row;
                }
            }
            return $grouped;
        });

        $out = [];
        foreach ($ids as $id) {
            if (isset($allByEx[$id])) {
                $out[$id] = $allByEx[$id];
            }
        }
        return $out;
    }

    public function addComment(array $data): array
    {
        $parentId = isset($data['parent_id']) && $data['parent_id'] !== '' ? (string) $data['parent_id'] : null;
        $inserted = $this->client->insert('comments', [
            'id' => (string) ($data['id'] ?? id_generate('cmt')),
            'exercise_id' => (string) ($data['exercise_id'] ?? ''),
            'parent_id' => $parentId,
            'user_id' => (string) ($data['user_id'] ?? ''),
            'user_name' => (string) ($data['user_name'] ?? 'Học viên'),
            'user_avatar' => (string) ($data['user_avatar'] ?? '🦉'),
            'body' => (string) ($data['body'] ?? ''),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        Cache::forget('social.comments.all');
        return $inserted;
    }

    public function allErrorReports(): array
    {
        return Cache::remember('admin.error_reports', 120, function (): array {
            return $this->client->select('error_reports', [
                'order' => 'created_at.desc,id.asc',
                'limit' => '100',
            ]);
        });
    }

    public function addErrorReport(array $data): array
    {
        $now = (string) ($data['created_at'] ?? now_iso());
        $inserted = $this->client->insert('error_reports', [
            'id' => (string) ($data['id'] ?? id_generate('rep')),
            'exercise_id' => (string) ($data['exercise_id'] ?? ''),
            'user_id' => (string) ($data['user_id'] ?? ''),
            'user_name' => (string) ($data['user_name'] ?? 'Học viên'),
            'reason' => (string) ($data['reason'] ?? ''),
            'detail' => (string) ($data['detail'] ?? ''),
            'status' => in_array($data['status'] ?? 'open', ['open', 'resolved'], true) ? $data['status'] : 'open',
            'admin_note' => (string) ($data['admin_note'] ?? ''),
            'created_at' => $now,
            'updated_at' => (string) ($data['updated_at'] ?? $now),
        ]);
        Cache::forget('admin.error_reports');
        return $inserted;
    }

    public function updateErrorReport(string $id, array $changes): ?array
    {
        $payload = [];
        foreach (['status', 'admin_note', 'updated_at'] as $col) {
            if (array_key_exists($col, $changes)) {
                $payload[$col] = (string) $changes[$col];
            }
        }
        $updated = $this->client->update('error_reports', ['id' => SupabaseClient::eq($id)], $payload);
        Cache::forget('admin.error_reports');
        return $updated;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function fetchPublicProfilesMap(): array
    {
        $map = [];
        if (Cache::get('schema.missing.leaderboard_view') !== true) {
            try {
                $rows = $this->client->select('leaderboard_view', ['limit' => '200']);
                foreach ($rows as $r) {
                    if (!empty($r['id'])) {
                        $map[(string) $r['id']] = $r;
                    }
                }
                return $map;
            } catch (Throwable) {
            }
        }
        try {
            $rows = $this->client->select('users', [
                'select' => 'id,name,avatar_suit_id,cefr_level,weekly_xp,xp_total,streak_history',
                'limit' => '200',
            ]);
            foreach ($rows as $r) {
                if (!empty($r['id'])) {
                    $map[(string) $r['id']] = $r;
                }
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }
}
