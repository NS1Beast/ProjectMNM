<?php
require_once app_base_dir() . '/views/partials/icons.php';
$activeTab = (($_GET['tab'] ?? 'league') === 'friends') ? 'friends' : 'league';
$quests = is_array($user['daily_quests'] ?? null) ? $user['daily_quests'] : [];
?>
<div class="space-y-6">
  <!-- Header & 2 Tab gọn -->
  <div class="rounded-3xl ocean-surface p-5 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="space-y-0.5">
        <h1 class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF]">Xếp hạng &amp; Bạn bè</h1>
        <p class="text-xs sm:text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Thi đua tuần nhẹ nhàng, giữ chuỗi cùng bạn và hoàn thành nhiệm vụ mỗi ngày.</p>
      </div>
      <form method="POST" action="<?= e(url('/social/toggle-league')) ?>" class="shrink-0">
        <?= csrf_field() ?>
        <button type="submit" class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap <?= $leagueOptIn ? 'btn-secondary' : 'btn-primary' ?>">
          <?= $leagueOptIn ? 'Đang tham gia Giải đấu' : 'Tham gia lại Giải đấu' ?>
        </button>
      </form>
    </div>

    <div class="flex flex-nowrap gap-2">
      <a href="<?= e(url('/social?tab=league')) ?>" class="btn-cartoon h-10 px-4 rounded-2xl text-xs sm:text-sm font-black whitespace-nowrap <?= $activeTab === 'league' ? 'btn-primary' : 'btn-secondary' ?>">
        <?= engplay_icon('social', 'w-4 h-4') ?>
        <span>Bảng xếp hạng</span>
      </a>
      <a href="<?= e(url('/social?tab=friends')) ?>" class="btn-cartoon h-10 px-4 rounded-2xl text-xs sm:text-sm font-black whitespace-nowrap <?= $activeTab === 'friends' ? 'btn-primary' : 'btn-secondary' ?>">
        <?= engplay_icon('users', 'w-4 h-4') ?>
        <span>Bạn bè &amp; Nhiệm vụ</span>
      </a>
    </div>
  </div>

  <?php if ($activeTab === 'league'): ?>
    <!-- TAB 1: BẢNG XẾP HẠNG -->
    <section id="league" class="rounded-3xl ocean-surface p-5 space-y-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">10 Hạng đấu tuần</h2>
        <?php if (!empty($tournament['active'])): ?>
          <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#0284C7] dark:border-[#38BDF8] text-[#0369A1] dark:text-[#7DD3FC] text-xs font-black num-tabular whitespace-nowrap">
            <span class="text-[#F59E0B]"><?= engplay_icon('crown', 'w-3.5 h-3.5') ?></span>
            <span>Giải đấu Kim Cương · Vòng <?= (int) ($tournament['current_round'] ?? 2) ?>/<?= (int) ($tournament['total_rounds'] ?? 3) ?></span>
          </span>
        <?php endif; ?>
      </div>

      <!-- Thanh 10 hạng đấu cuộn ngang gọn trên 1 hàng -->
      <div class="flex flex-nowrap gap-2 overflow-x-auto no-scrollbar pb-1">
        <?php foreach ($tiers as $t):
          $isCurrent = $t['code'] === $currentTierCode;
        ?>
          <div class="shrink-0 w-24 p-2.5 rounded-2xl border-2 text-center transition <?= $isCurrent ? 'bg-[#E0F2FE] dark:bg-[#1B3657] border-[#0284C7] dark:border-[#38BDF8] shadow-[0_3px_0_#BAE6FD] dark:shadow-[0_3px_0_#071120]' : 'bg-[#F0F7FF] dark:bg-[#0B192C]/60 border-[#BAE6FD] dark:border-[#1E3A5F] opacity-75' ?>">
            <div class="w-7 h-7 mx-auto rounded-full flex items-center justify-center <?= $isCurrent ? 'bg-[#0284C7] text-white' : 'bg-white dark:bg-[#12263F] text-[#0284C7] dark:text-[#38BDF8]' ?>">
              <?= engplay_icon($isCurrent ? 'crown' : 'star', 'w-4 h-4') ?>
            </div>
            <div class="text-[11px] font-black text-[#0F2942] dark:text-[#F0F9FF] mt-1 truncate"><?= e($t['name'] ?? $t['code']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- 3 vòng Tournament -->
      <?php if (!empty($tournament['round_names'])): ?>
        <div class="grid sm:grid-cols-3 gap-2.5">
          <?php foreach ($tournament['round_names'] as $idx => $rName):
            $rNum = $idx + 1;
            $curR = (int) ($tournament['current_round'] ?? 2);
            $stCls = $rNum < $curR
                ? 'bg-[#E0F2FE]/70 dark:bg-[#1B3657]/60 border-[#10B981] text-[#0F2942] dark:text-[#F0F9FF]'
                : ($rNum === $curR
                    ? 'bg-[#0284C7] border-[#0369A1] text-white'
                    : 'bg-[#F0F7FF] dark:bg-[#0B192C]/60 border-[#BAE6FD] dark:border-[#1E3A5F] text-[#476582] dark:text-[#94A3B8]');
          ?>
            <div class="px-3.5 py-2.5 rounded-2xl border-2 text-xs font-black flex items-center gap-2 <?= $stCls ?>">
              <?php if ($rNum < $curR): ?>
                <span class="text-[#10B981]"><?= engplay_icon('check', 'w-4 h-4') ?></span>
              <?php elseif ($rNum === $curR): ?>
                <span class="text-[#F59E0B]"><?= engplay_icon('flame', 'w-4 h-4') ?></span>
              <?php else: ?>
                <span><?= engplay_icon('lock', 'w-4 h-4') ?></span>
              <?php endif; ?>
              <span class="truncate"><?= e($rName) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Danh sách xếp hạng -->
      <?php if (!$leagueOptIn): ?>
        <div class="p-8 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] text-center space-y-2">
          <div class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Bạn đang tạm ẩn khỏi Bảng xếp hạng</div>
          <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Chuỗi ngày học, điểm XP và Nhiệm vụ hằng ngày của bạn vẫn hoạt động hoàn toàn bình thường.</p>
        </div>
      <?php elseif (empty($leagueMembers)): ?>
        <div class="p-8 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] text-center space-y-2">
          <div class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Chưa có học viên nào trên bảng xếp hạng tuần này</div>
          <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Hoàn thành bài học đầu tiên để ghi tên bạn lên bảng xếp hạng nhé!</p>
        </div>
      <?php else: ?>
        <div class="space-y-2">
          <?php foreach ($leagueMembers as $idx => $m):
            $rank = $idx + 1;
            $isSelf = !empty($m['is_self']);
            $inTopZone = $rank <= (int) ($tournament['top_advance_count'] ?? 5);
          ?>
            <div class="px-4 py-3 rounded-2xl border-2 flex items-center justify-between gap-3 <?= $isSelf ? 'bg-[#E0F2FE] dark:bg-[#1B3657] border-[#0284C7] dark:border-[#38BDF8]' : 'bg-[#F0F7FF]/60 dark:bg-[#0B192C]/50 border-[#BAE6FD] dark:border-[#1E3A5F]' ?>">
              <div class="flex items-center gap-3 min-w-0">
                <span class="w-7 h-7 rounded-full flex items-center justify-center font-black text-xs num-tabular shrink-0 <?= $rank <= 3 ? 'bg-[#F59E0B] text-[#451A03]' : 'bg-white dark:bg-[#12263F] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[#476582] dark:text-[#94A3B8]' ?>">
                  <?= $rank ?>
                </span>
                <span class="w-9 h-9 rounded-full bg-white dark:bg-[#12263F] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-lg shrink-0"><?= $m['avatar'] ?? '🦉' ?></span>
                <div class="min-w-0">
                  <div class="font-black text-sm text-[#0F2942] dark:text-[#F0F9FF] truncate">
                    <?= e($m['name']) ?><?= $isSelf ? ' <span class="text-[#0284C7] dark:text-[#38BDF8]">(Bạn)</span>' : '' ?>
                  </div>
                  <div class="flex items-center gap-1.5 text-[11px] font-bold text-[#476582] dark:text-[#94A3B8]">
                    <span>Trình độ <?= e($m['cefr'] ?? 'A2') ?></span>
                    <?php if ($inTopZone): ?>
                      <span>·</span>
                      <span class="inline-flex items-center gap-0.5 text-[#10B981] font-extrabold whitespace-nowrap">
                        <?= engplay_icon('arrow-up', 'w-3 h-3') ?>
                        <span>Nhóm đi tiếp</span>
                      </span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
              <span class="font-black text-sm text-[#0284C7] dark:text-[#38BDF8] num-tabular whitespace-nowrap shrink-0"><?= (int) $m['weekly_xp'] ?> XP</span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <!-- TAB 2: BẠN BÈ & NHIỆM VỤ -->
    <div class="grid md:grid-cols-2 gap-5">
      <section class="rounded-3xl ocean-surface p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
          <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Nhiệm vụ đồng đội tuần này</h2>
          <?php if ($friendQuest): ?>
            <span class="px-3 py-1 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-xs font-black num-tabular whitespace-nowrap">Còn <?= (int) $friendQuest['days_left'] ?> ngày</span>
          <?php endif; ?>
        </div>
        <?php if ($friendQuest):
          $fqPct = (int) min(100, round(((int) $friendQuest['current_xp'] / max(1, (int) $friendQuest['target_xp'])) * 100));
        ?>
          <div class="p-4 rounded-2xl ocean-subtle space-y-3">
            <div class="flex items-center gap-2.5">
              <span class="w-10 h-10 rounded-full bg-white dark:bg-[#12263F] border-2 border-[#0284C7] flex items-center justify-center text-xl shrink-0"><?= $friendQuest['partner_avatar'] ?></span>
              <div>
                <div class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Đồng đội tuần này</div>
                <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF]"><?= e($friendQuest['partner_name']) ?></div>
              </div>
            </div>
            <div class="text-sm font-extrabold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($friendQuest['title']) ?></div>
            <div class="w-full h-3.5 rounded-full progress-track overflow-hidden">
              <div class="h-full bg-[#0284C7] dark:bg-[#38BDF8] rounded-full progress-fill" style="width: <?= $fqPct ?>%"></div>
            </div>
            <div class="flex justify-between text-xs font-black text-[#0369A1] dark:text-[#7DD3FC] num-tabular">
              <span><?= (int) $friendQuest['current_xp'] ?> / <?= (int) $friendQuest['target_xp'] ?> XP</span>
              <span><?= $fqPct ?>%</span>
            </div>
            <div class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Phần thưởng: <?= e($friendQuest['reward']) ?></div>
          </div>
        <?php else: ?>
          <div class="p-6 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] text-center space-y-1.5">
            <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF]">Chưa có nhiệm vụ đồng đội</div>
            <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Kết bạn với một học viên ở khung bên cạnh để tự động ghép cặp nhiệm vụ tuần cùng nhau.</p>
          </div>
        <?php endif; ?>
      </section>

      <section class="rounded-3xl ocean-surface p-5 space-y-3.5">
        <div class="flex items-center justify-between gap-2">
          <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF] num-tabular">Chuỗi học cùng bạn (<?= count($friends) ?>/5)</h2>
          <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Giữ chuỗi cùng bạn</span>
        </div>

        <?php if (count($friends) < 5): ?>
          <form method="POST" action="<?= e(url('/social/friends/add')) ?>" class="flex items-center gap-2">
            <?= csrf_field() ?>
            <input type="email" name="friend_email" required placeholder="Nhập email bạn học để kết bạn..."
                   class="flex-1 min-w-0 h-9 px-3 rounded-2xl ocean-input text-xs font-bold">
            <button type="submit" class="btn-cartoon btn-primary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap shrink-0">
              Kết bạn
            </button>
          </form>
        <?php endif; ?>

        <?php if (empty($friends)): ?>
          <div class="p-6 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] text-center space-y-1.5">
            <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF]">Chưa có bạn đồng hành nào</div>
            <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Nhập email của bạn bè trong nhóm để cùng giữ chuỗi ngày học và nhắc nhau mỗi ngày.</p>
          </div>
        <?php else: ?>
        <div class="space-y-2.5">
          <?php foreach ($friends as $fr): ?>
            <div class="p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-between gap-2">
              <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-full bg-white dark:bg-[#12263F] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-lg shrink-0"><?= $fr['avatar'] ?></span>
                <div class="min-w-0">
                  <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF] truncate"><?= e($fr['name']) ?></div>
                  <div class="flex items-center gap-1 text-[11px] font-extrabold num-tabular <?= !empty($fr['studied_today']) ? 'text-[#10B981]' : 'text-[#476582] dark:text-[#94A3B8]' ?>">
                    <span class="text-[#F97316]"><?= engplay_icon('flame', 'w-3.5 h-3.5') ?></span>
                    <span><?= (int) $fr['friend_streak_days'] ?> ngày · <?= !empty($fr['studied_today']) ? 'Đã học' : 'Chưa học' ?></span>
                  </div>
                </div>
              </div>

              <?php if (!empty($fr['studied_today'])): ?>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-[#10B981] text-[#10B981] text-[11px] font-black whitespace-nowrap shrink-0">
                  <?= engplay_icon('check', 'w-3 h-3') ?>
                  <span>Đủ chuỗi</span>
                </span>
              <?php elseif (!empty($fr['nudged_today'])): ?>
                <span class="px-2.5 py-1 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#476582] dark:text-[#94A3B8] text-[11px] font-black whitespace-nowrap shrink-0">Đã nhắc</span>
              <?php else: ?>
                <form method="POST" action="<?= e(url('/social/nudge')) ?>" class="shrink-0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="friend_id" value="<?= e($fr['id']) ?>">
                  <button type="submit" class="btn-cartoon btn-soft h-8 px-3 rounded-xl text-xs font-black whitespace-nowrap">
                    <?= engplay_icon('bell', 'w-3.5 h-3.5') ?>
                    <span>Nhắc học</span>
                  </button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </section>
    </div>

    <!-- Nhiệm vụ hằng ngày đầy đủ -->
    <section class="rounded-3xl ocean-surface p-5 space-y-3.5">
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Nhiệm vụ hằng ngày</h2>
      <div class="grid sm:grid-cols-3 gap-3">
        <?php foreach ($quests as $q):
          $pct = (int) min(100, round(((int) $q['current'] / max(1, (int) $q['target'])) * 100));
          $done = !empty($q['completed']);
        ?>
          <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex flex-col justify-between gap-3">
            <div class="space-y-2">
              <div class="flex items-start justify-between gap-2">
                <span class="text-xs font-extrabold text-[#0F2942] dark:text-[#F0F9FF]"><?= e($q['title']) ?></span>
                <span class="text-xs font-black num-tabular whitespace-nowrap <?= $done ? 'text-[#10B981]' : 'text-[#0284C7] dark:text-[#38BDF8]' ?>"><?= (int) $q['current'] ?>/<?= (int) $q['target'] ?></span>
              </div>
              <div class="w-full h-2.5 rounded-full progress-track overflow-hidden">
                <div class="h-full rounded-full progress-fill <?= $done ? 'bg-[#10B981]' : 'bg-[#0EA5E9]' ?>" style="width: <?= $pct ?>%"></div>
              </div>
            </div>

            <?php if ($done && empty($q['claimed'])): ?>
              <form method="POST" action="<?= e(url('/quests/claim')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="quest_id" value="<?= e($q['id']) ?>">
                <input type="hidden" name="redirect" value="/social?tab=friends">
                <button type="submit" class="btn-cartoon btn-gold w-full h-9 px-3 rounded-xl text-xs font-black whitespace-nowrap">
                  <?= engplay_icon('bolt', 'w-4 h-4') ?>
                  <span>Nhận Nhân đôi XP</span>
                </button>
              </form>
            <?php elseif (!empty($q['claimed'])): ?>
              <div class="inline-flex items-center gap-1 text-xs font-extrabold text-[#10B981]">
                <?= engplay_icon('check', 'w-3.5 h-3.5') ?>
                <span>Đã nhận thưởng</span>
              </div>
            <?php else: ?>
              <div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8]">Thưởng: <?= e($q['reward']) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>
