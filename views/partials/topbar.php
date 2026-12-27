<?php
$isAdmin = ($user['role'] ?? 'learner') === 'admin';
?>
<header class="sticky top-0 z-30 h-16 ocean-topbar backdrop-blur border-b-2 px-3 sm:px-6 lg:px-7 flex items-center justify-between gap-2">
  <!-- Trái: Logo trên Mobile + Tên trang / Breadcrumb -->
  <div class="flex items-center gap-2.5 min-w-0">
    <a href="<?= e(url('/learn')) ?>" class="lg:hidden flex items-center gap-1.5 font-black text-lg text-[#0284C7] dark:text-[#38BDF8] shrink-0">
      <?= engplay_mascot('w-8 h-8') ?>
      <span class="hidden sm:inline"><?= e($appName) ?></span>
    </a>

    <div class="hidden lg:flex items-center gap-2 min-w-0">
      <span class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF] whitespace-nowrap"><?= e($headerTitle) ?></span>
      <?php if ($isSubPage && $rawTitle !== $headerTitle): ?>
        <span class="text-[#94A3B8]">/</span>
        <span class="text-sm font-bold text-[#476582] dark:text-[#94A3B8] truncate max-w-[260px]"><?= e($rawTitle) ?></span>
      <?php endif; ?>
    </div>
  </div>

  <!-- Phải: 3 chip chỉ số + CEFR pill + Sáng/Tối + Popover Dev + Menu phụ mobile -->
  <?php if ($user): ?>
    <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
      <!-- Chip Streak -->
      <span class="inline-flex items-center gap-1 h-9 px-2.5 rounded-full bg-white dark:bg-[#12263F] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] text-xs font-black text-[#0F2942] dark:text-[#F0F9FF] num-tabular whitespace-nowrap" title="Chuỗi ngày học liên tiếp">
        <span class="text-[#F97316]"><?= engplay_icon('flame', 'w-4 h-4') ?></span>
        <span><?= (int) ($user['streak_days'] ?? 0) ?></span>
      </span>

      <!-- Chip Freeze (ẩn trên màn siêu nhỏ < 430px để không chật ở 375px) -->
      <span class="hidden sm:inline-flex items-center gap-1 h-9 px-2.5 rounded-full bg-white dark:bg-[#12263F] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] text-xs font-black text-[#0F2942] dark:text-[#F0F9FF] num-tabular whitespace-nowrap" title="Đóng băng chuỗi ngày học miễn phí">
        <span class="text-[#0EA5E9]"><?= engplay_icon('snowflake', 'w-4 h-4') ?></span>
        <span><?= (int) ($user['streak_freezes'] ?? 0) ?></span>
      </span>

      <!-- Chip XP -->
      <span class="inline-flex items-center gap-1 h-9 px-2.5 rounded-full bg-white dark:bg-[#12263F] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] text-xs font-black text-[#0F2942] dark:text-[#F0F9FF] num-tabular whitespace-nowrap" title="Tổng điểm kinh nghiệm">
        <span class="text-[#0284C7] dark:text-[#38BDF8]"><?= engplay_icon('bolt', 'w-4 h-4') ?></span>
        <span><?= (int) ($user['xp_total'] ?? 0) ?> <span class="hidden sm:inline">XP</span></span>
      </span>

      <!-- Pill CEFR 0-160 -->
      <a href="<?= e(url('/profile')) ?>" class="hidden md:inline-flex items-center gap-1.5 h-9 px-3 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#0284C7] dark:border-[#38BDF8] text-xs font-black text-[#0369A1] dark:text-[#7DD3FC] num-tabular whitespace-nowrap hover:brightness-95 transition" title="Điểm tiến độ EngPlay (0–160)">
        <span><?= e($cefrBand['level']) ?></span>
        <span class="opacity-50">·</span>
        <span><?= $cefrScore ?>/160</span>
      </a>

      <!-- Toggle Sáng / Tối Cartoon -->
      <button type="button" data-theme-toggle class="btn-cartoon btn-secondary h-9 w-9 sm:w-auto sm:px-3 rounded-2xl text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] whitespace-nowrap" aria-label="Chuyển Sáng / Tối">
        <span data-icon-sun class="hidden text-[#F59E0B]"><?= engplay_icon('sun', 'w-4 h-4') ?></span>
        <span data-icon-moon class="text-[#0284C7]"><?= engplay_icon('moon', 'w-4 h-4') ?></span>
        <span data-theme-label class="hidden md:inline text-[#0F2942] dark:text-[#F0F9FF]">Tối</span>
      </button>

      <!-- Nút Dev nhỏ mở Popover (Đổi Role & Khôi phục dữ liệu mẫu) -->
      <div class="relative">
        <button type="button" data-popover-toggle="dev-popover" class="btn-cartoon btn-soft h-9 px-2.5 sm:px-3 rounded-2xl text-xs font-black whitespace-nowrap" title="Công cụ kiểm thử nhanh">
          <?= engplay_icon('wrench', 'w-3.5 h-3.5') ?>
          <span>Kiểm thử</span>
        </button>

        <div id="dev-popover" data-popover-menu class="hidden absolute right-0 mt-2 w-64 rounded-3xl ocean-surface p-3.5 space-y-2.5 z-50 animate-pop">
          <div class="flex items-center justify-between px-1">
            <span class="text-xs font-black text-[#476582] dark:text-[#94A3B8]">Tiện ích kiểm thử</span>
            <span class="px-2 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[10px] font-black text-[#0369A1] dark:text-[#7DD3FC] whitespace-nowrap">
              <?= $isAdmin ? 'Quản trị viên' : 'Học viên' ?>
            </span>
          </div>

          <?php $isCloud = \App\Repositories\RepositoryFactory::isCloudDriver(); ?>
          <div class="flex items-center justify-between px-2.5 py-1.5 rounded-xl border <?= $isCloud ? 'bg-emerald-50 dark:bg-emerald-950/40 border-[#10B981]/50 text-[#10B981]' : 'bg-[#F0F7FF] dark:bg-[#0B192C] border-[#BAE6FD] dark:border-[#1E3A5F] text-[#476582] dark:text-[#94A3B8]' ?> text-[11px] font-extrabold">
            <span>Nguồn dữ liệu:</span>
            <span><?= e(\App\Repositories\RepositoryFactory::driverLabel()) ?></span>
          </div>

          <form method="POST" action="<?= e(url('/switch-role')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= e($currentPath) ?>">
            <button type="submit" class="btn-cartoon btn-primary w-full h-9 px-3 rounded-2xl text-xs font-black whitespace-nowrap">
              <?= engplay_icon('admin', 'w-4 h-4') ?>
              <span>Đổi sang <?= $isAdmin ? 'Học viên' : 'Quản trị viên' ?></span>
            </button>
          </form>

          <form method="POST" action="<?= e(url('/reset-data')) ?>" onsubmit="return confirm('Khôi phục toàn bộ dữ liệu mẫu ban đầu?');">
            <?= csrf_field() ?>
            <input type="hidden" name="redirect" value="<?= e($currentPath) ?>">
            <button type="submit" class="btn-cartoon btn-secondary w-full h-9 px-3 rounded-2xl text-xs font-extrabold text-[#EF4444] whitespace-nowrap">
              <?= engplay_icon('refresh', 'w-4 h-4') ?>
              <span>Khôi phục dữ liệu mẫu</span>
            </button>
          </form>
        </div>
      </div>

      <!-- Menu phụ trên Mobile (< lg) chứa Ngữ pháp, Xếp hạng, Quản trị -->
      <div class="relative mobile-only lg:hidden">
        <button type="button" data-popover-toggle="mobile-more-popover" class="btn-cartoon btn-secondary h-9 w-9 rounded-2xl text-[#0F2942] dark:text-[#F0F9FF]" aria-label="Menu mở rộng">
          <?= engplay_icon('menu', 'w-4 h-4') ?>
        </button>

        <div id="mobile-more-popover" data-popover-menu class="hidden absolute right-0 mt-2 w-52 rounded-3xl ocean-surface p-2.5 space-y-1 z-50 animate-pop">
          <a href="<?= e(url('/grammar')) ?>" class="flex items-center gap-2.5 px-3 h-10 rounded-2xl text-sm font-extrabold hover:bg-[#E0F2FE] dark:hover:bg-[#1B3657]">
            <span class="text-[#0284C7] dark:text-[#38BDF8]"><?= engplay_icon('grammar', 'w-4 h-4') ?></span>
            <span>Ngữ pháp</span>
          </a>
          <a href="<?= e(url('/social')) ?>" class="flex items-center gap-2.5 px-3 h-10 rounded-2xl text-sm font-extrabold hover:bg-[#E0F2FE] dark:hover:bg-[#1B3657]">
            <span class="text-[#0284C7] dark:text-[#38BDF8]"><?= engplay_icon('social', 'w-4 h-4') ?></span>
            <span>Xếp hạng</span>
          </a>
          <?php if ($isAdmin): ?>
            <a href="<?= e(url('/admin')) ?>" class="flex items-center gap-2.5 px-3 h-10 rounded-2xl text-sm font-extrabold hover:bg-[#E0F2FE] dark:hover:bg-[#1B3657]">
              <span class="text-[#0284C7] dark:text-[#38BDF8]"><?= engplay_icon('admin', 'w-4 h-4') ?></span>
              <span>Quản trị</span>
            </a>
          <?php endif; ?>
          <div class="pt-1 mt-1 border-t border-[#BAE6FD] dark:border-[#1E3A5F]">
            <form method="POST" action="<?= e(url('/logout')) ?>">
              <?= csrf_field() ?>
              <button type="submit" class="w-full flex items-center gap-2.5 px-3 h-9 rounded-2xl text-xs font-extrabold text-[#EF4444] hover:bg-red-50 dark:hover:bg-red-950/40">
                <?= engplay_icon('logout', 'w-4 h-4') ?>
                <span>Đăng xuất</span>
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</header>
