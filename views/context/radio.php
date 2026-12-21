<?php
require_once app_base_dir() . '/views/partials/icons.php';
$radioJson = json_encode([
    'episode' => $episode,
    'completeUrl' => url('/api/context/complete'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="space-y-6">
  <div class="rounded-3xl bg-[#0284C7] border-2 border-[#0369A1] shadow-[0_5px_0_#0369A1] text-white p-6 space-y-4">
    <div class="space-y-1">
      <a href="<?= e(url('/context')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-sky-100 hover:underline">
        <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
        <span>Quay lại Ngữ cảnh</span>
      </a>
      <h1 class="font-black text-2xl mt-1"><?= e($episode['title']) ?></h1>
      <p class="text-xs font-semibold text-sky-100 num-tabular"><?= e($episode['host'] ?? '') ?> · <?= e($episode['cefr_level'] ?? 'A2') ?> · <?= e($episode['duration_label'] ?? '') ?></p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 bg-white/15 border border-white/25 p-3.5 rounded-2xl">
      <button type="button" id="radio-play-all" class="btn-cartoon btn-secondary h-9 px-4 rounded-xl text-xs font-black whitespace-nowrap">
        <?= engplay_icon('play', 'w-3.5 h-3.5 text-[#0284C7]') ?>
        <span>Phát từ đầu</span>
      </button>
      <button type="button" id="radio-stop" class="btn-cartoon h-9 px-3.5 rounded-xl bg-[#0C4A6E] text-white border-2 border-[#082F49] text-xs font-black whitespace-nowrap">
        Dừng
      </button>
      <select id="radio-speed" class="h-9 px-3 rounded-xl bg-white text-[#0F2942] text-xs font-black">
        <option value="0.8">0.8x</option>
        <option value="1" selected>1.0x</option>
        <option value="1.2">1.2x</option>
      </select>
      <span id="radio-now-playing" class="text-xs font-bold text-sky-50 ml-auto">Nhấn "Phát từ đầu" hoặc chạm vào từng câu thoại để nghe.</span>
    </div>
  </div>

  <div class="rounded-3xl ocean-surface p-5 space-y-3">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Lời thoại đồng bộ</h2>
    <div class="space-y-2.5">
      <?php foreach (($episode['transcript'] ?? []) as $line): ?>
        <div data-radio-line class="cursor-pointer p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] hover:border-[#0284C7] transition space-y-1">
          <div class="flex items-center gap-2 text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">
            <span class="px-2 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] num-tabular"><?= e($line['time']) ?></span>
            <span><?= e($line['speaker']) ?></span>
          </div>
          <div class="text-sm sm:text-base font-extrabold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($line['text']) ?></div>
          <div class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]"><?= e($line['vi'] ?? '') ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <form id="radio-quiz-form" class="rounded-3xl ocean-surface p-5 space-y-4">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Kiểm tra nghe hiểu</h2>
    <?php foreach (($episode['questions'] ?? []) as $qi => $q): ?>
      <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
        <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF]"><?= $qi + 1 ?>. <?= e($q['prompt']) ?></div>
        <div class="space-y-1.5">
          <?php foreach (($q['options'] ?? []) as $oi => $opt): ?>
            <label class="flex items-center gap-2 text-xs sm:text-sm font-bold text-[#0F2942] dark:text-[#F0F9FF] cursor-pointer">
              <input type="radio" name="rq_<?= $qi ?>" value="<?= $oi ?>" required class="accent-[#0284C7]">
              <span><?= e($opt) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <button type="submit" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">
      Kiểm tra đáp án &amp; Nhận XP
    </button>
    <div id="radio-quiz-result"></div>
  </form>
</div>

<script>
  window.__RADIO_DATA__ = <?= $radioJson ?>;
</script>
