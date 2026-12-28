<?php

use App\Core\Auth;
use App\Services\GamificationService;

require_once app_base_dir() . '/views/partials/icons.php';

$appName = (string) app_config('name', 'HanPlay');
$user = Auth::user();
$currentPath = $currentPath ?? '/';
$rawTitle = (string) ($pageTitle ?? $appName);
$fullPageTitle = isset($pageTitle) ? ($rawTitle . ' · ' . $appName) : $appName;
$gamification = new GamificationService();
$boostActive = $user ? $gamification->isBoostActive($user) : false;
$cefrScore = (int) ($user['cefr_score'] ?? 20);
$cefrBand = cefr_from_score($cefrScore);
$flashes = flash_pull();

// Cột phải theo ngữ cảnh: CHỈ hiện trên /learn và /social
$showRightRail = $user !== null && ($currentPath === '/learn' || $currentPath === '/social');

// Tiêu đề ngắn & breadcrumb cho Top Header
$headerTitle = match (true) {
    $currentPath === '/learn' => 'Học tập',
    str_starts_with($currentPath, '/practice') => 'Luyện tập',
    str_starts_with($currentPath, '/vocab') || str_starts_with($currentPath, '/decks') => 'Kho từ vựng',
    str_starts_with($currentPath, '/context') => 'Ngữ cảnh',
    str_starts_with($currentPath, '/grammar') => 'Ngữ pháp',
    str_starts_with($currentPath, '/social') => 'Xếp hạng',
    str_starts_with($currentPath, '/store') => 'Cửa hàng',
    str_starts_with($currentPath, '/profile') => 'Hồ sơ',
    str_starts_with($currentPath, '/admin') => 'Quản trị',
    default => $rawTitle,
};
$isSubPage = !in_array($currentPath, ['/learn', '/practice', '/vocab', '/context', '/grammar', '/social', '/store', '/profile', '/admin'], true);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($fullPageTitle) ?></title>
  <!-- Anti-FOUC Dark Mode script -->
  <script>
    (function () {
      try {
        var saved = localStorage.getItem('engplay_theme');
        if (saved === 'dark') {
          document.documentElement.classList.add('dark');
        }
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://cdn.tailwindcss.com">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800;900&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          fontFamily: {
            sans: ['Nunito', 'system-ui', 'sans-serif'],
            display: ['Nunito', 'system-ui', 'sans-serif'],
          },
          colors: {
            ocean: {
              50: '#F0F7FF',
              100: '#E0F2FE',
              200: '#BAE6FD',
              400: '#38BDF8',
              500: '#0EA5E9',
              600: '#0284C7',
              700: '#0369A1',
              900: '#0C4A6E',
              950: '#0B192C',
            }
          }
        }
      }
    };
  </script>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="bg-[#F0F7FF] dark:bg-[#0B192C] text-[#0F2942] dark:text-[#F0F9FF] min-h-screen antialiased overflow-x-hidden">
  <div class="max-w-[1440px] mx-auto flex min-h-screen">
    <!-- Cột 1: Left Sidebar cố định (Desktop >= 1024px) -->
    <?php require app_base_dir() . '/views/partials/sidebar.php'; ?>

    <!-- Vùng bên phải sidebar: Sticky Top Header + (Main + Contextual Right Rail) -->
    <div class="flex-1 min-w-0 flex flex-col">
      <?php require app_base_dir() . '/views/partials/topbar.php'; ?>

      <div class="flex-1 flex items-start gap-6 px-3 sm:px-6 lg:px-7 py-5 pb-24 lg:pb-10">
        <main class="flex-1 min-w-0 <?= $showRightRail ? '' : 'max-w-5xl mx-auto w-full' ?>">
          <?php require app_base_dir() . '/views/partials/flash.php'; ?>
          <?= $content ?>
        </main>

        <?php if ($showRightRail): ?>
          <?php require app_base_dir() . '/views/partials/right-rail.php'; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Mobile Bottom Navigation (< 1024px) -->
  <?php require app_base_dir() . '/views/partials/mobile-nav.php'; ?>

  <!-- Toast Container -->
  <div id="toast-container" class="fixed top-20 right-4 z-50 flex flex-col gap-2 max-w-xs"></div>

  <script src="<?= e(asset('js/app.js')) ?>"></script>
  <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $script): ?>
      <script src="<?= e(asset('js/' . $script)) ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
