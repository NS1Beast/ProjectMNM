<?php
require_once app_base_dir() . '/views/partials/icons.php';
$storyJson = json_encode([
    'story' => $story,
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
      <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1"><?= e($story['title']) ?></h1>
      <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]"><?= e($story['subtitle'] ?? '') ?></p>
    </div>
    <?= engplay_cefr_pill((string) ($story['cefr_level'] ?? 'A1')) ?>
  </div>

  <div id="story-feed" class="space-y-3"></div>

  <div class="text-center">
    <button type="button" id="story-next-btn" class="btn-cartoon btn-primary h-11 px-8 rounded-2xl text-sm font-black whitespace-nowrap">
      Tiếp tục hội thoại
    </button>
  </div>

  <div id="story-done" class="hidden animate-pop rounded-3xl ocean-surface p-6 text-center space-y-3">
    <h2 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Hoàn thành truyện! <span id="story-xp" class="text-[#0284C7] dark:text-[#38BDF8] num-tabular">+20 XP</span></h2>
    <a href="<?= e(url('/context')) ?>" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">Khám phá nội dung khác</a>
  </div>
</div>

<script>
  window.__STORY_DATA__ = <?= $storyJson ?>;
</script>
