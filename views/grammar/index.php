<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <div class="rounded-3xl ocean-surface p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="space-y-1">
      <h1 class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF]">Thư viện Ngữ pháp</h1>
      <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Cấu trúc tiếng Hàn dễ hiểu, ví dụ đối chiếu Hàn–Việt và lỗi người Việt hay gặp.</p>
    </div>

    <!-- Toàn bộ nút lọc nằm trên 1 hàng ngang duy nhất -->
    <div class="flex flex-nowrap items-center gap-1.5 overflow-x-auto no-scrollbar shrink-0">
      <?php foreach (['' => 'Tất cả', 'TOPIK 1' => 'TOPIK 1', 'TOPIK 2' => 'TOPIK 2', 'TOPIK 3' => 'TOPIK 3', 'TOPIK 4' => 'TOPIK 4', 'TOPIK 5' => 'TOPIK 5'] as $lv => $lbl): ?>
        <a href="<?= e(url('/grammar' . ($lv ? '?level=' . urlencode($lv) : ''))) ?>"
           class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap shrink-0 <?= $activeLevel === $lv ? 'btn-primary' : 'btn-secondary' ?>">
          <?= e($lbl) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Lưới 2 cột gọn gàng -->
  <div class="grid lg:grid-cols-2 gap-4">
    <?php foreach ($rules as $rule): ?>
      <article class="rounded-3xl ocean-surface p-5 flex flex-col justify-between gap-4">
        <div class="space-y-3">
          <div class="flex items-start justify-between gap-3">
            <div class="space-y-1.5 min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <?= engplay_cefr_pill((string) ($rule['cefr_level'] ?? 'A1')) ?>
                <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8] num-tabular whitespace-nowrap"><?= (int) $rule['linked_exercises_count'] ?> câu thực hành</span>
              </div>
              <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF] leading-snug">
                <a href="<?= e(url('/grammar/' . $rule['slug'])) ?>" class="hover:text-[#0284C7] dark:hover:text-[#38BDF8] transition"><?= e($rule['title']) ?></a>
              </h2>
            </div>
            <a href="<?= e(url('/grammar/' . $rule['slug'])) ?>" class="btn-cartoon btn-primary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap shrink-0">
              Xem bài
            </a>
          </div>

          <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8] leading-relaxed"><?= e($rule['summary']) ?></p>

          <div class="p-3 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] text-xs font-extrabold text-[#0369A1] dark:text-[#F0F9FF]">
            <?= e($rule['formula']) ?>
          </div>
        </div>

        <?php if (!empty($rule['vietnamese_common_mistakes'][0])): ?>
          <div class="p-3 rounded-2xl bg-red-50/75 dark:bg-red-950/30 border border-red-200 dark:border-red-900/60 text-xs text-[#0F2942] dark:text-red-100 font-semibold leading-relaxed">
            <strong class="text-[#EF4444]">Lỗi người Việt hay gặp:</strong> <?= e($rule['vietnamese_common_mistakes'][0]) ?>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</div>
