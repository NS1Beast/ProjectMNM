<?php
require_once app_base_dir() . '/views/partials/icons.php';
$unitBannerStyles = [
    'TOPIK 1' => 'bg-[#0EA5E9] border-[#0284C7] shadow-[0_5px_0_#0284C7]',
    'TOPIK 2' => 'bg-[#0284C7] border-[#0369A1] shadow-[0_5px_0_#0369A1]',
    'TOPIK 3' => 'bg-[#0369A1] border-[#0C4A6E] shadow-[0_5px_0_#0C4A6E]',
    'TOPIK 4' => 'bg-[#0C4A6E] border-[#082F49] shadow-[0_5px_0_#082F49]',
    'TOPIK 5' => 'bg-[#082F49] border-[#041C2C] shadow-[0_5px_0_#041C2C]',
];
$zigZagOffsets = ['translate-x-0', 'translate-x-10 sm:translate-x-14', 'translate-x-0', '-translate-x-10 sm:-translate-x-14', 'translate-x-0'];
$activeStat = $chapters[$activeChapter] ?? ['completed' => 0, 'total' => 50];
$chPct = ($activeStat['total'] > 0) ? (int) round(($activeStat['completed'] / $activeStat['total']) * 100) : 0;
?>
<div class="space-y-6">
  <!-- Thanh header lộ trình gọn 1 hàng -->
  <div class="rounded-3xl ocean-surface px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3 min-w-0">
      <div class="w-10 h-10 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-[#0284C7] dark:text-[#38BDF8] shrink-0">
        <?= engplay_icon('learn', 'w-5 h-5') ?>
      </div>
      <div class="min-w-0">
        <h1 class="font-black text-lg sm:text-xl text-[#0F2942] dark:text-[#F0F9FF] leading-tight">Lộ trình Tiếng Hàn · 10 Chương</h1>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] num-tabular">
          <?= (int) ($totalUnitsAll ?? 100) ?> chủ đề · <?= (int) ($totalLessonsAll ?? 500) ?> bài học từ Hangul cơ bản đến TOPIK II
        </p>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
      <a href="<?= e(url('/placement')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
        <?= engplay_icon('sparkles', 'w-4 h-4 text-[#0284C7] dark:text-[#38BDF8]') ?>
        <span>Kiểm tra đầu vào</span>
      </a>

      <form method="POST" action="<?= e(url('/learn/toggle-free-unlock')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="chapter" value="<?= (int) $activeChapter ?>">
        <button type="submit" class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap <?= $freeUnlock ? 'btn-primary' : 'btn-soft' ?>">
          <?= engplay_icon($freeUnlock ? 'unlock' : 'lock', 'w-3.5 h-3.5') ?>
          <span>Mở khóa tự do<?= $freeUnlock ? ': Bật' : '' ?></span>
        </button>
      </form>
    </div>
  </div>

  <!-- Thanh chọn 10 Chương (Duolingo Section Switcher) -->
  <div class="rounded-3xl ocean-surface p-3.5 space-y-2.5">
    <div class="flex items-center justify-between px-1">
      <span class="text-xs font-black text-[#476582] dark:text-[#94A3B8] uppercase tracking-wide">Chọn Chương học (1 → 10)</span>
      <span class="text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] num-tabular">
        Đang xem: Chương <?= (int) $activeChapter ?> / 10
      </span>
    </div>
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
      <?php foreach ($chapters as $cNum => $cInfo):
        $meta = $cInfo['meta'];
        $isAct = ((int) $cNum === (int) $activeChapter);
        $btnCls = $isAct
            ? 'bg-[#0284C7] text-white border-[#0369A1] shadow-[0_3px_0_#0369A1]'
            : 'bg-[#F0F7FF] dark:bg-[#0B192C]/70 text-[#0F2942] dark:text-[#F0F9FF] border-[#BAE6FD] dark:border-[#1E3A5F] hover:bg-[#E0F2FE] dark:hover:bg-[#1B3657]';
      ?>
        <a href="<?= e(url('/learn?chapter=' . (int) $cNum)) ?>"
           class="px-3 py-2 rounded-2xl border-2 transition flex flex-col gap-0.5 <?= $btnCls ?>">
          <div class="flex items-center justify-between gap-1">
            <span class="text-xs font-black whitespace-nowrap num-tabular"><?= e($meta['emoji']) ?> Ch.<?= (int) $cNum ?></span>
            <span class="text-[10px] font-black px-1.5 py-0.2 rounded-full <?= $isAct ? 'bg-white/20 text-white' : 'bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#38BDF8]' ?> whitespace-nowrap">
              <?= e($meta['cefr_level']) ?>
            </span>
          </div>
          <div class="text-[11px] font-extrabold truncate"><?= e($meta['short_title']) ?></div>
          <div class="text-[10px] font-bold num-tabular <?= $isAct ? 'text-sky-100' : 'text-[#476582] dark:text-[#94A3B8]' ?>">
            <?= (int) $cInfo['completed'] ?>/<?= (int) $cInfo['total'] ?> bài · <?= (int) $meta['questions_per_lesson'] ?> câu/bài
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Banner tổng quan Chương đang mở + Thanh nhảy nhanh 10 Chủ đề -->
  <div class="rounded-3xl ocean-surface p-4 sm:p-5 space-y-3.5">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="space-y-1 min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
          <span class="px-2.5 py-0.5 rounded-full bg-[#0284C7] text-white text-xs font-black num-tabular">Chương <?= (int) $activeChapter ?> / 10</span>
          <?= engplay_cefr_pill((string) ($activeChapterMeta['cefr_level'] ?? 'TOPIK 1')) ?>
          <span class="px-2.5 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#38BDF8] text-xs font-extrabold num-tabular">
            10 chủ đề · 50 bài · <?= (int) ($activeChapterMeta['questions_per_lesson'] ?? 5) ?> câu/bài
          </span>
        </div>
        <h2 class="font-black text-xl text-[#0F2942] dark:text-[#F0F9FF]"><?= e($activeChapterMeta['emoji'] ?? '📘') ?> <?= e($activeChapterMeta['title'] ?? '') ?></h2>
        <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]"><?= e($activeChapterMeta['subtitle'] ?? '') ?></p>
      </div>
      <div class="text-right shrink-0">
        <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Tiến độ chương</div>
        <div class="font-black text-2xl text-[#0284C7] dark:text-[#38BDF8] num-tabular"><?= $chPct ?>%</div>
      </div>
    </div>

    <div class="w-full h-2.5 rounded-full progress-track overflow-hidden">
      <div class="h-full bg-[#0284C7] dark:bg-[#38BDF8] rounded-full transition-all" style="width: <?= max(2, $chPct) ?>%"></div>
    </div>

    <!-- Nhảy nhanh tới Chủ đề 1..10 trong Chương -->
    <div class="flex flex-wrap items-center gap-1.5 pt-1">
      <span class="text-[11px] font-black text-[#476582] dark:text-[#94A3B8] mr-1">Nhảy nhanh:</span>
      <?php foreach ($units as $uNav): ?>
        <a href="#unit-card-<?= e($uNav['id']) ?>"
           class="px-2.5 py-1 rounded-xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 hover:bg-[#E0F2FE] dark:hover:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[11px] font-extrabold text-[#0369A1] dark:text-[#38BDF8] whitespace-nowrap num-tabular transition">
          CĐ <?= (int) $uNav['topic_index_in_chapter'] ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- 10 Chủ đề (Units) & 5 Bài học zic-zac trong Chương đang chọn -->
  <div class="space-y-9">
    <?php
      $firstUnlockedMarked = false;
      foreach ($units as $unit):
        $lv = strtoupper((string) ($unit['cefr_level'] ?? 'TOPIK 1'));
        $bannerCls = $unitBannerStyles[$lv] ?? $unitBannerStyles['TOPIK 1'];
    ?>
      <section id="unit-card-<?= e($unit['id']) ?>" class="space-y-5 scroll-mt-20">
        <!-- Unit Banner -->
        <div class="<?= $bannerCls ?> text-white rounded-3xl border-2 px-5 py-4 sm:px-6 sm:py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2 text-xs font-extrabold text-sky-100">
              <span class="px-2.5 py-0.5 rounded-full bg-white/20 whitespace-nowrap num-tabular">
                Chủ đề <?= (int) $unit['topic_index_in_chapter'] ?>/10
              </span>
              <span class="px-2.5 py-0.5 rounded-full bg-white/20 whitespace-nowrap"><?= e($lv) ?></span>
              <span class="px-2.5 py-0.5 rounded-full bg-white/15 whitespace-nowrap num-tabular">
                <?= (int) $unit['completed_count'] ?>/<?= (int) $unit['total_count'] ?> bài
              </span>
            </div>
            <h3 class="font-black text-lg sm:text-xl leading-snug"><?= e($unit['emoji'] ?? '📘') ?> <?= e($unit['title']) ?></h3>
            <p class="text-xs sm:text-sm text-sky-100 font-semibold"><?= e($unit['subtitle']) ?></p>
          </div>
          <a href="<?= e(url('/units/' . $unit['id'] . '/guidebook')) ?>"
             class="btn-cartoon h-10 px-4 rounded-2xl bg-white/15 hover:bg-white/25 border-2 border-white/40 shadow-[0_3px_0_rgba(12,74,110,0.45)] text-white text-xs font-black whitespace-nowrap shrink-0">
            <?= engplay_icon('book', 'w-4 h-4') ?>
            <span>Sổ tay chủ đề</span>
          </a>
        </div>

        <!-- 5 Node tròn zic-zac nối nhau -->
        <div class="relative flex flex-col items-center py-2">
          <div class="absolute top-6 bottom-6 w-1 border-l-4 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] pointer-events-none" aria-hidden="true"></div>

          <div class="relative z-10 w-full flex flex-col items-center gap-6">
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
                  'legendary' => engplay_icon('crown', 'w-7 h-7'),
                  'completed' => engplay_icon('check', 'w-7 h-7'),
                  'unlocked'  => engplay_icon('play', 'w-7 h-7'),
                  default     => engplay_icon('lock', 'w-6 h-6'),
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
                        class="path-node-cartoon w-[72px] h-[72px] rounded-full flex items-center justify-center cursor-pointer <?= $nodeCls ?>"
                        aria-label="<?= e($lesson['title']) ?>">
                  <?= $nodeIcon ?>
                </button>

                <div class="mt-1.5 text-center max-w-[230px]">
                  <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($lesson['title']) ?></div>
                  <div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">
                    <?php if ($status === 'legendary'): ?>
                      <span class="text-[#F59E0B]">Huyền thoại</span> · <?= (int) $lesson['best_accuracy'] ?>%
                    <?php elseif ($status === 'completed'): ?>
                      <span class="text-[#10B981]">Hoàn thành</span> · <?= (int) $lesson['best_accuracy'] ?>%
                    <?php elseif ($status === 'unlocked'): ?>
                      <?= (int) $lesson['exercise_count'] ?> câu · +<?= (int) $lesson['xp_reward'] ?> XP
                    <?php else: ?>
                      <?= (int) $lesson['exercise_count'] ?> câu · Đang khóa
                    <?php endif; ?>
                  </div>
                </div>

                <!-- Popover hành động Cartoon -->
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

  <!-- Điều hướng sang Chương trước / Chương tiếp theo -->
  <div class="flex items-center justify-between gap-3 pt-2">
    <?php if ($activeChapter > 1): ?>
      <a href="<?= e(url('/learn?chapter=' . ($activeChapter - 1))) ?>" class="btn-cartoon btn-secondary h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap">
        <?= engplay_icon('arrow-left', 'w-4 h-4') ?>
        <span>Chương <?= (int) ($activeChapter - 1) ?></span>
      </a>
    <?php else: ?>
      <span></span>
    <?php endif; ?>

    <?php if ($activeChapter < 10): ?>
      <a href="<?= e(url('/learn?chapter=' . ($activeChapter + 1))) ?>" class="btn-cartoon btn-primary h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap">
        <span>Sang Chương <?= (int) ($activeChapter + 1) ?></span>
        <?= engplay_icon('arrow-right', 'w-4 h-4') ?>
      </a>
    <?php endif; ?>
  </div>
</div>
