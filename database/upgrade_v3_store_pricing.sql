-- ============================================================================
-- HanPlay — Nâng cấp v3: Cửa hàng Gói học TOPIK Pro, Tính lại giá ở Server,
-- Phát hiện giảm giá bất thường & Phê duyệt 2 Admin (Maker-Checker + RLS)
-- ============================================================================
-- Chạy 1 lần trong Supabase SQL Editor (an toàn chạy lại nhiều lần - Idempotent).
-- ============================================================================

BEGIN;

-- ----------------------------------------------------------------------------
-- 1. Bảng store_products: Danh mục Gói học TOPIK Pro & Bộ từ chuyên sâu
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.store_products (
    id              TEXT PRIMARY KEY,
    title           TEXT NOT NULL,
    subtitle        TEXT NOT NULL DEFAULT '',
    category        TEXT NOT NULL DEFAULT 'package' CHECK (category IN ('package', 'deck', 'bundle')),
    cefr_level      TEXT NOT NULL DEFAULT 'TOPIK 1–2',
    emoji           TEXT NOT NULL DEFAULT '📘',
    base_price      INTEGER NOT NULL CHECK (base_price >= 0),
    min_floor_price INTEGER NOT NULL CHECK (min_floor_price >= 0),
    sale_price      INTEGER CHECK (sale_price IS NULL OR sale_price >= 0),
    features        JSONB NOT NULL DEFAULT '[]'::jsonb,
    reward_deck     JSONB,
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ----------------------------------------------------------------------------
-- 2. Bảng promotions: Mã khuyến mãi với ràng buộc Maker-Checker ở tầng CSDL
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.promotions (
    id               TEXT PRIMARY KEY,
    code             TEXT NOT NULL UNIQUE,
    title            TEXT NOT NULL,
    discount_type    TEXT NOT NULL CHECK (discount_type IN ('percent', 'fixed')),
    discount_value   INTEGER NOT NULL CHECK (discount_value > 0),
    max_discount     INTEGER NOT NULL DEFAULT 0 CHECK (max_discount >= 0),
    min_order_amount INTEGER NOT NULL DEFAULT 0 CHECK (min_order_amount >= 0),
    usage_limit      INTEGER NOT NULL DEFAULT 100 CHECK (usage_limit >= 1),
    used_count       INTEGER NOT NULL DEFAULT 0 CHECK (used_count >= 0),
    expires_at       TIMESTAMPTZ,
    is_abnormal      BOOLEAN NOT NULL DEFAULT FALSE,
    abnormal_reason  TEXT NOT NULL DEFAULT '',
    approval_status  TEXT NOT NULL DEFAULT 'approved' CHECK (approval_status IN ('approved', 'pending_approval', 'rejected')),
    is_active        BOOLEAN NOT NULL DEFAULT TRUE,
    created_by       TEXT REFERENCES public.users(id) ON DELETE SET NULL,
    created_by_name  TEXT NOT NULL DEFAULT '',
    approved_by      TEXT REFERENCES public.users(id) ON DELETE SET NULL,
    approved_by_name TEXT NOT NULL DEFAULT '',
    approved_at      TIMESTAMPTZ,
    review_note      TEXT NOT NULL DEFAULT '',
    created_at       TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    -- Ràng buộc Maker-Checker cứng ngay tại PostgreSQL: Người tạo không thể tự duyệt!
    CONSTRAINT chk_promotions_maker_checker
        CHECK (approved_by IS NULL OR created_by IS NULL OR approved_by <> created_by)
);

CREATE INDEX IF NOT EXISTS idx_promotions_code ON public.promotions (code);
CREATE INDEX IF NOT EXISTS idx_promotions_status ON public.promotions (approval_status, is_active);

-- ----------------------------------------------------------------------------
-- 3. Bảng orders: Đơn hàng tính lại giá 100% ở Server + cờ phát hiện sửa giá
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.orders (
    id                    TEXT PRIMARY KEY,
    user_id               TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    user_name             TEXT NOT NULL DEFAULT '',
    items                 JSONB NOT NULL DEFAULT '[]'::jsonb,
    promo_code            TEXT NOT NULL DEFAULT '',
    client_reported_total INTEGER NOT NULL DEFAULT 0,
    server_subtotal       INTEGER NOT NULL DEFAULT 0,
    server_combo_discount INTEGER NOT NULL DEFAULT 0,
    server_promo_discount INTEGER NOT NULL DEFAULT 0,
    server_discount_total INTEGER NOT NULL DEFAULT 0,
    server_final_total    INTEGER NOT NULL DEFAULT 0,
    discount_percent      NUMERIC(5,2) NOT NULL DEFAULT 0,
    price_tampered        BOOLEAN NOT NULL DEFAULT FALSE,
    is_abnormal_discount  BOOLEAN NOT NULL DEFAULT FALSE,
    abnormal_reason       TEXT NOT NULL DEFAULT '',
    status                TEXT NOT NULL DEFAULT 'completed' CHECK (status IN ('completed', 'pending_approval', 'rejected')),
    created_by            TEXT REFERENCES public.users(id) ON DELETE SET NULL,
    reviewed_by           TEXT REFERENCES public.users(id) ON DELETE SET NULL,
    reviewed_by_name      TEXT NOT NULL DEFAULT '',
    reviewed_at           TIMESTAMPTZ,
    review_note           TEXT NOT NULL DEFAULT '',
    fulfilled_at          TIMESTAMPTZ,
    created_at            TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    -- Ràng buộc Maker-Checker cứng ngay tại PostgreSQL cho đơn hàng cần duyệt
    CONSTRAINT chk_orders_maker_checker
        CHECK (reviewed_by IS NULL OR created_by IS NULL OR reviewed_by <> created_by)
);

CREATE INDEX IF NOT EXISTS idx_orders_user ON public.orders (user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS idx_orders_status ON public.orders (status, created_at DESC);

-- ----------------------------------------------------------------------------
-- 4. Bảng approval_logs: Nhật ký kiểm toán bất biến (Maker-Checker & Tamper Log)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS public.approval_logs (
    id          TEXT PRIMARY KEY,
    entity_type TEXT NOT NULL CHECK (entity_type IN ('promotion', 'order', 'product')),
    entity_id   TEXT NOT NULL,
    action      TEXT NOT NULL,
    actor_id    TEXT REFERENCES public.users(id) ON DELETE SET NULL,
    actor_name  TEXT NOT NULL DEFAULT '',
    detail      JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS idx_approval_logs_created ON public.approval_logs (created_at DESC);

-- ----------------------------------------------------------------------------
-- 5. RPC an toàn tăng số lượt dùng mã khuyến mãi (SECURITY DEFINER)
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION public.increment_promotion_usage(p_promo_id TEXT)
RETURNS VOID
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
BEGIN
    UPDATE public.promotions
    SET used_count = used_count + 1
    WHERE id = p_promo_id
      AND approval_status = 'approved'
      AND is_active = TRUE
      AND used_count < usage_limit;
END;
$$;

GRANT EXECUTE ON FUNCTION public.increment_promotion_usage(TEXT) TO authenticated;

-- ----------------------------------------------------------------------------
-- 6. Bật Row Level Security (RLS) & Chính sách Maker-Checker tầng CSDL
-- ----------------------------------------------------------------------------
ALTER TABLE public.store_products ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.promotions ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.orders ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.approval_logs ENABLE ROW LEVEL SECURITY;

-- store_products: công khai đọc, chỉ Admin ghi
DROP POLICY IF EXISTS "store_products_public_read" ON public.store_products;
DROP POLICY IF EXISTS "store_products_admin_write" ON public.store_products;
CREATE POLICY "store_products_public_read"
    ON public.store_products FOR SELECT TO anon, authenticated
    USING (true);
CREATE POLICY "store_products_admin_write"
    ON public.store_products FOR ALL TO authenticated
    USING (public.is_app_admin())
    WITH CHECK (public.is_app_admin());

-- promotions: học viên đọc mã đã duyệt & đang bật; Admin xem/tạo tất cả;
-- khi Admin duyệt/từ chối, RLS ép buộc created_by <> current_app_user_id()
DROP POLICY IF EXISTS "promotions_select" ON public.promotions;
DROP POLICY IF EXISTS "promotions_admin_insert" ON public.promotions;
DROP POLICY IF EXISTS "promotions_admin_update_maker_checker" ON public.promotions;
DROP POLICY IF EXISTS "promotions_admin_delete" ON public.promotions;

CREATE POLICY "promotions_select"
    ON public.promotions FOR SELECT TO authenticated
    USING ((approval_status = 'approved' AND is_active = TRUE) OR public.is_app_admin());

CREATE POLICY "promotions_admin_insert"
    ON public.promotions FOR INSERT TO authenticated
    WITH CHECK (public.is_app_admin() AND created_by = public.current_app_user_id());

CREATE POLICY "promotions_admin_update_maker_checker"
    ON public.promotions FOR UPDATE TO authenticated
    USING (public.is_app_admin())
    WITH CHECK (
        public.is_app_admin()
        AND (
            approved_by IS NULL
            OR (approved_by = public.current_app_user_id() AND (created_by IS NULL OR created_by <> public.current_app_user_id()))
        )
    );

CREATE POLICY "promotions_admin_delete"
    ON public.promotions FOR DELETE TO authenticated
    USING (public.is_app_admin());

-- orders: học viên xem & tạo đơn của chính mình; Admin xem tất cả và chỉ Admin KHÁC người tạo mới được duyệt
DROP POLICY IF EXISTS "orders_select_own_or_admin" ON public.orders;
DROP POLICY IF EXISTS "orders_insert_self" ON public.orders;
DROP POLICY IF EXISTS "orders_admin_review_maker_checker" ON public.orders;

CREATE POLICY "orders_select_own_or_admin"
    ON public.orders FOR SELECT TO authenticated
    USING (user_id = public.current_app_user_id() OR public.is_app_admin());

CREATE POLICY "orders_insert_self"
    ON public.orders FOR INSERT TO authenticated
    WITH CHECK (user_id = public.current_app_user_id());

CREATE POLICY "orders_admin_review_maker_checker"
    ON public.orders FOR UPDATE TO authenticated
    USING (public.is_app_admin())
    WITH CHECK (
        public.is_app_admin()
        AND (
            reviewed_by IS NULL
            OR (reviewed_by = public.current_app_user_id() AND (created_by IS NULL OR created_by <> public.current_app_user_id()))
        )
    );

-- approval_logs: bất biến (chỉ cho INSERT bởi user hiện tại, chỉ Admin được SELECT, cấm UPDATE/DELETE)
DROP POLICY IF EXISTS "approval_logs_admin_read" ON public.approval_logs;
DROP POLICY IF EXISTS "approval_logs_auth_insert" ON public.approval_logs;

CREATE POLICY "approval_logs_admin_read"
    ON public.approval_logs FOR SELECT TO authenticated
    USING (public.is_app_admin());

CREATE POLICY "approval_logs_auth_insert"
    ON public.approval_logs FOR INSERT TO authenticated
    WITH CHECK (actor_id = public.current_app_user_id() OR public.is_app_admin());

-- ----------------------------------------------------------------------------
-- 7. Dữ liệu mẫu thực tế cho Cửa hàng HanPlay & Khuyến mãi (Idempotent)
-- ----------------------------------------------------------------------------
INSERT INTO public.store_products (id, title, subtitle, category, cefr_level, emoji, base_price, min_floor_price, sale_price, features, reward_deck, is_active)
VALUES
(
    'prod-topik12',
    'Gói TOPIK I Cấp tốc (Cấp 1–2)',
    'Tổng ôn 800 từ vựng cốt lõi, 40 cấu trúc ngữ pháp và 10 đề mô phỏng TOPIK I có giải thích chi tiết.',
    'package',
    'TOPIK 1–2',
    '🇰🇷',
    299000,
    150000,
    NULL,
    '["10 bộ đề mô phỏng TOPIK I chuẩn NIIED", "Giải thích chi tiết lỗi sai người Việt", "Tặng +150 XP & 2 Streak Freeze"]'::jsonb,
    NULL,
    TRUE
),
(
    'prod-topik2-exam',
    'Gói Luyện đề TOPIK II Chuyên sâu (Cấp 3–4)',
    'Chinh phục kỹ năng Đọc – Nghe – Viết câu 51–54 kèm mẫu bài viết điểm cao và phân tích từ nối.',
    'package',
    'TOPIK 3–4',
    '🎯',
    499000,
    250000,
    NULL,
    '["15 đề TOPIK II kèm phân tích đáp án", "Khung bài mẫu viết câu 53–54 chuẩn học thuật", "Tặng +300 XP & huy hiệu TOPIK Pro"]'::jsonb,
    NULL,
    TRUE
),
(
    'prod-hanplay-plus',
    'Gói HanPlay Plus Toàn diện (1 năm)',
    'Mở khóa toàn bộ gói luyện đề TOPIK 1–4, kho từ vựng chuyên ngành và ưu tiên cập nhật nội dung mới.',
    'bundle',
    'Tất cả cấp độ',
    '👑',
    799000,
    400000,
    NULL,
    '["Trọn bộ đề TOPIK I & TOPIK II", "Tất cả bộ từ vựng chuyên ngành IT, Du lịch, Công sở", "Tặng +500 XP & 5 Streak Freeze"]'::jsonb,
    NULL,
    TRUE
),
(
    'prod-deck-office-kr',
    'Bộ từ vựng Tiếng Hàn Công sở & Phỏng vấn',
    'Tự động thêm ngay vào Kho từ vựng cá nhân của bạn để ôn bằng Flashcard 3D, SRS SM-2 và Trắc nghiệm.',
    'deck',
    'TOPIK 2–3',
    '💼',
    199000,
    100000,
    NULL,
    '["Tự động thêm bộ từ vào Kho từ vựng cá nhân", "Kèm phiên âm Romanization & câu ví dụ công sở", "Học ngay với 4 chế độ Flashcard / SRS / Quiz / Gõ"]'::jsonb,
    '{
        "title": "Tiếng Hàn Công sở & Phỏng vấn (Pro)",
        "target_language_code": "ko",
        "target_language_label": "Tiếng Hàn",
        "source_language_code": "vi",
        "text_direction": "ltr",
        "color": "sky",
        "emoji": "💼",
        "description": "Bộ từ vựng chuyên sâu về họp nhóm, báo cáo và phỏng vấn công ty Hàn Quốc.",
        "tags": ["cong-so", "phong-van", "topik-pro"],
        "cards": [
            {"term": "회의", "reading": "hoe-ui", "part_of_speech": "danh từ", "meaning": "cuộc họp", "example_sentence": "오후 2시에 팀 회의가 있습니다.", "example_translation": "2 giờ chiều có cuộc họp nhóm."},
            {"term": "마감일", "reading": "ma-gam-il", "part_of_speech": "danh từ", "meaning": "hạn chót (deadline)", "example_sentence": "보고서 마감일은 금요일입니다.", "example_translation": "Hạn chót nộp báo cáo là thứ Sáu."},
            {"term": "이력서", "reading": "i-ryeok-seo", "part_of_speech": "danh từ", "meaning": "hồ sơ xin việc (CV)", "example_sentence": "이력서를 이메일로 제출했습니다.", "example_translation": "Tôi đã nộp CV qua email."},
            {"term": "면접", "reading": "myeon-jeop", "part_of_speech": "danh từ", "meaning": "buổi phỏng vấn", "example_sentence": "내일 오전 10시에 면접을 봅니다.", "example_translation": "Ngày mai 10 giờ sáng tôi có buổi phỏng vấn."},
            {"term": "협업하다", "reading": "hyeop-eop-ha-da", "part_of_speech": "động từ", "meaning": "hợp tác, phối hợp làm việc", "example_sentence": "다른 팀과 긴밀하게 협업하고 있어요.", "example_translation": "Chúng tôi đang phối hợp chặt chẽ với nhóm khác."},
            {"term": "승진", "reading": "seung-jin", "part_of_speech": "danh từ", "meaning": "thăng chức", "example_sentence": "올해 대리로 승진했습니다.", "example_translation": "Năm nay tôi đã được thăng chức lên trợ lý trưởng phòng."}
        ]
    }'::jsonb,
    TRUE
)
ON CONFLICT (id) DO UPDATE SET
    title = EXCLUDED.title,
    subtitle = EXCLUDED.subtitle,
    base_price = EXCLUDED.base_price,
    min_floor_price = EXCLUDED.min_floor_price,
    features = EXCLUDED.features,
    reward_deck = EXCLUDED.reward_deck,
    is_active = EXCLUDED.is_active;

-- Seed 4 mã khuyến mãi (3 mã hợp lệ + 1 mã giảm sâu 65% đang chờ Admin khác duyệt để demo Maker-Checker)
INSERT INTO public.promotions (
    id, code, title, discount_type, discount_value, max_discount, min_order_amount,
    usage_limit, used_count, expires_at, is_abnormal, abnormal_reason,
    approval_status, is_active, created_by, created_by_name, approved_by, approved_by_name, approved_at
)
VALUES
(
    'promo-hanplay20',
    'HANPLAY20',
    'Ưu đãi học viên mới giảm 20%',
    'percent', 20, 150000, 150000,
    200, 0, NOW() + INTERVAL '180 days', FALSE, '',
    'approved', TRUE, 'u-admin-001', 'Quản trị viên 1 (HanPlay)', NULL, 'Hệ thống (Mức chuẩn <= 40%)', NOW()
),
(
    'promo-sinhvien30',
    'SINHVIEN30',
    'Ưu đãi Sinh viên HUTECH giảm 30%',
    'percent', 30, 220000, 200000,
    100, 0, NOW() + INTERVAL '180 days', FALSE, '',
    'approved', TRUE, 'u-admin-001', 'Quản trị viên 1 (HanPlay)', NULL, 'Hệ thống (Mức chuẩn <= 40%)', NOW()
),
(
    'promo-giam100k',
    'GIAM100K',
    'Giảm trực tiếp 100.000đ cho đơn từ 250.000đ',
    'fixed', 100000, 100000, 250000,
    150, 0, NOW() + INTERVAL '180 days', FALSE, '',
    'approved', TRUE, 'u-admin-001', 'Quản trị viên 1 (HanPlay)', NULL, 'Hệ thống (Mức chuẩn <= 40%)', NOW()
),
(
    'promo-flash65',
    'FLASH65',
    'Siêu sale cuối kỳ giảm 65% (Cần Admin khác duyệt)',
    'percent', 65, 500000, 100000,
    20, 0, NOW() + INTERVAL '30 days', TRUE, 'Mức giảm 65% vượt ngưỡng bất thường (> 40%) — bắt buộc Admin khác duyệt theo nguyên tắc Maker-Checker.',
    'pending_approval', TRUE, 'u-admin-001', 'Quản trị viên 1 (HanPlay)', NULL, '', NULL
)
ON CONFLICT (id) DO NOTHING;

COMMIT;
