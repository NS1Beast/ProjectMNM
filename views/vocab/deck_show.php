<?php
require_once app_base_dir() . '/views/partials/icons.php';
$dir = (string) ($deck['text_direction'] ?? 'auto');
?>
<div class="space-y-6">
  <!-- Header bộ từ -->
  <div class="rounded-3xl ocean-surface p-5 sm:p-6 space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-start gap-3.5">
        <span class="w-14 h-14 rounded-2xl ocean-subtle flex items-center justify-center text-3xl shrink-0"><?= $deck['emoji'] ?></span>
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <a href="<?= e(url('/vocab')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
              <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
              <span>Kho từ vựng</span>
            </a>
            <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-[11px] font-black whitespace-nowrap">
              <?= e($deck['target_language_label']) ?>
            </span>
          </div>
          <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1"><?= e($deck['title']) ?></h1>
          <?php if (!empty($deck['description'])): ?>
            <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8] mt-0.5"><?= e($deck['description']) ?></p>
          <?php endif; ?>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <a href="<?= e(url('/decks/' . $deck['id'] . '/edit')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
          <?= engplay_icon('edit', 'w-3.5 h-3.5') ?>
          <span>Sửa bộ</span>
        </a>
        <form method="POST" action="<?= e(url('/decks/' . $deck['id'] . '/delete')) ?>" onsubmit="return confirm('Xóa toàn bộ bộ từ và các thẻ bên trong?');">
          <?= csrf_field() ?>
          <button type="submit" class="btn-cartoon btn-secondary h-9 px-3 rounded-2xl text-xs font-black text-[#EF4444] whitespace-nowrap">
            <?= engplay_icon('trash', 'w-3.5 h-3.5') ?>
            <span>Xóa</span>
          </button>
        </form>
      </div>
    </div>

    <!-- 4 Chế độ học trực tiếp đồng nhất tông Xanh Biển -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 pt-2">
      <a href="<?= e(url('/decks/' . $deck['id'] . '/study/flashcard')) ?>" class="btn-cartoon btn-primary flex-col py-3 px-2 rounded-2xl text-center">
        <?= engplay_icon('cards', 'w-5 h-5') ?>
        <span class="text-xs font-black whitespace-nowrap">Flashcard 3D</span>
      </a>
      <a href="<?= e(url('/decks/' . $deck['id'] . '/study/srs')) ?>" class="btn-cartoon btn-soft flex-col py-3 px-2 rounded-2xl text-center">
        <?= engplay_icon('brain', 'w-5 h-5') ?>
        <span class="text-xs font-black whitespace-nowrap">Ôn SRS</span>
      </a>
      <a href="<?= e(url('/decks/' . $deck['id'] . '/study/quiz')) ?>" class="btn-cartoon btn-soft flex-col py-3 px-2 rounded-2xl text-center">
        <?= engplay_icon('practice', 'w-5 h-5') ?>
        <span class="text-xs font-black whitespace-nowrap">Trắc nghiệm <?= $totalCards < 4 ? '(≥4)' : '' ?></span>
      </a>
      <a href="<?= e(url('/decks/' . $deck['id'] . '/study/type')) ?>" class="btn-cartoon btn-soft flex-col py-3 px-2 rounded-2xl text-center">
        <?= engplay_icon('keyboard', 'w-5 h-5') ?>
        <span class="text-xs font-black whitespace-nowrap">Gõ kiểm tra</span>
      </a>
    </div>
  </div>

  <!-- Thêm thẻ mới & Import/Export CSV -->
  <div class="grid md:grid-cols-2 gap-4">
    <details class="rounded-3xl ocean-surface p-5" open>
      <summary class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] cursor-pointer select-none">Thêm thẻ từ mới</summary>
      <form method="POST" action="<?= e(url('/decks/' . $deck['id'] . '/cards/create')) ?>" class="space-y-3 pt-4">
        <?= csrf_field() ?>
        <div class="grid sm:grid-cols-2 gap-2.5">
          <div>
            <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Từ / Cụm từ *</label>
            <input type="text" name="term" dir="auto" required placeholder="VD: 안녕하세요 / ありがとう"
                   class="term-multilang w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
          </div>
          <div>
            <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Phiên âm</label>
            <input type="text" name="reading" placeholder="IPA / Romaji / Pinyin"
                   class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-semibold">
          </div>
        </div>
        <div class="grid sm:grid-cols-3 gap-2.5">
          <div class="sm:col-span-2">
            <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Nghĩa *</label>
            <input type="text" name="meaning" required placeholder="Xin chào (lịch sự)"
                   class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
          </div>
          <div>
            <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Từ loại</label>
            <input type="text" name="part_of_speech" placeholder="danh từ, động từ..."
                   class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-semibold">
          </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-2.5">
          <input type="text" name="example_sentence" dir="auto" placeholder="Câu ví dụ"
                 class="term-multilang w-full h-9 px-3 rounded-2xl ocean-input text-xs font-semibold">
          <input type="text" name="example_translation" placeholder="Dịch câu ví dụ"
                 class="w-full h-9 px-3 rounded-2xl ocean-input text-xs font-semibold">
        </div>
        <div class="grid sm:grid-cols-2 gap-2.5">
          <input type="text" name="tags" placeholder="Tag (cách nhau dấu phẩy)"
                 class="w-full h-9 px-3 rounded-2xl ocean-input text-xs font-semibold">
          <input type="text" name="notes" placeholder="Ghi chú cá nhân"
                 class="w-full h-9 px-3 rounded-2xl ocean-input text-xs font-semibold">
        </div>
        <button type="submit" class="btn-cartoon btn-primary w-full h-10 rounded-2xl text-xs font-black">
          + Lưu thẻ vào bộ từ
        </button>
      </form>
    </details>

    <div class="rounded-3xl ocean-surface p-5 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Nhập / Xuất danh sách CSV</h2>
        <div class="flex gap-1.5">
          <a href="<?= e(url('/decks/csv-template')) ?>" class="btn-cartoon btn-secondary h-8 px-3 rounded-xl text-[11px] font-black whitespace-nowrap">
            <?= engplay_icon('download', 'w-3.5 h-3.5') ?>
            <span>CSV mẫu</span>
          </a>
          <a href="<?= e(url('/decks/' . $deck['id'] . '/export-csv')) ?>" class="btn-cartoon btn-soft h-8 px-3 rounded-xl text-[11px] font-black whitespace-nowrap">
            <?= engplay_icon('upload', 'w-3.5 h-3.5') ?>
            <span>Xuất CSV</span>
          </a>
        </div>
      </div>

      <form method="POST" action="<?= e(url('/decks/' . $deck['id'] . '/import-csv')) ?>" enctype="multipart/form-data" class="space-y-3">
        <?= csrf_field() ?>
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Chọn file .csv</label>
          <input type="file" name="csv_file" accept=".csv,text/csv" class="block w-full text-xs text-[#476582] dark:text-[#94A3B8] file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:bg-[#E0F2FE] dark:file:bg-[#1B3657] file:text-[#0369A1] dark:file:text-[#7DD3FC] file:font-extrabold">
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Hoặc dán trực tiếp nội dung CSV:</label>
          <textarea name="csv_text" rows="3" placeholder="term,reading,part_of_speech,meaning,example_sentence,example_translation,tags,notes"
                    class="w-full p-2.5 rounded-2xl ocean-input text-xs font-mono"></textarea>
        </div>
        <button type="submit" class="btn-cartoon btn-secondary w-full h-10 rounded-2xl text-xs font-black">
          Nhập thẻ từ CSV
        </button>
      </form>
    </div>
  </div>

  <!-- Danh sách thẻ từ -->
  <div class="rounded-3xl ocean-surface p-5 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF] num-tabular">Danh sách thẻ từ (<?= count($cards) ?>/<?= (int) $totalCards ?>)</h2>
      <form method="GET" action="<?= e(url('/decks/' . $deck['id'])) ?>" class="flex gap-2">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Tìm trong bộ từ..."
               class="h-9 px-3.5 rounded-2xl ocean-input text-xs font-bold">
        <button type="submit" class="btn-cartoon btn-primary h-9 px-4 rounded-2xl text-xs font-black whitespace-nowrap">Tìm</button>
      </form>
    </div>

    <?php if (empty($cards)): ?>
      <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8] text-center py-6">Chưa có thẻ từ nào hiển thị.</p>
    <?php else: ?>
      <div class="space-y-3">
        <?php foreach ($cards as $c): ?>
          <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
            <div class="flex flex-wrap items-start justify-between gap-2">
              <div class="space-y-0.5 min-w-0">
                <div class="flex flex-wrap items-baseline gap-2">
                  <span dir="<?= e($dir === 'auto' ? 'auto' : $dir) ?>" class="term-multilang font-black text-xl text-[#0F2942] dark:text-[#F0F9FF] safe-wrap"><?= e($c['term']) ?></span>
                  <?php if (!empty($c['reading'])): ?>
                    <span class="text-xs font-bold text-[#0284C7] dark:text-[#38BDF8]"><?= e($c['reading']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($c['part_of_speech'])): ?>
                    <span class="px-2 py-0.5 rounded-full bg-white dark:bg-[#12263F] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[10px] font-extrabold text-[#476582] dark:text-[#94A3B8]"><?= e($c['part_of_speech']) ?></span>
                  <?php endif; ?>
                </div>
                <div class="text-sm font-extrabold text-[#0369A1] dark:text-[#7DD3FC]"><?= e($c['meaning']) ?></div>
              </div>

              <div class="flex items-center gap-1.5 shrink-0">
                <?php if ($speechLocale): ?>
                  <button type="button" data-speak="<?= e($c['term']) ?>" data-locale="<?= e($speechLocale) ?>" class="btn-cartoon btn-soft h-8 w-8 rounded-xl" title="Nghe phát âm">
                    <?= engplay_icon('volume', 'w-4 h-4') ?>
                  </button>
                <?php endif; ?>
                <form method="POST" action="<?= e(url('/decks/' . $deck['id'] . '/cards/' . $c['id'] . '/delete')) ?>" onsubmit="return confirm('Xóa thẻ này?');">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn-cartoon btn-secondary h-8 w-8 rounded-xl text-[#EF4444]" title="Xóa thẻ">
                    <?= engplay_icon('trash', 'w-4 h-4') ?>
                  </button>
                </form>
              </div>
            </div>

            <?php if (!empty($c['example_sentence'])): ?>
              <div class="p-2.5 rounded-xl bg-white dark:bg-[#12263F] border border-[#BAE6FD] dark:border-[#1E3A5F] text-xs space-y-0.5">
                <div dir="<?= e($dir === 'auto' ? 'auto' : $dir) ?>" class="term-multilang font-extrabold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($c['example_sentence']) ?></div>
                <?php if (!empty($c['example_translation'])): ?>
                  <div class="font-semibold text-[#476582] dark:text-[#94A3B8]"><?= e($c['example_translation']) ?></div>
                <?php endif; ?>
              </div>
            <?php endif; ?>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#476582] dark:text-[#94A3B8]">
              <div class="flex flex-wrap gap-1.5 items-center">
                <?php foreach (($c['tags'] ?? []) as $tg): ?>
                  <span class="px-2 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] font-extrabold">#<?= e($tg) ?></span>
                <?php endforeach; ?>
                <?php if (!empty($c['notes'])): ?>
                  <span class="italic font-semibold"><?= e($c['notes']) ?></span>
                <?php endif; ?>
              </div>

              <details class="w-full sm:w-auto">
                <summary class="text-[#0284C7] dark:text-[#38BDF8] font-black cursor-pointer hover:underline">Sửa thẻ</summary>
                <form method="POST" action="<?= e(url('/decks/' . $deck['id'] . '/cards/' . $c['id'] . '/edit')) ?>" class="mt-2 p-3 rounded-2xl bg-white dark:bg-[#12263F] border-2 border-[#0284C7] grid sm:grid-cols-2 gap-2">
                  <?= csrf_field() ?>
                  <input type="text" name="term" dir="auto" value="<?= e($c['term']) ?>" required class="term-multilang h-9 px-3 rounded-xl ocean-input text-xs font-bold">
                  <input type="text" name="reading" value="<?= e($c['reading'] ?? '') ?>" placeholder="Phiên âm" class="h-9 px-3 rounded-xl ocean-input text-xs">
                  <input type="text" name="meaning" value="<?= e($c['meaning']) ?>" required class="h-9 px-3 rounded-xl ocean-input text-xs font-bold">
                  <input type="text" name="part_of_speech" value="<?= e($c['part_of_speech'] ?? '') ?>" placeholder="Từ loại" class="h-9 px-3 rounded-xl ocean-input text-xs">
                  <input type="text" name="example_sentence" dir="auto" value="<?= e($c['example_sentence'] ?? '') ?>" placeholder="Câu ví dụ" class="term-multilang h-9 px-3 rounded-xl ocean-input text-xs">
                  <input type="text" name="example_translation" value="<?= e($c['example_translation'] ?? '') ?>" placeholder="Dịch ví dụ" class="h-9 px-3 rounded-xl ocean-input text-xs">
                  <input type="text" name="tags" value="<?= e(implode(', ', $c['tags'] ?? [])) ?>" placeholder="Tag" class="h-9 px-3 rounded-xl ocean-input text-xs">
                  <input type="text" name="notes" value="<?= e($c['notes'] ?? '') ?>" placeholder="Ghi chú" class="h-9 px-3 rounded-xl ocean-input text-xs">
                  <button type="submit" class="sm:col-span-2 btn-cartoon btn-primary h-9 rounded-xl text-xs font-black">Lưu cập nhật</button>
                </form>
              </details>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
