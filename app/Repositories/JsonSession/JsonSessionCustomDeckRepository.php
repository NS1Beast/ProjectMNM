<?php

declare(strict_types=1);

namespace App\Repositories\JsonSession;

use App\Core\SessionStore;
use App\Repositories\Contracts\CustomDeckRepositoryInterface;

final class JsonSessionCustomDeckRepository implements CustomDeckRepositoryInterface
{
    public function decksForUser(string $userId): array
    {
        return array_values(array_filter(
            SessionStore::table('custom_decks'),
            static fn (array $d): bool => ($d['user_id'] ?? '') === $userId
        ));
    }

    public function findDeck(string $id): ?array
    {
        return SessionStore::find('custom_decks', $id);
    }

    public function createDeck(array $data): array
    {
        return SessionStore::insert('custom_decks', $data);
    }

    public function updateDeck(string $id, array $changes): ?array
    {
        return SessionStore::update('custom_decks', $id, $changes);
    }

    public function deleteDeck(string $id): bool
    {
        $cards = SessionStore::table('custom_cards');
        $remaining = array_values(array_filter($cards, static fn (array $c): bool => ($c['deck_id'] ?? '') !== $id));
        SessionStore::replaceTable('custom_cards', $remaining);
        return SessionStore::delete('custom_decks', $id);
    }

    public function cardsForDeck(string $deckId): array
    {
        return array_values(array_filter(
            SessionStore::table('custom_cards'),
            static fn (array $c): bool => ($c['deck_id'] ?? '') === $deckId
        ));
    }

    public function cardsForUser(string $userId): array
    {
        $deckIds = array_column($this->decksForUser($userId), 'id');
        return array_values(array_filter(
            SessionStore::table('custom_cards'),
            static fn (array $c): bool => in_array($c['deck_id'] ?? '', $deckIds, true)
        ));
    }

    public function findCard(string $id): ?array
    {
        return SessionStore::find('custom_cards', $id);
    }

    public function createCard(array $data): array
    {
        return SessionStore::insert('custom_cards', $data);
    }

    public function updateCard(string $id, array $changes): ?array
    {
        return SessionStore::update('custom_cards', $id, $changes);
    }

    public function deleteCard(string $id): bool
    {
        return SessionStore::delete('custom_cards', $id);
    }
}
