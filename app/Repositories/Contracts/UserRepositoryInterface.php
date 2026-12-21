<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface UserRepositoryInterface
{
    public function all(): array;
    public function findById(string $id): ?array;
    public function findByEmail(string $email): ?array;
    public function create(array $data): array;
    public function update(string $id, array $changes): ?array;
}
