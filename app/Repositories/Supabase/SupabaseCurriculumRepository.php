<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\Cache;
use App\Core\SupabaseClient;
use App\Repositories\Contracts\CurriculumRepositoryInterface;

final class SupabaseCurriculumRepository implements CurriculumRepositoryInterface
{
    private const TTL = 1800; // 30 phút (xóa ngay lập tức khi Admin thêm/sửa/xóa)
    private const USER_TTL = 300; // 5 phút (xóa ngay lập tức khi người dùng cập nhật)
    private SupabaseClient $client;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    public static function clearCache(): void
    {
        Cache::forget('curr.units');
        Cache::forget('curr.lessons');
        Cache::forget('curr.exercises');
        Cache::forget('curr.exercises.count');
        Cache::forget('curr.exercises.placement');
        Cache::forget('curr.grammar');
        Cache::forget('curr.grammar.counts');
        Cache::forgetByPrefix('curr.ex.');
    }

    /**
     * Tải song song Units (100), Lessons (500), Tiến độ học viên và (tùy chọn) Bảng xếp hạng
     * chỉ trong 1 vòng mạng (curl_multi).
     */
    public function warmCurriculum(?string $userId = null, bool $includeLeaderboard = false): void
    {
        $batch = [];
        if (!Cache::has('curr.units')) {
            $batch['units'] = ['table' => 'units', 'query' => ['order' => 'order_index.asc,id.asc', 'limit' => '200']];
        }
        if (!Cache::has('curr.lessons')) {
            $batch['lessons'] = ['table' => 'lessons', 'query' => ['order' => 'unit_id.asc,order_index.asc,id.asc', 'limit' => '1000']];
        }
        if ($userId !== null && $userId !== '' && Cache::sessionGet('progress.' . $userId) === null) {
            $batch['progress'] = [
                'table' => 'user_progress',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'updated_at.asc', 'limit' => '1000'],
            ];
        }
        $lbUid = ($userId !== null && $userId !== '') ? $userId : 'anon';
        if ($includeLeaderboard && Cache::sessionGet('social.lb.' . $lbUid) === null && Cache::get('schema.missing.leaderboard_view') !== true) {
            $batch['leaderboard'] = [
                'table' => 'leaderboard_view',
                'query' => ['order' => 'weekly_xp.desc,xp_total.desc,id.asc', 'limit' => '50'],
            ];
        }
        if ($batch === []) {
            return;
        }
        $res = $this->client->selectMany($batch);
        if (isset($res['units'])) {
            Cache::set('curr.units', array_map([$this, 'hydrateUnit'], $res['units']), self::TTL);
        }
        if (isset($res['lessons'])) {
            Cache::set('curr.lessons', array_map([$this, 'hydrateLesson'], $res['lessons']), self::TTL);
        }
        if (isset($res['progress']) && $userId !== null && $userId !== '') {
            $rows = array_map(static function (array $row): array {
                $row['best_accuracy'] = (int) ($row['best_accuracy'] ?? 0);
                $row['attempts'] = (int) ($row['attempts'] ?? 0);
                $row['legendary_completed'] = (bool) ($row['legendary_completed'] ?? false);
                return $row;
            }, $res['progress']);
            Cache::sessionSet('progress.' . $userId, $rows, self::USER_TTL);
        }
        if (isset($res['leaderboard']) && $res['leaderboard'] !== []) {
            $members = [];
            foreach ($res['leaderboard'] as $r) {
                $xpTotal = (int) ($r['xp_total'] ?? 0);
                $members[] = [
                    'user_id' => (string) ($r['id'] ?? ''),
                    'name' => (string) ($r['name'] ?? 'Học viên'),
                    'avatar' => avatar_emoji_for_suit((string) ($r['avatar_suit_id'] ?? 'starter-owl')),
                    'cefr' => (string) ($r['cefr_level'] ?? 'TOPIK 1'),
                    'weekly_xp' => (int) ($r['weekly_xp'] ?? 0),
                    'xp_total' => $xpTotal,
                    'league_tier_code' => (string) ($r['league_tier_code'] ?? league_tier_for_xp($xpTotal)),
                ];
            }
            Cache::sessionSet('social.lb.' . $lbUid, $members, self::USER_TTL);
        }
    }

    /**
     * Tải song song câu hỏi cho TOÀN BỘ 5 bài học trong cùng Chủ đề (Unit) + Ngữ pháp + Bình luận
     * chỉ trong 1 vòng mạng. Mở bài 2, 3, 4, 5 trong cùng chủ đề sẽ tốn < 5 ms!
     */
    public function warmLessonPlay(string $lessonId, ?string $unitId = null): void
    {
        $batch = [];
        $unitLessonIds = [];

        if (!Cache::has('curr.ex.les.' . $lessonId)) {
            if ($unitId !== null && $unitId !== '' && Cache::has('curr.lessons')) {
                foreach ($this->lessonsByUnit($unitId) as $l) {
                    if (!empty($l['id'])) {
                        $unitLessonIds[] = (string) $l['id'];
                    }
                }
            }
            if ($unitLessonIds === []) {
                $unitLessonIds = [$lessonId];
            }
            $batch['unit_exercises'] = [
                'table' => 'exercises',
                'query' => [
                    'lesson_id' => 'in.(' . implode(',', $unitLessonIds) . ')',
                    'order' => 'lesson_id.asc,order_index.asc,id.asc',
                    'limit' => '100',
                ],
            ];
        }

        if (!Cache::has('curr.grammar')) {
            $batch['grammar'] = ['table' => 'grammar_rules', 'query' => ['order' => 'id.asc']];
        }

        if (!Cache::has('social.comments.all')) {
            $batch['comments'] = [
                'table' => 'comments',
                'query' => ['order' => 'created_at.asc,id.asc', 'limit' => '500'],
            ];
        }

        if ($batch === []) {
            return;
        }

        $res = $this->client->selectMany($batch);

        if (isset($res['unit_exercises'])) {
            $grouped = [];
            foreach ($unitLessonIds as $lid) {
                $grouped[$lid] = [];
            }
            foreach ($res['unit_exercises'] as $row) {
                $hydrated = $this->hydrateExercise($row);
                $lid = (string) ($hydrated['lesson_id'] ?? '');
                if ($lid !== '') {
                    $grouped[$lid][] = $hydrated;
                }
                if (!empty($hydrated['id'])) {
                    Cache::set('curr.ex.id.' . $hydrated['id'], $hydrated, self::TTL);
                }
            }
            foreach ($grouped as $lid => $list) {
                Cache::set('curr.ex.les.' . $lid, $list, self::TTL);
            }
        }

        if (isset($res['grammar'])) {
            Cache::set('curr.grammar', array_map([$this, 'hydrateGrammar'], $res['grammar']), self::TTL);
        }

        if (isset($res['comments'])) {
            $byEx = [];
            foreach ($res['comments'] as $row) {
                $exId = (string) ($row['exercise_id'] ?? '');
                if ($exId !== '') {
                    $byEx[$exId][] = $row;
                }
            }
            Cache::set('social.comments.all', $byEx, self::USER_TTL);
        }
    }

    /**
     * Tải nhiều câu hỏi theo danh sách ID chỉ trong 1 truy vấn duy nhất (tránh N+1 khi mở Ôn lỗi sai).
     *
     * @param string[] $ids
     * @return array<string, array<string, mixed>>
     */
    public function exercisesByIds(array $ids): array
    {
        $clean = array_values(array_unique(array_filter(array_map('trim', $ids), static fn ($v) => $v !== '')));
        if ($clean === []) {
            return [];
        }

        $result = [];
        $missing = [];
        foreach ($clean as $id) {
            $cached = Cache::get('curr.ex.id.' . $id);
            if (is_array($cached)) {
                $result[$id] = $cached;
            } else {
                $missing[] = $id;
            }
        }

        if ($missing !== []) {
            $rows = $this->client->select('exercises', [
                'id' => 'in.(' . implode(',', $missing) . ')',
                'limit' => (string) max(1, count($missing)),
            ]);
            foreach ($rows as $row) {
                $hydrated = $this->hydrateExercise($row);
                $eid = (string) ($hydrated['id'] ?? '');
                if ($eid !== '') {
                    Cache::set('curr.ex.id.' . $eid, $hydrated, self::TTL);
                    $result[$eid] = $hydrated;
                }
            }
        }

        return $result;
    }

    /**
     * Tính số câu hỏi gắn thẻ cho từng quy tắc ngữ pháp trực tiếp từ Units & Lessons đã đệm (0 truy vấn thêm).
     * Tránh mở 20 kết nối TLS đồng thời tới Supabase dễ bị giới hạn băng thông/timeout.
     *
     * @param string[] $slugs
     * @return array<string, int>
     */
    public function grammarExerciseCounts(array $slugs): array
    {
        $clean = array_values(array_unique(array_filter(array_map('trim', $slugs), static fn ($v) => $v !== '')));
        if ($clean === []) {
            return [];
        }

        return Cache::remember('curr.grammar.counts', self::TTL, function () use ($clean): array {
            $sections = require app_base_dir() . '/config/curriculum_sections.php';
            $qPerChapter = [];
            foreach ($sections as $sec) {
                $qPerChapter[(int) ($sec['chapter'] ?? 1)] = (int) ($sec['questions_per_lesson'] ?? 5);
            }

            $lessonsPerUnit = [];
            foreach ($this->allLessons() as $l) {
                $uid = (string) ($l['unit_id'] ?? '');
                if ($uid !== '') {
                    $lessonsPerUnit[$uid] = ($lessonsPerUnit[$uid] ?? 0) + 1;
                }
            }

            $counts = array_fill_keys($clean, 0);
            foreach ($this->allUnits() as $unit) {
                $uid = (string) ($unit['id'] ?? '');
                $orderIdx = max(1, (int) ($unit['order_index'] ?? 1));
                $chNum = min(10, max(1, (int) ceil($orderIdx / 10)));
                $lesCount = $lessonsPerUnit[$uid] ?? 5;
                $exInUnit = $lesCount * ($qPerChapter[$chNum] ?? 5);
                foreach ((array) ($unit['grammar_slugs'] ?? []) as $slug) {
                    $s = (string) $slug;
                    if (array_key_exists($s, $counts)) {
                        $counts[$s] += $exInUnit;
                    }
                }
            }

            return $counts;
        });
    }

    // -------------------------------------------------------------------------
    // Units
    // -------------------------------------------------------------------------

    public function allUnits(): array
    {
        return Cache::remember('curr.units', self::TTL, function (): array {
            $rows = $this->client->select('units', ['order' => 'order_index.asc,id.asc', 'limit' => '200']);
            return array_map([$this, 'hydrateUnit'], $rows);
        });
    }

    public function findUnit(string $id): ?array
    {
        foreach ($this->allUnits() as $unit) {
            if (($unit['id'] ?? '') === $id) {
                return $unit;
            }
        }
        return null;
    }

    public function createUnit(array $data): array
    {
        $row = $this->client->insert('units', [
            'id' => (string) ($data['id'] ?? id_generate('unit')),
            'order_index' => (int) ($data['order_index'] ?? 1),
            'title' => (string) ($data['title'] ?? 'Chặng học mới'),
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            'niche_tag' => (string) ($data['niche_tag'] ?? 'daily_life'),
            'color' => (string) ($data['color'] ?? 'sky'),
            'emoji' => (string) ($data['emoji'] ?? '📘'),
            'guidebook_summary' => (string) ($data['guidebook_summary'] ?? ''),
            'key_phrases' => is_array($data['key_phrases'] ?? null) ? $data['key_phrases'] : [],
            'grammar_slugs' => is_array($data['grammar_slugs'] ?? null) ? $data['grammar_slugs'] : [],
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        Cache::forget('curr.units');
        return $this->hydrateUnit($row);
    }

    public function updateUnit(string $id, array $changes): ?array
    {
        $payload = $this->pick($changes, ['order_index', 'title', 'subtitle', 'cefr_level', 'niche_tag', 'color', 'emoji', 'guidebook_summary', 'key_phrases', 'grammar_slugs'], ['order_index']);
        $row = $this->client->update('units', ['id' => SupabaseClient::eq($id)], $payload);
        Cache::forget('curr.units');
        return $row !== null ? $this->hydrateUnit($row) : null;
    }

    public function deleteUnit(string $id): bool
    {
        self::clearCache();
        return $this->client->delete('units', ['id' => SupabaseClient::eq($id)]);
    }

    // -------------------------------------------------------------------------
    // Lessons
    // -------------------------------------------------------------------------

    public function allLessons(): array
    {
        return Cache::remember('curr.lessons', self::TTL, function (): array {
            $rows = $this->client->select('lessons', ['order' => 'unit_id.asc,order_index.asc,id.asc', 'limit' => '1000']);
            return array_map([$this, 'hydrateLesson'], $rows);
        });
    }

    public function lessonsByUnit(string $unitId): array
    {
        return array_values(array_filter(
            $this->allLessons(),
            static fn (array $l): bool => ($l['unit_id'] ?? '') === $unitId
        ));
    }

    public function findLesson(string $id): ?array
    {
        foreach ($this->allLessons() as $lesson) {
            if (($lesson['id'] ?? '') === $id) {
                return $lesson;
            }
        }
        return null;
    }

    public function createLesson(array $data): array
    {
        $row = $this->client->insert('lessons', [
            'id' => (string) ($data['id'] ?? id_generate('les')),
            'unit_id' => (string) ($data['unit_id'] ?? 'unit-01'),
            'order_index' => (int) ($data['order_index'] ?? 1),
            'title' => (string) ($data['title'] ?? 'Bài học mới'),
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            'xp_reward' => (int) ($data['xp_reward'] ?? 25),
            'estimated_minutes' => (int) ($data['estimated_minutes'] ?? 4),
            'icon' => (string) ($data['icon'] ?? '⭐'),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        Cache::forget('curr.lessons');
        return $this->hydrateLesson($row);
    }

    public function updateLesson(string $id, array $changes): ?array
    {
        $payload = $this->pick($changes, ['unit_id', 'order_index', 'title', 'subtitle', 'cefr_level', 'xp_reward', 'estimated_minutes', 'icon'], ['order_index', 'xp_reward', 'estimated_minutes']);
        $row = $this->client->update('lessons', ['id' => SupabaseClient::eq($id)], $payload);
        Cache::forget('curr.lessons');
        return $row !== null ? $this->hydrateLesson($row) : null;
    }

    public function deleteLesson(string $id): bool
    {
        Cache::forget('curr.lessons');
        Cache::forget('curr.exercises');
        return $this->client->delete('lessons', ['id' => SupabaseClient::eq($id)]);
    }

    // -------------------------------------------------------------------------
    // Exercises (Truy vấn có mục tiêu theo bài / ngữ pháp — tránh giới hạn 1.000 dòng PostgREST)
    // -------------------------------------------------------------------------

    public function allExercises(): array
    {
        return Cache::remember('curr.exercises', self::TTL, function (): array {
            $all = [];
            $pageSize = 1000;
            for ($offset = 0; $offset < 10000; $offset += $pageSize) {
                $chunk = $this->client->selectWithRange(
                    'exercises',
                    ['order' => 'lesson_id.asc,order_index.asc,id.asc'],
                    $offset,
                    $offset + $pageSize - 1
                );
                if ($chunk === []) {
                    break;
                }
                foreach ($chunk as $row) {
                    $all[] = $this->hydrateExercise($row);
                }
                if (count($chunk) < $pageSize) {
                    break;
                }
            }
            return $all;
        });
    }

    public function countExercises(): int
    {
        return (int) Cache::remember('curr.exercises.count', self::TTL, function (): int {
            return $this->client->countRows('exercises');
        });
    }

    public function hardestExercises(int $limit = 5): array
    {
        $key = 'admin.hardest_ex.' . $limit;
        return Cache::remember($key, 300, function () use ($limit): array {
            $rows = $this->client->select('exercises', [
                'order' => 'wrong_rate.desc,id.asc',
                'limit' => (string) max(1, min(30, $limit)),
            ]);
            return array_map([$this, 'hydrateExercise'], $rows);
        });
    }

    /**
     * Tải SONG SONG toàn bộ dữ liệu trang Quản trị Tổng quan (/admin) chỉ trong 1 vòng mạng duy nhất
     * (thay vì 7 truy vấn tuần tự từng cái dễ gây timeout!).
     *
     * @return array{learners: int, hardest: array, reports: array}
     */
    public function warmAdminDashboard(): array
    {
        $batch = [];
        if (!Cache::has('curr.units')) {
            $batch['units'] = ['table' => 'units', 'query' => ['order' => 'order_index.asc,id.asc', 'limit' => '200']];
        }
        if (!Cache::has('curr.lessons')) {
            $batch['lessons'] = ['table' => 'lessons', 'query' => ['order' => 'unit_id.asc,order_index.asc,id.asc', 'limit' => '1000']];
        }
        if (!Cache::has('curr.grammar')) {
            $batch['grammar'] = ['table' => 'grammar_rules', 'query' => ['order' => 'id.asc']];
        }
        if (!Cache::has('ctx.stories')) {
            $batch['stories'] = ['table' => 'stories', 'query' => ['order' => 'id.asc']];
        }
        if (!Cache::has('ctx.radios')) {
            $batch['radios'] = ['table' => 'radio_episodes', 'query' => ['order' => 'id.asc']];
        }
        if (!Cache::has('ctx.adventures')) {
            $batch['adventures'] = ['table' => 'adventures', 'query' => ['order' => 'id.asc']];
        }
        if (!Cache::has('admin.hardest_ex.5')) {
            $batch['hardest'] = ['table' => 'exercises', 'query' => ['order' => 'wrong_rate.desc,id.asc', 'limit' => '5']];
        }
        if (!Cache::has('admin.error_reports')) {
            $batch['reports'] = ['table' => 'error_reports', 'query' => ['order' => 'created_at.desc,id.asc', 'limit' => '100']];
        }
        if (!Cache::has('admin.users_count')) {
            $batch['users_ids'] = ['table' => 'users', 'query' => ['select' => 'id', 'limit' => '500']];
        }

        if ($batch !== []) {
            $res = $this->client->selectMany($batch);
            if (isset($res['units'])) {
                Cache::set('curr.units', array_map([$this, 'hydrateUnit'], $res['units']), self::TTL);
            }
            if (isset($res['lessons'])) {
                Cache::set('curr.lessons', array_map([$this, 'hydrateLesson'], $res['lessons']), self::TTL);
            }
            if (isset($res['grammar'])) {
                Cache::set('curr.grammar', array_map([$this, 'hydrateGrammar'], $res['grammar']), self::TTL);
            }
            if (isset($res['stories'])) {
                Cache::set('ctx.stories', array_map(static function (array $r): array {
                    $r['estimated_minutes'] = (int) ($r['estimated_minutes'] ?? 3);
                    $r['steps'] = is_array($r['steps'] ?? null) ? $r['steps'] : [];
                    return $r;
                }, $res['stories']), self::TTL);
            }
            if (isset($res['radios'])) {
                Cache::set('ctx.radios', array_map(static function (array $r): array {
                    $r['transcript'] = is_array($r['transcript'] ?? null) ? $r['transcript'] : [];
                    $r['questions'] = is_array($r['questions'] ?? null) ? $r['questions'] : [];
                    return $r;
                }, $res['radios']), self::TTL);
            }
            if (isset($res['adventures'])) {
                Cache::set('ctx.adventures', array_map(static function (array $r): array {
                    $r['nodes'] = is_array($r['nodes'] ?? null) ? $r['nodes'] : [];
                    return $r;
                }, $res['adventures']), self::TTL);
            }
            if (isset($res['hardest'])) {
                Cache::set('admin.hardest_ex.5', array_map([$this, 'hydrateExercise'], $res['hardest']), 300);
            }
            if (isset($res['reports'])) {
                Cache::set('admin.error_reports', $res['reports'], 120);
            }
            if (isset($res['users_ids'])) {
                Cache::set('admin.users_count', count($res['users_ids']), 180);
            }
        }

        return [
            'learners' => (int) Cache::get('admin.users_count', 0),
            'hardest' => (array) Cache::get('admin.hardest_ex.5', []),
            'reports' => (array) Cache::get('admin.error_reports', []),
        ];
    }

    /**
     * Lấy nhanh mẫu câu hỏi (MCQ / Điền khuyết) cho Phản xạ nhanh (Rapid Review) mà không cần tải cả 3.500+ câu.
     *
     * @param string[] $types
     */
    public function sampleExercisesByTypes(array $types, int $limit = 60): array
    {
        $key = 'curr.ex.sample.' . implode('_', $types) . '.' . $limit;
        return Cache::remember($key, self::TTL, function () use ($types, $limit): array {
            $inList = '(' . implode(',', array_map('trim', $types)) . ')';
            $rows = $this->client->select('exercises', [
                'type' => 'in.' . $inList,
                'order' => 'order_index.asc,id.asc',
                'limit' => (string) max(10, min(200, $limit)),
            ]);
            return array_map([$this, 'hydrateExercise'], $rows);
        });
    }

    /**
     * Lấy nhanh câu hỏi phân tầng TOPIK 1–5 cho Placement Test bằng 1 vòng curl_multi song song.
     */
    public function exercisesForPlacement(): array
    {
        return Cache::remember('curr.exercises.placement', self::TTL, function (): array {
            $levels = ['TOPIK 1', 'TOPIK 2', 'TOPIK 3', 'TOPIK 4', 'TOPIK 5'];
            $batch = [];
            foreach ($levels as $lv) {
                $batch[$lv] = [
                    'table' => 'exercises',
                    'query' => [
                        'cefr_level' => SupabaseClient::eq($lv),
                        'type' => 'in.(mcq,fill_blank)',
                        'order' => 'id.asc',
                        'limit' => '4',
                    ],
                ];
            }
            $res = $this->client->selectMany($batch);
            $out = [];
            foreach ($levels as $lv) {
                foreach ($res[$lv] ?? [] as $row) {
                    $out[] = $this->hydrateExercise($row);
                }
            }
            return $out;
        });
    }

    public function exercisesByLesson(string $lessonId): array
    {
        $cleanId = trim($lessonId);
        if ($cleanId === '') {
            return [];
        }
        return Cache::remember('curr.ex.les.' . $cleanId, self::TTL, function () use ($cleanId): array {
            $rows = $this->client->select('exercises', [
                'lesson_id' => SupabaseClient::eq($cleanId),
                'order' => 'order_index.asc,id.asc',
            ]);
            $hydratedList = array_map([$this, 'hydrateExercise'], $rows);
            foreach ($hydratedList as $ex) {
                if (!empty($ex['id'])) {
                    Cache::set('curr.ex.id.' . $ex['id'], $ex, self::TTL);
                }
            }
            return $hydratedList;
        });
    }

    public function exercisesByGrammar(string $grammarSlug): array
    {
        $cleanSlug = trim($grammarSlug);
        if ($cleanSlug === '') {
            return [];
        }
        return Cache::remember('curr.ex.gr.' . $cleanSlug, self::TTL, function () use ($cleanSlug): array {
            $rows = $this->client->select('exercises', [
                'grammar_tags' => 'cs.' . json_encode([$cleanSlug], JSON_UNESCAPED_UNICODE),
                'order' => 'cefr_level.asc,id.asc',
                'limit' => '25',
            ]);
            return array_map([$this, 'hydrateExercise'], $rows);
        });
    }

    public function findExercise(string $id): ?array
    {
        $cleanId = trim($id);
        if ($cleanId === '') {
            return null;
        }
        $cached = Cache::get('curr.ex.id.' . $cleanId);
        if (is_array($cached)) {
            return $cached;
        }
        $row = $this->client->findOne('exercises', ['id' => SupabaseClient::eq($cleanId)]);
        if ($row === null) {
            return null;
        }
        $hydrated = $this->hydrateExercise($row);
        Cache::set('curr.ex.id.' . $cleanId, $hydrated, self::TTL);
        return $hydrated;
    }

    public function createExercise(array $data): array
    {
        $row = $this->client->insert('exercises', [
            'id' => (string) ($data['id'] ?? id_generate('ex')),
            'lesson_id' => (string) ($data['lesson_id'] ?? 'les-001'),
            'order_index' => (int) ($data['order_index'] ?? 1),
            'type' => (string) ($data['type'] ?? 'mcq'),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'TOPIK 1'),
            'prompt' => (string) ($data['prompt'] ?? ''),
            'grammar_tags' => is_array($data['grammar_tags'] ?? null) ? array_values($data['grammar_tags']) : [],
            'audio_url' => (string) ($data['audio_url'] ?? ''),
            'payload' => is_array($data['payload'] ?? null) ? $data['payload'] : new \stdClass(),
            'wrong_rate' => (int) ($data['wrong_rate'] ?? 0),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        Cache::forget('curr.exercises');
        Cache::forget('curr.exercises.count');
        Cache::forgetByPrefix('curr.ex.');
        return $this->hydrateExercise($row);
    }

    public function updateExercise(string $id, array $changes): ?array
    {
        $payload = $this->pick($changes, ['lesson_id', 'order_index', 'type', 'cefr_level', 'prompt', 'grammar_tags', 'audio_url', 'payload', 'wrong_rate'], ['order_index', 'wrong_rate']);
        $row = $this->client->update('exercises', ['id' => SupabaseClient::eq($id)], $payload);
        Cache::forget('curr.exercises');
        Cache::forgetByPrefix('curr.ex.');
        return $row !== null ? $this->hydrateExercise($row) : null;
    }

    public function deleteExercise(string $id): bool
    {
        Cache::forget('curr.exercises');
        Cache::forget('curr.exercises.count');
        Cache::forgetByPrefix('curr.ex.');
        return $this->client->delete('exercises', ['id' => SupabaseClient::eq($id)]);
    }

    public function recordExerciseAttempt(string $id, bool $isCorrect): void
    {
        // Tránh gọi lặp RPC đã báo chưa tồn tại (404) trong 120s
        if (Cache::get('schema.missing.rpc_attempt') === true) {
            return;
        }
        try {
            $this->client->rpc('record_exercise_attempt', [
                'p_exercise_id' => $id,
                'p_is_correct' => $isCorrect,
            ]);
            Cache::forget('curr.exercises');
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'HTTP 404')) {
                Cache::set('schema.missing.rpc_attempt', true, 120);
            }
        }
    }

    // -------------------------------------------------------------------------
    // Grammar Rules
    // -------------------------------------------------------------------------

    public function allGrammarRules(): array
    {
        return Cache::remember('curr.grammar', self::TTL, function (): array {
            $rows = $this->client->select('grammar_rules', ['order' => 'id.asc']);
            return array_map([$this, 'hydrateGrammar'], $rows);
        });
    }

    public function findGrammarById(string $id): ?array
    {
        foreach ($this->allGrammarRules() as $rule) {
            if (($rule['id'] ?? '') === $id) {
                return $rule;
            }
        }
        return null;
    }

    public function findGrammarBySlug(string $slug): ?array
    {
        foreach ($this->allGrammarRules() as $rule) {
            if (($rule['slug'] ?? '') === $slug) {
                return $rule;
            }
        }
        return null;
    }

    public function createGrammarRule(array $data): array
    {
        $row = $this->client->insert('grammar_rules', [
            'id' => (string) ($data['id'] ?? id_generate('gr')),
            'slug' => (string) ($data['slug'] ?? id_generate('rule')),
            'title' => (string) ($data['title'] ?? 'Ngữ pháp mới'),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            'summary' => (string) ($data['summary'] ?? ''),
            'formula' => (string) ($data['formula'] ?? ''),
            'examples' => is_array($data['examples'] ?? null) ? $data['examples'] : [],
            'vietnamese_common_mistakes' => is_array($data['vietnamese_common_mistakes'] ?? null) ? $data['vietnamese_common_mistakes'] : [],
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        Cache::forget('curr.grammar');
        return $this->hydrateGrammar($row);
    }

    public function updateGrammarRule(string $id, array $changes): ?array
    {
        $payload = $this->pick($changes, ['slug', 'title', 'cefr_level', 'summary', 'formula', 'examples', 'vietnamese_common_mistakes'], []);
        $row = $this->client->update('grammar_rules', ['id' => SupabaseClient::eq($id)], $payload);
        Cache::forget('curr.grammar');
        return $row !== null ? $this->hydrateGrammar($row) : null;
    }

    public function deleteGrammarRule(string $id): bool
    {
        Cache::forget('curr.grammar');
        return $this->client->delete('grammar_rules', ['id' => SupabaseClient::eq($id)]);
    }

    // -------------------------------------------------------------------------
    // Helpers & Hydrators
    // -------------------------------------------------------------------------

    /**
     * @param string[] $allowed
     * @param string[] $intCols
     */
    private function pick(array $changes, array $allowed, array $intCols): array
    {
        $out = [];
        foreach ($allowed as $col) {
            if (!array_key_exists($col, $changes)) {
                continue;
            }
            $out[$col] = in_array($col, $intCols, true) ? (int) $changes[$col] : $changes[$col];
        }
        return $out;
    }

    private function hydrateUnit(array $row): array
    {
        $row['order_index'] = (int) ($row['order_index'] ?? 1);
        $row['key_phrases'] = is_array($row['key_phrases'] ?? null) ? $row['key_phrases'] : [];
        $row['grammar_slugs'] = is_array($row['grammar_slugs'] ?? null) ? $row['grammar_slugs'] : [];
        return $row;
    }

    private function hydrateLesson(array $row): array
    {
        $row['order_index'] = (int) ($row['order_index'] ?? 1);
        $row['xp_reward'] = (int) ($row['xp_reward'] ?? 25);
        $row['estimated_minutes'] = (int) ($row['estimated_minutes'] ?? 4);
        return $row;
    }

    private function hydrateExercise(array $row): array
    {
        $row['order_index'] = (int) ($row['order_index'] ?? 1);
        $row['wrong_rate'] = (int) ($row['wrong_rate'] ?? 0);
        $row['grammar_tags'] = is_array($row['grammar_tags'] ?? null) ? $row['grammar_tags'] : [];
        $row['payload'] = is_array($row['payload'] ?? null) ? $row['payload'] : [];
        return $row;
    }

    private function hydrateGrammar(array $row): array
    {
        $row['examples'] = is_array($row['examples'] ?? null) ? $row['examples'] : [];
        $row['vietnamese_common_mistakes'] = is_array($row['vietnamese_common_mistakes'] ?? null) ? $row['vietnamese_common_mistakes'] : [];
        return $row;
    }
}
