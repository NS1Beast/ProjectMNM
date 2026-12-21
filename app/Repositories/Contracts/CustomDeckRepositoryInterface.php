<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface CustomDeckRepositoryInterface
{
    public function decksForUser(string $userId): array;
    public function findDeck(string $id): ?array;
    public function createDeck(array $data): array;
    public function updateDeck(string $id, array $changes): ?array;
    public function deleteDeck(string $id): bool;

    public function cardsForDeck(string $deckId): array;
    public function cardsForUser(string $userId): array;
    public function findCard(string $id): ?array;
    public function createCard(array $data): array;
    public function updateCard(string $id, array $changes): ?array;
    public function deleteCard(string $id): bool;
}
