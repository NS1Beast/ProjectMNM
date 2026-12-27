-- ============================================================================
-- EngPlay — PostgreSQL / Supabase Schema v2 (21 bảng chuẩn hóa + View + RPC)
-- Đồ án môn Phát triển phần mềm mã nguồn mở (HUTECH)
-- Tương thích Supabase PostgreSQL 15+ (idempotent: chạy lại nhiều lần an toàn)
-- ============================================================================

BEGIN;

-- 1. users: Hồ sơ học viên & quản trị viên (liên kết trực tiếp auth.users của Supabase)
CREATE TABLE IF NOT EXISTS public.users (
    id                  TEXT PRIMARY KEY,
    auth_uid            UUID UNIQUE NULL,
    name                TEXT NOT NULL,
    email               TEXT NOT NULL UNIQUE,
    password            TEXT NOT NULL DEFAULT '',
    role                TEXT NOT NULL DEFAULT 'learner' CHECK (role IN ('learner', 'admin')),
    cefr_level          TEXT NOT NULL DEFAULT 'A1',
    cefr_score          INTEGER NOT NULL DEFAULT 0,
    xp_total            INTEGER NOT NULL DEFAULT 0,
    weekly_xp           INTEGER NOT NULL DEFAULT 0,
    league_tier_code    TEXT NOT NULL DEFAULT 'bronze',
    streak_days         INTEGER NOT NULL DEFAULT 0,
    streak_freezes      INTEGER NOT NULL DEFAULT 1,
    perfect_weeks       INTEGER NOT NULL DEFAULT 0,
    daily_goal_minutes  INTEGER NOT NULL DEFAULT 15,
    daily_goal_srs      INTEGER NOT NULL DEFAULT 15,
    avatar_suit_id      TEXT NOT NULL DEFAULT 'starter-owl',
    unlocked_suits      JSONB NOT NULL DEFAULT '["starter-owl"]'::jsonb,
    league_opt_in       BOOLEAN NOT NULL DEFAULT TRUE,
    free_unlock_mode    BOOLEAN NOT NULL DEFAULT FALSE,
    placement_completed BOOLEAN NOT NULL DEFAULT FALSE,
    xp_boost_until      TIMESTAMPTZ NULL,
    streak_history      JSONB NOT NULL DEFAULT '[]'::jsonb,
    daily_quests        JSONB NOT NULL DEFAULT '[]'::jsonb,
    skills              JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 2. units: Chặng học (Unit) trên lộ trình CEFR
CREATE TABLE IF NOT EXISTS public.units (
    id                TEXT PRIMARY KEY,
    order_index       INTEGER NOT NULL DEFAULT 1,
    title             TEXT NOT NULL,
    subtitle          TEXT NOT NULL DEFAULT '',
    cefr_level        TEXT NOT NULL DEFAULT 'A1',
    niche_tag         TEXT NOT NULL DEFAULT 'daily_life',
    color             TEXT NOT NULL DEFAULT 'sky',
    emoji             TEXT NOT NULL DEFAULT '📘',
    guidebook_summary TEXT NOT NULL DEFAULT '',
    key_phrases       JSONB NOT NULL DEFAULT '[]'::jsonb,
    grammar_slugs     JSONB NOT NULL DEFAULT '[]'::jsonb,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 3. lessons: Bài học thuộc từng Unit
CREATE TABLE IF NOT EXISTS public.lessons (
    id                TEXT PRIMARY KEY,
    unit_id           TEXT NOT NULL REFERENCES public.units(id) ON DELETE CASCADE,
    order_index       INTEGER NOT NULL DEFAULT 1,
    title             TEXT NOT NULL,
    subtitle          TEXT NOT NULL DEFAULT '',
    cefr_level        TEXT NOT NULL DEFAULT 'A1',
    xp_reward         INTEGER NOT NULL DEFAULT 25,
    estimated_minutes INTEGER NOT NULL DEFAULT 4,
    icon              TEXT NOT NULL DEFAULT '⭐',
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 4. exercises: Câu hỏi tương tác (mcq, translate, tile_order, fill_blank, listen_select)
CREATE TABLE IF NOT EXISTS public.exercises (
    id             TEXT PRIMARY KEY,
    lesson_id      TEXT NOT NULL REFERENCES public.lessons(id) ON DELETE CASCADE,
    order_index    INTEGER NOT NULL DEFAULT 1,
    type           TEXT NOT NULL DEFAULT 'mcq',
    cefr_level     TEXT NOT NULL DEFAULT 'A1',
    prompt         TEXT NOT NULL,
    grammar_tags   JSONB NOT NULL DEFAULT '[]'::jsonb,
    audio_url      TEXT NOT NULL DEFAULT '',
    payload        JSONB NOT NULL DEFAULT '{}'::jsonb,
    total_attempts INTEGER NOT NULL DEFAULT 0,
    wrong_attempts INTEGER NOT NULL DEFAULT 0,
    wrong_rate     INTEGER NOT NULL DEFAULT 0,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 5. grammar_rules: Thư viện chủ điểm ngữ pháp tiếng Việt
CREATE TABLE IF NOT EXISTS public.grammar_rules (
    id                         TEXT PRIMARY KEY,
    slug                       TEXT NOT NULL UNIQUE,
    title                      TEXT NOT NULL,
    cefr_level                 TEXT NOT NULL DEFAULT 'A1',
    summary                    TEXT NOT NULL DEFAULT '',
    formula                    TEXT NOT NULL DEFAULT '',
    examples                   JSONB NOT NULL DEFAULT '[]'::jsonb,
    vietnamese_common_mistakes JSONB NOT NULL DEFAULT '[]'::jsonb,
    created_at                 TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 6. system_vocab: Kho từ vựng hệ thống tiếng Anh theo cấp độ CEFR
CREATE TABLE IF NOT EXISTS public.system_vocab (
    id                  TEXT PRIMARY KEY,
    term                TEXT NOT NULL,
    reading             TEXT NOT NULL DEFAULT '',
    part_of_speech      TEXT NOT NULL DEFAULT 'noun',
    meaning             TEXT NOT NULL,
    cefr_level          TEXT NOT NULL DEFAULT 'A2',
    example_sentence    TEXT NOT NULL DEFAULT '',
    example_translation TEXT NOT NULL DEFAULT '',
    weak_score          INTEGER NOT NULL DEFAULT 0,
    audio_url           TEXT NOT NULL DEFAULT '',
    tags                JSONB NOT NULL DEFAULT '[]'::jsonb,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 7. custom_decks: Bộ thẻ từ vựng cá nhân đa ngôn ngữ
CREATE TABLE IF NOT EXISTS public.custom_decks (
    id                    TEXT PRIMARY KEY,
    user_id               TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    title                 TEXT NOT NULL,
    target_language_code  TEXT NOT NULL DEFAULT 'en',
    target_language_label TEXT NOT NULL DEFAULT 'Tiếng Anh',
    source_language_code  TEXT NOT NULL DEFAULT 'vi',
    text_direction        TEXT NOT NULL DEFAULT 'ltr',
    color                 TEXT NOT NULL DEFAULT 'sky',
    emoji                 TEXT NOT NULL DEFAULT '📚',
    description           TEXT NOT NULL DEFAULT '',
    tags                  JSONB NOT NULL DEFAULT '[]'::jsonb,
    created_at            TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 8. custom_cards: Thẻ từ vựng thuộc từng bộ từ cá nhân
CREATE TABLE IF NOT EXISTS public.custom_cards (
    id                  TEXT PRIMARY KEY,
    deck_id             TEXT NOT NULL REFERENCES public.custom_decks(id) ON DELETE CASCADE,
    user_id             TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    term                TEXT NOT NULL,
    reading             TEXT NOT NULL DEFAULT '',
    part_of_speech      TEXT NOT NULL DEFAULT '',
    meaning             TEXT NOT NULL,
    example_sentence    TEXT NOT NULL DEFAULT '',
    example_translation TEXT NOT NULL DEFAULT '',
    tags                JSONB NOT NULL DEFAULT '[]'::jsonb,
    notes               TEXT NOT NULL DEFAULT '',
    created_at          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 9. srs_cards: Hàng đợi thẻ ghi nhớ lặp lại ngắt quãng SM-2
CREATE TABLE IF NOT EXISTS public.srs_cards (
    id                  TEXT PRIMARY KEY,
    user_id             TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    source_type         TEXT NOT NULL DEFAULT 'system_vocab',
    source_id           TEXT NOT NULL,
    deck_id             TEXT NULL REFERENCES public.custom_decks(id) ON DELETE CASCADE,
    language_code       TEXT NOT NULL DEFAULT 'en',
    language_label      TEXT NOT NULL DEFAULT 'Tiếng Anh',
    text_direction      TEXT NOT NULL DEFAULT 'ltr',
    term                TEXT NOT NULL,
    reading             TEXT NOT NULL DEFAULT '',
    meaning             TEXT NOT NULL,
    example_sentence    TEXT NOT NULL DEFAULT '',
    example_translation TEXT NOT NULL DEFAULT '',
    repetitions         INTEGER NOT NULL DEFAULT 0,
    interval_days       INTEGER NOT NULL DEFAULT 0,
    ease_factor         NUMERIC(4,2) NOT NULL DEFAULT 2.50,
    lapses              INTEGER NOT NULL DEFAULT 0,
    review_count        INTEGER NOT NULL DEFAULT 0,
    last_rating         TEXT NULL,
    last_reviewed_at    TIMESTAMPTZ NULL,
    next_review_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, source_type, source_id)
);

-- 10. user_progress: Tiến độ hoàn thành bài học của học viên
CREATE TABLE IF NOT EXISTS public.user_progress (
    id                  TEXT PRIMARY KEY,
    user_id             TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    lesson_id           TEXT NOT NULL REFERENCES public.lessons(id) ON DELETE CASCADE,
    status              TEXT NOT NULL DEFAULT 'unlocked' CHECK (status IN ('locked', 'unlocked', 'completed', 'legendary')),
    best_accuracy       INTEGER NOT NULL DEFAULT 0,
    attempts            INTEGER NOT NULL DEFAULT 0,
    legendary_completed BOOLEAN NOT NULL DEFAULT FALSE,
    updated_at          TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, lesson_id)
);

-- 11. user_mistakes: Lịch sử câu trả lời sai cần ôn tập khắc phục
CREATE TABLE IF NOT EXISTS public.user_mistakes (
    id                TEXT PRIMARY KEY,
    user_id           TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    exercise_id       TEXT NOT NULL REFERENCES public.exercises(id) ON DELETE CASCADE,
    wrong_count       INTEGER NOT NULL DEFAULT 1,
    last_wrong_answer TEXT NOT NULL DEFAULT '',
    resolved          BOOLEAN NOT NULL DEFAULT FALSE,
    resolved_at       TIMESTAMPTZ NULL,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (user_id, exercise_id)
);

-- 12. reading_passages: Bài đọc hiểu tra từ 1 chạm
CREATE TABLE IF NOT EXISTS public.reading_passages (
    id         TEXT PRIMARY KEY,
    title      TEXT NOT NULL,
    cefr_level TEXT NOT NULL DEFAULT 'A2',
    topic      TEXT NOT NULL DEFAULT '',
    summary    TEXT NOT NULL DEFAULT '',
    paragraphs JSONB NOT NULL DEFAULT '[]'::jsonb,
    dictionary JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 13. dictation_tracks: Bài luyện nghe chép chính tả & câu mẫu Shadowing IPA
CREATE TABLE IF NOT EXISTS public.dictation_tracks (
    id            TEXT PRIMARY KEY,
    title         TEXT NOT NULL,
    cefr_level    TEXT NOT NULL DEFAULT 'A1',
    text          TEXT NOT NULL,
    ipa           TEXT NOT NULL DEFAULT '',
    vietnamese    TEXT NOT NULL DEFAULT '',
    audio_url     TEXT NOT NULL DEFAULT '',
    speech_locale TEXT NOT NULL DEFAULT 'en-US',
    created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 14. ipa_chart: Bảng phiên âm quốc tế IPA trọng tâm
CREATE TABLE IF NOT EXISTS public.ipa_chart (
    id          TEXT PRIMARY KEY,
    order_index INTEGER NOT NULL DEFAULT 1,
    symbol      TEXT NOT NULL UNIQUE,
    "group"     TEXT NOT NULL,
    example     TEXT NOT NULL,
    ipa_word    TEXT NOT NULL,
    tip         TEXT NOT NULL DEFAULT '',
    contrast    TEXT NOT NULL DEFAULT ''
);

-- 15. stories: Truyện hội thoại ngắn tương tác
CREATE TABLE IF NOT EXISTS public.stories (
    id                TEXT PRIMARY KEY,
    title             TEXT NOT NULL,
    subtitle          TEXT NOT NULL DEFAULT '',
    cefr_level        TEXT NOT NULL DEFAULT 'A1',
    emoji             TEXT NOT NULL DEFAULT '📖',
    estimated_minutes INTEGER NOT NULL DEFAULT 3,
    steps             JSONB NOT NULL DEFAULT '[]'::jsonb,
    created_at        TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 16. radio_episodes: Tập podcast luyện nghe hiểu ngữ cảnh
CREATE TABLE IF NOT EXISTS public.radio_episodes (
    id             TEXT PRIMARY KEY,
    title          TEXT NOT NULL,
    host           TEXT NOT NULL DEFAULT '',
    cefr_level     TEXT NOT NULL DEFAULT 'A2',
    duration_label TEXT NOT NULL DEFAULT '01:30',
    audio_url      TEXT NOT NULL DEFAULT '',
    speech_locale  TEXT NOT NULL DEFAULT 'en-US',
    description    TEXT NOT NULL DEFAULT '',
    transcript     JSONB NOT NULL DEFAULT '[]'::jsonb,
    questions      JSONB NOT NULL DEFAULT '[]'::jsonb,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 17. adventures: Kịch bản hội thoại rẽ nhánh nhập vai
CREATE TABLE IF NOT EXISTS public.adventures (
    id            TEXT PRIMARY KEY,
    title         TEXT NOT NULL,
    cefr_level    TEXT NOT NULL DEFAULT 'A2',
    emoji         TEXT NOT NULL DEFAULT '🧭',
    description   TEXT NOT NULL DEFAULT '',
    start_node_id TEXT NOT NULL DEFAULT 'node-start',
    nodes         JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at    TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 18. friendships: Quan hệ bạn bè thật & Friend Streaks (thay thế blob social cũ)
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

-- 19. friend_quests: Nhiệm vụ đồng đội theo tuần cho từng cặp học viên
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

-- 20. comments: Bình luận thảo luận dưới từng câu hỏi bài tập (có FK ràng buộc user_id)
CREATE TABLE IF NOT EXISTS public.comments (
    id          TEXT PRIMARY KEY,
    exercise_id TEXT NOT NULL REFERENCES public.exercises(id) ON DELETE CASCADE,
    parent_id   TEXT NULL REFERENCES public.comments(id) ON DELETE CASCADE,
    user_id     TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    user_name   TEXT NOT NULL,
    user_avatar TEXT NOT NULL DEFAULT '🦉',
    body        TEXT NOT NULL,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 21. error_reports: Báo lỗi đáp án từ học viên gửi về Admin CMS (có FK ràng buộc user_id)
CREATE TABLE IF NOT EXISTS public.error_reports (
    id          TEXT PRIMARY KEY,
    exercise_id TEXT NOT NULL REFERENCES public.exercises(id) ON DELETE CASCADE,
    user_id     TEXT NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    user_name   TEXT NOT NULL,
    reason      TEXT NOT NULL,
    detail      TEXT NOT NULL,
    status      TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'resolved')),
    admin_note  TEXT NOT NULL DEFAULT '',
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- View công khai an toàn cho Bảng xếp hạng (KHÔNG lộ email / password dưới RLS)
-- ============================================================================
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

-- ============================================================================
-- RPC Functions (SECURITY DEFINER) hoạt động an toàn dưới RLS
-- ============================================================================

-- Tìm bạn học theo email chính xác (chỉ trả về id/name/avatar, không lộ danh sách users)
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

-- Ghi nhận lượt làm câu hỏi thực tế & tự động tính lại wrong_rate thật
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

-- ============================================================================
-- Chỉ mục tối ưu truy vấn (Indexes)
-- ============================================================================
CREATE INDEX IF NOT EXISTS idx_users_leaderboard ON public.users(league_opt_in, weekly_xp DESC, xp_total DESC);
CREATE INDEX IF NOT EXISTS idx_units_order ON public.units(order_index);
CREATE INDEX IF NOT EXISTS idx_lessons_unit_order ON public.lessons(unit_id, order_index);
CREATE INDEX IF NOT EXISTS idx_exercises_lesson_order ON public.exercises(lesson_id, order_index);
CREATE INDEX IF NOT EXISTS idx_exercises_grammar_tags ON public.exercises USING GIN (grammar_tags);
CREATE INDEX IF NOT EXISTS idx_custom_decks_user ON public.custom_decks(user_id);
CREATE INDEX IF NOT EXISTS idx_custom_cards_deck ON public.custom_cards(deck_id);
CREATE INDEX IF NOT EXISTS idx_custom_cards_user ON public.custom_cards(user_id);
CREATE INDEX IF NOT EXISTS idx_srs_cards_user_due ON public.srs_cards(user_id, next_review_at);
CREATE INDEX IF NOT EXISTS idx_srs_cards_deck ON public.srs_cards(user_id, deck_id);
CREATE INDEX IF NOT EXISTS idx_user_progress_user ON public.user_progress(user_id);
CREATE INDEX IF NOT EXISTS idx_user_mistakes_user ON public.user_mistakes(user_id, resolved);
CREATE INDEX IF NOT EXISTS idx_friendships_user ON public.friendships(user_id, status);
CREATE INDEX IF NOT EXISTS idx_friendships_friend ON public.friendships(friend_id, status);
CREATE INDEX IF NOT EXISTS idx_friend_quests_users ON public.friend_quests(user_a_id, user_b_id, completed);
CREATE INDEX IF NOT EXISTS idx_comments_exercise ON public.comments(exercise_id, created_at);
CREATE INDEX IF NOT EXISTS idx_error_reports_status ON public.error_reports(status, created_at DESC);

COMMIT;
