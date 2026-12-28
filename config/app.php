<?php

declare(strict_types=1);

return [
    'name' => 'HanPlay',
    'tagline' => 'Học tiếng Hàn đa kỹ năng & Kho từ vựng cá nhân mọi ngôn ngữ',
    'timezone' => 'Asia/Ho_Chi_Minh',
    'schema_version' => '2026.12.28.1',
    'default_locale' => 'vi',

    // Thang điểm tiến độ nội bộ kiểu ứng dụng (0-160) ánh xạ TOPIK 1–6, KHÔNG phải điểm thi chứng chỉ TOPIK chính thức
    'cefr_scale' => [
        ['level' => 'TOPIK 1', 'min' => 0,   'max' => 29,  'label' => 'Sơ cấp 1',    'color' => 'sky'],
        ['level' => 'TOPIK 2', 'min' => 30,  'max' => 59,  'label' => 'Sơ cấp 2',    'color' => 'sky'],
        ['level' => 'TOPIK 3', 'min' => 60,  'max' => 99,  'label' => 'Trung cấp 1', 'color' => 'sky'],
        ['level' => 'TOPIK 4', 'min' => 100, 'max' => 129, 'label' => 'Trung cấp 2', 'color' => 'sky'],
        ['level' => 'TOPIK 5', 'min' => 130, 'max' => 149, 'label' => 'Cao cấp 1',   'color' => 'sky'],
        ['level' => 'TOPIK 6', 'min' => 150, 'max' => 160, 'label' => 'Cao cấp 2',   'color' => 'sky'],
    ],

    // Tham số mặc định cho thuật toán SRS SM-2
    'sm2' => [
        'default_ease_factor' => 2.5,
        'min_ease_factor' => 1.3,
        'hard_interval_multiplier' => 1.2,
        'easy_bonus' => 1.3,
    ],

    // 10 hạng đấu tuần (Đồng -> Kim cương) + ngưỡng XP tích lũy thăng hạng tự động
    'league_tiers' => [
        ['id' => 1,  'code' => 'bronze',   'name' => 'Hạng Đồng',           'emoji' => '🥉', 'min_xp' => 0],
        ['id' => 2,  'code' => 'silver',   'name' => 'Hạng Bạc',            'emoji' => '🥈', 'min_xp' => 100],
        ['id' => 3,  'code' => 'gold',     'name' => 'Hạng Vàng',           'emoji' => '🥇', 'min_xp' => 250],
        ['id' => 4,  'code' => 'sapphire', 'name' => 'Hạng Lam Ngọc',       'emoji' => '💠', 'min_xp' => 450],
        ['id' => 5,  'code' => 'ruby',     'name' => 'Hạng Hồng Ngọc',      'emoji' => '♦️', 'min_xp' => 700],
        ['id' => 6,  'code' => 'emerald',  'name' => 'Hạng Ngọc Lục Bảo',   'emoji' => '💚', 'min_xp' => 1000],
        ['id' => 7,  'code' => 'amethyst', 'name' => 'Hạng Thạch Anh Tím',  'emoji' => '🔮', 'min_xp' => 1400],
        ['id' => 8,  'code' => 'pearl',    'name' => 'Hạng Ngọc Trai',      'emoji' => '🦪', 'min_xp' => 1900],
        ['id' => 9,  'code' => 'obsidian', 'name' => 'Hạng Hắc Diện Thạch', 'emoji' => '🖤', 'min_xp' => 2500],
        ['id' => 10, 'code' => 'diamond',  'name' => 'Hạng Kim Cương',      'emoji' => '💎', 'min_xp' => 3200],
    ],

    // Cấu hình vòng đấu Giải Kim Cương (tính theo tuần hiện tại trong năm)
    'league_tournament' => [
        'total_rounds' => 3,
        'top_advance_count' => 5,
        'round_names' => [
            'Vòng 1: Tứ kết',
            'Vòng 2: Bán kết',
            'Vòng 3: Chung kết Kim cương',
        ],
    ],

    // Mẫu nhiệm vụ hằng ngày khởi tạo cho học viên mới
    'default_daily_quests' => [
        ['id' => 'dq-1', 'title' => 'Học tập chủ động 15 phút', 'metric' => 'study_minutes', 'current' => 0, 'target' => 15, 'reward' => 'Nhân đôi XP (15 phút)', 'completed' => false, 'claimed' => false],
        ['id' => 'dq-2', 'title' => 'Ôn tập 5 thẻ ghi nhớ SRS', 'metric' => 'srs_reviews', 'current' => 0, 'target' => 5, 'reward' => 'Nhân đôi XP (15 phút)', 'completed' => false, 'claimed' => false],
        ['id' => 'dq-3', 'title' => 'Hoàn thành 1 bài học ≥ 80% chính xác', 'metric' => 'accuracy_sessions', 'current' => 0, 'target' => 1, 'reward' => 'Nhân đôi XP (15 phút)', 'completed' => false, 'claimed' => false],
    ],

    // Điểm 5 kỹ năng khởi đầu cho học viên mới (tăng dần từ hoạt động học thật)
    'default_skills' => [
        'vocabulary' => 0,
        'grammar' => 0,
        'listening' => 0,
        'reading' => 0,
        'pronunciation' => 0,
    ],

    // Danh sách ngôn ngữ gợi ý cho Bộ từ vựng cá nhân (người dùng vẫn có thể tự nhập ngôn ngữ bất kỳ)
    'language_presets' => [
        ['code' => 'ko', 'label' => 'Tiếng Hàn',         'speech_locale' => 'ko-KR', 'dir' => 'ltr', 'emoji' => '🇰🇷'],
        ['code' => 'en', 'label' => 'Tiếng Anh',         'speech_locale' => 'en-US', 'dir' => 'ltr', 'emoji' => '🇬🇧'],
        ['code' => 'ja', 'label' => 'Tiếng Nhật',        'speech_locale' => 'ja-JP', 'dir' => 'ltr', 'emoji' => '🇯🇵'],
        ['code' => 'zh', 'label' => 'Tiếng Trung',       'speech_locale' => 'zh-CN', 'dir' => 'ltr', 'emoji' => '🇨🇳'],
        ['code' => 'fr', 'label' => 'Tiếng Pháp',        'speech_locale' => 'fr-FR', 'dir' => 'ltr', 'emoji' => '🇫🇷'],
        ['code' => 'de', 'label' => 'Tiếng Đức',         'speech_locale' => 'de-DE', 'dir' => 'ltr', 'emoji' => '🇩🇪'],
        ['code' => 'es', 'label' => 'Tiếng Tây Ban Nha', 'speech_locale' => 'es-ES', 'dir' => 'ltr', 'emoji' => '🇪🇸'],
        ['code' => 'th', 'label' => 'Tiếng Thái',        'speech_locale' => 'th-TH', 'dir' => 'ltr', 'emoji' => '🇹🇭'],
        ['code' => 'ar', 'label' => 'Tiếng Ả Rập',       'speech_locale' => 'ar-SA', 'dir' => 'rtl', 'emoji' => '🇸🇦'],
        ['code' => 'ru', 'label' => 'Tiếng Nga',         'speech_locale' => 'ru-RU', 'dir' => 'ltr', 'emoji' => '🇷🇺'],
        ['code' => 'vi', 'label' => 'Tiếng Việt',        'speech_locale' => 'vi-VN', 'dir' => 'ltr', 'emoji' => '🇻🇳'],
    ],

    // Bộ Avatar Suits mở khóa theo mốc học chăm chỉ (hoàn toàn miễn phí)
    'avatar_suits' => [
        ['id' => 'starter-owl',   'name' => 'Cú Khởi Hành',      'emoji' => '🦉', 'bg' => 'from-emerald-400 to-green-500',  'req_xp' => 0,    'req_desc' => 'Mở sẵn cho mọi học viên'],
        ['id' => 'explorer-fox',  'name' => 'Cáo Thám Hiểm',     'emoji' => '🦊', 'bg' => 'from-amber-400 to-orange-500',   'req_xp' => 150,  'req_desc' => 'Đạt 150 XP tích lũy'],
        ['id' => 'astro-cat',     'name' => 'Mèo Phi Hành Gia',  'emoji' => '🐱', 'bg' => 'from-sky-400 to-indigo-500',     'req_xp' => 400,  'req_desc' => 'Đạt 400 XP tích lũy'],
        ['id' => 'polyglot-lion', 'name' => 'Sư Tử Đa Ngôn Ngữ', 'emoji' => '🦁', 'bg' => 'from-violet-500 to-fuchsia-500', 'req_xp' => 800,  'req_desc' => 'Đạt 800 XP tích lũy'],
        ['id' => 'legend-dragon', 'name' => 'Rồng Huyền Thoại',  'emoji' => '🐉', 'bg' => 'from-rose-500 to-amber-500',     'req_xp' => 1500, 'req_desc' => 'Đạt 1.500 XP tích lũy'],
    ],

    'deck_colors' => ['emerald', 'sky', 'amber', 'rose', 'violet', 'indigo'],

    // Quy tắc tính lại giá, khuyến mãi ở Server & ngưỡng phát hiện giảm giá bất thường (Maker-Checker)
    'pricing' => [
        'combo_min_items' => 2,
        'combo_discount_percent' => 10,
        'abnormal_discount_percent' => 40.0,
        'abnormal_discount_amount' => 300000,
    ],

    'supabase' => [
        'url' => env_val('SUPABASE_URL', ''),
        'publishable_key' => env_val('SUPABASE_PUBLISHABLE_KEY', ''),
        'secret_key' => env_val('SUPABASE_SECRET_KEY', ''),
        'jwks_url' => env_val('SUPABASE_JWKS_URL', ''),
    ],

    'google_oauth' => [
        // auto: tự chọn Direct OAuth (nếu đủ GOOGLE_CLIENT_ID + SECRET) hoặc Supabase PKCE (nếu Google Provider bật trên Supabase)
        // supabase: bắt buộc đi qua Supabase Auth PKCE (không cần GOOGLE_CLIENT_SECRET trong .env)
        // direct: đi qua Google OAuth trực tiếp rồi đổi id_token sang Supabase JWT
        'mode' => strtolower(trim((string) env_val('GOOGLE_OAUTH_MODE', 'auto'))),
        'enabled' => filter_var(env_val('GOOGLE_OAUTH_ENABLED', 'false'), FILTER_VALIDATE_BOOLEAN),
        'client_id' => trim((string) env_val('GOOGLE_CLIENT_ID', '')),
        'client_secret' => trim((string) env_val('GOOGLE_CLIENT_SECRET', '')),
        'redirect_uri' => trim((string) env_val('GOOGLE_OAUTH_REDIRECT_URI', '')),
    ],
];
