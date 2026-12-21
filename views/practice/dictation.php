<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <div class="rounded-3xl ocean-surface p-5">
    <a href="<?= e(url('/practice')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
      <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
      <span>Quay lại Luyện tập</span>
    </a>
    <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1">Nghe chép chính tả</h1>
    <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Chọn tốc độ nghe 0.75x–1.25x, gõ lại câu nghe được để so khớp từng từ.</p>
  </div>

  <div class="space-y-4">
    <?php foreach ($tracks as $idx => $t): ?>
      <div data-dictation-card
           data-track-id="<?= e($t['id']) ?>"
           data-text="<?= e($t['text']) ?>"
           data-locale="<?= e($t['speech_locale'] ?? 'en-US') ?>"
           data-audio-url="<?= e($t['audio_url'] ?? '') ?>"
           data-endpoint="<?= e(url('/api/practice/dictation/check')) ?>"
           class="rounded-3xl ocean-surface p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="space-y-1">
            <?= engplay_cefr_pill((string) ($t['cefr_level'] ?? 'A1')) ?>
            <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Bài <?= $idx + 1 ?>: <?= e($t['title']) ?></h2>
          </div>
          <div class="flex items-center gap-2">
            <select data-dict-speed class="px-3 h-9 rounded-2xl ocean-input text-xs font-black">
              <option value="0.75">0.75x (Chậm)</option>
              <option value="1" selected>1.0x (Chuẩn)</option>
              <option value="1.25">1.25x (Nhanh)</option>
            </select>
            <button type="button" data-dict-play class="btn-cartoon btn-primary h-9 px-4 rounded-2xl text-xs font-black whitespace-nowrap">
              <?= engplay_icon('volume', 'w-4 h-4') ?>
              <span>Phát câu</span>
            </button>
          </div>
        </div>

        <textarea data-dict-input rows="2" placeholder="Gõ lại câu tiếng Anh bạn vừa nghe..."
                  class="w-full p-3.5 rounded-2xl ocean-input text-sm font-bold"></textarea>

        <div>
          <button type="button" data-dict-check class="btn-cartoon btn-primary h-10 px-5 rounded-2xl text-xs font-black whitespace-nowrap">
            <?= engplay_icon('check', 'w-4 h-4') ?>
            <span>Chấm từng từ</span>
          </button>
        </div>

        <div data-dict-result></div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
