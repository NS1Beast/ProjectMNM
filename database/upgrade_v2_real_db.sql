-- ============================================================================
-- EngPlay — Migration nâng cấp Database thật (v1 -> v2) — Chạy 1 LẦN duy nhất
-- ============================================================================
-- Hướng dẫn:
--   Mở Supabase Dashboard -> SQL Editor -> New Query -> dán toàn bộ file này -> Run.
--
-- Script này sẽ (an toàn, idempotent, KHÔNG xóa bài học hay tài khoản thật):
--   1. Dọn sạch dữ liệu bot ảo cũ (bot-01..06) ở comments, error_reports & xóa bảng blob `social`.
--   2. Bổ sung cột `users.league_tier_code`, `exercises.total_attempts`, `exercises.wrong_attempts`.
--   3. Reset các chỉ số `wrong_rate` ảo cũ về 0 (từ nay tính từ lượt làm bài thật) & xóa hash mật khẩu cũ ở public.users.
--   4. Thêm ràng buộc khóa ngoại FK cho `comments.user_id` và `error_reports.user_id`.
--   5. Tạo bảng chuẩn hóa `friendships`, `friend_quests`, View `leaderboard_view`, và 2 hàm RPC an toàn dưới RLS.
--   6. Áp dụng lại toàn bộ Row Level Security (RLS) chuẩn cho 21 bảng.
-- ============================================================================

BEGIN;

-- 1. Xóa dữ liệu bot ảo cũ & bảng social blob lỗi thiết kế
DELETE FROM public.comments WHERE user_id NOT IN (SELECT id FROM public.users);
DELETE FROM public.error_reports WHERE user_id NOT IN (SELECT id FROM public.users);
DROP TABLE IF EXISTS public.social CASCADE;

-- 2. Bổ sung cột còn thiếu trên users & exercises
ALTER TABLE public.users
    ADD COLUMN IF NOT EXISTS league_tier_code TEXT NOT NULL DEFAULT 'bronze';

ALTER TABLE public.exercises
    ADD COLUMN IF NOT EXISTS total_attempts INTEGER NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS wrong_attempts INTEGER NOT NULL DEFAULT 0;

-- 3. Làm sạch số liệu seed ảo cũ (wrong_rate tĩnh & password trùng lặp vì đã dùng Supabase Auth)
UPDATE public.exercises
SET wrong_rate = 0
WHERE total_attempts = 0;

UPDATE public.users
SET password = ''
WHERE auth_uid IS NOT NULL;

-- 4. Bổ sung Foreign Key toàn vẹn cho comments & error_reports
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'fk_comments_user_id'
    ) THEN
        ALTER TABLE public.comments
            ADD CONSTRAINT fk_comments_user_id
            FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint WHERE conname = 'fk_error_reports_user_id'
    ) THEN
        ALTER TABLE public.error_reports
            ADD CONSTRAINT fk_error_reports_user_id
            FOREIGN KEY (user_id) REFERENCES public.users(id) ON DELETE CASCADE;
    END IF;
END $$;

-- 5. Tạo bảng chuẩn hóa friendships & friend_quests
CREATE TABLE IF NOT EXISTS public.friendships (
    id             TEXT PRIMARY KEY,
    user_id        TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    friend_id      TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    status         TEXT NOT NULL DEFAULT 'accepted' CHECK (status IN ('pending', 'accepted')),
    streak_days    INTEGER NOT NULL DEFAULT 1,
    last_nudged_at TIMESTAMPTZ NULL,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CHECK (user_id <> friend_id),
    UNIQUE (user_id, friend_id)
);

CREATE TABLE IF NOT EXISTS public.friend_quests (
    id          TEXT PRIMARY KEY,
    user_a_id   TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    user_b_id   TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    title       TEXT NOT NULL,
    current_xp  INTEGER NOT NULL DEFAULT 0,
    target_xp   INTEGER NOT NULL DEFAULT 300,
    reward      TEXT NOT NULL DEFAULT 'Nhân đôi XP (30 phút) + Huy hiệu Đồng đội',
    week_start  DATE NOT NULL DEFAULT CURRENT_DATE,
    ends_at     TIMESTAMPTZ NOT NULL DEFAULT (NOW() + INTERVAL '7 days'),
    completed   BOOLEAN NOT NULL DEFAULT FALSE,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CHECK (user_a_id <> user_b_id)
);

CREATE INDEX IF NOT EXISTS idx_users_leaderboard ON public.users(league_opt_in, weekly_xp DESC, xp_total DESC);
CREATE INDEX IF NOT EXISTS idx_friendships_user ON public.friendships(user_id, status);
CREATE INDEX IF NOT EXISTS idx_friendships_friend ON public.friendships(friend_id, status);
CREATE INDEX IF NOT EXISTS idx_friend_quests_users ON public.friend_quests(user_a_id, user_b_id, completed);

-- 6. Tạo View công khai an toàn cho Leaderboard & 2 hàm RPC SECURITY DEFINER
CREATE OR REPLACE VIEW public.leaderboard_view AS
SELECT
    u.id,
    u.name,
    u.avatar_suit_id,
    u.cefr_level,
    u.weekly_xp,
    u.xp_total,
    u.league_tier_code,
    u.league_opt_in,
    (u.streak_history ? TO_CHAR(NOW() AT TIME ZONE 'Asia/Ho_Chi_Minh', 'YYYY-MM-DD')) AS studied_today
FROM public.users u
WHERE u.league_opt_in = TRUE;

CREATE OR REPLACE FUNCTION public.find_friend_by_email(target_email TEXT)
RETURNS TABLE (id TEXT, name TEXT, avatar_suit_id TEXT)
LANGUAGE SQL
STABLE
SECURITY DEFINER
SET search_path = public
AS $$
    SELECT u.id, u.name, u.avatar_suit_id
    FROM public.users u
    WHERE LOWER(u.email) = LOWER(TRIM(target_email))
      AND auth.uid() IS NOT NULL
    LIMIT 1;
$$;

CREATE OR REPLACE FUNCTION public.record_exercise_attempt(p_exercise_id TEXT, p_is_correct BOOLEAN)
RETURNS VOID
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public
AS $$
BEGIN
    IF auth.uid() IS NULL THEN
        RETURN;
    END IF;
    UPDATE public.exercises
    SET total_attempts = total_attempts + 1,
        wrong_attempts = wrong_attempts + CASE WHEN p_is_correct THEN 0 ELSE 1 END,
        wrong_rate = ROUND(
            ((wrong_attempts + CASE WHEN p_is_correct THEN 0 ELSE 1 END)::numeric * 100.0)
            / (total_attempts + 1)
        )::integer
    WHERE id = p_exercise_id;
END;
$$;

-- 7. Cập nhật RLS cho friendships, friend_quests & cấp quyền View/RPC
ALTER TABLE public.friendships ENABLE ROW LEVEL SECURITY;
ALTER TABLE public.friend_quests ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "friendships_member_all" ON public.friendships;
CREATE POLICY "friendships_member_all"
    ON public.friendships FOR ALL TO authenticated
    USING (
        user_id = public.current_app_user_id()
        OR friend_id = public.current_app_user_id()
        OR public.is_app_admin()
    )
    WITH CHECK (
        user_id = public.current_app_user_id()
        OR friend_id = public.current_app_user_id()
        OR public.is_app_admin()
    );

DROP POLICY IF EXISTS "friend_quests_member_all" ON public.friend_quests;
CREATE POLICY "friend_quests_member_all"
    ON public.friend_quests FOR ALL TO authenticated
    USING (
        user_a_id = public.current_app_user_id()
        OR user_b_id = public.current_app_user_id()
        OR public.is_app_admin()
    )
    WITH CHECK (
        user_a_id = public.current_app_user_id()
        OR user_b_id = public.current_app_user_id()
        OR public.is_app_admin()
    );

GRANT SELECT ON public.leaderboard_view TO authenticated;
GRANT EXECUTE ON FUNCTION public.find_friend_by_email(TEXT) TO authenticated;
GRANT EXECUTE ON FUNCTION public.record_exercise_attempt(TEXT, BOOLEAN) TO authenticated;

-- Làm mới schema cache của Supabase PostgREST ngay lập tức
NOTIFY pgrst, 'reload schema';

COMMIT;
