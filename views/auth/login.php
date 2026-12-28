<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<?php
$googleEnabled = !empty($googleOAuthEnabled);
$googleSvg = '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">'
    . '<path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64Z"/>'
    . '<path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.71-4.94H1.3v3.09A12 12 0 0 0 12 24Z"/>'
    . '<path fill="#FBBC05" d="M5.29 14.3A7.22 7.22 0 0 1 4.91 12c0-.8.14-1.57.38-2.3V6.61H1.3A12 12 0 0 0 0 12c0 1.94.46 3.77 1.3 5.39l3.99-3.09Z"/>'
    . '<path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.3 6.61l3.99 3.09c.94-2.83 3.59-4.94 6.71-4.94Z"/>'
    . '</svg>';
?>
<div class="max-w-md mx-auto rounded-3xl ocean-surface p-6 sm:p-8 space-y-5">
  <div class="text-center space-y-2">
    <div class="flex justify-center"><?= engplay_mascot('w-14 h-14') ?></div>
    <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Đăng nhập <?= e(app_config('name', 'HanPlay')) ?></h1>
    <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Tiếp tục chuỗi ngày học và kho từ vựng của bạn</p>
  </div>

  <?php if ($googleEnabled): ?>
    <a href="<?= e(url('/auth/google')) ?>"
       class="btn-cartoon btn-secondary w-full h-11 rounded-2xl text-sm font-black flex items-center justify-center gap-2.5">
      <?= $googleSvg ?>
      <span>Tiếp tục với Google</span>
    </a>

    <div class="flex items-center gap-3">
      <div class="h-px flex-1 bg-[#BAE6FD] dark:bg-[#1E3A5F]"></div>
      <span class="text-xs font-extrabold text-[#64748B] dark:text-[#94A3B8] whitespace-nowrap">hoặc bằng email</span>
      <div class="h-px flex-1 bg-[#BAE6FD] dark:bg-[#1E3A5F]"></div>
    </div>
  <?php else: ?>
    <div class="rounded-2xl border-2 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] bg-[#F0F7FF] dark:bg-[#0E1F36] px-4 py-3 flex items-center justify-between gap-3">
      <div class="flex items-center gap-2.5 min-w-0">
        <span class="opacity-60"><?= $googleSvg ?></span>
        <div class="text-left min-w-0">
          <div class="text-xs font-black text-[#476582] dark:text-[#94A3B8]">Đăng nhập bằng Google</div>
          <div class="text-[11px] font-semibold text-[#64748B] dark:text-[#64748B] truncate">Chưa bật trên Supabase Provider</div>
        </div>
      </div>
      <span class="text-[10px] font-black px-2 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#38BDF8] whitespace-nowrap">Sẵn sàng</span>
    </div>
  <?php endif; ?>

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
