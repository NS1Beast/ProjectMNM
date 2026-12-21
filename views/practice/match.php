<?php
require_once app_base_dir() . '/views/partials/icons.php';
$matchJson = json_encode([
    'words' => $words,
    'rewardUrl' => url('/api/practice/speed-reward'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div id="match-root" class="space-y-6">
  <div class="rounded-3xl bg-[#0369A1] border-2 border-[#0C4A6E] shadow-[0_5px_0_#0C4A6E] text-white p-5 flex items-center justify-between flex-wrap gap-3">
    <div>
      <a href="<?= e(url('/practice')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-sky-100 hover:underline">
        <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
        <span>Quay lại Luyện tập</span>
      </a>
      <h1 class="font-black text-2xl mt-1">Match Madness — Ghép cặp tốc độ</h1>
      <p class="text-xs text-sky-100 font-semibold">Chọn 1 từ bên trái và nghĩa tương ứng bên phải. Miễn phí không giới hạn!</p>
    </div>
    <button type="button" id="match-reset-btn" class="btn-cartoon btn-secondary h-9 px-4 rounded-2xl text-xs font-black whitespace-nowrap">
      <?= engplay_icon('refresh', 'w-4 h-4') ?>
      <span>Chơi ván mới</span>
    </button>
  </div>

  <div class="rounded-3xl ocean-surface p-5 space-y-4">
    <div id="match-status" class="text-sm font-black text-[#0284C7] dark:text-[#38BDF8] num-tabular"></div>
    <div class="grid grid-cols-2 gap-3 sm:gap-4">
      <div id="match-left" class="space-y-2.5"></div>
      <div id="match-right" class="space-y-2.5"></div>
    </div>
  </div>
</div>

<script>
  window.__MATCH_DATA__ = <?= $matchJson ?>;
</script>
