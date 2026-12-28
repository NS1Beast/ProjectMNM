<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="max-w-md mx-auto rounded-3xl ocean-surface p-6 sm:p-8 space-y-6">
  <div class="text-center space-y-2">
    <div class="flex justify-center"><?= engplay_mascot('w-14 h-14') ?></div>
    <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Tạo tài khoản miễn phí</h1>
    <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Học tiếng Hàn TOPIK 1–4 và tạo bộ từ cá nhân không giới hạn</p>
  </div>

  <form method="POST" action="<?= e(url('/register')) ?>" class="space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Họ và tên</label>
      <input type="text" name="name" required placeholder="Nguyễn Văn An"
             class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold">
    </div>
    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Email</label>
      <input type="email" name="email" required placeholder="ban@example.com"
             class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold">
    </div>
    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Mật khẩu (từ 6 ký tự)</label>
      <input type="password" name="password" required minlength="6" placeholder="••••••••"
             class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold">
    </div>
    <button type="submit" class="btn-cartoon btn-primary w-full h-11 rounded-2xl text-sm font-black">
      Tạo tài khoản &amp; Làm Placement Test
    </button>
  </form>

  <p class="text-center text-xs text-[#476582] dark:text-[#94A3B8] font-bold">
    Đã có tài khoản? <a href="<?= e(url('/login')) ?>" class="text-[#0284C7] dark:text-[#38BDF8] font-black hover:underline">Đăng nhập</a>
  </p>
</div>
