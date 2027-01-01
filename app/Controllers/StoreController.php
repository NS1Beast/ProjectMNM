<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\RepositoryFactory;
use App\Services\PricingService;

final class StoreController
{
    public function index(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $storeRepo = RepositoryFactory::store();
        $pricing = new PricingService($storeRepo);

        $setupError = '';
        $products = [];
        $activePromos = [];
        $myOrders = [];

        try {
            if ($storeRepo instanceof \App\Repositories\Supabase\SupabaseStoreRepository) {
                $storeRepo->warmStore((string) $user['id']);
            }
            $products = $storeRepo->allProducts(true);
            $allPromos = $storeRepo->allPromotions();
            $activePromos = array_values(array_filter(
                $allPromos,
                static fn (array $p): bool => ($p['approval_status'] ?? '') === 'approved' && !empty($p['is_active'])
            ));
            $myOrders = $storeRepo->ordersByUser((string) $user['id']);
        } catch (\Throwable $e) {
            $setupError = 'Bảng dữ liệu Cửa hàng chưa được khởi tạo trên Supabase. Hãy chạy tệp database/upgrade_v3_store_pricing.sql trong Supabase SQL Editor.';
        }

        Response::view('store/index', [
            'pageTitle' => 'Cửa hàng Gói TOPIK Pro & Bộ từ chuyên sâu',
            'currentPath' => '/store',
            'user' => $user,
            'products' => $products,
            'activePromos' => $activePromos,
            'myOrders' => $myOrders,
            'thresholds' => $pricing->thresholds(),
            'setupError' => $setupError,
        ]);
    }

    /**
     * API xem trước báo giá được tính lại 100% ở Server (JSON).
     */
    public function quoteApi(Request $request, array $params): void
    {
        Auth::requireAuth();
        $items = $request->input('items', []);
        if (!is_array($items)) {
            $items = [];
        }
        $promoCode = trim((string) $request->input('promo_code', ''));
        $clientTotalRaw = $request->input('client_total', null);
        $clientTotal = ($clientTotalRaw !== null && $clientTotalRaw !== '') ? (int) $clientTotalRaw : null;

        try {
            $service = new PricingService();
            $quote = $service->calculateQuote($items, $promoCode, $clientTotal);
            Response::json($quote, !empty($quote['ok']) ? 200 : 422);
        } catch (\Throwable $e) {
            Response::json(['ok' => false, 'error' => 'Không thể tính báo giá: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Ghi nhận cảnh báo khi trình duyệt phát hiện người dùng dùng F12 Inspect sửa giá / nội dung gói học.
     */
    public function reportDomTamper(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $now = time();
        $lastAt = (int) ($_SESSION['_store_last_tamper_log'] ?? 0);

        $productId = substr(trim((string) $request->input('product_id', 'store')), 0, 64);
        $field = substr(trim((string) $request->input('field', 'unknown')), 0, 64);
        $expected = substr(trim((string) $request->input('expected', '')), 0, 160);
        $actual = substr(trim((string) $request->input('actual', '')), 0, 160);

        // Chống spam log nếu người dùng gõ nhiều ký tự liên tục trong DevTools (tối đa 1 bản ghi / 3 giây)
        if (($now - $lastAt) >= 3) {
            $_SESSION['_store_last_tamper_log'] = $now;
            try {
                RepositoryFactory::store()->createApprovalLog([
                    'entity_type' => 'product',
                    'entity_id' => $productId !== '' ? $productId : 'store-page',
                    'action' => 'dom_tamper_detected',
                    'actor_id' => (string) $user['id'],
                    'actor_name' => (string) ($user['name'] ?? 'Học viên'),
                    'detail' => [
                        'field' => $field,
                        'expected' => $expected,
                        'actual' => $actual,
                        'note' => 'Phát hiện chỉnh sửa giá hoặc nội dung gói học qua F12 Inspect trên trình duyệt.',
                    ],
                ]);
            } catch (\Throwable) {
                // Không làm lỗi phản hồi JSON nếu bảng log chưa khởi tạo
            }
        }

        Response::json([
            'ok' => true,
            'warning' => 'Hệ thống đã ghi nhận hành vi chỉnh sửa giao diện (F12). Mọi giao dịch vẫn tính giá 100% từ máy chủ.',
        ]);
    }

    /**
     * Đặt mua / Kích hoạt gói học — Server bỏ qua hoàn toàn giá client, tự tính lại và phát hiện bất thường.
     */
    public function checkout(Request $request, array $params): void
    {
        $user = Auth::requireAuth();
        $rawItems = $request->input('items_json', '[]');
        $decodedItems = is_string($rawItems) ? json_decode($rawItems, true) : $rawItems;
        if (!is_array($decodedItems)) {
            $decodedItems = [];
        }

        $promoCode = trim((string) $request->input('promo_code', ''));
        $clientTotalRaw = $request->input('client_reported_total', null);
        $clientTotal = ($clientTotalRaw !== null && $clientTotalRaw !== '') ? (int) $clientTotalRaw : null;

        try {
            $service = new PricingService();
            $result = $service->placeOrder($user, $decodedItems, $promoCode, $clientTotal);
        } catch (\Throwable $e) {
            Response::redirect('/store', 'error', 'Không thể tạo đơn hàng: ' . $e->getMessage());
            return;
        }

        if (empty($result['ok'])) {
            Response::redirect('/store', 'error', (string) ($result['error'] ?? 'Không thể đặt đơn hàng.'));
            return;
        }

        $order = $result['order'];
        $tamperNote = !empty($order['price_tampered'])
            ? ' [Cảnh báo: Phát hiện giá từ trình duyệt (' . format_vnd((int) $order['client_reported_total']) . ') khác giá máy chủ — đã áp dụng giá tính lại ' . format_vnd((int) $order['server_final_total']) . ']'
            : '';

        if (($order['status'] ?? '') === 'pending_approval') {
            Response::redirect(
                '/store',
                'info',
                'Đơn hàng ' . $order['id'] . ' có mức giảm bất thường (' . $order['discount_percent'] . '%) nên đã chuyển sang trạng thái CHỜ QUẢN TRỊ VIÊN DUYỆT.' . $tamperNote
            );
            return;
        }

        Response::redirect(
            '/store',
            'success',
            'Đặt gói thành công! Mã đơn ' . $order['id'] . ' · Tổng thanh toán: ' . format_vnd((int) $order['server_final_total']) . '.' . $tamperNote
        );
    }

    /**
     * Trang Admin CMS: Quản lý Khuyến mãi, Hàng đợi Duyệt Giá Bất Thường (Maker-Checker) & Nhật ký Kiểm toán.
     */
    public function adminPricing(Request $request, array $params): void
    {
        $admin = Auth::requireAdmin();
        $storeRepo = RepositoryFactory::store();
        $pricing = new PricingService($storeRepo);

        $setupError = '';
        $products = [];
        $promotions = [];
        $orders = [];
        $logs = [];

        try {
            if ($storeRepo instanceof \App\Repositories\Supabase\SupabaseStoreRepository) {
                $bundle = $storeRepo->loadAdminPricingParallel(30);
                $products = $bundle['products'];
                $promotions = $bundle['promotions'];
                $orders = $bundle['orders'];
                $logs = $bundle['logs'];
            } else {
                $products = $storeRepo->allProducts(false);
                $promotions = $storeRepo->allPromotions();
                $orders = $storeRepo->allOrders();
                $logs = $storeRepo->recentApprovalLogs(30);
            }
        } catch (\Throwable $e) {
            $setupError = 'Chưa khởi tạo 4 bảng cửa hàng/khuyến mãi trên Supabase. Hãy chạy tệp database/upgrade_v3_store_pricing.sql trong Supabase SQL Editor.';
        }

        $pendingPromos = array_values(array_filter(
            $promotions,
            static fn (array $p): bool => ($p['approval_status'] ?? '') === 'pending_approval'
        ));
        $pendingOrders = array_values(array_filter(
            $orders,
            static fn (array $o): bool => ($o['status'] ?? '') === 'pending_approval'
        ));
        $tamperedCount = count(array_filter($orders, static fn (array $o): bool => !empty($o['price_tampered'])));

        Response::view('admin/pricing', [
            'pageTitle' => 'Quản trị Giá, Khuyến mãi & Duyệt 2 Admin',
            'currentPath' => '/admin',
            'admin' => $admin,
            'products' => $products,
            'promotions' => $promotions,
            'pendingPromos' => $pendingPromos,
            'orders' => $orders,
            'pendingOrders' => $pendingOrders,
            'tamperedCount' => $tamperedCount,
            'logs' => $logs,
            'thresholds' => $pricing->thresholds(),
            'setupError' => $setupError,
        ]);
    }

    public function adminCreatePromotion(Request $request, array $params): void
    {
        $admin = Auth::requireAdmin();
        try {
            $service = new PricingService();
            $result = $service->createPromotionByAdmin($admin, $request->allInput());
        } catch (\Throwable $e) {
            Response::redirect('/admin/pricing', 'error', 'Lỗi tạo mã khuyến mãi: ' . $e->getMessage());
            return;
        }

        if (empty($result['ok'])) {
            Response::redirect('/admin/pricing', 'error', (string) ($result['error'] ?? 'Không thể tạo mã khuyến mãi.'));
            return;
        }

        $promo = $result['promotion'];
        if (!empty($result['is_abnormal'])) {
            Response::redirect(
                '/admin/pricing',
                'info',
                'Đã tạo mã "' . $promo['code'] . '" nhưng mức giảm vượt ngưỡng bất thường → tự chuyển sang CHỜ ADMIN KHÁC DUYỆT (bạn không thể tự duyệt mã này).'
            );
            return;
        }

        Response::redirect('/admin/pricing', 'success', 'Đã tạo và kích hoạt ngay mã khuyến mãi "' . $promo['code'] . '" (trong ngưỡng chuẩn).');
    }

    public function adminReviewPromotion(Request $request, array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (string) ($params['id'] ?? '');
        $decision = (string) $request->input('decision', 'approve');
        $note = (string) $request->input('review_note', '');

        try {
            $service = new PricingService();
            $result = $service->reviewPromotion($id, $admin, $decision, $note);
        } catch (\Throwable $e) {
            Response::redirect('/admin/pricing', 'error', 'Bị chặn bởi chính sách Maker-Checker / CSDL: ' . $e->getMessage());
            return;
        }

        if (empty($result['ok'])) {
            Response::redirect('/admin/pricing', 'error', (string) ($result['error'] ?? 'Không thể duyệt mã khuyến mãi.'));
            return;
        }

        $msg = $decision === 'approve'
            ? 'Đã PHÊ DUYỆT mã khuyến mãi "' . ($result['promotion']['code'] ?? $id) . '" thành công!'
            : 'Đã TỪ CHỐI mã khuyến mãi "' . ($result['promotion']['code'] ?? $id) . '".';
        Response::redirect('/admin/pricing', 'success', $msg);
    }

    public function adminReviewOrder(Request $request, array $params): void
    {
        $admin = Auth::requireAdmin();
        $id = (string) ($params['id'] ?? '');
        $decision = (string) $request->input('decision', 'approve');
        $note = (string) $request->input('review_note', '');

        try {
            $service = new PricingService();
            $result = $service->reviewOrder($id, $admin, $decision, $note);
        } catch (\Throwable $e) {
            Response::redirect('/admin/pricing', 'error', 'Bị chặn bởi chính sách Maker-Checker / CSDL: ' . $e->getMessage());
            return;
        }

        if (empty($result['ok'])) {
            Response::redirect('/admin/pricing', 'error', (string) ($result['error'] ?? 'Không thể duyệt đơn hàng.'));
            return;
        }

        $msg = $decision === 'approve'
            ? 'Đã PHÊ DUYỆT và kích hoạt đơn hàng ' . $id . ' thành công!'
            : 'Đã TỪ CHỐI đơn hàng ' . $id . '.';
        Response::redirect('/admin/pricing', 'success', $msg);
    }
}
