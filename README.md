# 🦉 HanPlay — Website Học Tiếng Hàn Đa Kỹ Năng & Bộ Từ Vựng Cá Nhân Đa Ngôn Ngữ

**HanPlay** là nền tảng học tiếng Hàn giao tiếp đa kỹ năng (**TOPIK 1–4**, thang tiến độ 0–160 ánh xạ TOPIK 1–6) kết hợp tính năng trọng tâm **Tự tạo bộ từ vựng cá nhân cho MỌI ngôn ngữ** (Tiếng Hàn, Anh, Nhật, Trung, Pháp, Đức, Ả Rập RTL, hoặc bất kỳ ngôn ngữ nào người dùng tự nhập).

- **Trạng thái hiện tại:** Đã hoàn thiện toàn bộ khung MVC, nghiệp vụ 8 module (A–H), giao diện **Ocean Cartoon (Xanh Biển – Trắng + Dark Mode)** và kết nối 100% dữ liệu thật trên **Supabase Cloud (PostgreSQL + Supabase Auth JWT + Row Level Security)** — đã loại bỏ hoàn toàn dữ liệu ảo, bot giả và `JsonSession`.
- **Nguyên tắc sản phẩm:** Miễn phí 100%, không trừ tim khi làm sai, không quảng cáo/cửa hàng trả phí, không phụ thuộc API AI trả phí.

---

## 1. Công nghệ & Kiến trúc

- **Backend:** PHP 8.3 thuần (`strict_types=1`), kiến trúc **MVC gọn nhẹ** + PSR-4 Autoloader tự viết (không cần Composer hay bước build).
- **Cơ sở dữ liệu:** **Supabase PostgreSQL** (21 bảng chuẩn hóa + `leaderboard_view` + 2 hàm RPC `SECURITY DEFINER` + Row Level Security) qua **Repository Pattern** (`app/Repositories/Contracts/` + 6 `Supabase*Repository` dùng PHP cURL HTTPS REST API — không cần cài `pdo_pgsql`).
- **Xác thực:** **Supabase Auth** (đăng ký / đăng nhập Email + Password cấp JWT cho RLS; sẵn sàng gắn Google OAuth).
- **Frontend:** Tailwind CSS Play CDN (v3, `darkMode: 'class'`), CSS variables trong `public/assets/css/app.css`, Vanilla JS (ES6), duy nhất 1 font **`Nunito`**, bộ icon SVG duotone (`views/partials/icons.php`).
- **Âm thanh & Giọng nói:** Web Audio API (hiệu ứng đúng/sai/hoàn thành), Web Speech API `speechSynthesis` (hỗ trợ tốc độ `0.75x–1.25x`, tự fallback khi chưa có file MP3 `audio_url`), và `MediaRecorder` API (thu âm luyện Shadowing trực tiếp trên trình duyệt).

---

## 2. Hướng dẫn chạy nhanh (Dành cho thành viên nhóm)

### Yêu cầu
- **PHP 8.3+** có extension `curl` (mặc định bật sẵn trong **Laragon** trên Windows). Không cần cài Node.js, Composer hay `pdo_pgsql`.

### Cách 1: Chạy nhanh bằng 1 cú nháy đúp (Windows — khuyên dùng)
Nháy đúp vào file **`start-hanplay.bat`** ở thư mục gốc dự án — tự tìm PHP Laragon, chọn cổng trống và tự mở trình duyệt tại **http://127.0.0.1:8088/**.

Hoặc chạy thủ công bằng dòng lệnh:
```powershell
php -S 127.0.0.1:8088 -t public
```

### Cách 2: Chạy bằng Laragon (Apache)
- Copy/clone dự án vào thư mục web của Laragon (hoặc cấu hình Virtual Host).
- Dự án có sẵn `.htaccess` ở cả thư mục gốc lẫn `public/` nên chạy ổn định dù Document Root trỏ vào `ProjectMNM/` hay `ProjectMNM/public/`.

### Đăng ký & Phân quyền Quản trị
- Học viên tự đăng ký tài khoản thật ngay tại `/register` (dữ liệu lưu trực tiếp lên Supabase Auth + `public.users`).
- Để cấp quyền Quản trị viên (Admin CMS `/admin`) cho một tài khoản thật, chạy câu lệnh sau trong **Supabase SQL Editor**:
  ```sql
  UPDATE public.users SET role = 'admin' WHERE email = 'email_cua_ban@example.com';
  ```

---

## 3. Toàn bộ 8 Module chức năng hiện có trong mã nguồn

### A. Tài khoản, Hồ sơ & Điều hướng (`/`, `/login`, `/register`, `/profile`)
- Đăng nhập, đăng ký, đăng xuất (bảo vệ bằng CSRF token trên mọi request `POST`).
- Hồ sơ học tập: mốc trình độ **CEFR (A1–C2)** + điểm tiến độ nội bộ **`0–160`** (ghi chú rõ không phải điểm thi chứng chỉ), mục tiêu phút học & thẻ SRS mỗi ngày, biểu đồ 5 kỹ năng, lịch chuỗi học 14 ngày, chọn **Avatar Suit** mở khóa theo XP, công tắc **Bật/Tắt tham gia Bảng xếp hạng (League)**.
- Hỗ trợ chuyển **Light Mode (Ocean Day)** / **Dark Mode (Ocean Night)** lưu vào `localStorage` (có script chống nháy sáng anti-FOUC).

### B. Placement Test & Lộ trình học (`/placement`, `/learn`, `/units/{id}/guidebook`)
- **Placement Test đầu vào (8 câu A1–B2):** tự động chấm điểm (`PlacementService`), gán mốc CEFR và mở khóa thẳng các Unit tương ứng.
- **Lộ trình học kiểu zic-zac:** hiển thị dạng các nút tròn cartoon với 4 trạng thái (`Locked`, `Unlocked`, `Completed`, `Legendary`). Bấm vào từng nút mở popover hành động; nút **Thử thách Legendary** chỉ hiển thị khi bài đã hoàn thành.
- Có công tắc **Mở khóa chủ đề tự do** (không ép học tuần tự) và trang **Sổ tay Unit (Guidebook)** chứa mẫu câu trọng tâm + ngữ pháp liên quan.

### C. Trình làm bài tập (Lesson Player) & Thư viện Ngữ pháp (`/lesson/{id}`, `/grammar`)
- **Lesson Player toàn màn hình** hỗ trợ **5 dạng bài tập** (`lesson-player.js` + `AnswerMatcherService`):
  1. `mcq`: Trắc nghiệm (hỗ trợ phím tắt `1–4`).
  2. `translate`: Dịch câu chuẩn hóa dấu câu/khoảng trắng/hoa thường so khớp mảng `accepted_answers`.
  3. `tile_order`: Ghép thẻ từ thành câu (chạm thêm/gỡ + kéo thả đổi thứ tự).
  4. `fill_blank`: Điền chỗ trống (gõ tay hoặc chạm chip gợi ý).
  5. `listen_select`: Nghe chọn đáp án (tốc độ `1x` & `0.75x`, ưu tiên `audio_url` MP3 nếu có và tự fallback sang `speechSynthesis`).
- Không trừ tim khi làm sai; câu sai tự động đẩy vào mục **Ôn lỗi sai**. Hỗ trợ **Bình luận (parent/child)** và **Báo lỗi đáp án** gửi thẳng về Admin CMS.
- **Thư viện Ngữ pháp tiếng Việt (`/grammar`, `/grammar/{slug}`):** lọc theo CEFR, có cấu trúc, ví dụ đối chiếu Anh–Việt kèm audio, khung **"Lỗi sai phổ biến của người Việt"** và danh sách bài tập liên kết ngược.

### D. Practice Hub & SRS SM-2 (`/practice/*`)
- **Ôn tập SRS SM-2 (`/practice/srs`):** chạy công thức **SM-2 thật trong PHP** (`Sm2Service`: `repetitions`, `interval_days`, `ease_factor`, `lapses`, `next_review_at`), thẻ lật 3D và hiển thị **ngày ôn dự kiến** trực tiếp trên 4 nút `Again / Hard / Good / Easy`. Lọc theo: Tất cả / Từ hệ thống / Từng bộ từ cá nhân.
- **Sửa lỗi sai (`/practice/mistakes`):** làm lại các câu từng sai, làm đúng tự chuyển sang trạng thái đã khắc phục (`resolved`).
- **Từ vựng hay quên (`/practice/weak-words`):** sắp xếp theo độ yếu kèm trò chơi ghép cặp nhanh.
- **Nghe chép chính tả (`/practice/dictation`):** tốc độ `0.75x / 1.0x / 1.25x`, chấm từng từ bằng thuật toán LCS diff và tô màu đúng / thiếu / sai.
- **Đọc truyện tra từ 1 chạm (`/practice/reading`):** bấm vào từ bất kỳ trong đoạn văn để mở từ điển 1 chạm (nghĩa, từ loại, IPA, ví dụ) và lưu ngay vào **SRS** hoặc **Bộ từ cá nhân**.
- **Phát âm IPA & Shadowing (`/practice/pronunciation`):** bảng âm IPA trọng tâm (nghe `1x / 0.7x`) và khu vực thu âm giọng đọc bằng trình duyệt (`MediaRecorder`) để tự phát lại so sánh.
- **Phản xạ tốc độ miễn phí:** `Rapid Review` 60 giây (`/practice/rapid`) và `Match Madness` ghép cặp (`/practice/match`).

### E. Tự tạo Bộ từ vựng Cá nhân — Hỗ trợ MỌI ngôn ngữ (`/vocab`, `/decks/*`)
- **CRUD Bộ từ (`custom_decks`):** chọn nhanh 11 ngôn ngữ gợi ý hoặc tự nhập bất kỳ ngôn ngữ nào, hỗ trợ hướng viết `ltr / rtl / auto`, biểu tượng emoji, chủ đề/tag, tìm kiếm & lọc theo ngôn ngữ và tag.
- **CRUD Thẻ từ (`custom_cards`):** đầy đủ `term` (full Unicode + `.term-multilang`), `reading` (IPA/Romaji/Pinyin), `part_of_speech`, `meaning`, `example_sentence`, `example_translation`, `tags`, `notes`.
- **Import CSV (UTF-8) & Export CSV (UTF-8 BOM):** kèm file CSV mẫu tải về (`/decks/csv-template`), mở bằng Excel không lỗi tiếng Việt/Hàn/Nhật.
- **4 chế độ học trực tiếp trên từng bộ từ (`deck-study.js`):**
  1. **Flashcard 3D** (đảo chiều Từ ↔ Nghĩa, tự ẩn nút đọc nếu trình duyệt không hỗ trợ locale ngôn ngữ đó).
  2. **Ôn SRS SM-2** (tự đồng bộ thẻ của bộ vào hàng đợi SRS và lọc riêng theo bộ).
  3. **Trắc nghiệm nhanh** (tự sinh câu hỏi từ các thẻ trong bộ, yêu cầu ≥ 4 thẻ).
  4. **Gõ kiểm tra** (chuẩn hóa Unicode NFC, hỗ trợ đảo chiều gõ từ gốc hoặc nghĩa).
- Có sẵn 2 bộ từ mẫu: **Tiếng Hàn giao tiếp hằng ngày** (`deck-001`) và **Tiếng Anh công sở & Cuộc họp** (`deck-002`).

### F. Nội dung Ngữ cảnh (`/context/*`)
- **Stories (`/context/stories/{id}`):** truyện hội thoại từng lượt kèm phát âm và câu hỏi kiểm tra xen kẽ.
- **Podcast / Radio (`/context/radio/{id}`):** phát liên tục từng đoạn, tự highlight dòng transcript đồng bộ + câu hỏi nghe hiểu.
- **Adventures (`/context/adventures/{id}`):** kịch bản nhập vai rẽ nhánh theo cây JSON (`nodes` → `choices` → `next_node_id`), có phản hồi từng lựa chọn và tổng kết hành trình.

### G. Gamification, Bảng xếp hạng & Bạn bè (`/social`)
- **Streak, Perfect Weeks & Streak Freeze miễn phí:** tự động tặng +1 Streak Freeze miễn phí ở mỗi mốc 7 ngày liên tiếp.
- **Daily Quests & XP Boost 2x:** theo dõi phút học, số thẻ SRS đã ôn và số bài đạt ≥ 80%; hoàn thành nhiệm vụ được nhận **XP Boost 2x (15 phút)**.
- **2 Tab trên `/social`:**
  - *Bảng xếp hạng:* 10 hạng đấu tuần (`Bronze → Diamond`), trạng thái **Diamond Tournament 3 vòng**, tôn trọng công tắc ẩn/hiện League của người dùng.
  - *Bạn bè & Nhiệm vụ:* **Friend Quest** ghép cặp tuần này, **Friend Streaks** (tối đa 5 bạn) kèm nút **Nhắc học (Nudge)**.

### H. Admin CMS (`/admin`, `/admin/content`, `/admin/import`)
- **Dashboard tổng quan:** thống kê số lượng nội dung, biểu đồ top câu hỏi có tỷ lệ trả lời sai cao nhất, và danh sách **Ticket báo lỗi đáp án** từ học viên (cập nhật trạng thái `open` ↔ `resolved` + ghi chú).
- **CRUD Nội dung:** thêm/xóa Units, Lessons, Exercises, Grammar Rules, Stories, Radio, Adventures kèm khung soạn & xem trước JSON `payload` thời gian thực (`admin.js`).
- **Import CSV hàng loạt:** nhập Từ vựng hệ thống hoặc Câu hỏi MCQ theo 2 bước **Phân tích xem trước bảng** → **Xác nhận lưu**.

---

## 4. Cấu trúc thư mục dự án

```text
ProjectMNM/
├── index.php                       # Chuyển tiếp sang public/index.php (hỗ trợ Laragon root)
├── .htaccess                       # Rewrite URL cho Apache khi trỏ vào thư mục gốc
├── .env.example                    # Mẫu cấu hình biến môi trường kết nối Supabase / PostgreSQL
├── .gitignore                      # Loại trừ .env và các tệp cấu hình cá nhân khỏi Git
├── database/
│   ├── schema.sql                  # DDL khởi tạo 21 bảng chuẩn hóa + leaderboard_view + 2 RPC & chỉ mục
│   ├── rls_policies.sql            # Row Level Security (RLS) cho 21 bảng + quyền View/RPC
│   ├── upgrade_v2_real_db.sql      # Migration 1 lần duy nhất nâng cấp DB hiện tại lên chuẩn v2 sạch dữ liệu ảo
│   ├── seed.sql                    # Dữ liệu giáo trình thật (11 bảng nội dung học tập, không chứa user/bot ảo)
│   └── migrate.php                 # Công cụ dòng lệnh khởi tạo schema, RLS & seed lên Supabase
├── config/
│   ├── app.php                     # Cấu hình tập trung: tên ứng dụng, CEFR 0–160, SM-2, ngôn ngữ, Giải đấu
│   └── supabase.php                # Cấu hình Supabase (Publishable Key công khai + RLS; Secret Key chỉ đọc từ .env)
├── public/
│   ├── index.php                   # Front Controller & toàn bộ bảng đăng ký Route
│   ├── .htaccess                   # Rewrite URL khi Document Root là public/
│   └── assets/
│       ├── css/app.css             # Biến màu Ocean Day / Ocean Night, nút 3D cartoon, flip 3D
│       └── js/
│           ├── app.js              # Dark Mode, Web Audio SFX, TTS, Toast, postJson
│           ├── lesson-player.js    # Engine 5 dạng bài tập, bình luận & báo lỗi đáp án
│           ├── srs-engine.js       # Thẻ lật 3D SM-2 & phím tắt Space / 1-4
│           ├── practice.js         # Mistakes, Dictation diff, Reading 1-tap, Shadowing, Rapid, Match
│           ├── deck-study.js       # 4 chế độ học trên bộ từ cá nhân đa ngôn ngữ
│           ├── context-player.js   # Stories, Radio sync transcript, Adventures branching tree
│           └── admin.js            # Validator & xem trước JSON payload cho Admin CMS
├── app/
│   ├── Core/                       # Autoloader, Env, Database, SupabaseClient, SupabaseAuth, Helpers, Router, Request, Response, Auth, Csrf
│   ├── Controllers/                # 11 Controllers (Auth, Profile, Placement, Learn, Lesson, Grammar, Practice, Deck, Context, Social, Admin)
│   ├── Services/                   # Sm2Service, AnswerMatcherService, GamificationService, PlacementService, CsvService
│   └── Repositories/
│       ├── Contracts/              # 6 Interface độc lập CSDL (User, Curriculum, Learning, CustomDeck, Context, Social)
│       ├── Supabase/               # Trọn bộ 6 Supabase*Repository chạy qua HTTPS REST API (cURL - không cần pdo_pgsql)
│       ├── Postgres/               # 4 Postgres*Repository chạy qua PDO pgsql trực tiếp (tùy chọn)
│       └── RepositoryFactory.php   # Kết nối Supabase Cloud (mặc định) hoặc PostgreSQL PDO
└── views/
    ├── layouts/                    # app.php (Sidebar + Topbar + Right Rail ngữ cảnh), fullscreen.php, guest.php
    ├── partials/                   # icons.php (SVG + Mascot), sidebar, topbar, right-rail, mobile-nav, flash
    └── <module>/                   # Toàn bộ view PHP cho từng màn hình (auth, learn, lesson, grammar, practice, vocab, context, social, profile, admin)
```

---

## 5. Kết nối Cơ sở dữ liệu Supabase (Pull về chạy ngay — Publishable Key + RLS)

### Cơ chế kết nối an toàn & không cần chạy lệnh
Dự án áp dụng mô hình **Supabase Publishable Key công khai + Row Level Security (RLS) + Supabase Auth JWT**:
- `config/supabase.php` chứa sẵn `SUPABASE_URL` và `SUPABASE_PUBLISHABLE_KEY` (`sb_publishable_...`) — khóa công khai an toàn khi bật **RLS** (`database/rls_policies.sql`).
- `SUPABASE_SECRET_KEY` **tuyệt đối không lưu trong mã nguồn** (nếu cần chạy script quản trị cục bộ chỉ đặt trong `.env`, đã nằm trong `.gitignore`).
- **Thành viên mới chỉ cần `git pull` và mở web là tự kết nối ngay tới Supabase Cloud (RLS)** mà không cần tạo `.env`, không cần bật `pdo_pgsql`, không cần chạy bất kỳ lệnh nào!

### Bước nâng cấp Database 1 lần duy nhất cho Nhóm trưởng (trên Supabase Dashboard)
1. Mở **Supabase Dashboard → SQL Editor → New Query**.
2. Dán toàn bộ nội dung file [`database/upgrade_v2_real_db.sql`](database/upgrade_v2_real_db.sql) và bấm **Run** (chỉ cần chạy đúng **1 lần duy nhất** để hoàn tất nâng cấp 21 bảng chuẩn hóa, `leaderboard_view`, `friendships`, `friend_quests` và RLS).
3. *(Tùy chọn)* Vào **Authentication → Providers → Email** và tắt **Confirm email** nếu muốn tài khoản đăng ký mới vào học ngay không cần xác minh hộp thư.
