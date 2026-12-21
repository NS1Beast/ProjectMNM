<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface LearningRepositoryInterface
{
    public function progressForUser(string $userId): array;
    public function upsertLessonProgress(string $userId, string $lessonId, array $data): array;

    public function mistakesForUser(string $userId, bool $onlyUnresolved = false): array;
    public function recordMistake(string $userId, string $exerciseId, string $submittedAnswer): array;
    public function resolveMistake(string $mistakeId): ?array;

    public function allSystemVocab(): array;
    public function findSystemVocab(string $id): ?array;
    public function createSystemVocab(array $data): array;

    public function srsCardsForUser(string $userId): array;
    public function findSrsCard(string $id): ?array;
    public function findSrsBySource(string $userId, string $sourceType, string $sourceId): ?array;
    public function upsertSrsCard(array $card): array;
    public function deleteSrsCardsByDeck(string $userId, string $deckId): void;

    public function allReadingPassages(): array;
    public function findReadingPassage(string $id): ?array;

    public function allDictationTracks(): array;
    public function allIpaChart(): array;
}
