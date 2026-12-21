<?php if (!empty($flashes)): ?>
  <div class="space-y-2 mb-5">
    <?php foreach ($flashes as $fl):
      $style = match ($fl['type'] ?? 'info') {
          'success' => 'bg-emerald-50 dark:bg-emerald-950/50 border-[#10B981] text-emerald-800 dark:text-emerald-200',
          'error'   => 'bg-red-50 dark:bg-red-950/50 border-[#EF4444] text-red-800 dark:text-red-200',
          default   => 'bg-[#E0F2FE] dark:bg-[#1B3657] border-[#0284C7] dark:border-[#38BDF8] text-[#0369A1] dark:text-[#F0F9FF]',
      };
    ?>
      <div class="animate-pop px-4 py-3 rounded-2xl border-2 text-sm font-extrabold flex items-center justify-between gap-2 <?= $style ?>">
        <span><?= e($fl['message'] ?? '') ?></span>
        <button type="button" onclick="this.parentElement.remove()" class="opacity-70 hover:opacity-100 p-1"><?= engplay_icon('close', 'w-4 h-4') ?></button>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
