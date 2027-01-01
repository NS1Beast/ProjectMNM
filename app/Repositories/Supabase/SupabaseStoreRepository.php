<?php

declare(strict_types=1);

namespace App\Repositories\Supabase;

use App\Core\Cache;
use App\Core\SupabaseClient;
use App\Repositories\Contracts\StoreRepositoryInterface;

final class SupabaseStoreRepository implements StoreRepositoryInterface
{
    private const PRODUCTS_CACHE_KEY = 'store.products.all';
    private const PROMOS_CACHE_KEY = 'store.promotions.all';
    private const PRODUCTS_TTL = 1800;
    private const PROMOS_TTL = 600;
    private const USER_ORDERS_TTL = 300;
    private SupabaseClient $client;

    public function __construct(?SupabaseClient $client = null)
    {
        $this->client = $client ?? new SupabaseClient();
    }

    /**
     * Tải song song Sản phẩm + Mã khuyến mãi + Đơn hàng của người dùng chỉ trong 1 vòng mạng.
     */
    public function warmStore(string $userId): void
    {
        $batch = [];
        if (!Cache::has(self::PRODUCTS_CACHE_KEY)) {
            $batch['products'] = ['table' => 'store_products', 'query' => ['order' => 'base_price.asc']];
        }
        if (!Cache::has(self::PROMOS_CACHE_KEY)) {
            $batch['promotions'] = ['table' => 'promotions', 'query' => ['order' => 'created_at.desc']];
        }
        if ($userId !== '' && Cache::sessionGet('store.orders.' . $userId) === null) {
            $batch['orders'] = [
                'table' => 'orders',
                'query' => ['user_id' => SupabaseClient::eq($userId), 'order' => 'created_at.desc'],
            ];
        }
        if ($batch === []) {
            return;
        }
        $res = $this->client->selectMany($batch);
        if (isset($res['products']) && $res['products'] !== []) {
            Cache::set(self::PRODUCTS_CACHE_KEY, array_map([$this, 'hydrateProduct'], $res['products']), self::PRODUCTS_TTL);
        }
        if (isset($res['promotions'])) {
            Cache::set(self::PROMOS_CACHE_KEY, array_map([$this, 'hydratePromotion'], $res['promotions']), self::PROMOS_TTL);
        }
        if (isset($res['orders']) && $userId !== '') {
            Cache::sessionSet('store.orders.' . $userId, array_map([$this, 'hydrateOrder'], $res['orders']), self::USER_ORDERS_TTL);
        }
    }

    /**
     * Tải song song 4 bảng cho trang Admin Duyệt giá & KM chỉ trong 1 vòng mạng.
     *
     * @return array{products: array, promotions: array, orders: array, logs: array}
     */
    public function loadAdminPricingParallel(int $logLimit = 30): array
    {
        $res = $this->client->selectMany([
            'products' => ['table' => 'store_products', 'query' => ['order' => 'base_price.asc']],
            'promotions' => ['table' => 'promotions', 'query' => ['order' => 'created_at.desc']],
            'orders' => ['table' => 'orders', 'query' => ['order' => 'created_at.desc']],
            'logs' => ['table' => 'approval_logs', 'query' => ['order' => 'created_at.desc', 'limit' => (string) max(1, min(100, $logLimit))]],
        ]);
        $products = array_map([$this, 'hydrateProduct'], $res['products'] ?? []);
        $promotions = array_map([$this, 'hydratePromotion'], $res['promotions'] ?? []);
        if ($products !== []) {
            Cache::set(self::PRODUCTS_CACHE_KEY, $products, self::PRODUCTS_TTL);
        }
        Cache::set(self::PROMOS_CACHE_KEY, $promotions, self::PROMOS_TTL);
        return [
            'products' => $products,
            'promotions' => $promotions,
            'orders' => array_map([$this, 'hydrateOrder'], $res['orders'] ?? []),
            'logs' => $res['logs'] ?? [],
        ];
    }

    public function allProducts(bool $onlyActive = true): array
    {
        $all = Cache::remember(self::PRODUCTS_CACHE_KEY, self::PRODUCTS_TTL, function (): array {
            $rows = $this->client->select('store_products', ['order' => 'base_price.asc']);
            return array_map([$this, 'hydrateProduct'], $rows);
        });
        if (!$onlyActive) {
            return $all;
        }
        return array_values(array_filter($all, static fn (array $p): bool => !empty($p['is_active'])));
    }

    public function findProduct(string $id): ?array
    {
        foreach ($this->allProducts(false) as $p) {
            if (($p['id'] ?? '') === $id) {
                return $p;
            }
        }
        return null;
    }

    public function findProductsByIds(array $ids): array
    {
        $wanted = array_flip(array_values(array_unique(array_filter(array_map('strval', $ids)))));
        if (empty($wanted)) {
            return [];
        }
        $result = [];
        foreach ($this->allProducts(true) as $p) {
            if (isset($wanted[(string) $p['id']])) {
                $result[(string) $p['id']] = $p;
            }
        }
        return $result;
    }

    public function allPromotions(): array
    {
        return Cache::remember(self::PROMOS_CACHE_KEY, self::PROMOS_TTL, function (): array {
            $rows = $this->client->select('promotions', ['order' => 'created_at.desc']);
            return array_map([$this, 'hydratePromotion'], $rows);
        });
    }

    public function findPromotionById(string $id): ?array
    {
        $row = $this->client->findOne('promotions', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydratePromotion($row) : null;
    }

    public function findPromotionByCode(string $code): ?array
    {
        $clean = strtoupper(trim($code));
        if ($clean === '') {
            return null;
        }
        foreach ($this->allPromotions() as $pr) {
            if (strtoupper((string) ($pr['code'] ?? '')) === $clean) {
                return $pr;
            }
        }
        return null;
    }

    public function createPromotion(array $data): array
    {
        $payload = [
            'id' => (string) ($data['id'] ?? id_generate('promo')),
            'code' => strtoupper(trim((string) ($data['code'] ?? ''))),
            'title' => trim((string) ($data['title'] ?? 'Khuyến mãi mới')),
            'discount_type' => in_array($data['discount_type'] ?? 'percent', ['percent', 'fixed'], true) ? $data['discount_type'] : 'percent',
            'discount_value' => max(1, (int) ($data['discount_value'] ?? 10)),
            'max_discount' => max(0, (int) ($data['max_discount'] ?? 0)),
            'min_order_amount' => max(0, (int) ($data['min_order_amount'] ?? 0)),
            'usage_limit' => max(1, (int) ($data['usage_limit'] ?? 100)),
            'used_count' => max(0, (int) ($data['used_count'] ?? 0)),
            'expires_at' => !empty($data['expires_at']) ? (string) $data['expires_at'] : null,
            'is_abnormal' => (bool) ($data['is_abnormal'] ?? false),
            'abnormal_reason' => (string) ($data['abnormal_reason'] ?? ''),
            'approval_status' => (string) ($data['approval_status'] ?? 'approved'),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'created_by' => !empty($data['created_by']) ? (string) $data['created_by'] : null,
            'created_by_name' => (string) ($data['created_by_name'] ?? ''),
            'approved_by' => !empty($data['approved_by']) ? (string) $data['approved_by'] : null,
            'approved_by_name' => (string) ($data['approved_by_name'] ?? ''),
            'approved_at' => !empty($data['approved_at']) ? (string) $data['approved_at'] : null,
            'review_note' => (string) ($data['review_note'] ?? ''),
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ];

        $inserted = $this->client->insert('promotions', $payload);
        Cache::forget(self::PROMOS_CACHE_KEY);
        return $this->hydratePromotion($inserted);
    }

    public function updatePromotion(string $id, array $changes): ?array
    {
        $row = $this->client->update('promotions', ['id' => SupabaseClient::eq($id)], $changes);
        Cache::forget(self::PROMOS_CACHE_KEY);
        return $row !== null ? $this->hydratePromotion($row) : null;
    }

    public function incrementPromotionUsage(string $promoId): void
    {
        if ($promoId === '') {
            return;
        }
        try {
            $this->client->rpc('increment_promotion_usage', ['p_promo_id' => $promoId]);
            Cache::forget(self::PROMOS_CACHE_KEY);
        } catch (\Throwable) {
            // Không làm gián đoạn hoàn tất đơn nếu RPC tạm lỗi
        }
    }

    public function allOrders(): array
    {
        $rows = $this->client->select('orders', ['order' => 'created_at.desc']);
        return array_map([$this, 'hydrateOrder'], $rows);
    }

    public function ordersByUser(string $userId): array
    {
        return Cache::sessionRemember('store.orders.' . $userId, self::USER_ORDERS_TTL, function () use ($userId): array {
            $rows = $this->client->select('orders', [
                'user_id' => SupabaseClient::eq($userId),
                'order' => 'created_at.desc',
            ]);
            return array_map([$this, 'hydrateOrder'], $rows);
        });
    }

    public function findOrderById(string $id): ?array
    {
        $row = $this->client->findOne('orders', ['id' => SupabaseClient::eq($id)]);
        return $row !== null ? $this->hydrateOrder($row) : null;
    }

    public function createOrder(array $data): array
    {
        $payload = [
            'id' => (string) ($data['id'] ?? id_generate('ord')),
            'user_id' => (string) ($data['user_id'] ?? ''),
            'user_name' => (string) ($data['user_name'] ?? ''),
            'items' => is_array($data['items'] ?? null) ? array_values($data['items']) : [],
            'promo_code' => strtoupper(trim((string) ($data['promo_code'] ?? ''))),
            'client_reported_total' => (int) ($data['client_reported_total'] ?? 0),
            'server_subtotal' => (int) ($data['server_subtotal'] ?? 0),
            'server_combo_discount' => (int) ($data['server_combo_discount'] ?? 0),
            'server_promo_discount' => (int) ($data['server_promo_discount'] ?? 0),
            'server_discount_total' => (int) ($data['server_discount_total'] ?? 0),
            'server_final_total' => (int) ($data['server_final_total'] ?? 0),
            'discount_percent' => (float) ($data['discount_percent'] ?? 0),
            'price_tampered' => (bool) ($data['price_tampered'] ?? false),
            'is_abnormal_discount' => (bool) ($data['is_abnormal_discount'] ?? false),
            'abnormal_reason' => (string) ($data['abnormal_reason'] ?? ''),
            'status' => (string) ($data['status'] ?? 'completed'),
            'created_by' => !empty($data['created_by']) ? (string) $data['created_by'] : null,
            'reviewed_by' => !empty($data['reviewed_by']) ? (string) $data['reviewed_by'] : null,
            'reviewed_by_name' => (string) ($data['reviewed_by_name'] ?? ''),
            'reviewed_at' => !empty($data['reviewed_at']) ? (string) $data['reviewed_at'] : null,
            'review_note' => (string) ($data['review_note'] ?? ''),
            'fulfilled_at' => !empty($data['fulfilled_at']) ? (string) $data['fulfilled_at'] : null,
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ];

        $inserted = $this->client->insert('orders', $payload);
        if (!empty($payload['user_id'])) {
            Cache::sessionForget('store.orders.' . $payload['user_id']);
        }
        return $this->hydrateOrder($inserted);
    }

    public function updateOrder(string $id, array $changes): ?array
    {
        $row = $this->client->update('orders', ['id' => SupabaseClient::eq($id)], $changes);
        if ($row !== null && !empty($row['user_id'])) {
            Cache::sessionForget('store.orders.' . $row['user_id']);
        }
        $authId = $_SESSION['auth_user_id'] ?? null;
        if (is_string($authId) && $authId !== '') {
            Cache::sessionForget('store.orders.' . $authId);
        }
        return $row !== null ? $this->hydrateOrder($row) : null;
    }

    public function recentApprovalLogs(int $limit = 40): array
    {
        return $this->client->select('approval_logs', [
            'order' => 'created_at.desc',
            'limit' => (string) max(1, min(100, $limit)),
        ]);
    }

    public function createApprovalLog(array $data): array
    {
        $payload = [
            'id' => (string) ($data['id'] ?? id_generate('alog')),
            'entity_type' => (string) ($data['entity_type'] ?? 'order'),
            'entity_id' => (string) ($data['entity_id'] ?? ''),
            'action' => (string) ($data['action'] ?? ''),
            'actor_id' => !empty($data['actor_id']) ? (string) $data['actor_id'] : null,
            'actor_name' => (string) ($data['actor_name'] ?? ''),
            'detail' => is_array($data['detail'] ?? null) ? $data['detail'] : [],
            'created_at' => (string) ($data['created_at'] ?? now_iso()),
        ];

        try {
            return $this->client->insert('approval_logs', $payload);
        } catch (\Throwable) {
            return $payload;
        }
    }

    private function hydrateProduct(array $row): array
    {
        $row['base_price'] = (int) ($row['base_price'] ?? 0);
        $row['min_floor_price'] = (int) ($row['min_floor_price'] ?? 0);
        $row['sale_price'] = $row['sale_price'] !== null ? (int) $row['sale_price'] : null;
        $row['is_active'] = (bool) ($row['is_active'] ?? true);
        $row['features'] = is_array($row['features'] ?? null) ? $row['features'] : [];
        return $row;
    }

    private function hydratePromotion(array $row): array
    {
        $row['discount_value'] = (int) ($row['discount_value'] ?? 0);
        $row['max_discount'] = (int) ($row['max_discount'] ?? 0);
        $row['min_order_amount'] = (int) ($row['min_order_amount'] ?? 0);
        $row['usage_limit'] = (int) ($row['usage_limit'] ?? 100);
        $row['used_count'] = (int) ($row['used_count'] ?? 0);
        $row['is_abnormal'] = (bool) ($row['is_abnormal'] ?? false);
        $row['is_active'] = (bool) ($row['is_active'] ?? true);
        return $row;
    }

    private function hydrateOrder(array $row): array
    {
        $row['items'] = is_array($row['items'] ?? null) ? $row['items'] : [];
        $row['client_reported_total'] = (int) ($row['client_reported_total'] ?? 0);
        $row['server_subtotal'] = (int) ($row['server_subtotal'] ?? 0);
        $row['server_combo_discount'] = (int) ($row['server_combo_discount'] ?? 0);
        $row['server_promo_discount'] = (int) ($row['server_promo_discount'] ?? 0);
        $row['server_discount_total'] = (int) ($row['server_discount_total'] ?? 0);
        $row['server_final_total'] = (int) ($row['server_final_total'] ?? 0);
        $row['discount_percent'] = (float) ($row['discount_percent'] ?? 0);
        $row['price_tampered'] = (bool) ($row['price_tampered'] ?? false);
        $row['is_abnormal_discount'] = (bool) ($row['is_abnormal_discount'] ?? false);
        return $row;
    }
}
