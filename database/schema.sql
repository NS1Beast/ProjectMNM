-- ============================================================================
-- EngPlay — PostgreSQL / Supabase Schema (20 bảng cốt lõi)
-- Đồ án môn Phát triển phần mềm mã nguồn mở (HUTECH)
-- Tương thích Supabase PostgreSQL 15+ (idempotent: chạy lại nhiều lần an toàn)
-- ============================================================================

BEGIN;

-- 1. users: Hồ sơ học viên & quản trị viên (hỗ trợ liên kết auth.users của Supabase)
CREATE TABLE IF NOT EXISTS public.users (
    id                  TEXT PRIMARY KEY,
    auth_uid            UUID UNIQUE NULL,
    name                TEXT NOT NULL,
    email               TEXT NOT NULL UNIQUE,
    password            TEXT NOT NULL DEFAULT '',
    role                TEXT NOT NULL DEFAULT 'learner' CHECK (role IN ('learner', 'admin')),
    cefr_level          TEXT NOT NULL DEFAULT 'A1',
    cefr_score          INTEGER NOT NULL DEFAULT 15,
    xp_total            INTEGER NOT NULL DEFAULT 0,
    weekly_xp           INTEGER NOT NULL DEFAULT 0,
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
    color             TEXT NOT NULL DEFAULT 'emerald',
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
    id           TEXT PRIMARY KEY,
    lesson_id    TEXT NOT NULL REFERENCES public.lessons(id) ON DELETE CASCADE,
    order_index  INTEGER NOT NULL DEFAULT 1,
    type         TEXT NOT NULL DEFAULT 'mcq',
    cefr_level   TEXT NOT NULL DEFAULT 'A1',
    prompt       TEXT NOT NULL,
    grammar_tags JSONB NOT NULL DEFAULT '[]'::jsonb,
    audio_url    TEXT NOT NULL DEFAULT '',
    payload      JSONB NOT NULL DEFAULT '{}'::jsonb,
    wrong_rate   INTEGER NOT NULL DEFAULT 0,
    created_at   TIMESTAMPTZ NOT NULL DEFAULT NOW()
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
    weak_score          INTEGER NOT NULL DEFAULT 50,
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
    color                 TEXT NOT NULL DEFAULT 'emerald',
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

-- 18. social: Trạng thái Bảng xếp hạng tuần, Giải đấu Kim cương, Bạn bè & Friend Quest
CREATE TABLE IF NOT EXISTS public.social (
    id                 TEXT PRIMARY KEY DEFAULT 'global',
    current_tier_code  TEXT NOT NULL DEFAULT 'diamond',
    diamond_tournament JSONB NOT NULL DEFAULT '{}'::jsonb,
    league_members     JSONB NOT NULL DEFAULT '[]'::jsonb,
    friends            JSONB NOT NULL DEFAULT '[]'::jsonb,
    friend_quest       JSONB NOT NULL DEFAULT '{}'::jsonb,
    updated_at         TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 19. comments: Bình luận thảo luận dưới từng câu hỏi bài tập
CREATE TABLE IF NOT EXISTS public.comments (
    id          TEXT PRIMARY KEY,
    exercise_id TEXT NOT NULL REFERENCES public.exercises(id) ON DELETE CASCADE,
    parent_id   TEXT NULL REFERENCES public.comments(id) ON DELETE CASCADE,
    user_id     TEXT NOT NULL,
    user_name   TEXT NOT NULL,
    user_avatar TEXT NOT NULL DEFAULT '🦉',
    body        TEXT NOT NULL,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- 20. error_reports: Báo lỗi đáp án từ học viên gửi về Admin CMS
CREATE TABLE IF NOT EXISTS public.error_reports (
    id          TEXT PRIMARY KEY,
    exercise_id TEXT NOT NULL REFERENCES public.exercises(id) ON DELETE CASCADE,
    user_id     TEXT NOT NULL,
    user_name   TEXT NOT NULL,
    reason      TEXT NOT NULL,
    detail      TEXT NOT NULL,
    status      TEXT NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'resolved')),
    admin_note  TEXT NOT NULL DEFAULT '',
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

-- ============================================================================
-- Chỉ mục tối ưu truy vấn (Indexes)
-- ============================================================================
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
CREATE INDEX IF NOT EXISTS idx_comments_exercise ON public.comments(exercise_id, created_at);
CREATE INDEX IF NOT EXISTS idx_error_reports_status ON public.error_reports(status, created_at DESC);

COMMIT;
