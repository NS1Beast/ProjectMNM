<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="grid lg:grid-cols-2 gap-8 items-center py-6 sm:py-10">
  <div class="space-y-6">
    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full ocean-subtle text-xs font-black text-[#0369A1] dark:text-[#7DD3FC]">
      <?= engplay_icon('sparkles', 'w-4 h-4') ?>
      <span>Miễn phí hoàn toàn · Hỗ trợ mọi ngôn ngữ</span>
    </div>
    <h1 class="font-black text-4xl sm:text-5xl text-[#0F2942] dark:text-[#F0F9FF] leading-tight">
      Học tiếng Hàn đa kỹ năng &amp; <span class="text-[#0284C7] dark:text-[#38BDF8]">Tự tạo bộ từ vựng</span> mọi ngôn ngữ
    </h1>
    <p class="text-[#476582] dark:text-[#94A3B8] text-base sm:text-lg font-semibold leading-relaxed">
      Lộ trình TOPIK 1–4 sinh động kiểu trò chơi, ôn tập thông minh bằng SRS, nghe chép chính tả tiếng Hàn, đọc truyện tra từ 1 chạm và kho thẻ từ cá nhân cho Tiếng Hàn, Anh, Nhật hay bất kỳ ngôn ngữ nào bạn muốn.
    </p>
    <div class="flex flex-wrap gap-3 pt-1">
      <a href="<?= e(url('/register')) ?>" class="btn-cartoon btn-primary h-12 px-6 rounded-2xl text-sm sm:text-base font-black whitespace-nowrap">
        <?= engplay_icon('play', 'w-4 h-4') ?>
        <span>Bắt đầu học miễn phí</span>
      </a>
      <a href="<?= e(url('/login')) ?>" class="btn-cartoon btn-secondary h-12 px-5 rounded-2xl text-sm font-black whitespace-nowrap">
        <span>Tôi đã có tài khoản</span>
      </a>
    </div>
  </div>

  <div class="rounded-3xl ocean-surface p-6 space-y-4">
    <div class="flex items-center justify-between gap-2">
      <div class="flex items-center gap-2.5">
        <?= engplay_mascot('w-9 h-9') ?>
        <span class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Điểm nổi bật trên HanPlay</span>
      </div>
      <?= engplay_cefr_pill('TOPIK 1–4') ?>
    </div>
    <div class="grid sm:grid-cols-2 gap-3">
      <div class="p-4 rounded-2xl ocean-subtle space-y-1.5">
        <span class="w-9 h-9 rounded-xl bg-[#0284C7] text-white flex items-center justify-center"><?= engplay_icon('learn', 'w-5 h-5') ?></span>
        <div class="font-black text-sm text-[#0F2942] dark:text-[#F0F9FF]">Lộ trình mở khóa tự do</div>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Kiểm tra đầu vào xếp lớp nhanh, Sổ tay chặng học &amp; Thử thách Huyền thoại.</p>
      </div>
      <div class="p-4 rounded-2xl ocean-subtle space-y-1.5">
        <span class="w-9 h-9 rounded-xl bg-[#0284C7] text-white flex items-center justify-center"><?= engplay_icon('vocab', 'w-5 h-5') ?></span>
        <div class="font-black text-sm text-[#0F2942] dark:text-[#F0F9FF]">Bộ từ cá nhân mọi ngôn ngữ</div>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Thẻ ghi nhớ 3D, lặp lại ngắt quãng SRS, Trắc nghiệm, Gõ kiểm tra và Nhập/Xuất CSV.</p>
      </div>
      <div class="p-4 rounded-2xl ocean-subtle space-y-1.5">
        <span class="w-9 h-9 rounded-xl bg-[#0284C7] text-white flex items-center justify-center"><?= engplay_icon('practice', 'w-5 h-5') ?></span>
        <div class="font-black text-sm text-[#0F2942] dark:text-[#F0F9FF]">Luyện tập đa kỹ năng</div>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Ôn lỗi sai, nghe chép chính tả, đọc tra từ 1 chạm, phát âm Hangul &amp; luyện nói nhại.</p>
      </div>
      <div class="p-4 rounded-2xl ocean-subtle space-y-1.5">
        <span class="w-9 h-9 rounded-xl bg-[#0284C7] text-white flex items-center justify-center"><?= engplay_icon('context', 'w-5 h-5') ?></span>
        <div class="font-black text-sm text-[#0F2942] dark:text-[#F0F9FF]">Ngữ cảnh &amp; Cộng đồng</div>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Truyện hội thoại, Đài phát thanh, Nhập vai tình huống, Chuỗi học cùng bạn &amp; 10 hạng Giải đấu tuần.</p>
      </div>
    </div>
  </div>
</div>
