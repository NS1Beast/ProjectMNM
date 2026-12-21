<?php

declare(strict_types=1);

namespace App\Repositories\JsonSession;

use App\Core\SessionStore;
use App\Repositories\Contracts\UserRepositoryInterface;

final class JsonSessionUserRepository implements UserRepositoryInterface
{
    public function all(): array
    {
        return SessionStore::table('users');
    }

    public function findById(string $id): ?array
    {
        return SessionStore::find('users', $id);
    }

    public function findByEmail(string $email): ?array
    {
        $needle = strtolower(trim($email));
        foreach ($this->all() as $user) {
            if (strtolower((string) ($user['email'] ?? '')) === $needle) {
                return $user;
            }
        }
        return null;
    }

    public function create(array $data): array
    {
        return SessionStore::insert('users', $data);
    }

    public function update(string $id, array $changes): ?array
    {
        return SessionStore::update('users', $id, $changes);
    }
}
