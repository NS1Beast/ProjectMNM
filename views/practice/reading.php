<?php
require_once app_base_dir() . '/views/partials/icons.php';
$dictJson = json_encode($activePassage['dictionary'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="space-y-6">
  <div class="rounded-3xl ocean-surface p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
      <a href="<?= e(url('/practice')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
        <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
        <span>Quay lại Luyện tập</span>
      </a>
      <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1">Đọc truyện tra từ 1 chạm</h1>
      <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Chạm vào bất kỳ từ nào trong đoạn văn để xem nghĩa, phiên âm và lưu nhanh.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <?php foreach ($passages as $p): ?>
        <a href="<?= e(url('/practice/reading?id=' . $p['id'])) ?>"
           class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap <?= ($activePassage['id'] ?? '') === $p['id'] ? 'btn-primary' : 'btn-secondary' ?>">
          <?= e($p['cefr_level']) ?> · <?= e($p['title']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($activePassage): ?>
    <div class="grid lg:grid-cols-3 gap-5 items-start">
      <article id="reading-interactive" data-save-endpoint="<?= e(url('/api/practice/reading/save-word')) ?>"
               class="lg:col-span-2 rounded-3xl ocean-surface p-6 space-y-4">
        <div class="flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <?= engplay_cefr_pill((string) ($activePassage['cefr_level'] ?? 'A2')) ?>
            <span class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]"><?= e($activePassage['topic']) ?></span>
          </div>
          <button type="button" data-speak="<?= e(implode(' ', $activePassage['paragraphs'] ?? [])) ?>" data-locale="ko-KR" class="btn-cartoon btn-soft h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
            <?= engplay_icon('volume', 'w-4 h-4') ?>
            <span>Nghe cả bài</span>
          </button>
        </div>
        <h2 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]"><?= e($activePassage['title']) ?></h2>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] italic"><?= e($activePassage['summary']) ?></p>

        <div class="space-y-4 text-base sm:text-lg leading-loose text-[#0F2942] dark:text-[#F0F9FF] font-semibold term-multilang">
          <?php
            $dictKeys = array_keys($activePassage['dictionary'] ?? []);
            foreach (($activePassage['paragraphs'] ?? []) as $para):
              $tokens = preg_split('/(\s+)/u', $para, -1, PREG_SPLIT_DELIM_CAPTURE);
          ?>
            <p>
              <?php foreach ($tokens as $tok):
                if (trim($tok) === '') {
                    echo $tok;
                    continue;
                }
                $cleanWord = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}\'-]/u', '', $tok) ?? ''), 'UTF-8');
                $matchedKey = '';
                if (in_array($cleanWord, $dictKeys, true)) {
                    $matchedKey = $cleanWord;
                } else {
                    foreach ($dictKeys as $dk) {
                        if ($dk !== '' && mb_strpos($cleanWord, mb_strtolower((string) $dk, 'UTF-8'), 0, 'UTF-8') === 0) {
                            $matchedKey = (string) $dk;
                            break;
                        }
                    }
                }
                $hasEntry = $matchedKey !== '';
              ?>
                <span data-word-token="<?= e($matchedKey !== '' ? $matchedKey : ($cleanWord !== '' ? $cleanWord : trim($tok))) ?>"
                      data-word-key="<?= e($matchedKey !== '' ? $matchedKey : $cleanWord) ?>"
                      class="cursor-pointer rounded-lg px-0.5 transition hover:bg-[#BAE6FD] dark:hover:bg-[#1B3657] <?= $hasEntry ? 'underline decoration-[#0EA5E9] decoration-2 underline-offset-4 font-extrabold' : '' ?>"><?= e($tok) ?></span>
              <?php endforeach; ?>
            </p>
          <?php endforeach; ?>
        </div>
      </article>

      <div id="word-popover" class="rounded-3xl ocean-surface p-5 space-y-3.5 sticky top-20">
        <div class="flex items-start justify-between gap-2">
          <div>
            <div class="text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">Từ điển 1 chạm</div>
            <h3 id="pop-term" class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Chọn một từ</h3>
            <div id="pop-meta" class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Chạm vào từ gạch chân xanh bên trái</div>
          </div>
          <button type="button" id="pop-close" class="hidden btn-cartoon btn-secondary h-7 w-7 rounded-xl"><?= engplay_icon('close', 'w-3.5 h-3.5') ?></button>
        </div>

        <p id="pop-meaning" class="text-sm font-bold text-[#0F2942] dark:text-[#F0F9FF] ocean-subtle p-3.5 rounded-2xl">
          Chạm bất kỳ từ tiếng Hàn nào trong bài đọc để xem nghĩa tiếng Việt, phiên âm Latin và lưu vào SRS hoặc bộ từ cá nhân.
        </p>
        <p id="pop-example" class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] italic"></p>

        <div class="space-y-2.5 pt-1">
          <div class="flex gap-2">
            <button type="button" id="pop-speak" class="btn-cartoon btn-soft flex-1 h-9 px-3 rounded-2xl text-xs font-black whitespace-nowrap">
              <?= engplay_icon('volume', 'w-4 h-4') ?>
              <span>Phát âm</span>
            </button>
            <button type="button" id="pop-save-srs" class="btn-cartoon btn-primary flex-1 h-9 px-3 rounded-2xl text-xs font-black whitespace-nowrap">
              + Lưu SRS
            </button>
          </div>

          <?php if (!empty($decks)): ?>
            <div class="pt-2.5 border-t-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
              <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8]">Hoặc lưu vào bộ từ cá nhân:</label>
              <select id="pop-deck-select" class="w-full px-3 h-9 rounded-2xl ocean-input text-xs font-bold">
                <?php foreach ($decks as $d): ?>
                  <option value="<?= e($d['id']) ?>"><?= $d['emoji'] ?> <?= e($d['title']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="button" id="pop-save-deck" class="btn-cartoon btn-secondary w-full h-9 px-3 rounded-2xl text-xs font-black whitespace-nowrap">
                Lưu vào bộ từ này
              </button>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
  window.__READING_DICT__ = <?= $dictJson ?>;
</script>
