<?php

declare(strict_types=1);

namespace App\Repositories\Postgres;

use App\Core\Database;
use App\Repositories\Contracts\CustomDeckRepositoryInterface;
use PDO;

final class PostgresCustomDeckRepository implements CustomDeckRepositoryInterface
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::pdo();
    }

    // -------------------------------------------------------------------------
    // Custom Decks
    // -------------------------------------------------------------------------

    public function decksForUser(string $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.custom_decks WHERE user_id = :user_id ORDER BY created_at DESC, id ASC');
        $stmt->execute([':user_id' => $userId]);
        return array_map([$this, 'hydrateDeck'], $stmt->fetchAll());
    }

    public function findDeck(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.custom_decks WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateDeck($row) : null;
    }

    public function createDeck(array $data): array
    {
        $userId = (string) ($data['user_id'] ?? '');
        Database::ensureUserExists($userId);

        $stmt = $this->pdo->prepare(
            'INSERT INTO public.custom_decks (
                id, user_id, title, target_language_code, target_language_label,
                source_language_code, text_direction, color, emoji, description, tags, created_at
            ) VALUES (
                :id, :user_id, :title, :target_language_code, :target_language_label,
                :source_language_code, :text_direction, :color, :emoji, :description, :tags::jsonb, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('deck')),
            ':user_id' => $userId,
            ':title' => (string) ($data['title'] ?? 'Bộ từ mới'),
            ':target_language_code' => (string) ($data['target_language_code'] ?? 'en'),
            ':target_language_label' => (string) ($data['target_language_label'] ?? 'Tiếng Anh'),
            ':source_language_code' => (string) ($data['source_language_code'] ?? 'vi'),
            ':text_direction' => (string) ($data['text_direction'] ?? 'ltr'),
            ':color' => (string) ($data['color'] ?? 'emerald'),
            ':emoji' => (string) ($data['emoji'] ?? '📚'),
            ':description' => (string) ($data['description'] ?? ''),
            ':tags' => Database::toJson($data['tags'] ?? []),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateDeck($row) : $data;
    }

    public function updateDeck(string $id, array $changes): ?array
    {
        $allowed = [
            'title', 'target_language_code', 'target_language_label',
            'source_language_code', 'text_direction', 'color', 'emoji', 'description', 'tags',
        ];
        $sets = [];
        $params = [':id' => $id];

        foreach ($allowed as $col) {
            if (!array_key_exists($col, $changes)) {
                continue;
            }
            $param = ':u_' . $col;
            if ($col === 'tags') {
                $sets[] = 'tags = ' . $param . '::jsonb';
                $params[$param] = Database::toJson($changes[$col]);
            } else {
                $sets[] = $col . ' = ' . $param;
                $params[$param] = (string) $changes[$col];
            }
        }

        if ($sets === []) {
            return $this->findDeck($id);
        }

        $stmt = $this->pdo->prepare('UPDATE public.custom_decks SET ' . implode(', ', $sets) . ' WHERE id = :id RETURNING *');
        $stmt->execute($params);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateDeck($row) : null;
    }

    public function deleteDeck(string $id): bool
    {
        // ON DELETE CASCADE trên custom_cards và srs_cards tự động dọn sạch dữ liệu liên quan
        $stmt = $this->pdo->prepare('DELETE FROM public.custom_decks WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // -------------------------------------------------------------------------
    // Custom Cards
    // -------------------------------------------------------------------------

    public function cardsForDeck(string $deckId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.custom_cards WHERE deck_id = :deck_id ORDER BY created_at ASC, id ASC');
        $stmt->execute([':deck_id' => $deckId]);
        return array_map([$this, 'hydrateCard'], $stmt->fetchAll());
    }

    public function cardsForUser(string $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.custom_cards WHERE user_id = :user_id ORDER BY created_at ASC, id ASC');
        $stmt->execute([':user_id' => $userId]);
        return array_map([$this, 'hydrateCard'], $stmt->fetchAll());
    }

    public function findCard(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM public.custom_cards WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateCard($row) : null;
    }

    public function createCard(array $data): array
    {
        $userId = (string) ($data['user_id'] ?? '');
        Database::ensureUserExists($userId);

        $stmt = $this->pdo->prepare(
            'INSERT INTO public.custom_cards (
                id, deck_id, user_id, term, reading, part_of_speech,
                meaning, example_sentence, example_translation, tags, notes, created_at
            ) VALUES (
                :id, :deck_id, :user_id, :term, :reading, :part_of_speech,
                :meaning, :example_sentence, :example_translation, :tags::jsonb, :notes, :created_at
            ) RETURNING *'
        );
        $stmt->execute([
            ':id' => (string) ($data['id'] ?? id_generate('card')),
            ':deck_id' => (string) ($data['deck_id'] ?? ''),
            ':user_id' => $userId,
            ':term' => (string) ($data['term'] ?? ''),
            ':reading' => (string) ($data['reading'] ?? ''),
            ':part_of_speech' => (string) ($data['part_of_speech'] ?? ''),
            ':meaning' => (string) ($data['meaning'] ?? ''),
            ':example_sentence' => (string) ($data['example_sentence'] ?? ''),
            ':example_translation' => (string) ($data['example_translation'] ?? ''),
            ':tags' => Database::toJson($data['tags'] ?? []),
            ':notes' => (string) ($data['notes'] ?? ''),
            ':created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateCard($row) : $data;
    }

    public function updateCard(string $id, array $changes): ?array
    {
        $allowed = [
            'term', 'reading', 'part_of_speech', 'meaning',
            'example_sentence', 'example_translation', 'tags', 'notes',
        ];
        $sets = [];
        $params = [':id' => $id];

        foreach ($allowed as $col) {
            if (!array_key_exists($col, $changes)) {
                continue;
            }
            $param = ':u_' . $col;
            if ($col === 'tags') {
                $sets[] = 'tags = ' . $param . '::jsonb';
                $params[$param] = Database::toJson($changes[$col]);
            } else {
                $sets[] = $col . ' = ' . $param;
                $params[$param] = (string) $changes[$col];
            }
        }

        if ($sets === []) {
            return $this->findCard($id);
        }

        $stmt = $this->pdo->prepare('UPDATE public.custom_cards SET ' . implode(', ', $sets) . ' WHERE id = :id RETURNING *');
        $stmt->execute($params);
        $row = $stmt->fetch();
        return is_array($row) ? $this->hydrateCard($row) : null;
    }

    public function deleteCard(string $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM public.custom_cards WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function hydrateDeck(array $row): array
    {
        $row['tags'] = Database::fromJson($row['tags'] ?? []);
        return $row;
    }

    private function hydrateCard(array $row): array
    {
        $row['tags'] = Database::fromJson($row['tags'] ?? []);
        return $row;
    }
}
