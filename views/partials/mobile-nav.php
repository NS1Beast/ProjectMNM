<?php
$mobileItems = [
    ['path' => '/learn',    'label' => 'Học tập',   'icon' => 'learn'],
    ['path' => '/practice', 'label' => 'Luyện tập', 'icon' => 'practice'],
    ['path' => '/vocab',    'label' => 'Từ vựng',   'icon' => 'vocab'],
    ['path' => '/context',  'label' => 'Ngữ cảnh',  'icon' => 'context'],
    ['path' => '/profile',  'label' => 'Hồ sơ',     'icon' => 'profile'],
];
?>
<nav class="mobile-only lg:hidden fixed bottom-0 inset-x-0 z-30 ocean-sidebar border-t-2 px-1.5 py-1.5 grid grid-cols-5 gap-1" aria-label="Điều hướng di động">
  <?php foreach ($mobileItems as $item):
    $active = is_nav_active($currentPath, $item['path']);
  ?>
    <a href="<?= e(url($item['path'])) ?>"
       class="flex flex-col items-center justify-center py-1.5 px-1 rounded-2xl min-w-0 transition <?= $active ? 'bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0284C7] dark:text-[#38BDF8]' : 'text-[#476582] dark:text-[#94A3B8]' ?>">
      <?= engplay_icon($item['icon'], 'w-5 h-5') ?>
      <span class="text-[10px] font-extrabold mt-0.5 truncate whitespace-nowrap"><?= e($item['label']) ?></span>
    </a>
  <?php endforeach; ?>
</nav>
