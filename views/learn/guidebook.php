<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <div class="flex items-center justify-between flex-wrap gap-2">
    <a href="<?= e(url('/learn')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
      <?= engplay_icon('arrow-left', 'w-4 h-4') ?>
      <span>Quay lại Lộ trình</span>
    </a>
    <?= engplay_cefr_pill((string) ($unit['cefr_level'] ?? 'TOPIK 1')) ?>
  </div>

  <div class="rounded-3xl ocean-surface p-6 space-y-2.5">
    <div class="inline-flex items-center gap-2 text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">
      <?= engplay_icon('book', 'w-4 h-4') ?>
      <span class="num-tabular">Sổ tay Chặng <?= (int) $unit['order_index'] ?></span>
    </div>
    <h1 class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF]"><?= e($unit['title']) ?></h1>
    <p class="text-sm sm:text-base font-semibold text-[#476582] dark:text-[#94A3B8] leading-relaxed"><?= e($unit['guidebook_summary']) ?></p>
  </div>

  <!-- Mẫu câu giao tiếp trọng tâm -->
  <div class="rounded-3xl ocean-surface p-5 sm:p-6 space-y-4">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Mẫu câu trọng tâm</h2>
    <div class="space-y-3">
      <?php foreach (($unit['key_phrases'] ?? []) as $phrase):
        $koText = (string) ($phrase['ko'] ?? ($phrase['en'] ?? ''));
      ?>
        <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <div class="font-extrabold text-[#0F2942] dark:text-[#F0F9FF] text-sm sm:text-base term-multilang"><?= e($koText) ?></div>
            <?php if (!empty($phrase['reading'])): ?>
              <div class="text-xs font-bold text-[#0284C7] dark:text-[#38BDF8] mt-0.5"><?= e($phrase['reading']) ?></div>
            <?php endif; ?>
            <div class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8] mt-0.5"><?= e($phrase['vi'] ?? '') ?></div>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button type="button" data-speak="<?= e($koText) ?>" data-locale="ko-KR" data-rate="1"
                    class="btn-cartoon btn-primary h-9 px-3 rounded-xl text-xs font-black whitespace-nowrap">
              <?= engplay_icon('volume', 'w-4 h-4') ?>
              <span class="num-tabular">1x</span>
            </button>
            <button type="button" data-speak="<?= e($koText) ?>" data-locale="ko-KR" data-rate="0.75"
                    class="btn-cartoon btn-secondary h-9 px-3 rounded-xl text-xs font-black whitespace-nowrap num-tabular">
              0.75x
            </button>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if (!empty($grammarRules)): ?>
    <div class="space-y-4">
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Ngữ pháp liên quan</h2>
      <?php foreach ($grammarRules as $rule): ?>
        <div class="rounded-3xl ocean-surface p-5 space-y-3">
          <div class="flex items-start justify-between gap-3">
            <div class="space-y-1">
              <?= engplay_cefr_pill((string) ($rule['cefr_level'] ?? 'A1')) ?>
              <h3 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]"><?= e($rule['title']) ?></h3>
            </div>
            <a href="<?= e(url('/grammar/' . $rule['slug'])) ?>" class="btn-cartoon btn-soft h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap shrink-0">Xem chi tiết</a>
          </div>
          <div class="p-3.5 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] text-xs sm:text-sm font-extrabold text-[#0369A1] dark:text-[#F0F9FF]">
            <?= e($rule['formula']) ?>
          </div>
          <?php if (!empty($rule['vietnamese_common_mistakes'])): ?>
            <div class="p-3.5 rounded-2xl bg-red-50/80 dark:bg-red-950/30 border border-red-200 dark:border-red-900/60 space-y-1">
              <div class="text-xs font-black text-[#EF4444]">Lỗi người Việt hay gặp</div>
              <ul class="list-disc pl-5 text-xs text-[#0F2942] dark:text-red-100 space-y-1 font-semibold">
                <?php foreach ($rule['vietnamese_common_mistakes'] as $m): ?>
                  <li><?= e($m) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="rounded-3xl ocean-surface p-5 space-y-3">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Bài học trong chặng này</h2>
    <div class="grid sm:grid-cols-2 gap-3">
      <?php foreach ($lessons as $lesson): ?>
        <a href="<?= e(url('/lesson/' . $lesson['id'])) ?>" class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] hover:border-[#0284C7] dark:hover:border-[#38BDF8] transition flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="font-black text-sm text-[#0F2942] dark:text-[#F0F9FF] truncate"><?= e($lesson['title']) ?></div>
            <div class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] truncate"><?= e($lesson['subtitle']) ?></div>
          </div>
          <span class="btn-cartoon btn-primary h-9 px-3.5 rounded-xl text-xs font-black whitespace-nowrap shrink-0">Vào học</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
