<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\Cache;
use App\Core\SupabaseClient;
use App\Repositories\Contracts\CurriculumRepositoryInterface;

final class SupabaseCurriculumRepository implements CurriculumRepositoryInterface
{
    private const TTL = 300; // 5 phút (xóa ngay lập tức khi Admin thêm/sửa/xóa)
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
        Cache::forget('curr.grammar');
    }

    /**
     * Tải song song toàn bộ giáo trình (và tiến độ học viên nếu truyền userId) chỉ trong 1 vòng mạng (curl_multi).
     */
    public function warmCurriculum(?string $userId = null): void
    {
        $batch = [];
        if (!Cache::has('curr.units')) {
            $batch['units'] = ['table' => 'units', 'query' => ['order' => 'order_index.asc,id.asc']];
        }
        if (!Cache::has('curr.lessons')) {
            $batch['lessons'] = ['table' => 'lessons', 'query' => ['order' => 'order_index.asc,id.asc']];
        }
        if (!Cache::has('curr.exercises')) {
            $batch['exercises'] = ['table' => 'exercises', 'query' => ['order' => 'lesson_id.asc,order_index.asc,id.asc']];
        }
        if ($userId !== null && $userId !== '' && Cache::sessionGet('progress.' . $userId) === null) {
            $batch['progress'] = [
                'table' => 'user_progress',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'updated_at.asc'],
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
        if (isset($res['exercises'])) {
            Cache::set('curr.exercises', array_map([$this, 'hydrateExercise'], $res['exercises']), self::TTL);
        }
        if (isset($res['progress']) && $userId !== null && $userId !== '') {
            $rows = array_map(static function (array $row): array {
                $row['best_accuracy'] = (int) ($row['best_accuracy'] ?? 0);
                $row['attempts'] = (int) ($row['attempts'] ?? 0);
                $row['legendary_completed'] = (bool) ($row['legendary_completed'] ?? false);
                return $row;
            }, $res['progress']);
            Cache::sessionSet('progress.' . $userId, $rows, 60);
        }
    }

    // -------------------------------------------------------------------------
    // Units
    // -------------------------------------------------------------------------

    public function allUnits(): array
    {
        return Cache::remember('curr.units', self::TTL, function (): array {
            $rows = $this->client->select('units', ['order' => 'order_index.asc,id.asc']);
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
            $rows = $this->client->select('lessons', ['order' => 'order_index.asc,id.asc']);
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
    // Exercises
    // -------------------------------------------------------------------------

    public function allExercises(): array
    {
        return Cache::remember('curr.exercises', self::TTL, function (): array {
            $rows = $this->client->select('exercises', ['order' => 'lesson_id.asc,order_index.asc,id.asc']);
            return array_map([$this, 'hydrateExercise'], $rows);
        });
    }

    public function exercisesByLesson(string $lessonId): array
    {
        return array_values(array_filter(
            $this->allExercises(),
            static fn (array $ex): bool => ($ex['lesson_id'] ?? '') === $lessonId
        ));
    }

    public function exercisesByGrammar(string $grammarSlug): array
    {
        return array_values(array_filter(
            $this->allExercises(),
            static function (array $ex) use ($grammarSlug): bool {
                $tags = $ex['grammar_tags'] ?? [];
                return is_array($tags) && in_array($grammarSlug, $tags, true);
            }
        ));
    }

    public function findExercise(string $id): ?array
    {
        foreach ($this->allExercises() as $ex) {
            if (($ex['id'] ?? '') === $id) {
                return $ex;
            }
        }
        return null;
    }

    public function createExercise(array $data): array
    {
        $row = $this->client->insert('exercises', [
            'id' => (string) ($data['id'] ?? id_generate('ex')),
            'lesson_id' => (string) ($data['lesson_id'] ?? 'les-01'),
            'order_index' => (int) ($data['order_index'] ?? 1),
            'type' => (string) ($data['type'] ?? 'mcq'),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            'prompt' => (string) ($data['prompt'] ?? ''),
            'grammar_tags' => is_array($data['grammar_tags'] ?? null) ? array_values($data['grammar_tags']) : [],
            'audio_url' => (string) ($data['audio_url'] ?? ''),
            'payload' => is_array($data['payload'] ?? null) ? $data['payload'] : new \stdClass(),
            'wrong_rate' => (int) ($data['wrong_rate'] ?? 0),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        Cache::forget('curr.exercises');
        return $this->hydrateExercise($row);
    }

    public function updateExercise(string $id, array $changes): ?array
    {
        $payload = $this->pick($changes, ['lesson_id', 'order_index', 'type', 'cefr_level', 'prompt', 'grammar_tags', 'audio_url', 'payload', 'wrong_rate'], ['order_index', 'wrong_rate']);
        $row = $this->client->update('exercises', ['id' => SupabaseClient::eq($id)], $payload);
        Cache::forget('curr.exercises');
        return $row !== null ? $this->hydrateExercise($row) : null;
    }

    public function deleteExercise(string $id): bool
    {
        Cache::forget('curr.exercises');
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
