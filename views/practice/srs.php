<?php
require_once app_base_dir() . '/views/partials/icons.php';
$srsJson = json_encode([
    'queue' => $queue,
    'urls' => [
        'review' => url('/api/srs/review'),
        'srsAll' => url('/practice/srs?scope=' . urlencode($scope) . '&all_cards=1'),
        'vocab' => url('/vocab'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div class="space-y-6">
  <div class="rounded-3xl ocean-surface p-5 space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div>
        <a href="<?= e(url('/practice')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">
          <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
          <span>Quay lại Luyện tập</span>
        </a>
        <h1 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1">Ôn tập SRS thông minh</h1>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] num-tabular">
          Hôm nay có <strong class="text-[#0284C7] dark:text-[#38BDF8]"><?= (int) $dueCount ?></strong> thẻ đến hạn (tổng <strong><?= (int) $totalInScope ?></strong> thẻ trong phạm vi chọn).
        </p>
      </div>
      <span id="srs-counter" class="px-3.5 py-1.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] text-[#0369A1] dark:text-[#7DD3FC] text-xs font-black num-tabular whitespace-nowrap self-start sm:self-center">
        <?= count($queue) ?> thẻ trong phiên
      </span>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <a href="<?= e(url('/practice/srs?scope=all')) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap <?= $scope === 'all' ? 'btn-primary' : 'btn-secondary' ?>">
        Tất cả thẻ
      </a>
      <a href="<?= e(url('/practice/srs?scope=system')) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap <?= $scope === 'system' ? 'btn-primary' : 'btn-secondary' ?>">
        Từ hệ thống
      </a>
      <?php foreach ($decks as $d):
        $sc = 'deck:' . $d['id'];
      ?>
        <a href="<?= e(url('/practice/srs?scope=' . urlencode($sc))) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap <?= $scope === $sc ? 'btn-primary' : 'btn-secondary' ?>">
          <span><?= $d['emoji'] ?></span>
          <span><?= e($d['title']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="w-full h-3 rounded-full progress-track overflow-hidden">
      <div id="srs-progress" class="h-full bg-[#0EA5E9] rounded-full progress-fill" style="width: 0%"></div>
    </div>
  </div>

  <div id="srs-stage"></div>

  <div class="rounded-3xl ocean-subtle p-4 text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">
    <strong class="text-[#0F2942] dark:text-[#F0F9FF]">Lịch ôn lặp lại ngắt quãng:</strong> Mỗi mức đánh giá hiển thị sẵn ngày ôn kế tiếp giúp bạn làm chủ hoàn toàn nhịp độ ghi nhớ của mình.
  </div>
</div>

<script>
  window.__SRS_DATA__ = <?= $srsJson ?>;
</script>
