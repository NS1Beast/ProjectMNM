<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <div class="rounded-3xl bg-[#0369A1] border-2 border-[#0C4A6E] shadow-[0_5px_0_#0C4A6E] text-white p-5 flex items-center justify-between flex-wrap gap-3">
    <div>
      <a href="<?= e(url('/admin')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-sky-100 hover:underline">
        <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
        <span>Quay lại Tổng quan</span>
      </a>
      <h1 class="font-black text-2xl mt-1">Nhập dữ liệu CSV hàng loạt</h1>
      <p class="text-xs text-sky-100 font-semibold">Phân tích &amp; xem trước bảng dữ liệu trước khi lưu vào hệ thống.</p>
    </div>
  </div>

  <form method="POST" action="<?= e(url('/admin/import')) ?>" enctype="multipart/form-data" class="rounded-3xl ocean-surface p-5 space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="preview">

    <div class="grid sm:grid-cols-2 gap-4">
      <div class="min-w-0">
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Loại dữ liệu muốn nhập</label>
        <select name="target" class="w-full max-w-full truncate h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
          <option value="vocab">Từ vựng hệ thống (CSV)</option>
          <option value="exercises">Câu hỏi trắc nghiệm (CSV)</option>
        </select>
        <p class="text-[11px] text-[#476582] dark:text-[#94A3B8] mt-1.5 break-words">
          Từ vựng: <code>term, reading, part_of_speech, meaning, cefr_level, example_sentence</code><br>
          Câu hỏi: <code>lesson_id, cefr_level, prompt, options (ngăn cách |), correct_index, explanation</code>
        </p>
      </div>
      <div class="min-w-0">
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Chọn file .csv (UTF-8)</label>
        <input type="file" name="csv_file" accept=".csv,text/csv" class="block w-full max-w-full text-xs text-[#476582] dark:text-[#94A3B8] file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:bg-[#E0F2FE] dark:file:bg-[#1B3657] file:text-[#0369A1] dark:file:text-[#7DD3FC] file:font-black">
      </div>
    </div>

    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Hoặc dán trực tiếp nội dung CSV:</label>
      <textarea name="csv_text" rows="5" class="w-full p-3.5 rounded-2xl ocean-input font-mono text-xs" placeholder="term,reading,part_of_speech,meaning,cefr_level,example_sentence&#10;collaborate,/kəˈlæb.ə.reɪt/,động từ,cộng tác cùng nhau,B1,Our teams collaborate across two time zones.&#10;feedback,/ˈfiːd.bæk/,danh từ,phản hồi góp ý,A2,Thanks for your constructive feedback."></textarea>
    </div>

    <button type="submit" class="btn-cartoon btn-primary h-10 px-6 rounded-2xl text-xs font-black whitespace-nowrap">
      Phân tích &amp; Xem trước bảng
    </button>
  </form>

  <?php if (!empty($preview) && !empty($preview['rows'])): ?>
    <div class="rounded-3xl ocean-surface p-5 space-y-4 animate-pop">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="font-black text-lg text-[#0284C7] dark:text-[#38BDF8] num-tabular">Xem trước dữ liệu (<?= count($preview['rows']) ?> dòng · <?= e($preview['target']) ?>)</h2>
          <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Kiểm tra các cột bên dưới rồi bấm xác nhận để lưu.</p>
        </div>
        <form method="POST" action="<?= e(url('/admin/import')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="commit">
          <button type="submit" class="btn-cartoon btn-primary h-10 px-5 rounded-2xl text-xs font-black whitespace-nowrap">
            Xác nhận lưu <?= count($preview['rows']) ?> bản ghi
          </button>
        </form>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
          <thead>
            <tr class="bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#F0F9FF]">
              <?php foreach ($preview['headers'] as $h): ?>
                <th class="p-2.5 border border-[#BAE6FD] dark:border-[#1E3A5F] font-black"><?= e($h) ?></th>
              <?php endforeach; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($preview['rows'] as $row): ?>
              <tr class="odd:bg-white dark:odd:bg-[#12263F] even:bg-[#F0F7FF] dark:even:bg-[#0B192C]/60">
                <?php foreach ($preview['headers'] as $h): ?>
                  <td class="p-2.5 border border-[#BAE6FD] dark:border-[#1E3A5F] font-bold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($row[$h] ?? '') ?></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
