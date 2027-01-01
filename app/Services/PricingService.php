<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\StoreRepositoryInterface;
use App\Repositories\RepositoryFactory;

/**
 * Dịch vụ tính lại giá & khuyến mãi 100% ở phía Server, phát hiện sửa giá phía client (F12),
 * phát hiện giá giảm bất thường và thực thi nguyên tắc Maker-Checker (bắt buộc Admin khác duyệt).
 */
final class PricingService
{
    private StoreRepositoryInterface $storeRepo;

    public function __construct(?StoreRepositoryInterface $storeRepo = null)
    {
        $this->storeRepo = $storeRepo ?? RepositoryFactory::store();
    }

    /** @return array{combo_min_items: int, combo_discount_percent: int, abnormal_discount_percent: float, abnormal_discount_amount: int} */
    public function thresholds(): array
    {
        $cfg = app_config('pricing', []);
        return [
            'combo_min_items' => max(2, (int) ($cfg['combo_min_items'] ?? 2)),
            'combo_discount_percent' => max(0, (int) ($cfg['combo_discount_percent'] ?? 10)),
            'abnormal_discount_percent' => max(1.0, (float) ($cfg['abnormal_discount_percent'] ?? 40.0)),
            'abnormal_discount_amount' => max(10000, (int) ($cfg['abnormal_discount_amount'] ?? 300000)),
        ];
    }

    /**
     * Kiểm tra một cấu hình khuyến mãi có thuộc diện giảm giá bất thường không.
     * @return array{is_abnormal: bool, reason: string}
     */
    public function evaluatePromotionAnomaly(string $discountType, int $discountValue, int $maxDiscount = 0): array
    {
        $th = $this->thresholds();
        $reasons = [];

        if ($discountType === 'percent' && $discountValue > $th['abnormal_discount_percent']) {
            $reasons[] = sprintf(
                'Mức giảm %d%% vượt ngưỡng cho phép tối đa %.0f%%.',
                $discountValue,
                $th['abnormal_discount_percent']
            );
        }
        if ($discountType === 'fixed' && $discountValue > $th['abnormal_discount_amount']) {
            $reasons[] = sprintf(
                'Mức giảm cố định %s vượt ngưỡng bất thường %s.',
                format_vnd($discountValue),
                format_vnd($th['abnormal_discount_amount'])
            );
        }
        if ($maxDiscount > $th['abnormal_discount_amount']) {
            $reasons[] = sprintf(
                'Trần giảm tối đa %s vượt ngưỡng %s.',
                format_vnd($maxDiscount),
                format_vnd($th['abnormal_discount_amount'])
            );
        }

        return [
            'is_abnormal' => !empty($reasons),
            'reason' => implode(' ', $reasons),
        ];
    }

    /**
     * Tính lại TOÀN BỘ giá sản phẩm, ưu đãi combo và mã khuyến mãi 100% từ dữ liệu Server (Supabase).
     * Tuyệt đối KHÔNG tin đơn giá hay tổng tiền do trình duyệt gửi lên.
     *
     * @param array<int, array{product_id: string, qty: int}> $cartItems
     * @return array<string, mixed>
     */
    public function calculateQuote(array $cartItems, string $promoCode = '', ?int $clientReportedTotal = null): array
    {
        $th = $this->thresholds();
        $normalizedCart = [];
        foreach ($cartItems as $row) {
            $pid = trim((string) ($row['product_id'] ?? ''));
            $qty = max(1, min(10, (int) ($row['qty'] ?? 1)));
            if ($pid === '') {
                continue;
            }
            $normalizedCart[$pid] = ($normalizedCart[$pid] ?? 0) + $qty;
        }

        if (empty($normalizedCart)) {
            return ['ok' => false, 'error' => 'Giỏ hàng đang trống. Vui lòng chọn ít nhất 1 gói học hoặc bộ từ vựng.'];
        }

        $productsMap = $this->storeRepo->findProductsByIds(array_keys($normalizedCart));
        if (empty($productsMap)) {
            return ['ok' => false, 'error' => 'Không tìm thấy sản phẩm hợp lệ trên hệ thống.'];
        }

        $items = [];
        $serverSubtotal = 0;
        $totalFloorPrice = 0;
        $totalQty = 0;

        foreach ($normalizedCart as $pid => $qty) {
            if (!isset($productsMap[$pid])) {
                continue;
            }
            $prod = $productsMap[$pid];
            $basePrice = (int) ($prod['base_price'] ?? 0);
            $salePrice = $prod['sale_price'] !== null ? (int) $prod['sale_price'] : null;
            $unitPrice = ($salePrice !== null && $salePrice < $basePrice) ? $salePrice : $basePrice;
            $floorUnit = (int) ($prod['min_floor_price'] ?? 0);
            $lineTotal = $unitPrice * $qty;

            $serverSubtotal += $lineTotal;
            $totalFloorPrice += ($floorUnit * $qty);
            $totalQty += $qty;

            $items[] = [
                'product_id' => $pid,
                'title' => (string) $prod['title'],
                'emoji' => (string) ($prod['emoji'] ?? '📘'),
                'qty' => $qty,
                'base_price' => $basePrice,
                'unit_price' => $unitPrice,
                'min_floor_price' => $floorUnit,
                'line_total' => $lineTotal,
            ];
        }

        if (empty($items)) {
            return ['ok' => false, 'error' => 'Các sản phẩm đã chọn hiện không còn khả dụng.'];
        }

        // 1. Ưu đãi Combo tự động ở Server (mua từ 2 sản phẩm trở lên giảm thêm 10%)
        $comboDiscount = 0;
        if ($totalQty >= $th['combo_min_items'] && $th['combo_discount_percent'] > 0) {
            $comboDiscount = (int) round($serverSubtotal * $th['combo_discount_percent'] / 100);
        }

        // 2. Xác thực & tính lại mã khuyến mãi 100% ở Server
        $cleanCode = strtoupper(trim($promoCode));
        $promoDiscount = 0;
        $appliedPromo = null;
        $promoMessage = '';
        $promoError = '';

        if ($cleanCode !== '') {
            $promo = $this->storeRepo->findPromotionByCode($cleanCode);
            if ($promo === null) {
                $promoError = 'Mã khuyến mãi "' . $cleanCode . '" không tồn tại.';
            } elseif (($promo['approval_status'] ?? '') === 'pending_approval') {
                $promoError = 'Mã "' . $cleanCode . '" đang ở trạng thái CHỜ ADMIN KHÁC DUYỆT (giảm giá bất thường) nên chưa thể áp dụng.';
            } elseif (($promo['approval_status'] ?? '') !== 'approved' || empty($promo['is_active'])) {
                $promoError = 'Mã khuyến mãi "' . $cleanCode . '" đã bị từ chối hoặc tạm ngưng.';
            } elseif (!empty($promo['expires_at']) && strtotime((string) $promo['expires_at']) < time()) {
                $promoError = 'Mã khuyến mãi "' . $cleanCode . '" đã hết hạn sử dụng.';
            } elseif ((int) $promo['usage_limit'] < 99999999 && (int) $promo['used_count'] >= (int) $promo['usage_limit']) {
                $promoError = 'Mã khuyến mãi "' . $cleanCode . '" đã hết lượt sử dụng.';
            } elseif ($serverSubtotal < (int) $promo['min_order_amount']) {
                $promoError = 'Mã "' . $cleanCode . '" yêu cầu đơn tối thiểu ' . format_vnd((int) $promo['min_order_amount']) . '.';
            } else {
                $afterCombo = max(0, $serverSubtotal - $comboDiscount);
                if (($promo['discount_type'] ?? 'percent') === 'percent') {
                    $raw = (int) round($afterCombo * ((int) $promo['discount_value']) / 100);
                    $cap = (int) ($promo['max_discount'] ?? 0);
                    $promoDiscount = $cap > 0 ? min($raw, $cap) : $raw;
                } else {
                    $promoDiscount = min($afterCombo, (int) $promo['discount_value']);
                }
                $appliedPromo = $promo;
                $promoMessage = 'Áp dụng mã ' . $cleanCode . ' (-' . format_vnd($promoDiscount) . ').';
            }
        }

        $discountTotal = min($serverSubtotal, $comboDiscount + $promoDiscount);
        $finalTotal = max(0, $serverSubtotal - $discountTotal);
        $discountPercent = $serverSubtotal > 0 ? round(($discountTotal / $serverSubtotal) * 100, 2) : 0.0;

        // 3. Phát hiện sửa giá từ phía trình duyệt (F12 / Tampering)
        $priceTampered = ($clientReportedTotal !== null && $clientReportedTotal !== $finalTotal);

        // 4. Phát hiện mức giảm giá bất thường trên đơn hàng
        $abnormalReasons = [];
        if ($discountPercent > $th['abnormal_discount_percent']) {
            $abnormalReasons[] = sprintf(
                'Tổng mức giảm %.1f%% vượt ngưỡng cảnh báo %.0f%%.',
                $discountPercent,
                $th['abnormal_discount_percent']
            );
        }
        if ($discountTotal > $th['abnormal_discount_amount']) {
            $abnormalReasons[] = sprintf(
                'Tổng tiền giảm %s vượt ngưỡng %s.',
                format_vnd($discountTotal),
                format_vnd($th['abnormal_discount_amount'])
            );
        }
        if ($finalTotal < $totalFloorPrice) {
            $abnormalReasons[] = sprintf(
                'Giá sau giảm %s thấp hơn giá sàn tối thiểu %s.',
                format_vnd($finalTotal),
                format_vnd($totalFloorPrice)
            );
        }
        if ($appliedPromo !== null && !empty($appliedPromo['is_abnormal'])) {
            $abnormalReasons[] = 'Đơn hàng sử dụng mã giảm sâu đặc biệt (' . $appliedPromo['code'] . ').';
        }

        $isAbnormal = !empty($abnormalReasons);

        return [
            'ok' => true,
            'items' => $items,
            'total_qty' => $totalQty,
            'server_subtotal' => $serverSubtotal,
            'total_floor_price' => $totalFloorPrice,
            'server_combo_discount' => $comboDiscount,
            'server_promo_discount' => $promoDiscount,
            'server_discount_total' => $discountTotal,
            'server_final_total' => $finalTotal,
            'discount_percent' => $discountPercent,
            'client_reported_total' => $clientReportedTotal ?? $finalTotal,
            'price_tampered' => $priceTampered,
            'promo_code' => $appliedPromo !== null ? (string) $appliedPromo['code'] : '',
            'applied_promo' => $appliedPromo,
            'promo_message' => $promoMessage,
            'promo_error' => $promoError,
            'is_abnormal_discount' => $isAbnormal,
            'abnormal_reason' => implode(' ', $abnormalReasons),
            'requires_admin_approval' => $isAbnormal,
        ];
    }

    /**
     * Đặt đơn hàng sau khi tính lại giá 100% ở Server.
     * @param array<int, array{product_id: string, qty: int}> $cartItems
     * @return array<string, mixed>
     */
    public function placeOrder(array $buyer, array $cartItems, string $promoCode = '', ?int $clientReportedTotal = null): array
    {
        $quote = $this->calculateQuote($cartItems, $promoCode, $clientReportedTotal);
        if (empty($quote['ok'])) {
            return $quote;
        }
        if ($promoCode !== '' && !empty($quote['promo_error'])) {
            return ['ok' => false, 'error' => $quote['promo_error'], 'quote' => $quote];
        }

        $status = !empty($quote['requires_admin_approval']) ? 'pending_approval' : 'completed';
        $now = now_iso();

        $order = $this->storeRepo->createOrder([
            'id' => id_generate('ord'),
            'user_id' => (string) $buyer['id'],
            'user_name' => (string) ($buyer['name'] ?? 'Học viên'),
            'items' => $quote['items'],
            'promo_code' => (string) $quote['promo_code'],
            'client_reported_total' => (int) $quote['client_reported_total'],
            'server_subtotal' => (int) $quote['server_subtotal'],
            'server_combo_discount' => (int) $quote['server_combo_discount'],
            'server_promo_discount' => (int) $quote['server_promo_discount'],
            'server_discount_total' => (int) $quote['server_discount_total'],
            'server_final_total' => (int) $quote['server_final_total'],
            'discount_percent' => (float) $quote['discount_percent'],
            'price_tampered' => (bool) $quote['price_tampered'],
            'is_abnormal_discount' => (bool) $quote['is_abnormal_discount'],
            'abnormal_reason' => (string) $quote['abnormal_reason'],
            'status' => $status,
            'created_by' => (string) $buyer['id'],
            'fulfilled_at' => $status === 'completed' ? $now : null,
            'created_at' => $now,
        ]);

        // Tăng lượt dùng mã khuyến mãi an toàn qua RPC SECURITY DEFINER
        if (!empty($quote['applied_promo']['id'])) {
            $this->storeRepo->incrementPromotionUsage((string) $quote['applied_promo']['id']);
        }

        // Ghi log nếu phát hiện trình duyệt cố tình sửa giá (F12)
        if (!empty($quote['price_tampered'])) {
            $this->storeRepo->createApprovalLog([
                'entity_type' => 'order',
                'entity_id' => (string) $order['id'],
                'action' => 'price_tamper_detected',
                'actor_id' => (string) $buyer['id'],
                'actor_name' => (string) ($buyer['name'] ?? 'Học viên'),
                'detail' => [
                    'client_reported_total' => (int) $quote['client_reported_total'],
                    'server_final_total' => (int) $quote['server_final_total'],
                    'note' => 'Phát hiện giá gửi từ client không khớp giá tính lại trên server.',
                ],
            ]);
        }

        if ($status === 'pending_approval') {
            $this->storeRepo->createApprovalLog([
                'entity_type' => 'order',
                'entity_id' => (string) $order['id'],
                'action' => 'created',
                'actor_id' => (string) $buyer['id'],
                'actor_name' => (string) ($buyer['name'] ?? 'Học viên'),
                'detail' => [
                    'server_final_total' => (int) $quote['server_final_total'],
                    'discount_percent' => (float) $quote['discount_percent'],
                    'reason' => (string) $quote['abnormal_reason'],
                ],
            ]);
        } else {
            $this->fulfillOrder($order, $buyer);
        }

        return [
            'ok' => true,
            'order' => $order,
            'quote' => $quote,
        ];
    }

    /**
     * Admin tạo mã khuyến mãi mới — tự động phát hiện mức giảm bất thường để ép vào hàng đợi Maker-Checker.
     * @return array{ok: bool, promotion?: array, is_abnormal?: bool, error?: string}
     */
    public function createPromotionByAdmin(array $admin, array $input): array
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', trim((string) ($input['code'] ?? ''))) ?? '');
        $title = trim((string) ($input['title'] ?? ''));
        $discountType = in_array($input['discount_type'] ?? 'percent', ['percent', 'fixed'], true)
            ? (string) $input['discount_type']
            : 'percent';
        $discountValue = max(1, (int) ($input['discount_value'] ?? 0));
        $maxDiscount = max(0, (int) ($input['max_discount'] ?? 0));
        $minOrder = max(0, (int) ($input['min_order_amount'] ?? 0));
        $unlimited = !empty($input['unlimited']);
        $usageLimit = $unlimited ? 999999999 : max(1, (int) ($input['usage_limit'] ?? 50));
        $daysValid = $unlimited ? 0 : max(0, min(3650, (int) ($input['days_valid'] ?? 30)));

        if ($code === '' || strlen($code) < 3) {
            return ['ok' => false, 'error' => 'Mã khuyến mãi phải gồm ít nhất 3 ký tự chữ hoặc số.'];
        }
        if ($title === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập tên chương trình khuyến mãi.'];
        }
        if ($discountType === 'percent' && $discountValue > 100) {
            return ['ok' => false, 'error' => 'Mức giảm phần trăm không được vượt quá 100%.'];
        }
        if ($this->storeRepo->findPromotionByCode($code) !== null) {
            return ['ok' => false, 'error' => 'Mã khuyến mãi "' . $code . '" đã tồn tại trên hệ thống.'];
        }

        $anomaly = $this->evaluatePromotionAnomaly($discountType, $discountValue, $maxDiscount);
        $isAbnormal = $anomaly['is_abnormal'];
        $expiresAt = $daysValid > 0
            ? (new \DateTimeImmutable('now', new \DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'))))
                ->modify('+' . $daysValid . ' days')
                ->format(\DateTimeInterface::ATOM)
            : null;

        $promo = $this->storeRepo->createPromotion([
            'id' => id_generate('promo'),
            'code' => $code,
            'title' => $title,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'max_discount' => $maxDiscount,
            'min_order_amount' => $minOrder,
            'usage_limit' => $usageLimit,
            'used_count' => 0,
            'expires_at' => $expiresAt,
            'is_abnormal' => $isAbnormal,
            'abnormal_reason' => $isAbnormal
                ? ($anomaly['reason'] . ' Bắt buộc một Quản trị viên khác xác nhận theo nguyên tắc Maker-Checker.')
                : '',
            'approval_status' => $isAbnormal ? 'pending_approval' : 'approved',
            'is_active' => !$isAbnormal,
            'created_by' => (string) $admin['id'],
            'created_by_name' => (string) ($admin['name'] ?? 'Quản trị viên'),
            'approved_by' => null,
            'approved_by_name' => $isAbnormal ? '' : 'Tự động (Trong ngưỡng chuẩn)',
            'approved_at' => $isAbnormal ? null : now_iso(),
        ]);

        $this->storeRepo->createApprovalLog([
            'entity_type' => 'promotion',
            'entity_id' => (string) $promo['id'],
            'action' => 'created',
            'actor_id' => (string) $admin['id'],
            'actor_name' => (string) ($admin['name'] ?? 'Quản trị viên'),
            'detail' => [
                'code' => $code,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'is_abnormal' => $isAbnormal,
                'status' => $promo['approval_status'],
            ],
        ]);

        return ['ok' => true, 'promotion' => $promo, 'is_abnormal' => $isAbnormal];
    }

    /**
     * Phê duyệt / Từ chối mã khuyến mãi bất thường — CHẶN CỨNG NẾU ADMIN TỰ DUYỆT MÃ CỦA MÌNH!
     * @return array{ok: bool, error?: string, promotion?: array}
     */
    public function reviewPromotion(string $promoId, array $reviewer, string $decision, string $note = ''): array
    {
        $promo = $this->storeRepo->findPromotionById($promoId);
        if ($promo === null) {
            return ['ok' => false, 'error' => 'Không tìm thấy mã khuyến mãi cần duyệt.'];
        }
        if (($promo['approval_status'] ?? '') !== 'pending_approval') {
            return ['ok' => false, 'error' => 'Mã khuyến mãi này không ở trạng thái chờ duyệt.'];
        }

        if (!in_array($decision, ['approve', 'reject'], true)) {
            return ['ok' => false, 'error' => 'Hành động phê duyệt không hợp lệ.'];
        }

        $reviewerId = trim((string) ($reviewer['id'] ?? ''));
        $reviewerAuthUid = trim((string) ($reviewer['auth_uid'] ?? ''));
        $makerId = trim((string) ($promo['created_by'] ?? ''));

        // KIỂM TRA MAKER-CHECKER CỨNG TẦNG ỨNG DỤNG (song song với CHECK constraint & RLS tầng PostgreSQL)
        if ($makerId === '' || $reviewerId === '' || $makerId === $reviewerId || ($reviewerAuthUid !== '' && $makerId === $reviewerAuthUid)) {
            $this->storeRepo->createApprovalLog([
                'entity_type' => 'promotion',
                'entity_id' => $promoId,
                'action' => 'self_approve_blocked',
                'actor_id' => $reviewerId !== '' ? $reviewerId : null,
                'actor_name' => (string) ($reviewer['name'] ?? 'Quản trị viên'),
                'detail' => [
                    'code' => $promo['code'],
                    'maker_id' => $makerId,
                    'reviewer_id' => $reviewerId,
                    'reason' => 'Chặn hành vi tự duyệt khuyến mãi giảm giá bất thường của chính mình.',
                ],
            ]);
            return [
                'ok' => false,
                'error' => 'Vi phạm nguyên tắc Maker-Checker: Bạn là người tạo mã "' . $promo['code'] . '" nên KHÔNG được tự duyệt hay tự từ chối. Bắt buộc phải đăng nhập bằng một tài khoản Quản trị viên khác!',
            ];
        }

        $newStatus = $decision === 'approve' ? 'approved' : 'rejected';
        $updated = $this->storeRepo->updatePromotion($promoId, [
            'approval_status' => $newStatus,
            'is_active' => $newStatus === 'approved',
            'approved_by' => $reviewerId,
            'approved_by_name' => (string) ($reviewer['name'] ?? 'Quản trị viên'),
            'approved_at' => now_iso(),
            'review_note' => trim($note),
        ]);

        $this->storeRepo->createApprovalLog([
            'entity_type' => 'promotion',
            'entity_id' => $promoId,
            'action' => $newStatus,
            'actor_id' => $reviewerId,
            'actor_name' => (string) ($reviewer['name'] ?? 'Quản trị viên'),
            'detail' => [
                'code' => $promo['code'],
                'maker' => $promo['created_by_name'] ?? $makerId,
                'note' => trim($note),
            ],
        ]);

        return ['ok' => true, 'promotion' => $updated ?? $promo];
    }

    /**
     * Phê duyệt / Từ chối đơn hàng giảm giá bất thường — CHẶN CỨNG NẾU NGƯỜI TẠO TỰ DUYỆT!
     * @return array{ok: bool, error?: string, order?: array}
     */
    public function reviewOrder(string $orderId, array $reviewer, string $decision, string $note = ''): array
    {
        $order = $this->storeRepo->findOrderById($orderId);
        if ($order === null) {
            return ['ok' => false, 'error' => 'Không tìm thấy đơn hàng cần duyệt.'];
        }
        if (($order['status'] ?? '') !== 'pending_approval') {
            return ['ok' => false, 'error' => 'Đơn hàng này không ở trạng thái chờ duyệt.'];
        }

        if (!in_array($decision, ['approve', 'reject'], true)) {
            return ['ok' => false, 'error' => 'Hành động phê duyệt đơn hàng không hợp lệ.'];
        }

        $reviewerId = trim((string) ($reviewer['id'] ?? ''));
        $reviewerAuthUid = trim((string) ($reviewer['auth_uid'] ?? ''));
        $makerId = trim((string) ($order['created_by'] ?? $order['user_id'] ?? ''));
        $buyerId = trim((string) ($order['user_id'] ?? ''));

        if (
            $reviewerId === ''
            || $makerId === ''
            || $makerId === $reviewerId
            || $buyerId === $reviewerId
            || ($reviewerAuthUid !== '' && ($makerId === $reviewerAuthUid || $buyerId === $reviewerAuthUid))
        ) {
            $this->storeRepo->createApprovalLog([
                'entity_type' => 'order',
                'entity_id' => $orderId,
                'action' => 'self_approve_blocked',
                'actor_id' => $reviewerId !== '' ? $reviewerId : null,
                'actor_name' => (string) ($reviewer['name'] ?? 'Quản trị viên'),
                'detail' => [
                    'order_id' => $orderId,
                    'maker_id' => $makerId,
                    'reviewer_id' => $reviewerId,
                    'reason' => 'Chặn hành vi tự duyệt đơn hàng giảm giá bất thường do chính mình tạo.',
                ],
            ]);
            return [
                'ok' => false,
                'error' => 'Vi phạm nguyên tắc Maker-Checker: Bạn là người tạo đơn ' . $orderId . ' nên KHÔNG được tự duyệt. Cần một Quản trị viên khác xác nhận!',
            ];
        }

        $newStatus = $decision === 'approve' ? 'completed' : 'rejected';
        $now = now_iso();
        $updated = $this->storeRepo->updateOrder($orderId, [
            'status' => $newStatus,
            'reviewed_by' => $reviewerId,
            'reviewed_by_name' => (string) ($reviewer['name'] ?? 'Quản trị viên'),
            'reviewed_at' => $now,
            'review_note' => trim($note),
            'fulfilled_at' => $newStatus === 'completed' ? $now : null,
        ]);

        if ($newStatus === 'completed') {
            $buyer = RepositoryFactory::users()->findById((string) $order['user_id']);
            if ($buyer !== null) {
                $this->fulfillOrder($updated ?? $order, $buyer);
            }
        }

        $this->storeRepo->createApprovalLog([
            'entity_type' => 'order',
            'entity_id' => $orderId,
            'action' => $newStatus === 'completed' ? 'approved' : 'rejected',
            'actor_id' => $reviewerId,
            'actor_name' => (string) ($reviewer['name'] ?? 'Quản trị viên'),
            'detail' => [
                'buyer' => $order['user_name'] ?? $order['user_id'],
                'server_final_total' => (int) $order['server_final_total'],
                'discount_percent' => (float) $order['discount_percent'],
                'note' => trim($note),
            ],
        ]);

        return ['ok' => true, 'order' => $updated ?? $order];
    }

    /**
     * Kích hoạt quyền lợi sau khi đơn hàng hoàn tất (thêm bộ từ vựng Pro vào Kho cá nhân & cộng thưởng XP).
     */
    private function fulfillOrder(array $order, array $buyer): void
    {
        $items = is_array($order['items'] ?? null) ? $order['items'] : [];
        $deckRepo = RepositoryFactory::customDecks();
        $bonusXp = 0;

        foreach ($items as $item) {
            $pid = (string) ($item['product_id'] ?? '');
            $prod = $this->storeRepo->findProduct($pid);
            if ($prod === null) {
                continue;
            }
            $bonusXp += 150;

            // Nếu sản phẩm có kèm bộ từ vựng chuyên sâu -> tự động tạo vào Kho từ cá nhân của học viên
            $rewardDeck = $prod['reward_deck'] ?? null;
            if (is_array($rewardDeck) && !empty($rewardDeck['title'])) {
                try {
                    $newDeck = $deckRepo->createDeck([
                        'id' => id_generate('deck'),
                        'user_id' => (string) $buyer['id'],
                        'title' => (string) $rewardDeck['title'],
                        'target_language_code' => (string) ($rewardDeck['target_language_code'] ?? 'ko'),
                        'target_language_label' => (string) ($rewardDeck['target_language_label'] ?? 'Tiếng Hàn'),
                        'source_language_code' => (string) ($rewardDeck['source_language_code'] ?? 'vi'),
                        'text_direction' => (string) ($rewardDeck['text_direction'] ?? 'ltr'),
                        'color' => (string) ($rewardDeck['color'] ?? 'sky'),
                        'emoji' => (string) ($rewardDeck['emoji'] ?? '💼'),
                        'description' => (string) ($rewardDeck['description'] ?? ''),
                        'tags' => is_array($rewardDeck['tags'] ?? null) ? $rewardDeck['tags'] : ['topik-pro'],
                        'created_at' => now_iso(),
                    ]);
                    $cardsPayload = [];
                    foreach ((array) ($rewardDeck['cards'] ?? []) as $card) {
                        if (empty($card['term']) || empty($card['meaning'])) {
                            continue;
                        }
                        $cardsPayload[] = [
                            'id' => id_generate('card'),
                            'deck_id' => (string) $newDeck['id'],
                            'user_id' => (string) $buyer['id'],
                            'term' => (string) $card['term'],
                            'reading' => (string) ($card['reading'] ?? ''),
                            'part_of_speech' => (string) ($card['part_of_speech'] ?? ''),
                            'meaning' => (string) $card['meaning'],
                            'example_sentence' => (string) ($card['example_sentence'] ?? ''),
                            'example_translation' => (string) ($card['example_translation'] ?? ''),
                            'tags' => ['topik-pro'],
                            'notes' => 'Mở khóa từ đơn hàng ' . ($order['id'] ?? ''),
                            'created_at' => now_iso(),
                        ];
                    }
                    if ($cardsPayload !== []) {
                        if ($deckRepo instanceof \App\Repositories\Supabase\SupabaseCustomDeckRepository) {
                            $deckRepo->createCardsBulk($cardsPayload);
                        } else {
                            foreach ($cardsPayload as $cp) {
                                $deckRepo->createCard($cp);
                            }
                        }
                    }
                } catch (\Throwable) {
                    // Không làm lỗi luồng duyệt nếu learner đang không ở session của chính mình khi Admin duyệt
                }
            }
        }

        if ($bonusXp > 0) {
            try {
                (new GamificationService())->awardActivity((string) $buyer['id'], $bonusXp, 0);
            } catch (\Throwable) {
                // Giữ an toàn nếu Admin đang duyệt cho học viên khác
            }
        }
    }
}
