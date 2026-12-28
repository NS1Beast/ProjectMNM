<?php
require_once app_base_dir() . '/views/partials/icons.php';
// Phân tầng sắc độ Xanh Biển theo cấp độ TOPIK 1 -> TOPIK 4 (không tô cầu vồng)
$unitBannerStyles = [
    'TOPIK 1' => 'bg-[#0EA5E9] border-[#0284C7] shadow-[0_5px_0_#0284C7]',
    'TOPIK 2' => 'bg-[#0284C7] border-[#0369A1] shadow-[0_5px_0_#0369A1]',
    'TOPIK 3' => 'bg-[#0369A1] border-[#0C4A6E] shadow-[0_5px_0_#0C4A6E]',
    'TOPIK 4' => 'bg-[#0C4A6E] border-[#082F49] shadow-[0_5px_0_#082F49]',
    'A1' => 'bg-[#0EA5E9] border-[#0284C7] shadow-[0_5px_0_#0284C7]',
    'A2' => 'bg-[#0284C7] border-[#0369A1] shadow-[0_5px_0_#0369A1]',
    'B1' => 'bg-[#0369A1] border-[#0C4A6E] shadow-[0_5px_0_#0C4A6E]',
    'B2' => 'bg-[#0C4A6E] border-[#082F49] shadow-[0_5px_0_#082F49]',
];
$zigZagOffsets = ['translate-x-0', 'translate-x-10 sm:translate-x-16', '-translate-x-10 sm:-translate-x-16', 'translate-x-0'];
?>
<div class="space-y-7">
  <!-- Thanh header lộ trình gọn 1 hàng -->
  <div class="rounded-3xl ocean-surface px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3 min-w-0">
      <div class="w-10 h-10 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8] shrink-0">
        <?= engplay_icon('learn', 'w-5 h-5') ?>
      </div>
      <div class="min-w-0">
        <h1 class="font-black text-lg sm:text-xl text-[#0F2942] dark:text-[#F0F9FF] leading-tight">Lộ trình Tiếng Hàn TOPIK 1–4</h1>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Chạm vào từng mốc tròn để bắt đầu học · Hoàn toàn miễn phí</p>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <a href="<?= e(url('/placement')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
        <?= engplay_icon('sparkles', 'w-4 h-4 text-[#0284C7] dark:text-[#38BDF8]') ?>
        <span>Kiểm tra đầu vào</span>
      </a>

      <form method="POST" action="<?= e(url('/learn/toggle-free-unlock')) ?>">
        <?= csrf_field() ?>
        <button type="submit" class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap <?= $freeUnlock ? 'btn-primary' : 'btn-soft' ?>">
          <?= engplay_icon($freeUnlock ? 'unlock' : 'lock', 'w-3.5 h-3.5') ?>
          <span>Mở khóa tự do<?= $freeUnlock ? ': Bật' : '' ?></span>
        </button>
      </form>
    </div>
  </div>

  <!-- Các Unit & Đường dẫn Zic-Zac dạng nút tròn Cartoon -->
  <div class="space-y-10">
    <?php
      $firstUnlockedMarked = false;
      foreach ($units as $unit):
        $lv = strtoupper((string) ($unit['cefr_level'] ?? 'TOPIK 1'));
        $bannerCls = $unitBannerStyles[$lv] ?? $unitBannerStyles['TOPIK 1'];
    ?>
      <section class="space-y-6">
        <!-- Unit Banner sắc độ Xanh Biển -->
        <div class="<?= $bannerCls ?> text-white rounded-3xl border-2 px-5 py-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="space-y-1 min-w-0">
            <div class="flex items-center gap-2 text-xs font-extrabold text-sky-100">
              <span class="px-2.5 py-0.5 rounded-full bg-white/20 whitespace-nowrap num-tabular">Chặng <?= (int) $unit['order_index'] ?></span>
              <span class="px-2.5 py-0.5 rounded-full bg-white/20 whitespace-nowrap"><?= e($lv) ?></span>
            </div>
            <h2 class="font-black text-xl sm:text-2xl leading-snug"><?= e($unit['title']) ?></h2>
            <p class="text-xs sm:text-sm text-sky-100 font-semibold"><?= e($unit['subtitle']) ?></p>
          </div>
          <a href="<?= e(url('/units/' . $unit['id'] . '/guidebook')) ?>"
             class="btn-cartoon h-10 px-4 rounded-2xl bg-white/15 hover:bg-white/25 border-2 border-white/40 shadow-[0_3px_0_rgba(12,74,110,0.45)] text-white text-xs font-black whitespace-nowrap shrink-0">
            <?= engplay_icon('book', 'w-4 h-4') ?>
            <span>Sổ tay chặng học</span>
          </a>
        </div>

        <!-- Chuỗi Node tròn zic-zac nối nhau -->
        <div class="relative flex flex-col items-center py-3">
          <!-- Đường nối đứng đứt nét phía sau -->
          <div class="absolute top-6 bottom-6 w-1 border-l-4 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] pointer-events-none" aria-hidden="true"></div>

          <div class="relative z-10 w-full flex flex-col items-center gap-7">
            <?php foreach ($unit['lessons'] as $idx => $lesson):
              $status = (string) ($lesson['status'] ?? 'locked');
              $offset = $zigZagOffsets[$idx % count($zigZagOffsets)];
              $canPlay = $status !== 'locked';
              $isCompleted = $status === 'completed' || $status === 'legendary';
              $isCurrentStart = false;
              if ($status === 'unlocked' && !$firstUnlockedMarked) {
                  $isCurrentStart = true;
                  $firstUnlockedMarked = true;
              }

              $nodeCls = match ($status) {
                  'legendary' => 'path-node-legendary',
                  'completed' => 'path-node-completed',
                  'unlocked'  => 'path-node-active',
                  default     => 'path-node-locked',
              };
              $nodeIcon = match ($status) {
                  'legendary' => engplay_icon('crown', 'w-8 h-8'),
                  'completed' => engplay_icon('check', 'w-8 h-8'),
                  'unlocked'  => engplay_icon('play', 'w-8 h-8'),
                  default     => engplay_icon('lock', 'w-7 h-7'),
              };
              $popoverId = 'node-pop-' . $lesson['id'];
            ?>
              <div class="relative flex flex-col items-center <?= $offset ?>">
                <?php if ($isCurrentStart): ?>
                  <div class="animate-bob mb-2 px-3.5 py-1 rounded-full bg-white dark:bg-[#12263F] border-2 border-[#0284C7] dark:border-[#38BDF8] shadow-[0_3px_0_#BAE6FD] dark:shadow-[0_3px_0_#071120] text-[#0284C7] dark:text-[#38BDF8] text-xs font-black whitespace-nowrap">
                    Bắt đầu ngay
                  </div>
                <?php endif; ?>

                <button type="button"
                        data-popover-toggle="<?= e($popoverId) ?>"
                        class="path-node-cartoon w-20 h-20 rounded-full flex items-center justify-center cursor-pointer <?= $nodeCls ?>"
                        aria-label="<?= e($lesson['title']) ?>">
                  <?= $nodeIcon ?>
                </button>

                <!-- Nhãn tên bài gọn dưới nút tròn -->
                <div class="mt-2 text-center max-w-[200px]">
                  <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($lesson['title']) ?></div>
                  <div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">
                    <?php if ($status === 'legendary'): ?>
                      <span class="text-[#F59E0B]">Huyền thoại</span> · <?= (int) $lesson['best_accuracy'] ?>%
                    <?php elseif ($status === 'completed'): ?>
                      <span class="text-[#10B981]">Hoàn thành</span> · <?= (int) $lesson['best_accuracy'] ?>%
                    <?php elseif ($status === 'unlocked'): ?>
                      <?= (int) $lesson['exercise_count'] ?> câu · +<?= (int) $lesson['xp_reward'] ?> XP
                    <?php else: ?>
                      Đang khóa
                    <?php endif; ?>
                  </div>
                </div>

                <!-- Popover hành động Cartoon khi bấm vào node -->
                <div id="<?= e($popoverId) ?>" data-popover-menu
                     class="hidden mt-3 w-72 sm:w-80 rounded-3xl ocean-surface p-4 text-left space-y-3 z-30 animate-pop">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <div class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($lesson['title']) ?></div>
                      <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] mt-0.5"><?= e($lesson['subtitle']) ?></p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-[11px] font-black num-tabular whitespace-nowrap shrink-0">
                      +<?= (int) $lesson['xp_reward'] ?> XP
                    </span>
                  </div>

                  <?php if ($canPlay): ?>
                    <div class="flex flex-col gap-2">
                      <a href="<?= e(url('/lesson/' . $lesson['id'])) ?>" class="btn-cartoon btn-primary w-full h-11 px-4 rounded-2xl text-sm font-black whitespace-nowrap">
                        <?= engplay_icon('play', 'w-4 h-4') ?>
                        <span><?= $isCompleted ? 'Ôn lại bài học' : 'Bắt đầu học' ?></span>
                      </a>

                      <!-- CHỈ hiện nút Thử thách Legendary khi bài đã hoàn thành -->
                      <?php if ($isCompleted): ?>
                        <a href="<?= e(url('/lesson/' . $lesson['id'] . '?mode=legendary')) ?>" class="btn-cartoon btn-gold w-full h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap">
                          <?= engplay_icon('crown', 'w-4 h-4') ?>
                          <span>Thử thách Huyền thoại</span>
                        </a>
                      <?php endif; ?>
                    </div>
                  <?php else: ?>
                    <div class="p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/80 border border-[#BAE6FD] dark:border-[#1E3A5F] text-xs font-bold text-[#476582] dark:text-[#94A3B8]">
                      Hoàn thành bài trước hoặc bật <strong>Mở khóa tự do</strong> ở thanh trên để vào bài này ngay.
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
</div>
