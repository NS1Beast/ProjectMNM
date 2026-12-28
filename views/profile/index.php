<?php
require_once app_base_dir() . '/views/partials/icons.php';
$unlocked = is_array($user['unlocked_suits'] ?? null) ? $user['unlocked_suits'] : ['starter-owl'];
$currentSuit = $suits[0] ?? ['emoji' => '🦉', 'name' => 'Cú Khởi Hành'];
foreach ($suits as $s) {
    if ($s['id'] === ($user['avatar_suit_id'] ?? '')) {
        $currentSuit = $s;
        break;
    }
}
$cefrScore = (int) ($user['cefr_score'] ?? 20);
$streakHistory = is_array($user['streak_history'] ?? null) ? $user['streak_history'] : [];
$skills = is_array($user['skills'] ?? null) ? $user['skills'] : [];
// 5 sắc độ Xanh Biển hài hòa (không tô cầu vồng)
$skillLabels = [
    'vocabulary'    => ['label' => 'Từ vựng',   'bar' => 'bg-[#38BDF8]'],
    'grammar'       => ['label' => 'Ngữ pháp',  'bar' => 'bg-[#0EA5E9]'],
    'listening'     => ['label' => 'Nghe hiểu', 'bar' => 'bg-[#0284C7]'],
    'reading'       => ['label' => 'Đọc hiểu',  'bar' => 'bg-[#0369A1] dark:bg-[#7DD3FC]'],
    'pronunciation' => ['label' => 'Phát âm',   'bar' => 'bg-[#0C4A6E] dark:bg-[#BAE6FD]'],
];
?>
<div class="space-y-6">
  <!-- Header Hồ sơ -->
  <div class="rounded-3xl ocean-surface p-5 sm:p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
    <div class="flex items-center gap-4">
      <div class="w-20 h-20 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border-4 border-[#0284C7] dark:border-[#38BDF8] shadow-[0_4px_0_#BAE6FD] dark:shadow-[0_4px_0_#071120] flex items-center justify-center text-4xl shrink-0">
        <?= $currentSuit['emoji'] ?>
      </div>
      <div class="space-y-1">
        <div class="flex flex-wrap items-center gap-2">
          <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]"><?= e($user['name']) ?></h1>
          <?= engplay_cefr_pill((string) $cefrBand['level']) ?>
        </div>
        <p class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]"><?= e($user['email']) ?> · Trang phục: <strong class="text-[#0F2942] dark:text-[#F0F9FF]"><?= e($currentSuit['name']) ?></strong></p>
        <div class="flex flex-wrap items-center gap-2 pt-1 text-xs font-black num-tabular">
          <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#F0F7FF] dark:bg-[#0B192C] border border-[#BAE6FD] dark:border-[#1E3A5F] whitespace-nowrap">
            <span class="text-[#F97316]"><?= engplay_icon('flame', 'w-3.5 h-3.5') ?></span>
            <span><?= (int) ($user['streak_days'] ?? 0) ?> ngày</span>
          </span>
          <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#F0F7FF] dark:bg-[#0B192C] border border-[#BAE6FD] dark:border-[#1E3A5F] whitespace-nowrap">
            <span class="text-[#0EA5E9]"><?= engplay_icon('snowflake', 'w-3.5 h-3.5') ?></span>
            <span><?= (int) ($user['streak_freezes'] ?? 0) ?> đóng băng chuỗi</span>
          </span>
          <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#F0F7FF] dark:bg-[#0B192C] border border-[#BAE6FD] dark:border-[#1E3A5F] whitespace-nowrap">
            <span class="text-[#F59E0B]"><?= engplay_icon('star', 'w-3.5 h-3.5') ?></span>
            <span><?= (int) ($user['perfect_weeks'] ?? 0) ?> tuần hoàn hảo</span>
          </span>
        </div>
      </div>
    </div>

    <a href="<?= e(url('/placement')) ?>" class="btn-cartoon btn-primary h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap shrink-0">
      <?= engplay_icon('sparkles', 'w-4 h-4') ?>
      <span>Làm lại Kiểm tra đầu vào</span>
    </a>
  </div>

  <!-- Bento 2 cột cân đối: Điểm tiến độ (0-160) & 5 kỹ năng -->
  <div class="grid md:grid-cols-2 gap-5">
    <div class="rounded-3xl ocean-surface p-5 flex flex-col justify-between gap-4">
      <div class="space-y-3">
        <div class="flex items-center justify-between gap-3">
          <h2 class="font-black text-base sm:text-lg text-[#0F2942] dark:text-[#F0F9FF] whitespace-nowrap">Điểm tiến độ (0–160)</h2>
          <span class="font-black text-xl sm:text-2xl text-[#0284C7] dark:text-[#38BDF8] num-tabular whitespace-nowrap"><?= $cefrScore ?> / 160</span>
        </div>

        <div class="w-full h-4 rounded-full progress-track overflow-hidden">
          <div class="h-full bg-gradient-to-r from-[#38BDF8] via-[#0EA5E9] to-[#0284C7] rounded-full progress-fill" style="width: <?= min(100, (int) round(($cefrScore / 160) * 100)) ?>%"></div>
        </div>

        <div class="grid grid-cols-6 text-[10px] font-black text-center text-[#476582] dark:text-[#94A3B8] num-tabular">
          <span>TOPIK 1<br>0–29</span><span>TOPIK 2<br>30–59</span><span>TOPIK 3<br>60–99</span><span>TOPIK 4<br>100–129</span><span>TOPIK 5<br>130–149</span><span>TOPIK 6<br>150–160</span>
        </div>
      </div>

      <div class="p-3.5 rounded-2xl ocean-subtle text-xs font-semibold text-[#0369A1] dark:text-[#7DD3FC] leading-relaxed">
        Thang điểm 0–160 ước lượng tiến độ học tiếng Hàn nội bộ trên HanPlay theo khung tham khảo TOPIK 1–6, <strong>không phải điểm thi chứng chỉ TOPIK chính thức</strong>.
      </div>
    </div>

    <div class="rounded-3xl ocean-surface p-5 space-y-3.5">
      <h2 class="font-black text-base sm:text-lg text-[#0F2942] dark:text-[#F0F9FF]">Biểu đồ 5 kỹ năng</h2>
      <div class="space-y-3">
        <?php foreach ($skillLabels as $key => $meta):
          $val = (int) ($skills[$key] ?? 0);
        ?>
          <div>
            <div class="flex justify-between text-xs font-extrabold mb-1">
              <span class="text-[#0F2942] dark:text-[#F0F9FF]"><?= e($meta['label']) ?></span>
              <span class="text-[#0284C7] dark:text-[#38BDF8] num-tabular"><?= $val ?>%</span>
            </div>
            <div class="w-full h-3 rounded-full progress-track overflow-hidden">
              <div class="h-full rounded-full progress-fill <?= $meta['bar'] ?>" style="width: <?= $val ?>%"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Lịch Streak 14 ngày (SVG ngọn lửa cam / vòng tròn xanh nhạt trống) -->
  <div class="rounded-3xl ocean-surface p-5 space-y-3.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Chuỗi học 14 ngày gần nhất</h2>
      <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Đạt mỗi 7 ngày liên tiếp tự động tặng +1 lượt đóng băng chuỗi miễn phí</span>
    </div>
    <div class="grid grid-cols-7 sm:grid-cols-14 gap-2">
      <?php
        $tz = new DateTimeZone((string) app_config('timezone', 'Asia/Ho_Chi_Minh'));
        $todayObj = new DateTimeImmutable('today', $tz);
        for ($i = 13; $i >= 0; $i--):
          $d = $todayObj->sub(new DateInterval('P' . $i . 'D'));
          $dStr = $d->format('Y-m-d');
          $done = in_array($dStr, $streakHistory, true);
      ?>
        <div class="flex flex-col items-center justify-center py-2.5 px-1 rounded-2xl border-2 <?= $done ? 'bg-[#E0F2FE] dark:bg-[#1B3657] border-[#0284C7] dark:border-[#38BDF8]' : 'bg-[#F0F7FF] dark:bg-[#0B192C]/60 border-[#BAE6FD] dark:border-[#1E3A5F]' ?>">
          <span class="text-[10px] font-extrabold text-[#476582] dark:text-[#94A3B8] num-tabular"><?= $d->format('d/m') ?></span>
          <?php if ($done): ?>
            <span class="mt-1 text-[#F97316]"><?= engplay_icon('flame', 'w-5 h-5') ?></span>
          <?php else: ?>
            <span class="mt-1.5 w-4 h-4 rounded-full border-2 border-[#BAE6FD] dark:border-[#1E3A5F] bg-white dark:bg-[#12263F]"></span>
          <?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
  </div>

  <!-- Cài đặt Hồ sơ, Avatar Suits & League Opt-in (KHÔNG có card Reset đỏ chói) -->
  <form method="POST" action="<?= e(url('/profile/update')) ?>" class="rounded-3xl ocean-surface p-5 sm:p-6 space-y-5">
    <?= csrf_field() ?>
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Cài đặt học tập &amp; Trang phục đại diện</h2>

    <div class="grid sm:grid-cols-3 gap-4">
      <div>
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Tên hiển thị</label>
        <input type="text" name="name" value="<?= e($user['name']) ?>" required
               class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold">
      </div>
      <div>
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Mục tiêu phút học / ngày</label>
        <input type="number" name="daily_goal_minutes" min="5" max="120" value="<?= (int) ($user['daily_goal_minutes'] ?? 15) ?>"
               class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold num-tabular">
      </div>
      <div>
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1.5">Mục tiêu thẻ SRS / ngày</label>
        <input type="number" name="daily_goal_srs" min="5" max="100" value="<?= (int) ($user['daily_goal_srs'] ?? 15) ?>"
               class="w-full h-11 px-4 rounded-2xl ocean-input text-sm font-bold num-tabular">
      </div>
    </div>

    <div class="space-y-2.5">
      <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8]">Chọn Trang phục đại diện (Mở khóa miễn phí theo mốc XP)</label>
      <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
        <?php foreach ($suits as $suit):
          $isUnlocked = in_array($suit['id'], $unlocked, true);
          $isSelected = ($user['avatar_suit_id'] ?? '') === $suit['id'];
        ?>
          <label class="rounded-2xl border-2 p-3 text-center transition <?= $isUnlocked ? 'cursor-pointer hover:border-[#0284C7] dark:hover:border-[#38BDF8]' : 'opacity-50 cursor-not-allowed' ?> <?= $isSelected ? 'bg-[#E0F2FE] dark:bg-[#1B3657] border-[#0284C7] dark:border-[#38BDF8] shadow-[0_4px_0_#BAE6FD] dark:shadow-[0_4px_0_#071120]' : 'bg-[#F0F7FF] dark:bg-[#0B192C]/60 border-[#BAE6FD] dark:border-[#1E3A5F]' ?>">
            <input type="radio" name="avatar_suit_id" value="<?= e($suit['id']) ?>" class="sr-only" <?= $isSelected ? 'checked' : '' ?> <?= $isUnlocked ? '' : 'disabled' ?>>
            <div class="w-12 h-12 mx-auto rounded-full bg-white dark:bg-[#12263F] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-2xl mb-1.5">
              <?= $suit['emoji'] ?>
            </div>
            <div class="text-xs font-black text-[#0F2942] dark:text-[#F0F9FF] leading-tight"><?= e($suit['name']) ?></div>
            <div class="text-[10px] font-extrabold mt-1 <?= $isUnlocked ? 'text-[#10B981]' : 'text-[#476582] dark:text-[#94A3B8]' ?>">
              <?= $isUnlocked ? 'Đã mở khóa' : e($suit['req_desc']) ?>
            </div>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <label class="flex items-start gap-3 p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] cursor-pointer">
      <input type="checkbox" name="league_opt_in" value="1" class="mt-1 w-5 h-5 accent-[#0284C7] rounded" <?= !empty($user['league_opt_in']) ? 'checked' : '' ?>>
      <div>
        <div class="text-sm font-black text-[#0F2942] dark:text-[#F0F9FF]">Tham gia Giải đấu tuần</div>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] mt-0.5">Tắt nếu bạn muốn học thư thả, ẩn tên khỏi bảng xếp hạng mà vẫn giữ nguyên chuỗi ngày học và nhiệm vụ.</p>
      </div>
    </label>

    <div>
      <button type="submit" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">
        <?= engplay_icon('check', 'w-4 h-4') ?>
        <span>Lưu thay đổi hồ sơ</span>
      </button>
    </div>
  </form>
</div>
