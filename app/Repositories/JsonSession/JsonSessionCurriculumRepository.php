<?php

declare(strict_types=1);

namespace App\Repositories\JsonSession;

use App\Core\SessionStore;
use App\Repositories\Contracts\CurriculumRepositoryInterface;

final class JsonSessionCurriculumRepository implements CurriculumRepositoryInterface
{
    public function allUnits(): array
    {
        $units = SessionStore::table('units');
        usort($units, static fn (array $a, array $b): int => ((int) ($a['order_index'] ?? 0)) <=> ((int) ($b['order_index'] ?? 0)));
        return $units;
    }

    public function findUnit(string $id): ?array
    {
        return SessionStore::find('units', $id);
    }

    public function createUnit(array $data): array
    {
        return SessionStore::insert('units', $data);
    }

    public function updateUnit(string $id, array $changes): ?array
    {
        return SessionStore::update('units', $id, $changes);
    }

    public function deleteUnit(string $id): bool
    {
        return SessionStore::delete('units', $id);
    }

    public function allLessons(): array
    {
        $lessons = SessionStore::table('lessons');
        usort($lessons, static fn (array $a, array $b): int => ((int) ($a['order_index'] ?? 0)) <=> ((int) ($b['order_index'] ?? 0)));
        return $lessons;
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
        return SessionStore::find('lessons', $id);
    }

    public function createLesson(array $data): array
    {
        return SessionStore::insert('lessons', $data);
    }

    public function updateLesson(string $id, array $changes): ?array
    {
        return SessionStore::update('lessons', $id, $changes);
    }

    public function deleteLesson(string $id): bool
    {
        return SessionStore::delete('lessons', $id);
    }

    public function allExercises(): array
    {
        return SessionStore::table('exercises');
    }

    public function exercisesByLesson(string $lessonId): array
    {
        $items = array_values(array_filter(
            $this->allExercises(),
            static fn (array $ex): bool => ($ex['lesson_id'] ?? '') === $lessonId
        ));
        usort($items, static fn (array $a, array $b): int => ((int) ($a['order_index'] ?? 0)) <=> ((int) ($b['order_index'] ?? 0)));
        return $items;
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
        return SessionStore::find('exercises', $id);
    }

    public function createExercise(array $data): array
    {
        return SessionStore::insert('exercises', $data);
    }

    public function updateExercise(string $id, array $changes): ?array
    {
        return SessionStore::update('exercises', $id, $changes);
    }

    public function deleteExercise(string $id): bool
    {
        return SessionStore::delete('exercises', $id);
    }

    public function allGrammarRules(): array
    {
        return SessionStore::table('grammar_rules');
    }

    public function findGrammarById(string $id): ?array
    {
        return SessionStore::find('grammar_rules', $id);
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
        return SessionStore::insert('grammar_rules', $data);
    }

    public function updateGrammarRule(string $id, array $changes): ?array
    {
        return SessionStore::update('grammar_rules', $id, $changes);
    }

    public function deleteGrammarRule(string $id): bool
    {
        return SessionStore::delete('grammar_rules', $id);
    }
}
