-- ============================================================================
-- HanPlay — Seed 10 mã khuyến mãi KM10 -> KM100 (Không hết hạn, không giới hạn lượt)
-- Dùng để kiểm thử:
--  1. KM10..KM40 (<= 40%): áp dụng đơn lẻ hoàn tất ngay (trừ khi vượt trần 300k hoặc cộng combo > 40%).
--  2. KM50..KM100 (> 40%): đã được Admin 2 duyệt để học viên nhập test ngay;
--     khi đặt đơn hàng sẽ tự chuyển sang trạng thái pending_approval chờ Admin duyệt!
-- Chạy an toàn nhiều lần (Idempotent).
-- ============================================================================

INSERT INTO public.promotions (
    id, code, title, discount_type, discount_value, max_discount, min_order_amount,
    usage_limit, used_count, expires_at, is_abnormal, abnormal_reason,
    approval_status, is_active, created_by, created_by_name, approved_by, approved_by_name, approved_at
)
VALUES
('promo-km10',  'KM10',  'Mã khuyến mãi giảm 10% (Không giới hạn)',  'percent', 10,  0, 0, 999999999, 0, NULL, FALSE, '', 'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', NULL, 'Tự động (Trong ngưỡng chuẩn)', NOW()),
('promo-km20',  'KM20',  'Mã khuyến mãi giảm 20% (Không giới hạn)',  'percent', 20,  0, 0, 999999999, 0, NULL, FALSE, '', 'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', NULL, 'Tự động (Trong ngưỡng chuẩn)', NOW()),
('promo-km30',  'KM30',  'Mã khuyến mãi giảm 30% (Không giới hạn)',  'percent', 30,  0, 0, 999999999, 0, NULL, FALSE, '', 'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', NULL, 'Tự động (Trong ngưỡng chuẩn)', NOW()),
('promo-km40',  'KM40',  'Mã khuyến mãi giảm 40% (Không giới hạn)',  'percent', 40,  0, 0, 999999999, 0, NULL, FALSE, '', 'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', NULL, 'Tự động (Trong ngưỡng chuẩn)', NOW()),
('promo-km50',  'KM50',  'Mã khuyến mãi giảm 50% (Giảm sâu)',        'percent', 50,  0, 0, 999999999, 0, NULL, TRUE,  'Mức giảm 50% vượt ngưỡng chuẩn (> 40%) — đơn áp dụng mã này sẽ chờ Admin duyệt.',  'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', 'u-admin-hanplay-2', 'Quản trị viên 2 (Võ Thanh Huy)', NOW()),
('promo-km60',  'KM60',  'Mã khuyến mãi giảm 60% (Giảm sâu)',        'percent', 60,  0, 0, 999999999, 0, NULL, TRUE,  'Mức giảm 60% vượt ngưỡng chuẩn (> 40%) — đơn áp dụng mã này sẽ chờ Admin duyệt.',  'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', 'u-admin-hanplay-2', 'Quản trị viên 2 (Võ Thanh Huy)', NOW()),
('promo-km70',  'KM70',  'Mã khuyến mãi giảm 70% (Giảm sâu)',        'percent', 70,  0, 0, 999999999, 0, NULL, TRUE,  'Mức giảm 70% vượt ngưỡng chuẩn (> 40%) — đơn áp dụng mã này sẽ chờ Admin duyệt.',  'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', 'u-admin-hanplay-2', 'Quản trị viên 2 (Võ Thanh Huy)', NOW()),
('promo-km80',  'KM80',  'Mã khuyến mãi giảm 80% (Giảm sâu)',        'percent', 80,  0, 0, 999999999, 0, NULL, TRUE,  'Mức giảm 80% vượt ngưỡng chuẩn (> 40%) — đơn áp dụng mã này sẽ chờ Admin duyệt.',  'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', 'u-admin-hanplay-2', 'Quản trị viên 2 (Võ Thanh Huy)', NOW()),
('promo-km90',  'KM90',  'Mã khuyến mãi giảm 90% (Giảm sâu)',        'percent', 90,  0, 0, 999999999, 0, NULL, TRUE,  'Mức giảm 90% vượt ngưỡng chuẩn (> 40%) — đơn áp dụng mã này sẽ chờ Admin duyệt.',  'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', 'u-admin-hanplay-2', 'Quản trị viên 2 (Võ Thanh Huy)', NOW()),
('promo-km100', 'KM100', 'Mã khuyến mãi giảm 100% (Miễn phí - Chờ duyệt)', 'percent', 100, 0, 0, 999999999, 0, NULL, TRUE, 'Mức giảm 100% vượt ngưỡng chuẩn (> 40%) — đơn áp dụng mã này sẽ chờ Admin duyệt.', 'approved', TRUE, 'u-admin-hanplay-1', 'Quản trị viên 1 (Nguyễn Võ Sơn Nam)', 'u-admin-hanplay-2', 'Quản trị viên 2 (Võ Thanh Huy)', NOW())
ON CONFLICT (code) DO UPDATE SET
    title = EXCLUDED.title,
    discount_type = EXCLUDED.discount_type,
    discount_value = EXCLUDED.discount_value,
    max_discount = EXCLUDED.max_discount,
    min_order_amount = EXCLUDED.min_order_amount,
    usage_limit = EXCLUDED.usage_limit,
    expires_at = NULL,
    is_abnormal = EXCLUDED.is_abnormal,
    abnormal_reason = EXCLUDED.abnormal_reason,
    approval_status = 'approved',
    is_active = TRUE;
