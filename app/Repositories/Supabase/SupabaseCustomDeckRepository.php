<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\SupabaseClient;
use App\Repositories\Contracts\CustomDeckRepositoryInterface;

final class SupabaseCustomDeckRepository implements CustomDeckRepositoryInterface
{
    private SupabaseClient $client;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    public function decksForUser(string $userId): array
    {
        $rows = $this->client->select('custom_decks', [
            'user_id' => SupabaseClient::eq($userId),
            'order' => 'created_at.desc,id.asc',
        ]);
        return array_map([$this, 'hydrateDeck'], $rows);
    }

    public function findDeck(string $id): ?array
    {
        $row = $this->client->findOne('custom_decks', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateDeck($row) : null;
    }

    public function createDeck(array $data): array
    {
        $row = $this->client->insert('custom_decks', [
            'id' => (string) ($data['id'] ?? id_generate('deck')),
            'user_id' => (string) ($data['user_id'] ?? ''),
            'title' => (string) ($data['title'] ?? 'Bộ từ mới'),
            'target_language_code' => (string) ($data['target_language_code'] ?? 'en'),
            'target_language_label' => (string) ($data['target_language_label'] ?? 'Tiếng Anh'),
            'source_language_code' => (string) ($data['source_language_code'] ?? 'vi'),
            'text_direction' => (string) ($data['text_direction'] ?? 'ltr'),
            'color' => (string) ($data['color'] ?? 'emerald'),
            'emoji' => (string) ($data['emoji'] ?? '📚'),
            'description' => (string) ($data['description'] ?? ''),
            'tags' => is_array($data['tags'] ?? null) ? array_values($data['tags']) : [],
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        return $this->hydrateDeck($row);
    }

    public function updateDeck(string $id, array $changes): ?array
    {
        $allowed = [
            'title', 'target_language_code', 'target_language_label',
            'source_language_code', 'text_direction', 'color', 'emoji', 'description', 'tags',
        ];
        $payload = [];
        foreach ($allowed as $col) {
            if (!array_key_exists($col, $changes)) {
                continue;
            }
            $payload[$col] = $col === 'tags'
                ? (is_array($changes[$col]) ? array_values($changes[$col]) : [])
                : (string) $changes[$col];
        }
        $row = $this->client->update('custom_decks', ['id' => SupabaseClient::eq($id)], $payload);
        return $row !== null ? $this->hydrateDeck($row) : null;
    }

    public function deleteDeck(string $id): bool
    {
        return $this->client->delete('custom_decks', ['id' => SupabaseClient::eq($id)]);
    }

    public function cardsForDeck(string $deckId): array
    {
        $rows = $this->client->select('custom_cards', [
            'deck_id' => SupabaseClient::eq($deckId),
            'order' => 'created_at.asc,id.asc',
        ]);
        return array_map([$this, 'hydrateCard'], $rows);
    }

    public function cardsForUser(string $userId): array
    {
        $rows = $this->client->select('custom_cards', [
            'user_id' => SupabaseClient::eq($userId),
            'order' => 'created_at.asc,id.asc',
        ]);
        return array_map([$this, 'hydrateCard'], $rows);
    }

    public function findCard(string $id): ?array
    {
        $row = $this->client->findOne('custom_cards', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateCard($row) : null;
    }

    public function createCard(array $data): array
    {
        $row = $this->client->insert('custom_cards', [
            'id' => (string) ($data['id'] ?? id_generate('card')),
            'deck_id' => (string) ($data['deck_id'] ?? ''),
            'user_id' => (string) ($data['user_id'] ?? ''),
            'term' => (string) ($data['term'] ?? ''),
            'reading' => (string) ($data['reading'] ?? ''),
            'part_of_speech' => (string) ($data['part_of_speech'] ?? ''),
            'meaning' => (string) ($data['meaning'] ?? ''),
            'example_sentence' => (string) ($data['example_sentence'] ?? ''),
            'example_translation' => (string) ($data['example_translation'] ?? ''),
            'tags' => is_array($data['tags'] ?? null) ? array_values($data['tags']) : [],
            'notes' => (string) ($data['notes'] ?? ''),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        return $this->hydrateCard($row);
    }

    public function updateCard(string $id, array $changes): ?array
    {
        $allowed = [
            'term', 'reading', 'part_of_speech', 'meaning',
            'example_sentence', 'example_translation', 'tags', 'notes',
        ];
        $payload = [];
        foreach ($allowed as $col) {
            if (!array_key_exists($col, $changes)) {
                continue;
            }
            $payload[$col] = $col === 'tags'
                ? (is_array($changes[$col]) ? array_values($changes[$col]) : [])
                : (string) $changes[$col];
        }
        $row = $this->client->update('custom_cards', ['id' => SupabaseClient::eq($id)], $payload);
        return $row !== null ? $this->hydrateCard($row) : null;
    }

    public function deleteCard(string $id): bool
    {
        return $this->client->delete('custom_cards', ['id' => SupabaseClient::eq($id)]);
    }

    private function hydrateDeck(array $row): array
    {
        $row['tags'] = is_array($row['tags'] ?? null) ? $row['tags'] : [];
        return $row;
    }

    private function hydrateCard(array $row): array
    {
        $row['tags'] = is_array($row['tags'] ?? null) ? $row['tags'] : [];
        return $row;
    }
}
