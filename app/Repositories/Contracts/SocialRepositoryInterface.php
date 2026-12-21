<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface SocialRepositoryInterface
{
    public function getSocialState(): array;
    public function saveSocialState(array $state): void;

    public function commentsForExercise(string $exerciseId): array;
    public function addComment(array $data): array;

    public function allErrorReports(): array;
    public function addErrorReport(array $data): array;
    public function updateErrorReport(string $id, array $changes): ?array;
}
