<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <div class="rounded-3xl ocean-surface p-5">
    <a href="<?= e(url('/practice')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
      <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
      <span>Quay lại Luyện tập</span>
    </a>
    <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1">Phát âm Hangul &amp; Luyện nói nhại</h1>
    <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Nghe chuẩn/chậm từng nguyên âm, phụ âm, quy tắc biến âm tiếng Hàn và tự thu âm giọng để so sánh trực tiếp.</p>
  </div>

  <!-- Bảng Hangul & Biến âm -->
  <div class="rounded-3xl ocean-surface p-5 space-y-4">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Bảng phát âm Hangul &amp; Biến âm trọng tâm</h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
      <?php foreach ($ipaChart as $item): ?>
        <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2 flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between gap-2">
              <span class="font-black text-2xl text-[#0284C7] dark:text-[#38BDF8]"><?= e($item['symbol']) ?></span>
              <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] whitespace-nowrap"><?= e($item['group']) ?></span>
            </div>
            <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF] mt-1"><?= e($item['example']) ?> <span class="font-bold text-[#0284C7] dark:text-[#38BDF8]"><?= e($item['ipa_word']) ?></span></div>
            <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] mt-1 leading-snug"><?= e($item['tip']) ?></p>
            <div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] mt-1">So sánh: <?= e($item['contrast']) ?></div>
          </div>
          <div class="flex gap-1.5 pt-2">
            <button type="button" data-speak="<?= e($item['example']) ?>" data-locale="ko-KR" data-rate="1" class="btn-cartoon btn-primary flex-1 h-8 rounded-xl text-xs font-black num-tabular">1x</button>
            <button type="button" data-speak="<?= e($item['example']) ?>" data-locale="ko-KR" data-rate="0.7" class="btn-cartoon btn-secondary flex-1 h-8 rounded-xl text-xs font-black num-tabular">0.7x</button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Phòng luyện Shadowing -->
  <div class="rounded-3xl ocean-surface p-5 space-y-4">
    <div>
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Phòng luyện nói nhại câu mẫu</h2>
      <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Nghe câu mẫu, bấm thu âm giọng của bạn rồi phát lại để tự đối chiếu ngữ điệu.</p>
    </div>

    <div class="space-y-4">
      <?php foreach ($shadowingLines as $line): ?>
        <div data-shadowing-card class="p-4 sm:p-5 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-3">
          <div class="flex items-center gap-2">
            <?= engplay_cefr_pill((string) $line['level']) ?>
            <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]"><?= e($line['vi']) ?></span>
          </div>
          <div class="font-black text-base sm:text-lg text-[#0F2942] dark:text-[#F0F9FF]"><?= e($line['text']) ?></div>
          <div class="text-xs font-bold text-[#0284C7] dark:text-[#38BDF8]"><?= e($line['ipa']) ?></div>

          <div class="flex flex-wrap items-center gap-2 pt-1">
            <button type="button" data-speak="<?= e($line['text']) ?>" data-locale="ko-KR" data-rate="1" class="btn-cartoon btn-primary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
              <?= engplay_icon('volume', 'w-4 h-4') ?>
              <span>Giọng mẫu 1x</span>
            </button>
            <button type="button" data-speak="<?= e($line['text']) ?>" data-locale="ko-KR" data-rate="0.75" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap num-tabular">
              Chậm 0.75x
            </button>
            <button type="button" data-rec-start class="btn-cartoon btn-danger h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
              <?= engplay_icon('mic', 'w-4 h-4') ?>
              <span>Thu âm giọng bạn</span>
            </button>
            <button type="button" data-rec-stop class="hidden btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
              Dừng ghi
            </button>
          </div>

          <div data-rec-status class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Chưa có bản thu âm. Nhấn "Thu âm giọng bạn" để bắt đầu.</div>
          <audio data-rec-audio controls class="hidden w-full h-10"></audio>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
