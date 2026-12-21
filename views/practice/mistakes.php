<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <div class="rounded-3xl ocean-surface p-5">
    <a href="<?= e(url('/practice')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
      <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
      <span>Quay lại Luyện tập</span>
    </a>
    <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1">Sửa lỗi sai</h1>
    <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Làm đúng lại các câu từng nhầm để hoàn tất và nhận thêm +10 XP.</p>
  </div>

  <?php if (empty($items)): ?>
    <div class="rounded-3xl ocean-surface p-10 text-center space-y-3">
      <div class="w-14 h-14 mx-auto rounded-3xl ocean-subtle flex items-center justify-center text-[#10B981]">
        <?= engplay_icon('check', 'w-8 h-8') ?>
      </div>
      <div class="font-black text-xl text-[#0F2942] dark:text-[#F0F9FF]">Không còn lỗi sai nào!</div>
      <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Mọi câu bạn từng làm nhầm trong bài học đều đã được khắc phục.</p>
    </div>
  <?php else: ?>
    <div class="space-y-4">
      <?php foreach ($items as $item):
        $m = $item['mistake'];
        $ex = $item['exercise'];
        $payload = $ex['payload'] ?? [];
        $resolved = !empty($m['resolved']);
      ?>
        <div data-mistake-card class="rounded-3xl ocean-surface p-5 space-y-3 <?= $resolved ? 'opacity-75' : '' ?>">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
              <span data-mistake-status class="px-2.5 py-0.5 rounded-full text-xs font-black whitespace-nowrap <?= $resolved ? 'bg-emerald-50 dark:bg-emerald-950/50 text-[#10B981] border border-[#10B981]' : 'bg-red-50 dark:bg-red-950/50 text-[#EF4444] border border-[#EF4444]' ?>">
                <?= $resolved ? 'Đã sửa xong' : 'Nhầm ' . (int) $m['wrong_count'] . ' lần' ?>
              </span>
              <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Trước đó chọn: <em><?= e($m['last_wrong_answer']) ?></em></span>
            </div>
            <?= engplay_cefr_pill((string) ($ex['cefr_level'] ?? 'A1')) ?>
          </div>

          <h2 class="font-black text-base sm:text-lg text-[#0F2942] dark:text-[#F0F9FF]"><?= e($ex['prompt']) ?></h2>

          <form data-mistake-form data-mistake-id="<?= e($m['id']) ?>" data-exercise-id="<?= e($ex['id']) ?>" data-endpoint="<?= e(url('/api/practice/mistakes/check')) ?>" class="space-y-3">
            <?php if (($ex['type'] ?? '') === 'mcq' || ($ex['type'] ?? '') === 'listen_select'): ?>
              <div class="grid sm:grid-cols-2 gap-2.5">
                <?php foreach (($payload['options'] ?? []) as $i => $opt): ?>
                  <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] hover:border-[#0284C7] cursor-pointer text-sm font-bold">
                    <input type="radio" name="answer" value="<?= $i ?>" class="accent-[#0284C7]">
                    <span><?= e($opt) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            <?php elseif (($ex['type'] ?? '') === 'fill_blank'): ?>
              <div class="text-sm font-bold text-[#0F2942] dark:text-[#F0F9FF] leading-loose">
                <?= e($payload['sentence_before'] ?? '') ?>
                <input type="text" name="answer" placeholder="Nhập từ đúng..." class="mx-1.5 px-3 h-9 rounded-xl ocean-input font-black w-40">
                <?= e($payload['sentence_after'] ?? '') ?>
              </div>
              <?php if (!empty($payload['choices'])): ?>
                <div class="text-xs text-[#476582] dark:text-[#94A3B8] font-bold">Gợi ý: <?= e(implode(' · ', $payload['choices'])) ?></div>
              <?php endif; ?>
            <?php else: ?>
              <input type="text" name="answer" placeholder="Nhập lại câu trả lời chuẩn..."
                     class="w-full px-4 h-11 rounded-2xl ocean-input text-sm font-bold">
            <?php endif; ?>

            <button type="submit" class="btn-cartoon btn-primary h-10 px-5 rounded-2xl text-xs font-black whitespace-nowrap">
              Kiểm tra lại
            </button>
            <div data-mistake-feedback></div>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
