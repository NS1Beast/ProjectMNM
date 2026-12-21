# Project Rules — EngPlay (PHP 8.3 MVC)

## 1. Tech Stack & Runtime
- Ngôn ngữ: PHP 8.3 thuần (`strict_types=1`), chạy trực tiếp trên Laragon (không yêu cầu Composer/build step).
- Kiến trúc: MVC gọn nhẹ + Front Controller (`public/index.php`) + Router tùy biến + PSR-4 autoloader (`app/Core/Autoloader.php`).
- Frontend: Tailwind CSS Play CDN (v3 cấu hình `darkMode: 'class'`) + biến CSS trong `public/assets/css/app.css` + Vanilla JS (ES6) + bộ icon SVG cartoon inline (`views/partials/icons.php`).
- Hỗ trợ đầy đủ Unicode/UTF-8 (`mb_*`, `JSON_UNESCAPED_UNICODE`, `dir="auto"`, CSV UTF-8 kèm BOM).

## 2. Negative Constraints
- KHÔNG tích hợp cơ chế trả phí: không gói Pro/Super/Max, không quảng cáo, không Hearts/Energy giới hạn lượt học, không cửa hàng mua vật phẩm bằng tiền/gem.
- KHÔNG tích hợp AI/LLM: mọi bài tập, chấm câu, từ điển 1 chạm, Stories/Radio/Adventures và SRS SM-2 chạy bằng dữ liệu tĩnh và logic PHP/JS thuần.
- KHÔNG ghi đè trực tiếp các file seed trong `storage/seed/*.json` khi user thao tác; mọi thay đổi trong phiên lưu vào `$_SESSION['engplay_db']` kèm tính năng Khôi phục dữ liệu mẫu.
- Mọi thao tác đọc/ghi dữ liệu đi qua Repository Contracts (`app/Repositories/Contracts/`) và `RepositoryFactory` để sẵn sàng chuyển sang PostgreSQL/Supabase.

## 3. UI / Design System — Ocean Cartoon (Xanh Biển – Trắng & Dark Mode)
- **Hệ thống màu (Ocean Cartoon Palette):**
  - **Light Mode (Ocean Day):**
    - Nền tổng thể: `#F0F7FF` | Card/Bề mặt chính: `#FFFFFF` | Nền phụ/Hover/Chip: `#E0F2FE`
    - Viền cartoon thường: `#BAE6FD` (bóng cứng `0 4px 0 #BAE6FD`) | Viền nhấn: `#0369A1` / `#0C4A6E`
    - Primary: `#0284C7` (chữ trắng `#FFFFFF`, cạnh đáy 3D `#0369A1`) | Accent: `#0EA5E9` / `#38BDF8`
    - Chữ chính: `#0F2942` | Chữ phụ: `#476582`
  - **Dark Mode (Ocean Night — kích hoạt qua class `.dark` trên `<html>`, lưu `localStorage['engplay_theme']`, có script anti-FOUC ngay trong `<head>`):**
    - Nền tổng thể: `#0B192C` | Sidebar: `#0E1F36` | Card: `#12263F` | Input/Hover: `#1B3657`
    - Viền cartoon: `#1E3A5F` (bóng cứng `0 4px 0 #071120`)
    - Primary: `#0EA5E9` / `#38BDF8` (cạnh đáy 3D `#0369A1`)
    - Chữ chính: `#F0F9FF` | Chữ phụ: `#94A3B8`
  - **Quy tắc tiết chế màu (KHÔNG tô cầu vồng):** Toàn bộ card, Unit banner, deck card, progress bar kỹ năng, filter pill dùng hệ sắc độ Xanh Biển – Trắng. Chỉ dùng màu ngữ nghĩa cho **icon / badge nhỏ & phản hồi đúng/sai**: Cam `#F97316` (Streak), Xanh ngọc `#10B981` (Hoàn thành / Đúng), Đỏ `#EF4444` (Báo lỗi / Sai), Vàng `#F59E0B` (Legendary / XP Boost).
- **Typography:**
  - Dùng DUY NHẤT 1 họ font `Nunito` (`wght@500;600;700;800;900`) trên `html, body, button, input, select, textarea`.
  - Fallback đa ngôn ngữ (Hàn/Nhật/Trung/Ả Rập) chỉ áp dụng qua class `.term-multilang` trên thẻ từ cá nhân.
  - Bật `tabular-nums` (`.num-tabular`) cho mọi chỉ số (Streak, XP, CEFR, đồng hồ, phần trăm, thứ hạng).
- **Hình khối Cartoon & Icon:**
  - Bo góc đồng bộ: Card lớn `rounded-3xl`, nút/input/nav `rounded-2xl`, avatar/pill/node lộ trình `rounded-full`.
  - Viền `border-2` + bóng cứng đáy (`0 4px 0`), nút chuẩn chiều cao `h-11` (CTA chính) / `h-9` (nút phụ), thêm `whitespace-nowrap` cho nhãn ngắn.
  - Dùng bộ SVG Cartoon duotone xanh biển (`views/partials/icons.php`, `stroke-width="2.25"`) và linh vật Cú Biển (`engplay_mascot()`) thay cho emoji hệ điều hành ở UI chính; giữ emoji người dùng tự chọn cho bộ từ cá nhân.
- **Bố cục (Layout):**
  - Left Sidebar cố định (`w-[236px]`, Title Case 1 dòng, user card dính đáy).
  - Sticky Top Header (`h-16`) gồm tiêu đề trang, chip Streak/Freeze/XP, CEFR pill, nút Sáng/Tối và nút `Dev` mở popover (Đổi Role & Khôi phục dữ liệu mẫu).
  - Cột phải theo ngữ cảnh (`w-[296px]`) CHỈ hiển thị ở `/learn` và `/social`; ẩn trên `/practice`, `/vocab`, `/context`, `/grammar`, `/profile`, `/admin`.
  - Mobile (`< 1024px`): Bottom nav cố định 5 mục chính (`Học tập`, `Luyện tập`, `Từ vựng`, `Ngữ cảnh`, `Hồ sơ`), không tràn ngang ở `375px`.

## 4. Verification Before Reporting Done
- Chạy `php -l` trên toàn bộ file PHP đã sửa (0 lỗi cú pháp).
- Kiểm tra trực quan Light Mode & Dark Mode trên cả Desktop (`1280px`) và Mobile (`375px`), đảm bảo không tràn ngang, không rớt dòng menu/nút và không chìm chữ trong Dark Mode.
