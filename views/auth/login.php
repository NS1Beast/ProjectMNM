<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="max-w-md mx-auto rounded-3xl ocean-surface p-6 sm:p-8 space-y-6">
  <div class="text-center space-y-2">
    <div class="flex justify-center"><?= engplay_mascot('w-14 h-14') ?></div>
    <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Đăng nhập <?= e(app_config('name', 'EngPlay')) ?></h1>
    <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Tiếp tục chuỗi ngày học và kho từ vựng của bạn</p>
  </div>

  <a href="<?= e(url('/auth/google')) ?>"
     class="btn-cartoon btn-secondary w-full h-11 rounded-2xl text-sm font-black flex items-center justify-center gap-2">
    <span class="w-5 h-5 rounded-full bg-white text-[#4285F4] flex items-center justify-center font-black">G</span>
    <span>Tiếp tục với Google</span>
  </a>

  <form method="POST" action="<?= e(url('/login')) ?>" class="space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Email</label>
      <input type="email" name="email" required placeholder="ban@example.com"
             class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold">
    </div>
    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Mật khẩu</label>
      <input type="password" name="password" required placeholder="••••••••"
             class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold">
    </div>
    <button type="submit" class="btn-cartoon btn-primary w-full h-11 rounded-2xl text-sm font-black">
      Đăng nhập
    </button>
  </form>

  <p class="text-center text-xs text-[#476582] dark:text-[#94A3B8] font-bold">
    Chưa có tài khoản? <a href="<?= e(url('/register')) ?>" class="text-[#0284C7] dark:text-[#38BDF8] font-black hover:underline">Đăng ký mới</a>
  </p>
</div>
