<?php

declare(strict_types=1);

namespace App\Repositories\Postgres;

use App\Core\Database;
use App\Repositories\Contracts\ContextRepositoryInterface;
use PDO;

final class PostgresContextRepository implements ContextRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    // -------------------------------------------------------------------------
    // Stories
    // -------------------------------------------------------------------------

    public function allStories(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM public.stories ORDER BY id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        return array_map([$this, 'hydrateStory'], $rows);
    }

    public function findStory(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.stories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateStory($row) : null;
    }

    public function createStory(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO public.stories (
                id, title, subtitle, cefr_level, emoji, estimated_minutes, steps, created_at
            ) VALUES (
                :id, :title, :subtitle, :cefr_level, :emoji, :estimated_minutes, :steps::jsonb, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('story')),
            ':title' => (string) ($data['title'] ?? 'Story mới'),
            ':subtitle' => (string) ($data['subtitle'] ?? ''),
            ':cefr_level' => (string) ($data['cefr_level'] ?? 'A1'),
            ':emoji' => (string) ($data['emoji'] ?? '📖'),
            ':estimated_minutes' => (int) ($data['estimated_minutes'] ?? 3),
            ':steps' => Database::toJson($data['steps'] ?? []),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateStory($row) : $data;
    }

    public function updateStory(string $id, array $changes): ?array
    {
        $row = $this->updateRow(
            'public.stories',
            $id,
            $changes,
            ['title', 'subtitle', 'cefr_level', 'emoji', 'estimated_minutes', 'steps'],
            ['steps'],
            ['estimated_minutes']
        );
        return $row !== null ? $this->hydrateStory($row) : null;
    }

    public function deleteStory(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM public.stories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // -------------------------------------------------------------------------
    // Radio Episodes
    // -------------------------------------------------------------------------

    public function allRadioEpisodes(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM public.radio_episodes ORDER BY id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        return array_map([$this, 'hydrateRadio'], $rows);
    }

    public function findRadioEpisode(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.radio_episodes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateRadio($row) : null;
    }

    public function createRadioEpisode(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO public.radio_episodes (
                id, title, host, cefr_level, duration_label, audio_url,
                speech_locale, description, transcript, questions, created_at
            ) VALUES (
                :id, :title, :host, :cefr_level, :duration_label, :audio_url,
                :speech_locale, :description, :transcript::jsonb, :questions::jsonb, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('radio')),
            ':title' => (string) ($data['title'] ?? 'Radio mới'),
            ':host' => (string) ($data['host'] ?? ''),
            ':cefr_level' => (string) ($data['cefr_level'] ?? 'A2'),
            ':duration_label' => (string) ($data['duration_label'] ?? '01:30'),
            ':audio_url' => (string) ($data['audio_url'] ?? ''),
            ':speech_locale' => (string) ($data['speech_locale'] ?? 'en-US'),
            ':description' => (string) ($data['description'] ?? ''),
            ':transcript' => Database::toJson($data['transcript'] ?? []),
            ':questions' => Database::toJson($data['questions'] ?? []),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateRadio($row) : $data;
    }

    public function updateRadioEpisode(string $id, array $changes): ?array
    {
        $row = $this->updateRow(
            'public.radio_episodes',
            $id,
            $changes,
            ['title', 'host', 'cefr_level', 'duration_label', 'audio_url', 'speech_locale', 'description', 'transcript', 'questions'],
            ['transcript', 'questions'],
            []
        );
        return $row !== null ? $this->hydrateRadio($row) : null;
    }

    public function deleteRadioEpisode(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM public.radio_episodes WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // -------------------------------------------------------------------------
    // Adventures
    // -------------------------------------------------------------------------

    public function allAdventures(): array
    {
        $stmt = $this->pdo->query('SELECT * FROM public.adventures ORDER BY id ASC');
        $rows = $stmt ? $stmt->fetchAll() : [];
        return array_map([$this, 'hydrateAdventure'], $rows);
    }

    public function findAdventure(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.adventures WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateAdventure($row) : null;
    }

    public function createAdventure(array $data): array
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO public.adventures (
                id, title, cefr_level, emoji, description, start_node_id, nodes, created_at
            ) VALUES (
                :id, :title, :cefr_level, :emoji, :description, :start_node_id, :nodes::jsonb, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('adv')),
            ':title' => (string) ($data['title'] ?? 'Adventure mới'),
            ':cefr_level' => (string) ($data['cefr_level'] ?? 'A2'),
            ':emoji' => (string) ($data['emoji'] ?? '🧭'),
            ':description' => (string) ($data['description'] ?? ''),
            ':start_node_id' => (string) ($data['start_node_id'] ?? 'node-start'),
            ':nodes' => Database::toJson($data['nodes'] ?? new \stdClass()),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateAdventure($row) : $data;
    }

    public function updateAdventure(string $id, array $changes): ?array
    {
        $row = $this->updateRow(
            'public.adventures',
            $id,
            $changes,
            ['title', 'cefr_level', 'emoji', 'description', 'start_node_id', 'nodes'],
            ['nodes'],
            []
        );
        return $row !== null ? $this->hydrateAdventure($row) : null;
    }

    public function deleteAdventure(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM public.adventures WHERE id = :id');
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

    private function hydrateStory(array $row): array
    {
        $row['estimated_minutes'] = (int) ($row['estimated_minutes'] ?? 3);
        $row['steps'] = Database::fromJson($row['steps'] ?? []);
        return $row;
    }

    private function hydrateRadio(array $row): array
    {
        $row['transcript'] = Database::fromJson($row['transcript'] ?? []);
        $row['questions'] = Database::fromJson($row['questions'] ?? []);
        return $row;
    }

    private function hydrateAdventure(array $row): array
    {
        $row['nodes'] = Database::fromJson($row['nodes'] ?? []);
        return $row;
    }
}
