<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\SupabaseClient;
use App\Repositories\Contracts\ContextRepositoryInterface;

final class SupabaseContextRepository implements ContextRepositoryInterface
{
    private SupabaseClient $client;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    // -------------------------------------------------------------------------
    // Stories
    // -------------------------------------------------------------------------

    public function allStories(): array
    {
        $rows = $this->client->select('stories', ['order' => 'id.asc']);
        return array_map([$this, 'hydrateStory'], $rows);
    }

    public function findStory(string $id): ?array
    {
        $row = $this->client->findOne('stories', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateStory($row) : null;
    }

    public function createStory(array $data): array
    {
        $row = $this->client->insert('stories', [
            'id' => (string) ($data['id'] ?? id_generate('story')),
            'title' => (string) ($data['title'] ?? 'Truyện mới'),
            'subtitle' => (string) ($data['subtitle'] ?? ''),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            'emoji' => (string) ($data['emoji'] ?? '📖'),
            'estimated_minutes' => (int) ($data['estimated_minutes'] ?? 3),
            'steps' => is_array($data['steps'] ?? null) ? $data['steps'] : [],
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        return $this->hydrateStory($row);
    }

    public function updateStory(string $id, array $changes): ?array
    {
        $payload = $this->pick($changes, ['title', 'subtitle', 'cefr_level', 'emoji', 'estimated_minutes', 'steps'], ['estimated_minutes']);
        $row = $this->client->update('stories', ['id' => SupabaseClient::eq($id)], $payload);
        return $row !== null ? $this->hydrateStory($row) : null;
    }

    public function deleteStory(string $id): bool
    {
        return $this->client->delete('stories', ['id' => SupabaseClient::eq($id)]);
    }

    // -------------------------------------------------------------------------
    // Radio Episodes
    // -------------------------------------------------------------------------

    public function allRadioEpisodes(): array
    {
        $rows = $this->client->select('radio_episodes', ['order' => 'id.asc']);
        return array_map([$this, 'hydrateRadio'], $rows);
    }

    public function findRadioEpisode(string $id): ?array
    {
        $row = $this->client->findOne('radio_episodes', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateRadio($row) : null;
    }

    public function createRadioEpisode(array $data): array
    {
        $row = $this->client->insert('radio_episodes', [
            'id' => (string) ($data['id'] ?? id_generate('radio')),
            'title' => (string) ($data['title'] ?? 'Tập phát thanh mới'),
            'host' => (string) ($data['host'] ?? ''),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'A2'),
            'duration_label' => (string) ($data['duration_label'] ?? '01:30'),
            'audio_url' => (string) ($data['audio_url'] ?? ''),
            'speech_locale' => (string) ($data['speech_locale'] ?? 'en-US'),
            'description' => (string) ($data['description'] ?? ''),
            'transcript' => is_array($data['transcript'] ?? null) ? $data['transcript'] : [],
            'questions' => is_array($data['questions'] ?? null) ? $data['questions'] : [],
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        return $this->hydrateRadio($row);
    }

    public function updateRadioEpisode(string $id, array $changes): ?array
    {
        $payload = $this->pick($changes, ['title', 'host', 'cefr_level', 'duration_label', 'audio_url', 'speech_locale', 'description', 'transcript', 'questions'], []);
        $row = $this->client->update('radio_episodes', ['id' => SupabaseClient::eq($id)], $payload);
        return $row !== null ? $this->hydrateRadio($row) : null;
    }

    public function deleteRadioEpisode(string $id): bool
    {
        return $this->client->delete('radio_episodes', ['id' => SupabaseClient::eq($id)]);
    }

    // -------------------------------------------------------------------------
    // Adventures
    // -------------------------------------------------------------------------

    public function allAdventures(): array
    {
        $rows = $this->client->select('adventures', ['order' => 'id.asc']);
        return array_map([$this, 'hydrateAdventure'], $rows);
    }

    public function findAdventure(string $id): ?array
    {
        $row = $this->client->findOne('adventures', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateAdventure($row) : null;
    }

    public function createAdventure(array $data): array
    {
        $row = $this->client->insert('adventures', [
            'id' => (string) ($data['id'] ?? id_generate('adv')),
            'title' => (string) ($data['title'] ?? 'Tình huống mới'),
            'cefr_level' => (string) ($data['cefr_level'] ?? 'A2'),
            'emoji' => (string) ($data['emoji'] ?? '🧭'),
            'description' => (string) ($data['description'] ?? ''),
            'start_node_id' => (string) ($data['start_node_id'] ?? 'node-start'),
            'nodes' => is_array($data['nodes'] ?? null) ? $data['nodes'] : new \stdClass(),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        return $this->hydrateAdventure($row);
    }

    public function updateAdventure(string $id, array $changes): ?array
    {
        $payload = $this->pick($changes, ['title', 'cefr_level', 'emoji', 'description', 'start_node_id', 'nodes'], []);
        $row = $this->client->update('adventures', ['id' => SupabaseClient::eq($id)], $payload);
        return $row !== null ? $this->hydrateAdventure($row) : null;
    }

    public function deleteAdventure(string $id): bool
    {
        return $this->client->delete('adventures', ['id' => SupabaseClient::eq($id)]);
    }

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

    private function hydrateStory(array $row): array
    {
        $row['estimated_minutes'] = (int) ($row['estimated_minutes'] ?? 3);
        $row['steps'] = is_array($row['steps'] ?? null) ? $row['steps'] : [];
        return $row;
    }

    private function hydrateRadio(array $row): array
    {
        $row['transcript'] = is_array($row['transcript'] ?? null) ? $row['transcript'] : [];
        $row['questions'] = is_array($row['questions'] ?? null) ? $row['questions'] : [];
        return $row;
    }

    private function hydrateAdventure(array $row): array
    {
        $row['nodes'] = is_array($row['nodes'] ?? null) ? $row['nodes'] : [];
        return $row;
    }
}
