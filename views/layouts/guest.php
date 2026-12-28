<?php
require_once app_base_dir() . '/views/partials/icons.php';

$appName = (string) app_config('name', 'HanPlay');
$pageTitle = isset($pageTitle) ? ($pageTitle . ' · ' . $appName) : $appName;
$flashes = flash_pull();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle) ?></title>
  <script>
    (function () {
      try {
        if (localStorage.getItem('engplay_theme') === 'dark') {
          document.documentElement.classList.add('dark');
        }
      } catch (e) {}
    })();
  </script>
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
          }
        }
      }
    };
  </script>
  <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="bg-[#F0F7FF] dark:bg-[#0B192C] text-[#0F2942] dark:text-[#F0F9FF] min-h-screen antialiased overflow-x-hidden">
  <header class="sticky top-0 z-30 ocean-topbar backdrop-blur border-b-2">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-3">
      <a href="<?= e(url('/')) ?>" class="flex items-center gap-2.5 font-black text-2xl text-[#0284C7] dark:text-[#38BDF8] whitespace-nowrap">
        <?= engplay_mascot('w-10 h-10') ?>
        <span><?= e($appName) ?></span>
      </a>
      <div class="flex items-center gap-2">
        <button type="button" data-theme-toggle class="btn-cartoon btn-secondary h-9 w-9 rounded-2xl text-[#0284C7] dark:text-[#38BDF8]" aria-label="Đổi chế độ Sáng/Tối">
          <span data-icon-sun class="hidden"><?= engplay_icon('sun', 'w-4 h-4') ?></span>
          <span data-icon-moon><?= engplay_icon('moon', 'w-4 h-4') ?></span>
        </button>
        <a href="<?= e(url('/login')) ?>" class="btn-cartoon btn-secondary h-9 px-4 rounded-2xl text-sm font-extrabold whitespace-nowrap">Đăng nhập</a>
        <a href="<?= e(url('/register')) ?>" class="btn-cartoon btn-primary h-9 px-4 rounded-2xl text-sm font-extrabold whitespace-nowrap">Bắt đầu</a>
      </div>
    </div>
  </header>

  <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
    <?php require app_base_dir() . '/views/partials/flash.php'; ?>
    <?= $content ?>
  </main>

  <div id="toast-container" class="fixed top-20 right-4 z-50 flex flex-col gap-2 max-w-xs"></div>
  <script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
