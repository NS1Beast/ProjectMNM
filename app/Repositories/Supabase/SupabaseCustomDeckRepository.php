<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\Cache;
use App\Core\SupabaseClient;
use App\Repositories\Contracts\CustomDeckRepositoryInterface;

final class SupabaseCustomDeckRepository implements CustomDeckRepositoryInterface
{
    private const USER_TTL = 300;
    private SupabaseClient $client;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    public function warmForUser(string $userId): void
    {
        $batch = [];
        if (Cache::sessionGet('decks.' . $userId) === null) {
            $batch['decks'] = [
                'table' => 'custom_decks',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'created_at.desc,id.asc'],
            ];
        }
        if (Cache::sessionGet('cards.' . $userId) === null) {
            $batch['cards'] = [
                'table' => 'custom_cards',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'created_at.asc,id.asc'],
            ];
        }
        if ($batch === []) {
            return;
        }
        $res = $this->client->selectMany($batch);
        if (isset($res['decks'])) {
            Cache::sessionSet('decks.' . $userId, array_map([$this, 'hydrateDeck'], $res['decks']), self::USER_TTL);
        }
        if (isset($res['cards'])) {
            Cache::sessionSet('cards.' . $userId, array_map([$this, 'hydrateCard'], $res['cards']), self::USER_TTL);
        }
    }

    public function decksForUser(string $userId): array
    {
        return Cache::sessionRemember('decks.' . $userId, self::USER_TTL, function () use ($userId): array {
            $rows = $this->client->select('custom_decks', [
                'user_id' => SupabaseClient::eq($userId),
                'order' => 'created_at.desc,id.asc',
            ]);
            return array_map([$this, 'hydrateDeck'], $rows);
        });
    }

    public function findDeck(string $id): ?array
    {
        $uid = $_SESSION['auth_user_id'] ?? null;
        if (is_string($uid) && $uid !== '') {
            $cached = Cache::sessionGet('decks.' . $uid);
            if (is_array($cached)) {
                foreach ($cached as $d) {
                    if (($d['id'] ?? '') === $id) {
                        return $d;
                    }
                }
            }
        }
        $row = $this->client->findOne('custom_decks', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateDeck($row) : null;
    }

    public function createDeck(array $data): array
    {
        $userId = (string) ($data['user_id'] ?? '');
        $row = $this->client->insert('custom_decks', [
            'id' => (string) ($data['id'] ?? id_generate('deck')),
            'user_id' => $userId,
            'title' => (string) ($data['title'] ?? 'Bộ từ mới'),
            'target_language_code' => (string) ($data['target_language_code'] ?? 'en'),
            'target_language_label' => (string) ($data['target_language_label'] ?? 'Tiếng Anh'),
            'source_language_code' => (string) ($data['source_language_code'] ?? 'vi'),
            'text_direction' => (string) ($data['text_direction'] ?? 'ltr'),
            'color' => (string) ($data['color'] ?? 'sky'),
            'emoji' => (string) ($data['emoji'] ?? '📚'),
            'description' => (string) ($data['description'] ?? ''),
            'tags' => is_array($data['tags'] ?? null) ? array_values($data['tags']) : [],
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ]);
        if ($userId !== '') {
            Cache::sessionForget('decks.' . $userId);
        }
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
        $this->invalidateCurrentUserDecks($row['user_id'] ?? null);
        return $row !== null ? $this->hydrateDeck($row) : null;
    }

    public function deleteDeck(string $id): bool
    {
        $ok = $this->client->delete('custom_decks', ['id' => SupabaseClient::eq($id)]);
        $this->invalidateCurrentUserDecks(null);
        return $ok;
    }

    public function cardsForDeck(string $deckId): array
    {
        $uid = $_SESSION['auth_user_id'] ?? null;
        if (is_string($uid) && $uid !== '') {
            $cached = Cache::sessionGet('cards.' . $uid);
            if (is_array($cached)) {
                return array_values(array_filter(
                    $cached,
                    static fn (array $c): bool => ($c['deck_id'] ?? '') === $deckId
                ));
            }
        }
        $rows = $this->client->select('custom_cards', [
            'deck_id' => SupabaseClient::eq($deckId),
            'order' => 'created_at.asc,id.asc',
        ]);
        return array_map([$this, 'hydrateCard'], $rows);
    }

    public function cardsForUser(string $userId): array
    {
        return Cache::sessionRemember('cards.' . $userId, self::USER_TTL, function () use ($userId): array {
            $rows = $this->client->select('custom_cards', [
                'user_id' => SupabaseClient::eq($userId),
                'order' => 'created_at.asc,id.asc',
            ]);
            return array_map([$this, 'hydrateCard'], $rows);
        });
    }

    public function findCard(string $id): ?array
    {
        $uid = $_SESSION['auth_user_id'] ?? null;
        if (is_string($uid) && $uid !== '') {
            $cached = Cache::sessionGet('cards.' . $uid);
            if (is_array($cached)) {
                foreach ($cached as $c) {
                    if (($c['id'] ?? '') === $id) {
                        return $c;
                    }
                }
            }
        }
        $row = $this->client->findOne('custom_cards', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateCard($row) : null;
    }

    public function createCard(array $data): array
    {
        $userId = (string) ($data['user_id'] ?? '');
        $row = $this->client->insert('custom_cards', [
            'id' => (string) ($data['id'] ?? id_generate('card')),
            'deck_id' => (string) ($data['deck_id'] ?? ''),
            'user_id' => $userId,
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
        $this->invalidateCurrentUserDecks($userId);
        return $this->hydrateCard($row);
    }

    /**
     * Chèn nhiều thẻ từ cùng lúc chỉ trong 1 truy vấn POST duy nhất (tăng tốc mở khóa bộ từ Pro khi checkout).
     *
     * @param array<int, array<string, mixed>> $cards
     * @return array<int, array<string, mixed>>
     */
    public function createCardsBulk(array $cards): array
    {
        if ($cards === []) {
            return [];
        }
        $payloads = [];
        $userId = '';
        foreach ($cards as $data) {
            $uid = (string) ($data['user_id'] ?? '');
            if ($uid !== '') {
                $userId = $uid;
            }
            $payloads[] = [
                'id' => (string) ($data['id'] ?? id_generate('card')),
                'deck_id' => (string) ($data['deck_id'] ?? ''),
                'user_id' => $uid,
                'term' => (string) ($data['term'] ?? ''),
                'reading' => (string) ($data['reading'] ?? ''),
                'part_of_speech' => (string) ($data['part_of_speech'] ?? ''),
                'meaning' => (string) ($data['meaning'] ?? ''),
                'example_sentence' => (string) ($data['example_sentence'] ?? ''),
                'example_translation' => (string) ($data['example_translation'] ?? ''),
                'tags' => is_array($data['tags'] ?? null) ? array_values($data['tags']) : [],
                'notes' => (string) ($data['notes'] ?? ''),
                'created_at' => (string) ($data['created_at'] ?? now_iso()),
            ];
        }
        $rows = $this->client->insertMany('custom_cards', $payloads);
        $this->invalidateCurrentUserDecks($userId);
        return array_map([$this, 'hydrateCard'], $rows);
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
        $this->invalidateCurrentUserDecks($row['user_id'] ?? null);
        return $row !== null ? $this->hydrateCard($row) : null;
    }

    public function deleteCard(string $id): bool
    {
        $ok = $this->client->delete('custom_cards', ['id' => SupabaseClient::eq($id)]);
        $this->invalidateCurrentUserDecks(null);
        return $ok;
    }

    private function invalidateCurrentUserDecks(mixed $userId): void
    {
        if (is_string($userId) && $userId !== '') {
            Cache::sessionForget('decks.' . $userId);
            Cache::sessionForget('cards.' . $userId);
        }
        $authId = $_SESSION['auth_user_id'] ?? null;
        if (is_string($authId) && $authId !== '') {
            Cache::sessionForget('decks.' . $authId);
            Cache::sessionForget('cards.' . $authId);
        }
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
