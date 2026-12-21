<?php
require_once app_base_dir() . '/views/partials/icons.php';
$matchJson = json_encode([
    'words' => array_slice($words, 0, 6),
    'rewardUrl' => url('/api/practice/speed-reward'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="space-y-6">
  <div class="rounded-3xl ocean-surface p-5">
    <a href="<?= e(url('/practice')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
      <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
      <span>Quay lại Luyện tập</span>
    </a>
    <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1">Từ vựng hay quên</h1>
    <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Các từ cần củng cố nhiều nhất kèm trò chơi ghép cặp nhanh.</p>
  </div>

  <div id="match-root" class="rounded-3xl ocean-surface p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Ghép cặp nhanh</h2>
        <div id="match-status" class="text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] num-tabular"></div>
      </div>
      <button type="button" id="match-reset-btn" class="btn-cartoon btn-soft h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
        <?= engplay_icon('refresh', 'w-4 h-4') ?>
        <span>Đổi bộ mới</span>
      </button>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <div id="match-left" class="space-y-2.5"></div>
      <div id="match-right" class="space-y-2.5"></div>
    </div>
  </div>

  <div class="rounded-3xl ocean-surface p-5 space-y-3">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Danh sách từ cần củng cố</h2>
    <div class="grid sm:grid-cols-2 gap-3">
      <?php foreach ($words as $w): ?>
        <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
          <div class="flex items-start justify-between gap-2">
            <div>
              <span class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]"><?= e($w['term']) ?></span>
              <span class="text-xs font-bold text-[#0284C7] dark:text-[#38BDF8] ml-1"><?= e($w['reading'] ?? '') ?></span>
              <div class="text-xs font-bold text-[#476582] dark:text-[#94A3B8] mt-0.5"><?= e($w['meaning']) ?></div>
            </div>
            <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-[11px] font-black num-tabular whitespace-nowrap shrink-0">Ưu tiên <?= (int) ($w['weak_score'] ?? 50) ?>%</span>
          </div>
          <div class="flex items-center justify-between gap-2 pt-1">
            <button type="button" data-speak="<?= e($w['term']) ?>" data-locale="en-US" class="btn-cartoon btn-soft h-8 px-3 rounded-xl text-xs font-black whitespace-nowrap">
              <?= engplay_icon('volume', 'w-3.5 h-3.5') ?>
              <span>Nghe</span>
            </button>
            <form method="POST" action="<?= e(url('/practice/srs/enqueue-system')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="vocab_id" value="<?= e($w['id']) ?>">
              <input type="hidden" name="redirect" value="/practice/weak-words">
              <button type="submit" class="btn-cartoon btn-primary h-8 px-3 rounded-xl text-xs font-black whitespace-nowrap">+ Lưu vào SRS</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script>
  window.__MATCH_DATA__ = <?= $matchJson ?>;
</script>
