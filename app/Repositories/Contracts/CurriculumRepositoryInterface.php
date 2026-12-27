<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface CurriculumRepositoryInterface
{
    public function allUnits(): array;
    public function findUnit(string $id): ?array;
    public function createUnit(array $data): array;
    public function updateUnit(string $id, array $changes): ?array;
    public function deleteUnit(string $id): bool;

    public function allLessons(): array;
    public function lessonsByUnit(string $unitId): array;
    public function findLesson(string $id): ?array;
    public function createLesson(array $data): array;
    public function updateLesson(string $id, array $changes): ?array;
    public function deleteLesson(string $id): bool;

    public function allExercises(): array;
    public function exercisesByLesson(string $lessonId): array;
    public function exercisesByGrammar(string $grammarSlug): array;
    public function findExercise(string $id): ?array;
    public function createExercise(array $data): array;
    public function updateExercise(string $id, array $changes): ?array;
    public function deleteExercise(string $id): bool;
    public function recordExerciseAttempt(string $id, bool $isCorrect): void;

    public function allGrammarRules(): array;
    public function findGrammarById(string $id): ?array;
    public function findGrammarBySlug(string $slug): ?array;
    public function createGrammarRule(array $data): array;
    public function updateGrammarRule(string $id, array $changes): ?array;
    public function deleteGrammarRule(string $id): bool;
}
