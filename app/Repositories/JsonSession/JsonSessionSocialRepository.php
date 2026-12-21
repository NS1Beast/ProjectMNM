<?php

declare(strict_types=1);

namespace App\Repositories\JsonSession;

use App\Core\SessionStore;
use App\Repositories\Contracts\SocialRepositoryInterface;

final class JsonSessionSocialRepository implements SocialRepositoryInterface
{
    public function getSocialState(): array
    {
        return SessionStore::table('social');
    }

    public function saveSocialState(array $state): void
    {
        SessionStore::replaceTable('social', $state);
    }

    public function commentsForExercise(string $exerciseId): array
    {
        return array_values(array_filter(
            SessionStore::table('comments'),
            static fn (array $c): bool => ($c['exercise_id'] ?? '') === $exerciseId
        ));
    }

    public function addComment(array $data): array
    {
        return SessionStore::insert('comments', $data);
    }

    public function allErrorReports(): array
    {
        $rows = SessionStore::table('error_reports');
        usort($rows, static fn (array $a, array $b): int => strcmp((string) ($b['created_at'] ?? ''), (string) ($a['created_at'] ?? '')));
        return $rows;
    }

    public function addErrorReport(array $data): array
    {
        return SessionStore::insert('error_reports', $data);
    }

    public function updateErrorReport(string $id, array $changes): ?array
    {
        return SessionStore::update('error_reports', $id, $changes);
    }
}
