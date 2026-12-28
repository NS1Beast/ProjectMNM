<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <div class="flex items-center justify-between gap-2">
    <a href="<?= e(url('/grammar')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
      <?= engplay_icon('arrow-left', 'w-4 h-4') ?>
      <span>Thư viện Ngữ pháp</span>
    </a>
    <?= engplay_cefr_pill((string) ($rule['cefr_level'] ?? 'A1')) ?>
  </div>

  <div class="rounded-3xl ocean-surface p-6 space-y-5">
    <div class="space-y-1.5">
      <h1 class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF]"><?= e($rule['title']) ?></h1>
      <p class="text-sm sm:text-base font-semibold text-[#476582] dark:text-[#94A3B8]"><?= e($rule['summary']) ?></p>
    </div>

    <div class="p-4 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F]">
      <div class="text-xs font-black text-[#0369A1] dark:text-[#7DD3FC] mb-1">Cấu trúc cốt lõi</div>
      <div class="font-extrabold text-[#0F2942] dark:text-[#F0F9FF] text-sm sm:text-base"><?= e($rule['formula']) ?></div>
    </div>

    <div class="space-y-2.5">
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Ví dụ đối chiếu Hàn – Việt</h2>
      <?php foreach (($rule['examples'] ?? []) as $ex):
        $koLine = (string) ($ex['ko'] ?? ($ex['en'] ?? ''));
      ?>
        <div class="p-3.5 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-between gap-3">
          <div>
            <div class="font-extrabold text-[#0F2942] dark:text-[#F0F9FF] text-sm term-multilang"><?= e($koLine) ?></div>
            <?php if (!empty($ex['reading'])): ?>
              <div class="text-[11px] font-bold text-[#0284C7] dark:text-[#38BDF8] mt-0.5"><?= e($ex['reading']) ?></div>
            <?php endif; ?>
            <div class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] mt-0.5"><?= e($ex['vi'] ?? '') ?></div>
          </div>
          <button type="button" data-speak="<?= e($koLine) ?>" data-locale="ko-KR" class="btn-cartoon btn-soft h-9 px-3 rounded-xl text-xs font-black whitespace-nowrap shrink-0">
            <?= engplay_icon('volume', 'w-4 h-4') ?>
            <span>Nghe</span>
          </button>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="p-5 rounded-2xl bg-red-50/75 dark:bg-red-950/30 border-2 border-red-200 dark:border-red-900/60 space-y-2">
      <h2 class="font-black text-base text-[#EF4444]">Lỗi sai phổ biến của người Việt</h2>
      <ul class="list-disc pl-5 space-y-1.5 text-sm text-[#0F2942] dark:text-red-100 font-semibold">
        <?php foreach (($rule['vietnamese_common_mistakes'] ?? []) as $mistake): ?>
          <li><?= e($mistake) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="rounded-3xl ocean-surface p-6 space-y-4">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF] num-tabular">Câu hỏi thực hành liên quan (<?= count($linkedExercises) ?>)</h2>
    <?php if (empty($linkedExercises)): ?>
      <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Chưa có câu hỏi gắn thẻ này.</p>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($linkedExercises as $item):
          $les = $lessonsMap[$item['lesson_id']] ?? null;
        ?>
          <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="space-y-1">
              <div class="flex items-center gap-2 text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">
                <?php if ($les): ?>
                  <span><?= e($les['title']) ?></span>
                <?php endif; ?>
              </div>
              <div class="text-sm font-extrabold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($item['prompt']) ?></div>
            </div>
            <?php if ($les): ?>
              <a href="<?= e(url('/lesson/' . $les['id'])) ?>" class="btn-cartoon btn-primary h-9 px-4 rounded-2xl text-xs font-black whitespace-nowrap shrink-0">
                Luyện bài này
              </a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
