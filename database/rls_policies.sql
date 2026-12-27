-- ============================================================================
-- EngPlay — Row Level Security (RLS) Policies cho Supabase Publishable Key
-- ============================================================================
-- Mục đích:
--   Cho phép ứng dụng kết nối trực tiếp bằng SUPABASE_PUBLISHABLE_KEY công khai
--   kèm JWT của người dùng đăng nhập qua Supabase Auth (không cần lộ SECRET_KEY).
--
-- Cách chạy (chỉ cần chạy ĐÚNG 1 LẦN duy nhất):
--   Mở Supabase Dashboard -> SQL Editor -> New Query -> dán toàn bộ file này -> Run.
-- ============================================================================

BEGIN;

-- ----------------------------------------------------------------------------
-- 1. Hàm trợ giúp lấy ID & kiểm tra quyền Admin theo auth.uid() hiện tại
-- ----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION public.current_app_user_id()
RETURNS TEXT
LANGUAGE SQL
STABLE
SECURITY DEFINER
SET search_path = public
AS $$
    SELECT id FROM public.users WHERE auth_uid = auth.uid() LIMIT 1;
$$;

CREATE OR REPLACE FUNCTION public.is_app_admin()
RETURNS BOOLEAN
LANGUAGE SQL
STABLE
SECURITY DEFINER
SET search_path = public
AS $$
    SELECT EXISTS (
        SELECT 1 FROM public.users
        WHERE auth_uid = auth.uid() AND role = 'admin'
    );
$$;

-- ----------------------------------------------------------------------------
-- 2. Bật RLS cho toàn bộ 20 bảng
-- ----------------------------------------------------------------------------
ALTER TABLE public.users ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.units ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.lessons ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.exercises ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.grammar_rules ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.system_vocab ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.custom_decks ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.custom_cards ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.srs_cards ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.user_progress ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.user_mistakes ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.reading_passages ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.dictation_tracks ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.ipa_chart ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.stories ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.radio_episodes ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.adventures ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.social ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.comments ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.error_reports ENABLE ROW LEVEL SECURITY;

-- ----------------------------------------------------------------------------
-- 3. Nhóm bảng Nội dung học tập công khai (11 bảng):
--    - Ai cũng đọc được (anon + authenticated)
--    - Chỉ Admin mới được thêm / sửa / xóa
-- ----------------------------------------------------------------------------
DO $$
DECLARE
    tbl TEXT;
    curriculum_tables TEXT[] := ARRAY[
        'units', 'lessons', 'exercises', 'grammar_rules',
        'system_vocab', 'reading_passages', 'dictation_tracks',
        'ipa_chart', 'stories', 'radio_episodes', 'adventures'
    ];
BEGIN
    FOREACH tbl IN ARRAY curriculum_tables LOOP
        EXECUTE format('DROP POLICY IF EXISTS "public_read_%1$s" ON public.%1$I', tbl);
        EXECUTE format('DROP POLICY IF EXISTS "admin_write_%1$s" ON public.%1$I', tbl);

        EXECUTE format(
            'CREATE POLICY "public_read_%1$s" ON public.%1$I FOR SELECT TO anon, authenticated USING (true)',
            tbl
        );
        EXECUTE format(
            'CREATE POLICY "admin_write_%1$s" ON public.%1$I FOR ALL TO authenticated USING (public.is_app_admin()) WITH CHECK (public.is_app_admin())',
            tbl
        );
    END LOOP;
END $$;

-- ----------------------------------------------------------------------------
-- 4. Bảng public.users (Hồ sơ cá nhân gắn auth_uid):
--    - Học viên chỉ đọc/tạo/sửa hồ sơ của chính mình (không tự nâng quyền lên admin)
--    - Admin có toàn quyền xem/quản lý
-- ----------------------------------------------------------------------------
DROP POLICY IF EXISTS "users_select_own_or_admin" ON public.users;
DROP POLICY IF EXISTS "users_insert_self" ON public.users;
DROP POLICY IF EXISTS "users_update_own_or_admin" ON public.users;

CREATE POLICY "users_select_own_or_admin"
    ON public.users FOR SELECT TO authenticated
    USING (auth_uid = auth.uid() OR public.is_app_admin());

CREATE POLICY "users_insert_self"
    ON public.users FOR INSERT TO authenticated
    WITH CHECK (auth_uid = auth.uid() AND role = 'learner');

CREATE POLICY "users_update_own_or_admin"
    ON public.users FOR UPDATE TO authenticated
    USING (auth_uid = auth.uid() OR public.is_app_admin())
    WITH CHECK (
        public.is_app_admin()
        OR (
            auth_uid = auth.uid()
            AND role = (SELECT u.role FROM public.users u WHERE u.id = users.id)
        )
    );

-- ----------------------------------------------------------------------------
-- 5. Nhóm bảng Dữ liệu học tập cá nhân (5 bảng):
--    custom_decks, custom_cards, srs_cards, user_progress, user_mistakes
--    - Chỉ chủ sở hữu (user_id = current_app_user_id()) hoặc Admin được thao tác
-- ----------------------------------------------------------------------------
DO $$
DECLARE
    tbl TEXT;
    owned_tables TEXT[] := ARRAY[
        'custom_decks', 'custom_cards', 'srs_cards', 'user_progress', 'user_mistakes'
    ];
BEGIN
    FOREACH tbl IN ARRAY owned_tables LOOP
        EXECUTE format('DROP POLICY IF EXISTS "owner_all_%1$s" ON public.%1$I', tbl);
        EXECUTE format(
            'CREATE POLICY "owner_all_%1$s" ON public.%1$I FOR ALL TO authenticated
             USING (user_id = public.current_app_user_id() OR public.is_app_admin())
             WITH CHECK (user_id = public.current_app_user_id() OR public.is_app_admin())',
            tbl
        );
    END LOOP;
END $$;

-- ----------------------------------------------------------------------------
-- 6. Nhóm bảng Cộng đồng & Báo lỗi (social, comments, error_reports)
-- ----------------------------------------------------------------------------

-- social: người dùng đăng nhập được xem & cập nhật XP bảng xếp hạng / Nudge
DROP POLICY IF EXISTS "social_auth_select" ON public.social;
DROP POLICY IF EXISTS "social_auth_upsert" ON public.social;
DROP POLICY IF EXISTS "social_auth_update" ON public.social;

CREATE POLICY "social_auth_select"
    ON public.social FOR SELECT TO authenticated
    USING (true);

CREATE POLICY "social_auth_upsert"
    ON public.social FOR INSERT TO authenticated
    WITH CHECK (true);

CREATE POLICY "social_auth_update"
    ON public.social FOR UPDATE TO authenticated
    USING (true) WITH CHECK (true);

-- comments: mọi học viên đăng nhập đọc bình luận và tự đăng bình luận dưới user_id của mình
DROP POLICY IF EXISTS "comments_auth_select" ON public.comments;
DROP POLICY IF EXISTS "comments_auth_insert" ON public.comments;
DROP POLICY IF EXISTS "comments_owner_delete" ON public.comments;

CREATE POLICY "comments_auth_select"
    ON public.comments FOR SELECT TO authenticated
    USING (true);

CREATE POLICY "comments_auth_insert"
    ON public.comments FOR INSERT TO authenticated
    WITH CHECK (user_id = public.current_app_user_id() OR public.is_app_admin());

CREATE POLICY "comments_owner_delete"
    ON public.comments FOR DELETE TO authenticated
    USING (user_id = public.current_app_user_id() OR public.is_app_admin());

-- error_reports: học viên gửi báo lỗi và xem báo lỗi của mình; Admin xem & cập nhật tất cả
DROP POLICY IF EXISTS "reports_select_own_or_admin" ON public.error_reports;
DROP POLICY IF EXISTS "reports_auth_insert" ON public.error_reports;
DROP POLICY IF EXISTS "reports_admin_update" ON public.error_reports;

CREATE POLICY "reports_select_own_or_admin"
    ON public.error_reports FOR SELECT TO authenticated
    USING (user_id = public.current_app_user_id() OR public.is_app_admin());

CREATE POLICY "reports_auth_insert"
    ON public.error_reports FOR INSERT TO authenticated
    WITH CHECK (user_id = public.current_app_user_id() OR public.is_app_admin());

CREATE POLICY "reports_admin_update"
    ON public.error_reports FOR UPDATE TO authenticated
    USING (public.is_app_admin())
    WITH CHECK (public.is_app_admin());

COMMIT;
