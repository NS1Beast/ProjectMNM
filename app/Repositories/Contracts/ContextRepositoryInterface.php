<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface ContextRepositoryInterface
{
    public function allStories(): array;
    public function findStory(string $id): ?array;
    public function createStory(array $data): array;
    public function updateStory(string $id, array $changes): ?array;
    public function deleteStory(string $id): bool;

    public function allRadioEpisodes(): array;
    public function findRadioEpisode(string $id): ?array;
    public function createRadioEpisode(array $data): array;
    public function updateRadioEpisode(string $id, array $changes): ?array;
    public function deleteRadioEpisode(string $id): bool;

    public function allAdventures(): array;
    public function findAdventure(string $id): ?array;
    public function createAdventure(array $data): array;
    public function updateAdventure(string $id, array $changes): ?array;
    public function deleteAdventure(string $id): bool;
}
