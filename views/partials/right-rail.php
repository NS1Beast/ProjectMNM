<?php
use App\Repositories\RepositoryFactory;

$quests = is_array($user['daily_quests'] ?? null) ? $user['daily_quests'] : [];
$socialState = RepositoryFactory::social()->getSocialState();
$topMembers = is_array($socialState['league_members'] ?? null) ? $socialState['league_members'] : [];
foreach ($topMembers as &$tm) {
    if (($tm['user_id'] ?? '') === ($user['id'] ?? '')) {
        $tm['weekly_xp'] = (int) ($user['weekly_xp'] ?? $tm['weekly_xp'] ?? 0);
        $tm['name'] = (string) ($user['name'] ?? $tm['name'] ?? 'Bạn');
        $tm['is_self'] = true;
    }
}
unset($tm);
usort($topMembers, static fn ($a, $b) => ((int) ($b['weekly_xp'] ?? 0)) <=> ((int) ($a['weekly_xp'] ?? 0)));
$top3 = array_slice($topMembers, 0, 3);
?>
<aside class="hidden xl:block w-[296px] shrink-0 space-y-5 sticky top-20">
  <?php if ($boostActive): ?>
    <div class="rounded-3xl bg-[#0284C7] text-white border-2 border-[#0369A1] shadow-[0_4px_0_#0369A1] px-4 py-3 flex items-center gap-3">
      <span class="w-9 h-9 rounded-2xl bg-white/15 flex items-center justify-center text-[#F59E0B] shrink-0">
        <?= engplay_icon('bolt', 'w-5 h-5') ?>
      </span>
      <div class="text-xs font-extrabold leading-snug">
        Nhân đôi XP đang bật! Mọi bài học đều được cộng gấp đôi điểm.
      </div>
    </div>
  <?php endif; ?>

  <!-- Nhiệm vụ hôm nay -->
  <section class="rounded-3xl ocean-surface p-4 space-y-3">
    <div class="flex items-center justify-between gap-2">
      <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Nhiệm vụ hôm nay</h3>
      <a href="<?= e(url('/social?tab=friends')) ?>" class="text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline whitespace-nowrap">Xem tất cả</a>
    </div>

    <div class="space-y-2.5">
      <?php foreach ($quests as $q):
        $pct = (int) min(100, round(((int) $q['current'] / max(1, (int) $q['target'])) * 100));
        $done = !empty($q['completed']);
      ?>
        <div class="p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
          <div class="flex items-start justify-between gap-2">
            <span class="text-xs font-extrabold text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($q['title']) ?></span>
            <span class="text-xs font-black num-tabular whitespace-nowrap <?= $done ? 'text-[#10B981]' : 'text-[#0284C7] dark:text-[#38BDF8]' ?>"><?= (int) $q['current'] ?>/<?= (int) $q['target'] ?></span>
          </div>
          <div class="w-full h-2.5 rounded-full progress-track overflow-hidden">
            <div class="h-full rounded-full progress-fill <?= $done ? 'bg-[#10B981]' : 'bg-[#0EA5E9]' ?>" style="width: <?= $pct ?>%"></div>
          </div>

          <?php if ($done && empty($q['claimed'])): ?>
            <form method="POST" action="<?= e(url('/quests/claim')) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="quest_id" value="<?= e($q['id']) ?>">
              <input type="hidden" name="redirect" value="<?= e($currentPath) ?>">
              <button type="submit" class="btn-cartoon btn-gold w-full h-9 px-3 rounded-xl text-xs font-black whitespace-nowrap">
                <?= engplay_icon('bolt', 'w-4 h-4') ?>
                <span>Nhận Nhân đôi XP</span>
              </button>
            </form>
          <?php elseif (!empty($q['claimed'])): ?>
            <div class="flex items-center gap-1.5 text-[11px] font-extrabold text-[#10B981]">
              <?= engplay_icon('check', 'w-3.5 h-3.5') ?>
              <span>Đã nhận thưởng</span>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Luyện nhanh (chuyển từ 2 banner cam/tím sang gọn gàng tại đây) -->
  <section class="rounded-3xl ocean-surface p-4 space-y-2.5">
    <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Luyện nhanh</h3>
    <div class="grid grid-cols-2 gap-2.5">
      <a href="<?= e(url('/practice/rapid')) ?>" class="btn-cartoon btn-soft flex-col py-3 px-2 rounded-2xl text-center">
        <span class="text-[#0284C7] dark:text-[#38BDF8]"><?= engplay_icon('timer', 'w-5 h-5') ?></span>
        <span class="text-xs font-black leading-tight whitespace-nowrap">Phản xạ nhanh</span>
        <span class="text-[10px] font-bold text-[#476582] dark:text-[#94A3B8]">60 giây</span>
      </a>
      <a href="<?= e(url('/practice/match')) ?>" class="btn-cartoon btn-soft flex-col py-3 px-2 rounded-2xl text-center">
        <span class="text-[#0284C7] dark:text-[#38BDF8]"><?= engplay_icon('grid', 'w-5 h-5') ?></span>
        <span class="text-xs font-black leading-tight whitespace-nowrap">Ghép cặp từ</span>
        <span class="text-[10px] font-bold text-[#476582] dark:text-[#94A3B8]">Tốc độ</span>
      </a>
    </div>
  </section>

  <!-- Top 3 bảng xếp hạng (chỉ hiện ở /learn) -->
  <?php if ($currentPath === '/learn' && !empty($top3)): ?>
    <section class="rounded-3xl ocean-surface p-4 space-y-3">
      <div class="flex items-center justify-between gap-2">
        <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Dẫn đầu tuần này</h3>
        <a href="<?= e(url('/social')) ?>" class="text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline whitespace-nowrap">Bảng đầy đủ</a>
      </div>
      <div class="space-y-2">
        <?php foreach ($top3 as $idx => $member):
          $rank = $idx + 1;
          $isSelf = !empty($member['is_self']);
        ?>
          <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-2xl border-2 <?= $isSelf ? 'bg-[#E0F2FE] dark:bg-[#1B3657] border-[#0284C7] dark:border-[#38BDF8]' : 'bg-[#F0F7FF] dark:bg-[#0B192C]/60 border-[#BAE6FD] dark:border-[#1E3A5F]' ?>">
            <div class="flex items-center gap-2 min-w-0">
              <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-black num-tabular shrink-0 <?= $rank === 1 ? 'bg-[#F59E0B] text-[#451A03]' : 'bg-white dark:bg-[#12263F] text-[#0369A1] dark:text-[#7DD3FC] border border-[#BAE6FD] dark:border-[#1E3A5F]' ?>">
                <?= $rank ?>
              </span>
              <span class="text-xs font-extrabold truncate"><?= e($member['name']) ?><?= $isSelf ? ' (Bạn)' : '' ?></span>
            </div>
            <span class="text-xs font-black text-[#0284C7] dark:text-[#38BDF8] num-tabular whitespace-nowrap"><?= (int) ($member['weekly_xp'] ?? 0) ?> XP</span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</aside>
