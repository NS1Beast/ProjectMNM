<?php
require_once app_base_dir() . '/views/partials/icons.php';
$isEdit = $deck !== null;
$actionUrl = $isEdit ? url('/decks/' . $deck['id'] . '/edit') : url('/decks/create');
$currentCode = $deck['target_language_code'] ?? 'ko';
$presetCodes = array_column($presets, 'code');
$isCustomLang = $isEdit && !in_array($currentCode, $presetCodes, true);
?>
<div class="max-w-2xl mx-auto space-y-6">
  <div>
    <a href="<?= e($isEdit ? url('/decks/' . $deck['id']) : url('/vocab')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
      <?= engplay_icon('arrow-left', 'w-4 h-4') ?>
      <span>Quay lại</span>
    </a>
  </div>

  <form method="POST" action="<?= e($actionUrl) ?>" class="rounded-3xl ocean-surface p-6 space-y-5">
    <?= csrf_field() ?>
    <div class="space-y-1">
      <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]"><?= $isEdit ? 'Chỉnh sửa bộ từ vựng' : 'Tạo bộ từ vựng cá nhân' ?></h1>
      <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Chọn ngôn ngữ gợi ý hoặc tự nhập bất kỳ ngôn ngữ nào bạn muốn học.</p>
    </div>

    <div class="grid sm:grid-cols-4 gap-3">
      <div class="sm:col-span-3">
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Tên bộ từ vựng *</label>
        <input type="text" name="title" required value="<?= e($deck['title'] ?? '') ?>" placeholder="VD: Tiếng Nhật du lịch cơ bản"
               class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold">
      </div>
      <div>
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Biểu tượng</label>
        <input type="text" name="emoji" value="<?= e($deck['emoji'] ?? '🌍') ?>" maxlength="8"
               class="w-full h-11 px-3 rounded-2xl ocean-input text-center text-xl">
      </div>
    </div>

    <div class="p-4 rounded-2xl ocean-subtle space-y-3">
      <label class="block text-xs font-black text-[#0369A1] dark:text-[#7DD3FC]">Ngôn ngữ học *</label>
      <select name="language_preset" id="deck-lang-preset" class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
        <?php foreach ($presets as $p): ?>
          <option value="<?= e($p['code']) ?>" data-dir="<?= e($p['dir']) ?>" <?= (!$isCustomLang && $currentCode === $p['code']) ? 'selected' : '' ?>>
            <?= $p['emoji'] ?> <?= e($p['label']) ?> (<?= e($p['code']) ?>)
          </option>
        <?php endforeach; ?>
        <option value="custom" <?= $isCustomLang ? 'selected' : '' ?>>Ngôn ngữ khác (tự nhập)</option>
      </select>

      <div id="custom-lang-fields" class="<?= $isCustomLang ? '' : 'hidden' ?> grid sm:grid-cols-2 gap-3 pt-1">
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Tên ngôn ngữ *</label>
          <input type="text" name="custom_language_label" value="<?= e($isCustomLang ? ($deck['target_language_label'] ?? '') : '') ?>" placeholder="VD: Tiếng Ý, Tiếng Ba Lan..."
                 class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Mã ngôn ngữ</label>
          <input type="text" name="custom_language_code" value="<?= e($isCustomLang ? ($deck['target_language_code'] ?? '') : '') ?>" placeholder="VD: it, pl..."
                 class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
        </div>
      </div>
    </div>

    <div class="grid sm:grid-cols-2 gap-3">
      <div>
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Ngôn ngữ giải nghĩa</label>
        <input type="text" name="source_language_code" value="<?= e($deck['source_language_code'] ?? 'vi') ?>" placeholder="vi"
               class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
      </div>
      <div>
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Hướng chữ</label>
        <select name="text_direction" id="deck-text-dir" class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
          <?php $dirVal = $deck['text_direction'] ?? 'ltr'; ?>
          <option value="ltr" <?= $dirVal === 'ltr' ? 'selected' : '' ?>>Trái sang phải (Mặc định)</option>
          <option value="rtl" <?= $dirVal === 'rtl' ? 'selected' : '' ?>>Phải sang trái (Ả Rập, Do Thái...)</option>
          <option value="auto" <?= $dirVal === 'auto' ? 'selected' : '' ?>>Tự động theo ký tự</option>
        </select>
      </div>
      <input type="hidden" name="color" value="<?= e($deck['color'] ?? 'sky') ?>">
    </div>

    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Mô tả ngắn</label>
      <textarea name="description" rows="2" placeholder="Mục tiêu học hoặc bối cảnh sử dụng bộ từ này..."
                class="w-full p-3.5 rounded-2xl ocean-input text-sm font-semibold"><?= e($deck['description'] ?? '') ?></textarea>
    </div>

    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Chủ đề / Tag (cách nhau dấu phẩy)</label>
      <input type="text" name="tags" value="<?= e(implode(', ', $deck['tags'] ?? [])) ?>" placeholder="du-lich, giao-tiep, cong-so"
             class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-semibold">
    </div>

    <button type="submit" class="btn-cartoon btn-primary w-full h-11 rounded-2xl text-sm font-black">
      <?= $isEdit ? 'Lưu thay đổi bộ từ' : 'Tạo bộ từ vựng ngay' ?>
    </button>
  </form>
</div>

<script>
  (() => {
    const sel = document.getElementById('deck-lang-preset');
    const customBox = document.getElementById('custom-lang-fields');
    const dirSel = document.getElementById('deck-text-dir');
    if (!sel) return;
    sel.addEventListener('change', () => {
      const isCustom = sel.value === 'custom';
      customBox.classList.toggle('hidden', !isCustom);
      if (!isCustom) {
        const opt = sel.options[sel.selectedIndex];
        const suggestedDir = opt?.getAttribute('data-dir');
        if (suggestedDir && dirSel) dirSel.value = suggestedDir;
      }
    });
  })();
</script>
