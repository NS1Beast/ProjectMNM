<?php

declare(strict_types=1);

namespace App\Repositories\Postgres;

use App\Core\Database;
use App\Repositories\Contracts\CurriculumRepositoryInterface;
use PDO;

final class PostgresCurriculumRepository implements CurriculumRepositoryInterface
{
    private PDO $pdo;
    private static ?array $unitsCache = null;
    private static ?array $lessonsCache = null;
    private static ?array $exercisesCache = null;
    private static ?array $grammarCache = null;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    private static function clearCache(): void
    {
        self::$unitsCache = null;
        self::$lessonsCache = null;
        self::$exercisesCache = null;
        self::$grammarCache = null;
    }

    // -------------------------------------------------------------------------
    // Units
    // -------------------------------------------------------------------------

    public function allUnits(): array
    {
        if (self::$unitsCache !== null) {
            return self::$unitsCache;
        }
        $stmt = $this->pdo->query('SELECT * FROM public.units ORDER BY order_index ASC, id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        self::$unitsCache = array_map([$this, 'hydrateUnit'], $rows);
        return self::$unitsCache;
    }

    public function findUnit(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.units WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateUnit($row) : null;
    }

    public function createUnit(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO public.units (
                id, order_index, title, subtitle, cefr_level, niche_tag,
                color, emoji, guidebook_summary, key_phrases, grammar_slugs, created_at
            ) VALUES (
                :id, :order_index, :title, :subtitle, :cefr_level, :niche_tag,
                :color, :emoji, :guidebook_summary, :key_phrases::jsonb, :grammar_slugs::jsonb, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('unit')),
            ':order_index' => (int) ($data['order_index'] ?? 1),
            ':title' => (string) ($data['title'] ?? 'Unit mới'),
            ':subtitle' => (string) ($data['subtitle'] ?? ''),
            ':cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            ':niche_tag' => (string) ($data['niche_tag'] ?? 'daily_life'),
            ':color' => (string) ($data['color'] ?? 'emerald'),
            ':emoji' => (string) ($data['emoji'] ?? '📘'),
            ':guidebook_summary' => (string) ($data['guidebook_summary'] ?? ''),
            ':key_phrases' => Database::toJson($data['key_phrases'] ?? []),
            ':grammar_slugs' => Database::toJson($data['grammar_slugs'] ?? []),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        self::clearCache();
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateUnit($row) : $data;
    }

    public function updateUnit(string $id, array $changes): ?array
    {
        self::clearCache();
        $row = $this->updateRow(
            'public.units',
            $id,
            $changes,
            ['order_index', 'title', 'subtitle', 'cefr_level', 'niche_tag', 'color', 'emoji', 'guidebook_summary', 'key_phrases', 'grammar_slugs'],
            ['key_phrases', 'grammar_slugs'],
            ['order_index']
        );
        return $row !== null ? $this->hydrateUnit($row) : null;
    }

    public function deleteUnit(string $id): bool
    {
        self::clearCache();
        $stmt = $this->pdo->prepare('DELETE FROM public.units WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // -------------------------------------------------------------------------
    // Lessons
    // -------------------------------------------------------------------------

    public function allLessons(): array
    {
        if (self::$lessonsCache !== null) {
            return self::$lessonsCache;
        }
        $stmt = $this->pdo->query('SELECT * FROM public.lessons ORDER BY order_index ASC, id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        self::$lessonsCache = array_map([$this, 'hydrateLesson'], $rows);
        return self::$lessonsCache;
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
        $stmt = $this->pdo->prepare('SELECT * FROM public.lessons WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateLesson($row) : null;
    }

    public function createLesson(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO public.lessons (
                id, unit_id, order_index, title, subtitle, cefr_level,
                xp_reward, estimated_minutes, icon, created_at
            ) VALUES (
                :id, :unit_id, :order_index, :title, :subtitle, :cefr_level,
                :xp_reward, :estimated_minutes, :icon, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('les')),
            ':unit_id' => (string) ($data['unit_id'] ?? 'unit-01'),
            ':order_index' => (int) ($data['order_index'] ?? 1),
            ':title' => (string) ($data['title'] ?? 'Bài học mới'),
            ':subtitle' => (string) ($data['subtitle'] ?? ''),
            ':cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            ':xp_reward' => (int) ($data['xp_reward'] ?? 25),
            ':estimated_minutes' => (int) ($data['estimated_minutes'] ?? 4),
            ':icon' => (string) ($data['icon'] ?? '⭐'),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        self::clearCache();
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateLesson($row) : $data;
    }

    public function updateLesson(string $id, array $changes): ?array
    {
        self::clearCache();
        $row = $this->updateRow(
            'public.lessons',
            $id,
            $changes,
            ['unit_id', 'order_index', 'title', 'subtitle', 'cefr_level', 'xp_reward', 'estimated_minutes', 'icon'],
            [],
            ['order_index', 'xp_reward', 'estimated_minutes']
        );
        return $row !== null ? $this->hydrateLesson($row) : null;
    }

    public function deleteLesson(string $id): bool
    {
        self::clearCache();
        $stmt = $this->pdo->prepare('DELETE FROM public.lessons WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // -------------------------------------------------------------------------
    // Exercises
    // -------------------------------------------------------------------------

    public function allExercises(): array
    {
        if (self::$exercisesCache !== null) {
            return self::$exercisesCache;
        }
        $stmt = $this->pdo->query('SELECT * FROM public.exercises ORDER BY lesson_id ASC, order_index ASC, id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        self::$exercisesCache = array_map([$this, 'hydrateExercise'], $rows);
        return self::$exercisesCache;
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
        $stmt = $this->pdo->prepare(
            'SELECT * FROM public.exercises WHERE grammar_tags @> :tag::jsonb ORDER BY lesson_id ASC, order_index ASC, id ASC'
        );
        $stmt->execute([':tag' => Database::toJson([$grammarSlug])]);
        return array_map([$this, 'hydrateExercise'], $stmt->fetchAll());
    }

    public function findExercise(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.exercises WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateExercise($row) : null;
    }

    public function createExercise(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO public.exercises (
                id, lesson_id, order_index, type, cefr_level, prompt,
                grammar_tags, audio_url, payload, wrong_rate, created_at
            ) VALUES (
                :id, :lesson_id, :order_index, :type, :cefr_level, :prompt,
                :grammar_tags::jsonb, :audio_url, :payload::jsonb, :wrong_rate, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('ex')),
            ':lesson_id' => (string) ($data['lesson_id'] ?? 'les-01'),
            ':order_index' => (int) ($data['order_index'] ?? 1),
            ':type' => (string) ($data['type'] ?? 'mcq'),
            ':cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            ':prompt' => (string) ($data['prompt'] ?? ''),
            ':grammar_tags' => Database::toJson($data['grammar_tags'] ?? []),
            ':audio_url' => (string) ($data['audio_url'] ?? ''),
            ':payload' => Database::toJson($data['payload'] ?? new \stdClass()),
            ':wrong_rate' => (int) ($data['wrong_rate'] ?? 0),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        self::clearCache();
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateExercise($row) : $data;
    }

    public function updateExercise(string $id, array $changes): ?array
    {
        self::clearCache();
        $row = $this->updateRow(
            'public.exercises',
            $id,
            $changes,
            ['lesson_id', 'order_index', 'type', 'cefr_level', 'prompt', 'grammar_tags', 'audio_url', 'payload', 'wrong_rate'],
            ['grammar_tags', 'payload'],
            ['order_index', 'wrong_rate']
        );
        return $row !== null ? $this->hydrateExercise($row) : null;
    }

    public function deleteExercise(string $id): bool
    {
        self::clearCache();
        $stmt = $this->pdo->prepare('DELETE FROM public.exercises WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function recordExerciseAttempt(string $id, bool $isCorrect): void
    {
        try {
            $wrongInc = $isCorrect ? 0 : 1;
            $stmt = $this->pdo->prepare(
                'UPDATE public.exercises
                 SET total_attempts = total_attempts + 1,
                     wrong_attempts = wrong_attempts + :wrong_inc,
                     wrong_rate = ROUND(((wrong_attempts + :wrong_inc2)::numeric * 100.0) / (total_attempts + 1))::integer
                 WHERE id = :id'
            );
            $stmt->execute([
                ':wrong_inc' => $wrongInc,
                ':wrong_inc2' => $wrongInc,
                ':id' => $id,
            ]);
            self::$exercisesCache = null;
        } catch (\Throwable) {
            // Bỏ qua an toàn nếu cột total_attempts/wrong_attempts chưa được nâng cấp
        }
    }

    // -------------------------------------------------------------------------
    // Grammar Rules
    // -------------------------------------------------------------------------

    public function allGrammarRules(): array
    {
        if (self::$grammarCache !== null) {
            return self::$grammarCache;
        }
        $stmt = $this->pdo->query('SELECT * FROM public.grammar_rules ORDER BY id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        self::$grammarCache = array_map([$this, 'hydrateGrammar'], $rows);
        return self::$grammarCache;
    }

    public function findGrammarById(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.grammar_rules WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateGrammar($row) : null;
    }

    public function findGrammarBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.grammar_rules WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateGrammar($row) : null;
    }

    public function createGrammarRule(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO public.grammar_rules (
                id, slug, title, cefr_level, summary, formula,
                examples, vietnamese_common_mistakes, created_at
            ) VALUES (
                :id, :slug, :title, :cefr_level, :summary, :formula,
                :examples::jsonb, :mistakes::jsonb, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('gr')),
            ':slug' => (string) ($data['slug'] ?? id_generate('rule')),
            ':title' => (string) ($data['title'] ?? 'Ngữ pháp mới'),
            ':cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            ':summary' => (string) ($data['summary'] ?? ''),
            ':formula' => (string) ($data['formula'] ?? ''),
            ':examples' => Database::toJson($data['examples'] ?? []),
            ':mistakes' => Database::toJson($data['vietnamese_common_mistakes'] ?? []),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        self::clearCache();
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateGrammar($row) : $data;
    }

    public function updateGrammarRule(string $id, array $changes): ?array
    {
        self::clearCache();
        $row = $this->updateRow(
            'public.grammar_rules',
            $id,
            $changes,
            ['slug', 'title', 'cefr_level', 'summary', 'formula', 'examples', 'vietnamese_common_mistakes'],
            ['examples', 'vietnamese_common_mistakes'],
            []
        );
        return $row !== null ? $this->hydrateGrammar($row) : null;
    }

    public function deleteGrammarRule(string $id): bool
    {
        self::clearCache();
        $stmt = $this->pdo->prepare('DELETE FROM public.grammar_rules WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // -------------------------------------------------------------------------
    // Helpers & Hydrators
    // -------------------------------------------------------------------------

    /**
     * @param string[] $allowed
     * @param string[] $jsonCols
     * @param string[] $intCols
     */
    private function updateRow(
        string $table,
        string $id,
        array $changes,
        array $allowed,
        array $jsonCols,
        array $intCols
    ): ?array {
        $sets = [];
        $params = [':id' => $id];

        foreach ($allowed as $col) {
            if (!array_key_exists($col, $changes)) {
                continue;
            }
            $param = ':u_' . $col;
            if (in_array($col, $jsonCols, true)) {
                $sets[] = $col . ' = ' . $param . '::jsonb';
                $params[$param] = Database::toJson($changes[$col]);
            } elseif (in_array($col, $intCols, true)) {
                $sets[] = $col . ' = ' . $param;
                $params[$param] = (int) $changes[$col];
            } else {
                $sets[] = $col . ' = ' . $param;
                $params[$param] = (string) $changes[$col];
            }
        }

        if ($sets === []) {
            $stmt = $this->pdo->prepare('SELECT * FROM ' . $table . ' WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            return is_array($row) ? $row : null;
        }

        $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $sets) . ' WHERE id = :id RETURNING *';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    private function hydrateUnit(array $row): array
    {
        $row['order_index'] = (int) ($row['order_index'] ?? 1);
        $row['key_phrases'] = Database::fromJson($row['key_phrases'] ?? []);
        $row['grammar_slugs'] = Database::fromJson($row['grammar_slugs'] ?? []);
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
        $row['grammar_tags'] = Database::fromJson($row['grammar_tags'] ?? []);
        $row['payload'] = Database::fromJson($row['payload'] ?? []);
        return $row;
    }

    private function hydrateGrammar(array $row): array
    {
        $row['examples'] = Database::fromJson($row['examples'] ?? []);
        $row['vietnamese_common_mistakes'] = Database::fromJson($row['vietnamese_common_mistakes'] ?? []);
        return $row;
    }
}
