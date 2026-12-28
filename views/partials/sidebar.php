<?php
$navItems = [
    ['path' => '/learn',    'label' => 'Học tập',     'icon' => 'learn'],
    ['path' => '/practice', 'label' => 'Luyện tập',   'icon' => 'practice'],
    ['path' => '/vocab',    'label' => 'Kho từ vựng', 'icon' => 'vocab'],
    ['path' => '/context',  'label' => 'Ngữ cảnh',    'icon' => 'context'],
    ['path' => '/grammar',  'label' => 'Ngữ pháp',    'icon' => 'grammar'],
    ['path' => '/social',   'label' => 'Xếp hạng',    'icon' => 'social'],
    ['path' => '/store',    'label' => 'Cửa hàng',    'icon' => 'store'],
    ['path' => '/profile',  'label' => 'Hồ sơ',       'icon' => 'profile'],
];
if (($user['role'] ?? 'learner') === 'admin') {
    $navItems[] = ['path' => '/admin', 'label' => 'Quản trị', 'icon' => 'admin'];
}
?>
<aside class="hidden lg:flex flex-col w-[236px] shrink-0 sticky top-0 h-screen ocean-sidebar border-r-2 px-3.5 py-5 justify-between">
  <div class="space-y-6 overflow-y-auto no-scrollbar">
    <!-- Logo + Linh vật xanh biển -->
    <a href="<?= e(url('/learn')) ?>" class="flex items-center gap-2.5 px-2.5 group">
      <span class="transition-transform group-hover:scale-105"><?= engplay_mascot('w-10 h-10') ?></span>
      <div class="min-w-0">
        <div class="font-black text-2xl text-[#0284C7] dark:text-[#38BDF8] leading-none tracking-tight"><?= e($appName) ?></div>
        <div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] mt-0.5">Học vui · Nhớ lâu</div>
      </div>
    </a>

    <!-- Danh sách điều hướng Title Case gọn 1 dòng -->
    <nav class="space-y-1.5" aria-label="Điều hướng chính">
      <?php foreach ($navItems as $item):
        $active = is_nav_active($currentPath, $item['path']);
        $classes = $active
            ? 'bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0284C7] dark:text-[#38BDF8] border-2 border-[#0284C7] dark:border-[#38BDF8] shadow-[0_3px_0_#BAE6FD] dark:shadow-[0_3px_0_#071120]'
            : 'text-[#476582] dark:text-[#94A3B8] border-2 border-transparent hover:bg-[#E0F2FE]/70 dark:hover:bg-[#1B3657]/70 hover:text-[#0F2942] dark:hover:text-[#F0F9FF]';
      ?>
        <a href="<?= e(url($item['path'])) ?>"
           class="flex items-center gap-3 px-3.5 h-11 rounded-2xl font-extrabold text-[15px] whitespace-nowrap transition <?= $classes ?>">
          <?= engplay_icon($item['icon'], 'w-5 h-5') ?>
          <span class="truncate"><?= e($item['label']) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <!-- Đáy sidebar luôn dính trong viewport -->
  <?php if ($user): ?>
    <div class="pt-4 mt-3 border-t-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
      <a href="<?= e(url('/profile')) ?>" class="flex items-center gap-2.5 p-2 rounded-2xl hover:bg-[#E0F2FE]/70 dark:hover:bg-[#1B3657] transition">
        <div class="w-9 h-9 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#0284C7] dark:border-[#38BDF8] flex items-center justify-center text-base shrink-0">
          <?php
            $suitEmoji = '🦉';
            foreach (app_config('avatar_suits', []) as $s) {
                if ($s['id'] === ($user['avatar_suit_id'] ?? '')) {
                    $suitEmoji = $s['emoji'];
                    break;
                }
            }
            echo $suitEmoji;
          ?>
        </div>
        <div class="min-w-0 flex-1">
          <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF] truncate"><?= e($user['name']) ?></div>
          <div class="text-xs font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">
            <?= ($user['role'] ?? 'learner') === 'admin' ? 'Quản trị viên' : e($cefrBand['level']) . ' · ' . $cefrScore . '/160' ?>
          </div>
        </div>
      </a>
      <form method="POST" action="<?= e(url('/logout')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="w-full flex items-center gap-2.5 px-3 h-9 rounded-2xl text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] hover:bg-red-50 dark:hover:bg-red-950/40 hover:text-[#EF4444] transition whitespace-nowrap">
          <?= engplay_icon('logout', 'w-4 h-4') ?>
          <span>Đăng xuất</span>
        </button>
      </form>
    </div>
  <?php endif; ?>
</aside>
