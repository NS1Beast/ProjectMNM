<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface StoreRepositoryInterface
{
    public function allProducts(bool $onlyActive = true): array;
    public function findProduct(string $id): ?array;
    public function findProductsByIds(array $ids): array;

    public function allPromotions(): array;
    public function findPromotionById(string $id): ?array;
    public function findPromotionByCode(string $code): ?array;
    public function createPromotion(array $data): array;
    public function updatePromotion(string $id, array $changes): ?array;
    public function incrementPromotionUsage(string $promoId): void;

    public function allOrders(): array;
    public function ordersByUser(string $userId): array;
    public function findOrderById(string $id): ?array;
    public function createOrder(array $data): array;
    public function updateOrder(string $id, array $changes): ?array;

    public function recentApprovalLogs(int $limit = 40): array;
    public function createApprovalLog(array $data): array;
}
