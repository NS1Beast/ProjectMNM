<?php
require_once app_base_dir() . '/views/partials/icons.php';
$rapidJson = json_encode([
    'exercises' => $exercises,
    'rewardUrl' => url('/api/practice/speed-reward'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div id="rapid-root" class="space-y-6">
  <div class="rounded-3xl bg-[#0284C7] border-2 border-[#0369A1] shadow-[0_5px_0_#0369A1] text-white p-5 flex items-center justify-between flex-wrap gap-3">
    <div>
      <a href="<?= e(url('/practice')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-sky-100 hover:underline">
        <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
        <span>Quay lại Luyện tập</span>
      </a>
      <h1 class="font-black text-2xl mt-1">Rapid Review — Phản xạ 60 giây</h1>
      <p class="text-xs text-sky-100 font-semibold">Hoàn toàn miễn phí, luyện không giới hạn lượt!</p>
    </div>
    <div class="flex items-center gap-2.5">
      <div class="px-4 py-2 rounded-2xl bg-white/15 border border-white/25 text-center">
        <div class="text-[10px] font-black text-sky-100">Thời gian</div>
        <div id="rapid-timer" class="font-black text-xl num-tabular">60s</div>
      </div>
      <div class="px-4 py-2 rounded-2xl bg-white/15 border border-white/25 text-center">
        <div class="text-[10px] font-black text-sky-100">Câu đúng</div>
        <div id="rapid-score" class="font-black text-xl num-tabular">0</div>
      </div>
    </div>
  </div>

  <div id="rapid-stage" class="rounded-3xl ocean-surface p-8 text-center space-y-4">
    <div class="w-16 h-16 mx-auto rounded-3xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
      <?= engplay_icon('timer', 'w-9 h-9') ?>
    </div>
    <h2 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Sẵn sàng bứt tốc chưa?</h2>
    <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8] max-w-md mx-auto">Trả lời thật nhanh các câu hỏi tổng hợp A1–B2 trong 60 giây để rèn phản xạ và nhận thưởng XP.</p>
    <button type="button" id="rapid-start-btn" class="btn-cartoon btn-primary h-11 px-8 rounded-2xl text-sm font-black whitespace-nowrap">
      <?= engplay_icon('play', 'w-4 h-4') ?>
      <span>Bắt đầu 60 giây</span>
    </button>
  </div>
</div>

<script>
  window.__RAPID_DATA__ = <?= $rapidJson ?>;
</script>
