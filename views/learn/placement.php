<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="max-w-3xl mx-auto px-4 py-6 sm:py-10 space-y-6">
  <div class="flex items-center justify-between gap-2">
    <a href="<?= e(url('/learn')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
      <?= engplay_icon('arrow-left', 'w-4 h-4') ?>
      <span>Quay lại Lộ trình</span>
    </a>
    <div class="flex items-center gap-2">
      <button type="button" data-theme-toggle class="btn-cartoon btn-secondary h-9 w-9 rounded-2xl text-[#0284C7] dark:text-[#38BDF8]" aria-label="Sáng/Tối">
        <span data-icon-sun class="hidden text-[#F59E0B]"><?= engplay_icon('sun', 'w-4 h-4') ?></span>
        <span data-icon-moon><?= engplay_icon('moon', 'w-4 h-4') ?></span>
      </button>
      <span class="px-3 py-1 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] text-[#0369A1] dark:text-[#7DD3FC] text-xs font-black whitespace-nowrap">
        Kiểm tra đầu vào · TOPIK 1–4
      </span>
    </div>
  </div>

  <?php if ($result === null): ?>
    <div class="rounded-3xl ocean-surface p-6 sm:p-8 space-y-6">
      <div class="space-y-1">
        <h1 class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF]">Kiểm tra trình độ đầu vào (<?= count($questions) ?> câu)</h1>
        <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Trả lời nhanh <?= count($questions) ?> câu phân bậc từ ngân hàng đề để hệ thống xếp cấp độ và mở khóa thẳng tới chặng học phù hợp.</p>
      </div>

      <form method="POST" action="<?= e(url('/placement')) ?>" class="space-y-4">
        <?= csrf_field() ?>
        <?php foreach ($questions as $idx => $q): ?>
          <div class="p-4 sm:p-5 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-3">
            <div class="flex items-center justify-between gap-2">
              <span class="text-xs font-black text-[#476582] dark:text-[#94A3B8] num-tabular">Câu <?= $idx + 1 ?> / <?= count($questions) ?></span>
              <?= engplay_cefr_pill((string) $q['cefr']) ?>
            </div>
            <p class="font-extrabold text-[#0F2942] dark:text-[#F0F9FF] text-sm sm:text-base"><?= e($q['prompt']) ?></p>
            <div class="grid sm:grid-cols-2 gap-2.5">
              <?php foreach ($q['options'] as $optIdx => $opt): ?>
                <label class="flex items-center gap-2.5 p-3 rounded-2xl bg-white dark:bg-[#12263F] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] hover:border-[#0284C7] dark:hover:border-[#38BDF8] cursor-pointer has-[:checked]:border-[#0284C7] dark:has-[:checked]:border-[#38BDF8] has-[:checked]:bg-[#E0F2FE] dark:has-[:checked]:bg-[#1B3657] transition">
                  <input type="radio" name="answers[<?= e($q['id']) ?>]" value="<?= $optIdx ?>" required class="accent-[#0284C7]">
                  <span class="text-sm font-bold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($opt) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>

        <button type="submit" class="btn-cartoon btn-primary w-full h-11 rounded-2xl text-sm sm:text-base font-black">
          <?= engplay_icon('check', 'w-5 h-5') ?>
          <span>Chấm điểm &amp; Mở khóa lộ trình</span>
        </button>
      </form>
    </div>
  <?php else: ?>
    <div class="rounded-3xl ocean-surface p-6 sm:p-8 space-y-6 animate-pop">
      <div class="text-center space-y-2">
        <div class="w-16 h-16 mx-auto rounded-3xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#0284C7] flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
          <?= engplay_icon('sparkles', 'w-9 h-9') ?>
        </div>
        <h1 class="font-black text-3xl text-[#0F2942] dark:text-[#F0F9FF]">Trình độ gợi ý: <?= e($result['cefr_level']) ?></h1>
        <p class="text-sm font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">
          Đúng <strong class="text-[#0F2942] dark:text-[#F0F9FF]"><?= (int) $result['correct'] ?>/<?= (int) $result['total'] ?></strong> câu · Điểm tiến độ: <strong class="text-[#0284C7] dark:text-[#38BDF8]"><?= (int) $result['cefr_score'] ?>/160</strong> (<?= e($result['cefr_label']) ?>)
        </p>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Đã mở khóa thẳng các chặng: <strong class="text-[#0F2942] dark:text-[#F0F9FF]"><?= e(implode(', ', $result['unlocked_units'])) ?></strong>.</p>
      </div>

      <div class="space-y-3">
        <h2 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Chi tiết đáp án</h2>
        <?php foreach ($result['details'] as $i => $d): ?>
          <div class="p-4 rounded-2xl border-2 <?= $d['is_correct'] ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-[#10B981]' : 'bg-red-50/70 dark:bg-red-950/30 border-[#EF4444]' ?> space-y-1">
            <div class="flex items-center justify-between text-xs font-black">
              <span class="<?= $d['is_correct'] ? 'text-[#10B981]' : 'text-[#EF4444]' ?>"><?= $d['is_correct'] ? 'Chính xác' : 'Cần ôn thêm' ?> · Câu <?= $i + 1 ?></span>
              <?= engplay_cefr_pill((string) $d['cefr']) ?>
            </div>
            <div class="text-sm font-extrabold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($d['prompt']) ?></div>
            <div class="text-xs font-bold text-[#0F2942] dark:text-slate-200">Đáp án chuẩn: <?= e($d['correct_text']) ?></div>
            <div class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]"><?= e($d['explanation']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="flex flex-wrap gap-3 justify-center pt-2">
        <a href="<?= e(url('/learn')) ?>" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">Vào Lộ trình học</a>
        <a href="<?= e(url('/placement')) ?>" class="btn-cartoon btn-secondary h-11 px-5 rounded-2xl text-sm font-extrabold whitespace-nowrap">Làm lại</a>
      </div>
    </div>
  <?php endif; ?>
</div>
