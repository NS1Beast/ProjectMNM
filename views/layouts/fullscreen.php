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
  <?php require app_base_dir() . '/views/partials/flash.php'; ?>
  <?= $content ?>
  <div id="toast-container" class="fixed top-4 right-4 z-50 flex flex-col gap-2 max-w-xs"></div>
  <script src="<?= e(asset('js/app.js')) ?>"></script>
  <?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
    <?php foreach ($extraScripts as $script): ?>
      <script src="<?= e(asset('js/' . $script)) ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
