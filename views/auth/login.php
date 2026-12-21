<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="max-w-md mx-auto rounded-3xl ocean-surface p-6 sm:p-8 space-y-6">
  <div class="text-center space-y-2">
    <div class="flex justify-center"><?= engplay_mascot('w-14 h-14') ?></div>
    <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Đăng nhập <?= e(app_config('name', 'EngPlay')) ?></h1>
    <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Tiếp tục chuỗi ngày học và kho từ vựng của bạn</p>
  </div>

  <div class="p-4 rounded-2xl ocean-subtle space-y-2.5">
    <div class="text-xs font-black text-[#0369A1] dark:text-[#7DD3FC]">Đăng nhập nhanh (Dữ liệu mẫu)</div>
    <div class="grid grid-cols-2 gap-2.5">
      <form method="POST" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="demo_user_id" value="u-learner-001">
        <button type="submit" class="btn-cartoon btn-primary w-full flex-col py-2.5 px-3 rounded-2xl text-xs font-black">
          <span>Học viên mẫu</span>
          <span class="text-[11px] font-bold opacity-90">Minh Anh (A2)</span>
        </button>
      </form>
      <form method="POST" action="<?= e(url('/login')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="demo_user_id" value="u-admin-001">
        <button type="submit" class="btn-cartoon btn-secondary w-full flex-col py-2.5 px-3 rounded-2xl text-xs font-black">
          <span>Quản trị viên</span>
          <span class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8]">Admin CMS</span>
        </button>
      </form>
    </div>
  </div>

  <form method="POST" action="<?= e(url('/login')) ?>" class="space-y-4">
    <?= csrf_field() ?>
    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Email</label>
      <input type="email" name="email" required placeholder="learner@engplay.local"
             class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold">
    </div>
    <div>
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Mật khẩu</label>
      <input type="password" name="password" required placeholder="123456"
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
