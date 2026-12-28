<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-7">
  <!-- Header gọn -->
  <div class="space-y-1">
    <h1 class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF]">Luyện tập chuyên sâu</h1>
    <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Ôn tập thông minh, sửa nhanh lỗi cũ và rèn phản xạ mỗi ngày.</p>
  </div>

  <!-- Nhóm 1: Ưu tiên hôm nay -->
  <section class="space-y-3">
    <div class="flex items-center gap-2">
      <span class="w-2.5 h-2.5 rounded-full bg-[#0284C7] dark:bg-[#38BDF8]"></span>
      <h2 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Ưu tiên hôm nay</h2>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <a href="<?= e(url('/practice/srs')) ?>" class="btn-cartoon flex-col items-stretch text-left rounded-3xl bg-[#E0F2FE] dark:bg-[#12263F] border-2 border-[#0284C7] dark:border-[#38BDF8] shadow-[0_4px_0_#0369A1] dark:shadow-[0_4px_0_#071120] p-5 gap-3 hover:brightness-[0.99]">
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="w-11 h-11 rounded-2xl bg-[#0284C7] text-white flex items-center justify-center shrink-0">
            <?= engplay_icon('brain', 'w-6 h-6') ?>
          </span>
          <span class="px-3 py-1 rounded-full bg-[#0284C7] text-white text-xs font-black num-tabular whitespace-nowrap">
            <?= (int) $counts['srs_due'] ?> thẻ đến hạn
          </span>
        </div>
        <div class="space-y-1">
          <h3 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Ôn SRS đến hạn</h3>
          <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Lật thẻ ghi nhớ theo lịch ôn tối ưu, chọn mức độ nhớ rõ ràng.</p>
        </div>
      </a>

      <a href="<?= e(url('/practice/mistakes')) ?>" class="btn-cartoon flex-col items-stretch text-left rounded-3xl bg-[#E0F2FE] dark:bg-[#12263F] border-2 border-[#0284C7] dark:border-[#38BDF8] shadow-[0_4px_0_#0369A1] dark:shadow-[0_4px_0_#071120] p-5 gap-3 hover:brightness-[0.99]">
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="w-11 h-11 rounded-2xl bg-white dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] text-[#EF4444] flex items-center justify-center shrink-0">
            <?= engplay_icon('bandage', 'w-6 h-6') ?>
          </span>
          <span class="px-3 py-1 rounded-full bg-red-50 dark:bg-red-950/60 border border-[#EF4444] text-[#EF4444] text-xs font-black num-tabular whitespace-nowrap">
            <?= (int) $counts['mistakes'] ?> lỗi cần sửa
          </span>
        </div>
        <div class="space-y-1">
          <h3 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Sửa lỗi sai</h3>
          <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Làm lại các câu từng nhầm trong bài học để khắc phục triệt để.</p>
        </div>
      </a>
    </div>
  </section>

  <!-- Nhóm 2: Luyện theo kỹ năng (4 cột đồng bộ Trắng - Viền Xanh nhạt) -->
  <section class="space-y-3">
    <div class="flex items-center gap-2">
      <span class="w-2.5 h-2.5 rounded-full bg-[#0EA5E9]"></span>
      <h2 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Luyện theo kỹ năng</h2>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <a href="<?= e(url('/practice/weak-words')) ?>" class="btn-cartoon flex-col items-stretch justify-between text-left rounded-3xl ocean-surface p-5 gap-3 hover:border-[#0284C7] dark:hover:border-[#38BDF8]">
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="w-10 h-10 rounded-2xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
            <?= engplay_icon('cards', 'w-5 h-5') ?>
          </span>
          <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-[11px] font-black num-tabular whitespace-nowrap"><?= (int) $counts['weak_words'] ?> từ</span>
        </div>
        <div class="space-y-1">
          <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Từ vựng hay quên</h3>
          <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Lọc từ cần củng cố kèm ghép cặp nhanh.</p>
        </div>
      </a>

      <a href="<?= e(url('/practice/dictation')) ?>" class="btn-cartoon flex-col items-stretch justify-between text-left rounded-3xl ocean-surface p-5 gap-3 hover:border-[#0284C7] dark:hover:border-[#38BDF8]">
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="w-10 h-10 rounded-2xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
            <?= engplay_icon('keyboard', 'w-5 h-5') ?>
          </span>
          <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-[11px] font-black num-tabular whitespace-nowrap"><?= (int) $counts['dictation'] ?> bài</span>
        </div>
        <div class="space-y-1">
          <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Nghe chép chính tả</h3>
          <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Chỉnh tốc độ nghe và chấm chính xác từng từ.</p>
        </div>
      </a>

      <a href="<?= e(url('/practice/reading')) ?>" class="btn-cartoon flex-col items-stretch justify-between text-left rounded-3xl ocean-surface p-5 gap-3 hover:border-[#0284C7] dark:hover:border-[#38BDF8]">
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="w-10 h-10 rounded-2xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
            <?= engplay_icon('book', 'w-5 h-5') ?>
          </span>
          <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-[11px] font-black num-tabular whitespace-nowrap"><?= (int) $counts['reading'] ?> bài</span>
        </div>
        <div class="space-y-1">
          <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Đọc truyện tra từ</h3>
          <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Chạm bất kỳ từ nào để xem nghĩa và lưu ngay.</p>
        </div>
      </a>

      <a href="<?= e(url('/practice/pronunciation')) ?>" class="btn-cartoon flex-col items-stretch justify-between text-left rounded-3xl ocean-surface p-5 gap-3 hover:border-[#0284C7] dark:hover:border-[#38BDF8]">
        <div class="flex items-center justify-between gap-2 w-full">
          <span class="w-10 h-10 rounded-2xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
            <?= engplay_icon('mic', 'w-5 h-5') ?>
          </span>
          <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-[11px] font-black num-tabular whitespace-nowrap"><?= (int) $counts['ipa'] ?> âm</span>
        </div>
        <div class="space-y-1">
          <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Phát âm Hangul &amp; Nói nhại</h3>
          <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Bảng âm Hangul, quy tắc biến âm và thu âm so sánh giọng.</p>
        </div>
      </a>
    </div>
  </section>

  <!-- Nhóm 3: Phản xạ tốc độ -->
  <section class="space-y-3">
    <div class="flex items-center gap-2">
      <span class="w-2.5 h-2.5 rounded-full bg-[#38BDF8]"></span>
      <h2 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Phản xạ tốc độ</h2>
    </div>

    <div class="grid sm:grid-cols-2 gap-4">
      <a href="<?= e(url('/practice/rapid')) ?>" class="btn-cartoon btn-primary justify-between p-4 sm:p-5 rounded-3xl text-left">
        <div class="flex items-center gap-3.5 min-w-0">
          <span class="w-11 h-11 rounded-2xl bg-white/15 flex items-center justify-center shrink-0">
            <?= engplay_icon('timer', 'w-6 h-6') ?>
          </span>
          <div class="min-w-0">
            <div class="font-black text-base leading-tight">Phản xạ nhanh (60 giây)</div>
            <div class="text-xs font-semibold text-sky-100 mt-0.5">Trả lời nhanh câu hỏi tổng hợp không giới hạn lượt.</div>
          </div>
        </div>
        <span class="shrink-0"><?= engplay_icon('arrow-right', 'w-5 h-5') ?></span>
      </a>

      <a href="<?= e(url('/practice/match')) ?>" class="btn-cartoon btn-secondary justify-between p-4 sm:p-5 rounded-3xl text-left">
        <div class="flex items-center gap-3.5 min-w-0">
          <span class="w-11 h-11 rounded-2xl ocean-subtle text-[#0284C7] dark:text-[#38BDF8] flex items-center justify-center shrink-0">
            <?= engplay_icon('grid', 'w-6 h-6') ?>
          </span>
          <div class="min-w-0">
            <div class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] leading-tight">Ghép cặp tốc độ</div>
            <div class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] mt-0.5">Ghép cặp từ và nghĩa tốc độ cao miễn phí.</div>
          </div>
        </div>
        <span class="text-[#0284C7] dark:text-[#38BDF8] shrink-0"><?= engplay_icon('arrow-right', 'w-5 h-5') ?></span>
      </a>
    </div>
  </section>
</div>
