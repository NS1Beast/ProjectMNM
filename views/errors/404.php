<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="max-w-lg mx-auto text-center py-16 space-y-4">
  <div class="w-16 h-16 mx-auto rounded-3xl ocean-subtle flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8]">
    <?= engplay_icon('compass', 'w-9 h-9') ?>
  </div>
  <h1 class="font-black text-3xl text-[#0F2942] dark:text-[#F0F9FF]">Không tìm thấy trang này</h1>
  <p class="text-[#476582] dark:text-[#94A3B8] font-semibold">Đường dẫn bạn truy cập không tồn tại hoặc đã được di chuyển.</p>
  <a href="<?= e(url('/learn')) ?>" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">
    Quay về Lộ trình học
  </a>
</div>
