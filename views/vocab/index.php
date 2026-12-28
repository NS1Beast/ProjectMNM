<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <!-- Header Kho từ vựng -->
  <div class="rounded-3xl ocean-surface p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="space-y-1">
      <h1 class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF]">Kho từ vựng &amp; Bộ từ cá nhân</h1>
      <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Tự tạo bộ từ cho bất kỳ ngôn ngữ nào — Flashcard, SRS, Trắc nghiệm &amp; Gõ.</p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
      <a href="<?= e(url('/practice/srs')) ?>" class="btn-cartoon btn-secondary h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap">
        <?= engplay_icon('brain', 'w-4 h-4 text-[#0284C7] dark:text-[#38BDF8]') ?>
        <span class="num-tabular">Ôn SRS (<?= (int) $dueSrsCount ?>)</span>
      </a>
      <a href="<?= e(url('/decks/create')) ?>" class="btn-cartoon btn-primary h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap">
        <?= engplay_icon('plus', 'w-4 h-4') ?>
        <span>Tạo bộ từ mới</span>
      </a>
    </div>
  </div>

  <!-- Tabs: Bộ từ cá nhân | Từ vựng hệ thống -->
  <div class="flex flex-wrap gap-2">
    <a href="<?= e(url('/vocab?tab=decks')) ?>" class="btn-cartoon h-10 px-4 rounded-2xl text-xs sm:text-sm font-black whitespace-nowrap <?= $tab !== 'system' ? 'btn-primary' : 'btn-secondary' ?>">
      <?= engplay_icon('vocab', 'w-4 h-4') ?>
      <span class="num-tabular">Bộ từ cá nhân (<?= (int) $totalDecksCount ?>)</span>
    </a>
    <a href="<?= e(url('/vocab?tab=system')) ?>" class="btn-cartoon h-10 px-4 rounded-2xl text-xs sm:text-sm font-black whitespace-nowrap <?= $tab === 'system' ? 'btn-primary' : 'btn-secondary' ?>">
      <?= engplay_icon('book', 'w-4 h-4') ?>
      <span class="num-tabular">Từ vựng hệ thống (<?= count($systemVocab) ?>)</span>
    </a>
  </div>

  <?php if ($tab !== 'system'): ?>
    <!-- Thanh tìm kiếm + 2 dropdown + nút Lọc trên 1 hàng flex chuẩn -->
    <form method="GET" action="<?= e(url('/vocab')) ?>" class="rounded-3xl ocean-surface p-3.5 flex flex-col md:flex-row items-stretch md:items-center gap-2.5">
      <input type="hidden" name="tab" value="decks">
      <div class="relative flex-1 min-w-0">
        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#476582] dark:text-[#94A3B8] pointer-events-none">
          <?= engplay_icon('search', 'w-4 h-4') ?>
        </span>
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Tìm tên bộ từ hoặc ngôn ngữ..."
               class="w-full h-10 pl-10 pr-3.5 rounded-2xl ocean-input text-sm font-bold">
      </div>

      <select name="lang" class="h-10 px-3.5 rounded-2xl ocean-input text-xs font-extrabold md:w-44 shrink-0">
        <option value="">Tất cả ngôn ngữ</option>
        <?php foreach ($availableLanguages as $code => $lbl): ?>
          <option value="<?= e($code) ?>" <?= $langFilter === $code ? 'selected' : '' ?>><?= e($lbl) ?> (<?= e($code) ?>)</option>
        <?php endforeach; ?>
      </select>

      <select name="tag" class="h-10 px-3.5 rounded-2xl ocean-input text-xs font-extrabold md:w-40 shrink-0">
        <option value="">Tất cả chủ đề</option>
        <?php foreach ($availableTags as $tgKey => $tgVal): ?>
          <option value="<?= e($tgKey) ?>" <?= $tagFilter === $tgKey ? 'selected' : '' ?>>#<?= e($tgVal) ?></option>
        <?php endforeach; ?>
      </select>

      <button type="submit" class="btn-cartoon btn-primary h-10 px-5 rounded-2xl text-xs font-black whitespace-nowrap shrink-0">
        Lọc
      </button>
    </form>

    <!-- Lưới tối đa 3 cột card bộ từ cá nhân đồng nhất Xanh Biển - Trắng -->
    <?php if (empty($decks)): ?>
      <div class="rounded-3xl ocean-surface p-10 text-center space-y-3">
        <div class="w-14 h-14 mx-auto rounded-3xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
          <?= engplay_icon('vocab', 'w-7 h-7') ?>
        </div>
        <div class="font-black text-xl text-[#0F2942] dark:text-[#F0F9FF]">Chưa có bộ từ phù hợp</div>
        <a href="<?= e(url('/decks/create')) ?>" class="btn-cartoon btn-primary h-10 px-5 rounded-2xl text-xs font-black whitespace-nowrap">Tạo bộ từ mới</a>
      </div>
    <?php else: ?>
      <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($decks as $deck): ?>
          <article class="rounded-3xl ocean-surface p-5 flex flex-col justify-between gap-4">
            <div class="space-y-3">
              <div class="flex items-start gap-3">
                <span class="w-12 h-12 rounded-2xl ocean-subtle flex items-center justify-center text-2xl shrink-0"><?= $deck['emoji'] ?></span>
                <div class="min-w-0 flex-1">
                  <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[11px] font-black text-[#0369A1] dark:text-[#7DD3FC] whitespace-nowrap">
                    <?= e($deck['target_language_label']) ?>
                  </span>
                  <h2 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] leading-snug mt-1">
                    <a href="<?= e(url('/decks/' . $deck['id'])) ?>" class="hover:text-[#0284C7] dark:hover:text-[#38BDF8] transition"><?= e($deck['title']) ?></a>
                  </h2>
                </div>
              </div>

              <?php if (!empty($deck['description'])): ?>
                <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] line-clamp-2 leading-relaxed"><?= e($deck['description']) ?></p>
              <?php endif; ?>

              <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-extrabold">
                <span class="px-2.5 py-0.5 rounded-full bg-[#F0F7FF] dark:bg-[#0B192C] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[#0F2942] dark:text-[#F0F9FF] num-tabular whitespace-nowrap">
                  <?= (int) $deck['card_count'] ?> thẻ
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] num-tabular whitespace-nowrap">
                  <?= (int) $deck['srs_due_count'] ?> đến hạn
                </span>
                <?php foreach (array_slice($deck['tags'] ?? [], 0, 2) as $tg): ?>
                  <span class="px-2 py-0.5 rounded-full bg-[#E0F2FE]/70 dark:bg-[#1B3657]/70 text-[#476582] dark:text-[#94A3B8] whitespace-nowrap">#<?= e($tg) ?></span>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-3 border-t-2 border-[#BAE6FD]/60 dark:border-[#1E3A5F]">
              <a href="<?= e(url('/decks/' . $deck['id'])) ?>" class="btn-cartoon btn-secondary h-9 px-3 rounded-2xl text-xs font-black whitespace-nowrap">
                Quản lý thẻ
              </a>
              <a href="<?= e(url('/decks/' . $deck['id'] . '/study/flashcard')) ?>" class="btn-cartoon btn-primary h-9 px-3 rounded-2xl text-xs font-black whitespace-nowrap">
                <?= engplay_icon('play', 'w-3.5 h-3.5') ?>
                <span>Học ngay</span>
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  <?php else: ?>
    <!-- Sổ tay từ vựng hệ thống -->
    <div class="rounded-3xl ocean-surface p-5 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Sổ tay từ vựng Tiếng Hàn</h2>
        <div class="flex flex-nowrap gap-1.5 overflow-x-auto no-scrollbar">
          <?php foreach (['' => 'Tất cả', 'TOPIK 1' => 'TOPIK 1', 'TOPIK 2' => 'TOPIK 2', 'TOPIK 3' => 'TOPIK 3', 'TOPIK 4' => 'TOPIK 4'] as $lv => $lbl): ?>
            <a href="<?= e(url('/vocab?tab=system' . ($lv ? '&cefr=' . urlencode($lv) : ''))) ?>" class="btn-cartoon h-8 px-3 rounded-xl text-xs font-black whitespace-nowrap <?= $cefrFilter === $lv ? 'btn-primary' : 'btn-secondary' ?>"><?= e($lbl) ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="grid sm:grid-cols-2 gap-3.5">
        <?php foreach ($systemVocab as $w): ?>
          <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
            <div class="flex items-start justify-between gap-2">
              <div>
                <span class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]"><?= e($w['term']) ?></span>
                <span class="text-xs font-bold text-[#0284C7] dark:text-[#38BDF8] ml-1"><?= e($w['reading'] ?? '') ?></span>
                <span class="text-[11px] font-semibold text-[#476582] dark:text-[#94A3B8] italic ml-1">(<?= e($w['part_of_speech'] ?? '') ?>)</span>
              </div>
              <?= engplay_cefr_pill((string) ($w['cefr_level'] ?? 'A2')) ?>
            </div>
            <div class="text-sm font-extrabold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($w['meaning']) ?></div>
            <div class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] italic">“<?= e($w['example_sentence'] ?? '') ?>”</div>
            <div class="flex items-center justify-between pt-1">
              <button type="button" data-speak="<?= e($w['term']) ?>" data-locale="ko-KR" class="btn-cartoon btn-soft h-8 px-3 rounded-xl text-xs font-black whitespace-nowrap">
                <?= engplay_icon('volume', 'w-3.5 h-3.5') ?>
                <span>Nghe</span>
              </button>
              <form method="POST" action="<?= e(url('/practice/srs/enqueue-system')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="vocab_id" value="<?= e($w['id']) ?>">
                <input type="hidden" name="redirect" value="/vocab?tab=system">
                <button type="submit" class="btn-cartoon btn-primary h-8 px-3 rounded-xl text-xs font-black whitespace-nowrap">+ Lưu vào SRS</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
