<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface SocialRepositoryInterface
{
    /** @return array<int, array<string, mixed>> */
    public function leaderboard(int $limit = 50): array;

    /** @return array<int, array<string, mixed>> */
    public function friendsForUser(string $userId): array;

    /** @return array{ok: bool, message: string} */
    public function addFriendByEmail(string $userId, string $friendEmail): array;

    public function nudgeFriend(string $userId, string $friendshipId): ?string;

    /** @return array<string, mixed>|null */
    public function activeFriendQuestForUser(string $userId): ?array;

    public function addFriendQuestXp(string $userId, int $xpEarned): void;

    public function commentsForExercise(string $exerciseId): array;
    public function addComment(array $data): array;

    public function allErrorReports(): array;
    public function addErrorReport(array $data): array;
    public function updateErrorReport(string $id, array $changes): ?array;
}
