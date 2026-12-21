<?php
require_once app_base_dir() . '/views/partials/icons.php';
$advJson = json_encode([
    'adventure' => $adventure,
    'completeUrl' => url('/api/context/complete'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="space-y-6 max-w-2xl mx-auto">
  <div class="rounded-3xl ocean-surface p-5 flex items-center justify-between gap-3">
    <div>
      <a href="<?= e(url('/context')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
        <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
        <span>Quay lại Ngữ cảnh</span>
      </a>
      <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1"><?= e($adventure['title']) ?></h1>
      <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]"><?= e($adventure['description'] ?? '') ?></p>
    </div>
    <span id="adv-xp-badge" class="px-3.5 py-1.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] text-[#0369A1] dark:text-[#7DD3FC] text-xs font-black num-tabular whitespace-nowrap shrink-0">0 XP</span>
  </div>

  <div id="adv-stage"></div>
</div>

<script>
  window.__ADVENTURE_DATA__ = <?= $advJson ?>;
</script>
