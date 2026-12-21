<?php
require_once app_base_dir() . '/views/partials/icons.php';
$studyJson = json_encode([
    'deck' => $deck,
    'cards' => $cards,
    'mode' => $mode,
    'speechLocale' => $speechLocale,
    'deckUrl' => url('/decks/' . $deck['id']),
    'completeUrl' => url('/api/decks/' . $deck['id'] . '/study-complete'),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="space-y-6">
  <div class="rounded-3xl ocean-surface p-5 space-y-3.5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <a href="<?= e(url('/decks/' . $deck['id'])) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
          <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
          <span><?= e($deck['title']) ?></span>
        </a>
        <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-0.5"><?= $deck['emoji'] ?> <?= e($modeTitle) ?></h1>
      </div>

      <div class="flex items-center gap-2">
        <select id="ds-direction" class="h-9 px-3 rounded-2xl ocean-input text-xs font-black">
          <option value="term_to_meaning">Chiều: <?= e($deck['target_language_label']) ?> → Nghĩa</option>
          <option value="meaning_to_term">Chiều: Nghĩa → <?= e($deck['target_language_label']) ?></option>
        </select>
        <span id="ds-counter" class="px-3 py-1.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[#0369A1] dark:text-[#7DD3FC] text-xs font-black num-tabular whitespace-nowrap">1 / <?= count($cards) ?></span>
      </div>
    </div>

    <div class="w-full h-3 rounded-full progress-track overflow-hidden">
      <div id="ds-progress" class="h-full bg-[#0EA5E9] rounded-full progress-fill" style="width: 0%"></div>
    </div>
  </div>

  <div id="ds-stage"></div>
</div>

<script>
  window.__DECK_STUDY__ = <?= $studyJson ?>;
</script>
