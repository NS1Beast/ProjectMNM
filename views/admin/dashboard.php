<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <!-- Admin Header & Nav -->
  <div class="rounded-3xl bg-[#0369A1] border-2 border-[#0C4A6E] shadow-[0_5px_0_#0C4A6E] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="space-y-1">
      <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-white/20 text-[11px] font-black">Quản trị hệ thống</span>
      <h1 class="font-black text-2xl">Bảng điều khiển Quản trị</h1>
      <p class="text-xs text-sky-100 font-semibold">Theo dõi chỉ số học tập, câu hỏi tỷ lệ sai cao, xử lý báo lỗi đáp án &amp; quản trị nội dung.</p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
      <a href="<?= e(url('/admin')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">Tổng quan</a>
      <a href="<?= e(url('/admin/pricing')) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl bg-white/15 hover:bg-white/25 border-2 border-white/30 text-white text-xs font-black whitespace-nowrap">Duyệt giá &amp; KM</a>
      <a href="<?= e(url('/admin/content')) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl bg-white/15 hover:bg-white/25 border-2 border-white/30 text-white text-xs font-black whitespace-nowrap">Quản lý nội dung</a>
      <a href="<?= e(url('/admin/import')) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl bg-white/15 hover:bg-white/25 border-2 border-white/30 text-white text-xs font-black whitespace-nowrap">Nhập CSV</a>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
    <div class="rounded-3xl ocean-surface p-4">
      <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Học viên</div>
      <div class="font-black text-3xl text-[#0F2942] dark:text-[#F0F9FF] mt-1 num-tabular"><?= (int) $kpis['learners'] ?></div>
    </div>
    <div class="rounded-3xl ocean-surface p-4">
      <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Chặng học / Bài học</div>
      <div class="font-black text-3xl text-[#0284C7] dark:text-[#38BDF8] mt-1 num-tabular"><?= (int) $kpis['units'] ?> / <?= (int) $kpis['lessons'] ?></div>
    </div>
    <div class="rounded-3xl ocean-surface p-4">
      <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Câu hỏi / Ngữ pháp</div>
      <div class="font-black text-3xl text-[#0284C7] dark:text-[#38BDF8] mt-1 num-tabular"><?= (int) $kpis['exercises'] ?> / <?= (int) $kpis['grammar'] ?></div>
    </div>
    <div class="rounded-3xl ocean-surface p-4">
      <div class="text-xs font-extrabold text-[#EF4444]">Báo lỗi đang mở</div>
      <div class="font-black text-3xl text-[#EF4444] mt-1 num-tabular"><?= (int) $kpis['open_reports'] ?></div>
    </div>
  </div>

  <!-- Top câu hỏi có tỷ lệ sai cao nhất -->
  <div class="rounded-3xl ocean-surface p-5 space-y-3.5">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Top câu hỏi có tỷ lệ trả lời sai cao nhất</h2>
    <div class="space-y-2.5">
      <?php foreach ($hardestExercises as $ex):
        $rate = (int) ($ex['wrong_rate'] ?? 0);
      ?>
        <div class="p-3.5 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-1.5">
          <div class="flex items-center justify-between gap-2 text-xs">
            <span class="font-extrabold text-[#0F2942] dark:text-[#F0F9FF] truncate"><?= e($ex['id']) ?> · <?= e($ex['prompt']) ?></span>
            <span class="px-2.5 py-0.5 rounded-full bg-red-50 dark:bg-red-950/60 border border-[#EF4444] text-[#EF4444] font-black num-tabular whitespace-nowrap shrink-0"><?= $rate ?>% sai</span>
          </div>
          <div class="w-full h-2.5 rounded-full progress-track overflow-hidden">
            <div class="h-full bg-[#EF4444] rounded-full" style="width: <?= min(100, $rate) ?>%"></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Danh sách Ticket báo lỗi đáp án -->
  <div class="rounded-3xl ocean-surface p-5 space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF] num-tabular">Danh sách báo lỗi đáp án (<?= count($reports) ?>)</h2>
      <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Báo lỗi học viên gửi trong bài học sẽ xuất hiện tại đây</span>
    </div>

    <?php if (empty($reports)): ?>
      <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Chưa có báo lỗi nào.</p>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($reports as $rep):
          $isOpen = ($rep['status'] ?? 'open') === 'open';
        ?>
          <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div class="flex flex-wrap items-center gap-2 text-xs font-black">
                <span class="px-2.5 py-0.5 rounded-full whitespace-nowrap <?= $isOpen ? 'bg-red-50 dark:bg-red-950/60 text-[#EF4444] border border-[#EF4444]' : 'bg-emerald-50 dark:bg-emerald-950/60 text-[#10B981] border border-[#10B981]' ?>">
                  <?= $isOpen ? 'Đang mở' : 'Đã xử lý' ?>
                </span>
                <span class="text-[#0F2942] dark:text-[#F0F9FF]">Câu: <code><?= e($rep['exercise_id']) ?></code></span>
                <span class="text-[#476582] dark:text-[#94A3B8]">· <?= e($rep['user_name'] ?? 'Học viên') ?></span>
              </div>
              <span class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8]"><?= e($rep['reason'] ?? '') ?></span>
            </div>

            <p class="text-sm font-bold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($rep['detail'] ?? '') ?></p>

            <form method="POST" action="<?= e(url('/admin/reports/' . $rep['id'])) ?>" class="flex flex-col sm:flex-row gap-2 pt-1">
              <?= csrf_field() ?>
              <input type="text" name="admin_note" value="<?= e($rep['admin_note'] ?? '') ?>" placeholder="Ghi chú xử lý của Quản trị viên..."
                     class="flex-1 h-9 px-3 rounded-xl ocean-input text-xs font-bold">
              <select name="status" class="h-9 px-3 rounded-xl ocean-input text-xs font-black">
                <option value="open" <?= $isOpen ? 'selected' : '' ?>>Đang mở</option>
                <option value="resolved" <?= !$isOpen ? 'selected' : '' ?>>Đã xử lý</option>
              </select>
              <button type="submit" class="btn-cartoon btn-primary h-9 px-4 rounded-xl text-xs font-black whitespace-nowrap">
                Cập nhật
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
