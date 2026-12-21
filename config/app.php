<?php

declare(strict_types=1);

return [
    'name' => 'EngPlay',
    'tagline' => 'Học tiếng Anh đa kỹ năng & Kho từ vựng cá nhân mọi ngôn ngữ',
    'timezone' => 'Asia/Ho_Chi_Minh',
    'schema_version' => '2026.12.21.1',
    'default_locale' => 'vi',

    // Thang điểm tiến độ nội bộ kiểu app (0-160), KHÔNG phải điểm thi chứng chỉ quốc tế
    'cefr_scale' => [
        ['level' => 'A1', 'min' => 0,   'max' => 29,  'label' => 'Sơ cấp (Beginner)',          'color' => 'emerald'],
        ['level' => 'A2', 'min' => 30,  'max' => 59,  'label' => 'Căn bản (Elementary)',       'color' => 'sky'],
        ['level' => 'B1', 'min' => 60,  'max' => 99,  'label' => 'Trung cấp (Intermediate)',   'color' => 'indigo'],
        ['level' => 'B2', 'min' => 100, 'max' => 129, 'label' => 'Trung cao cấp (Upper-Int)',  'color' => 'violet'],
        ['level' => 'C1', 'min' => 130, 'max' => 149, 'label' => 'Cao cấp (Advanced)',         'color' => 'amber'],
        ['level' => 'C2', 'min' => 150, 'max' => 160, 'label' => 'Thành thạo (Proficiency)',   'color' => 'rose'],
    ],

    // Tham số mặc định cho thuật toán SRS SM-2
    'sm2' => [
        'default_ease_factor' => 2.5,
        'min_ease_factor' => 1.3,
        'hard_interval_multiplier' => 1.2,
        'easy_bonus' => 1.3,
    ],

    // 10 hạng đấu tuần (Bronze -> Diamond) + Diamond Tournament 3 vòng
    'league_tiers' => [
        ['id' => 1,  'code' => 'bronze',   'name' => 'Đồng (Bronze)',      'emoji' => '🥉', 'color' => 'amber'],
        ['id' => 2,  'code' => 'silver',   'name' => 'Bạc (Silver)',       'emoji' => '🥈', 'color' => 'slate'],
        ['id' => 3,  'code' => 'gold',     'name' => 'Vàng (Gold)',        'emoji' => '🥇', 'color' => 'yellow'],
        ['id' => 4,  'code' => 'sapphire', 'name' => 'Sapphire',           'emoji' => '💠', 'color' => 'sky'],
        ['id' => 5,  'code' => 'ruby',     'name' => 'Ruby',               'emoji' => '♦️', 'color' => 'rose'],
        ['id' => 6,  'code' => 'emerald',  'name' => 'Ngọc lục bảo',       'emoji' => '💚', 'color' => 'emerald'],
        ['id' => 7,  'code' => 'amethyst', 'name' => 'Thạch anh tím',      'emoji' => '🔮', 'color' => 'violet'],
        ['id' => 8,  'code' => 'pearl',    'name' => 'Ngọc trai (Pearl)',  'emoji' => '🦪', 'color' => 'pink'],
        ['id' => 9,  'code' => 'obsidian', 'name' => 'Obsidian',           'emoji' => '🖤', 'color' => 'zinc'],
        ['id' => 10, 'code' => 'diamond',  'name' => 'Kim cương (Diamond)','emoji' => '💎', 'color' => 'cyan'],
    ],

    // Danh sách ngôn ngữ gợi ý cho Bộ từ vựng cá nhân (người dùng vẫn có thể tự nhập ngôn ngữ bất kỳ)
    'language_presets' => [
        ['code' => 'en', 'label' => 'Tiếng Anh',         'speech_locale' => 'en-US', 'dir' => 'ltr', 'emoji' => '🇬🇧'],
        ['code' => 'ko', 'label' => 'Tiếng Hàn',         'speech_locale' => 'ko-KR', 'dir' => 'ltr', 'emoji' => '🇰🇷'],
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
];
