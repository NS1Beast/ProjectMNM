<?php

declare(strict_types=1);

namespace App\Repositories\JsonSession;

use App\Core\SessionStore;
use App\Repositories\Contracts\ContextRepositoryInterface;

final class JsonSessionContextRepository implements ContextRepositoryInterface
{
    public function allStories(): array
    {
        return SessionStore::table('stories');
    }

    public function findStory(string $id): ?array
    {
        return SessionStore::find('stories', $id);
    }

    public function createStory(array $data): array
    {
        return SessionStore::insert('stories', $data);
    }

    public function updateStory(string $id, array $changes): ?array
    {
        return SessionStore::update('stories', $id, $changes);
    }

    public function deleteStory(string $id): bool
    {
        return SessionStore::delete('stories', $id);
    }

    public function allRadioEpisodes(): array
    {
        return SessionStore::table('radio_episodes');
    }

    public function findRadioEpisode(string $id): ?array
    {
        return SessionStore::find('radio_episodes', $id);
    }

    public function createRadioEpisode(array $data): array
    {
        return SessionStore::insert('radio_episodes', $data);
    }

    public function updateRadioEpisode(string $id, array $changes): ?array
    {
        return SessionStore::update('radio_episodes', $id, $changes);
    }

    public function deleteRadioEpisode(string $id): bool
    {
        return SessionStore::delete('radio_episodes', $id);
    }

    public function allAdventures(): array
    {
        return SessionStore::table('adventures');
    }

    public function findAdventure(string $id): ?array
    {
        return SessionStore::find('adventures', $id);
    }

    public function createAdventure(array $data): array
    {
        return SessionStore::insert('adventures', $data);
    }

    public function updateAdventure(string $id, array $changes): ?array
    {
        return SessionStore::update('adventures', $id, $changes);
    }

    public function deleteAdventure(string $id): bool
    {
        return SessionStore::delete('adventures', $id);
    }
}
