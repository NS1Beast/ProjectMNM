<?php
require_once app_base_dir() . '/views/partials/icons.php';
$sections = [
    'units' => 'Chặng học',
    'lessons' => 'Bài học',
    'exercises' => 'Câu hỏi',
    'grammar' => 'Ngữ pháp',
    'stories' => 'Truyện hội thoại',
    'radios' => 'Đài phát thanh',
    'adventures' => 'Nhập vai tình huống',
];
$defaultJsonSample = match ($section) {
    'exercises' => json_encode([
        'options' => ['Đáp án đúng mẫu', 'Đáp án nhiễu 1', 'Đáp án nhiễu 2'],
        'correct_index' => 0,
        'explanation' => 'Giải thích ngắn gọn bằng tiếng Việt.',
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    'stories' => json_encode([
        'subtitle' => 'Hội thoại tiếng Hàn mẫu ngắn',
        'estimated_minutes' => 3,
        'steps' => [
            ['type' => 'line', 'speaker' => '민수 (Min-su)', 'avatar' => '🧑', 'text' => '안녕하세요! HanPlay에 오신 것을 환영합니다.', 'vi' => 'Xin chào! Chào mừng bạn đến với HanPlay.'],
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    'radios' => json_encode([
        'host' => 'MC 지수 (Ji-su)',
        'duration_label' => '01:00',
        'description' => 'Tập radio tiếng Hàn mẫu',
        'transcript' => [['id' => 't1', 'time' => '00:00', 'speaker' => '지수', 'text' => '안녕하세요, 오늘도 즐겁게 한국어를 공부해요!', 'vi' => 'Xin chào, hôm nay chúng ta lại vui vẻ học tiếng Hàn nhé!']],
        'questions' => [],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    'adventures' => json_encode([
        'description' => 'Kịch bản nhập vai tiếng Hàn mẫu',
        'start_node_id' => 'n1',
        'nodes' => [
            'n1' => [
                'title' => 'Khởi đầu',
                'scene' => 'Bạn bước vào quán cà phê ở Seoul.',
                'npc_name' => 'Nhân viên quán',
                'npc_line' => '어서 오세요! 무엇을 주문하시겠어요?',
                'choices' => [['label' => '아이스 아메리카노 한 잔 주세요.', 'feedback' => 'Rất tự nhiên và lịch sự!', 'xp' => 15, 'next_node_id' => 'n2']],
            ],
            'n2' => ['title' => 'Kết thúc', 'scene' => 'Bạn nhận ly Americano đá mát lạnh.', 'npc_name' => 'Nhân viên quán', 'npc_line' => '맛있게 드세요!', 'is_ending' => true],
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
    default => '{}',
};
$listData = match ($section) {
    'units' => $units,
    'lessons' => $lessons,
    'exercises' => $exercises,
    'grammar' => $grammarRules,
    'stories' => $stories,
    'radios' => $radios,
    'adventures' => $adventures,
    default => $units,
};
?>
<div class="space-y-6">
  <div class="rounded-3xl bg-[#0369A1] border-2 border-[#0C4A6E] shadow-[0_5px_0_#0C4A6E] text-white p-5 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <a href="<?= e(url('/admin')) ?>" class="inline-flex items-center gap-1 text-xs font-extrabold text-sky-100 hover:underline">
          <?= engplay_icon('arrow-left', 'w-3.5 h-3.5') ?>
          <span>Quay lại Tổng quan</span>
        </a>
        <h1 class="font-black text-2xl mt-1">Quản lý nội dung hệ thống</h1>
      </div>
      <a href="<?= e(url('/admin/import')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">Nhập CSV</a>
    </div>

    <div class="flex flex-nowrap gap-1.5 overflow-x-auto no-scrollbar pb-0.5">
      <?php foreach ($sections as $key => $lbl): ?>
        <a href="<?= e(url('/admin/content?section=' . $key)) ?>"
           class="btn-cartoon h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap shrink-0 <?= $section === $key ? 'btn-secondary' : 'bg-white/15 hover:bg-white/25 border-2 border-white/25 text-white' ?>">
          <?= e($lbl) ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Form tạo mới -->
  <form method="POST" action="<?= e(url('/admin/content/save')) ?>" class="rounded-3xl ocean-surface p-5 space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="<?= e($section) ?>">
    <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Thêm mới: <?= e($sections[$section] ?? $section) ?></h2>

    <div class="grid sm:grid-cols-3 gap-3">
      <?php if ($section === 'exercises'): ?>
        <div class="sm:col-span-2">
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Đề bài *</label>
          <input type="text" name="prompt" required placeholder="Chọn đáp án đúng..." class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Thuộc Bài học</label>
          <select name="lesson_id" class="w-full h-10 px-3 rounded-2xl ocean-input text-xs font-bold">
            <?php foreach ($lessons as $l): ?>
              <option value="<?= e($l['id']) ?>"><?= e($l['id']) ?> · <?= e($l['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Dạng bài tập</label>
          <select name="type" class="w-full h-10 px-3 rounded-2xl ocean-input text-xs font-bold">
            <option value="mcq">Trắc nghiệm (mcq)</option>
            <option value="translate">Dịch câu (translate)</option>
            <option value="tile_order">Ghép thẻ từ (tile_order)</option>
            <option value="fill_blank">Điền chỗ trống (fill_blank)</option>
            <option value="listen_select">Nghe chọn đáp án (listen_select)</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Cấp độ TOPIK</label>
          <select name="cefr_level" class="w-full h-10 px-3 rounded-2xl ocean-input text-xs font-bold">
            <option>TOPIK 1</option><option>TOPIK 2</option><option>TOPIK 3</option><option>TOPIK 4</option><option>TOPIK 5</option><option>TOPIK 6</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Mã chủ điểm ngữ pháp</label>
          <input type="text" name="grammar_tags" placeholder="particle-eun-neun-i-ga" class="w-full h-10 px-3.5 rounded-2xl ocean-input text-xs font-bold">
        </div>
      <?php else: ?>
        <div class="sm:col-span-2">
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Tiêu đề *</label>
          <input type="text" name="title" required placeholder="Nhập tiêu đề..." class="w-full h-10 px-3.5 rounded-2xl ocean-input text-sm font-bold">
        </div>
        <div>
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] mb-1">Trình độ TOPIK</label>
          <select name="cefr_level" class="w-full h-10 px-3 rounded-2xl ocean-input text-xs font-bold">
            <option>TOPIK 1</option><option>TOPIK 2</option><option>TOPIK 3</option><option>TOPIK 4</option><option>TOPIK 5</option><option>TOPIK 6</option>
          </select>
        </div>
      <?php endif; ?>

      <?php if ($section === 'units'): ?>
        <input type="text" name="subtitle" placeholder="Mô tả ngắn chặng học" class="sm:col-span-2 h-10 px-3.5 rounded-2xl ocean-input text-xs font-semibold">
        <input type="text" name="niche_tag" placeholder="Nhãn chủ đề (daily_life...)" class="h-10 px-3.5 rounded-2xl ocean-input text-xs font-semibold">
        <input type="text" name="emoji" value="📘" placeholder="Biểu tượng" class="h-10 px-3.5 rounded-2xl ocean-input text-xs font-semibold">
        <input type="text" name="guidebook_summary" placeholder="Tóm tắt sổ tay chặng học" class="sm:col-span-2 h-10 px-3.5 rounded-2xl ocean-input text-xs font-semibold">
      <?php elseif ($section === 'lessons'): ?>
        <select name="unit_id" class="h-10 px-3 rounded-2xl ocean-input text-xs font-bold">
          <?php foreach ($units as $u): ?>
            <option value="<?= e($u['id']) ?>"><?= e($u['title']) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="subtitle" placeholder="Phụ đề bài học" class="h-10 px-3.5 rounded-2xl ocean-input text-xs font-semibold">
        <input type="number" name="xp_reward" value="25" placeholder="XP thưởng" class="h-10 px-3.5 rounded-2xl ocean-input text-xs font-bold num-tabular">
      <?php elseif ($section === 'grammar'): ?>
        <input type="text" name="slug" placeholder="slug-ngu-phap (tùy chọn)" class="h-10 px-3.5 rounded-2xl ocean-input text-xs font-semibold">
        <input type="text" name="formula" placeholder="Công thức: S + V..." class="sm:col-span-2 h-10 px-3.5 rounded-2xl ocean-input text-xs font-semibold">
        <input type="text" name="summary" placeholder="Tóm tắt cách dùng" class="sm:col-span-3 h-10 px-3.5 rounded-2xl ocean-input text-xs font-semibold">
        <textarea name="vietnamese_common_mistakes" rows="2" placeholder="Lỗi sai phổ biến của người Việt (mỗi dòng 1 lỗi)" class="sm:col-span-3 p-3 rounded-2xl ocean-input text-xs font-semibold"></textarea>
      <?php endif; ?>
    </div>

    <?php if (in_array($section, ['exercises', 'stories', 'radios', 'adventures'], true)): ?>
      <div class="grid md:grid-cols-2 gap-4">
        <div class="space-y-1.5">
          <div class="flex items-center justify-between">
            <label class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Dữ liệu cấu trúc JSON</label>
            <span id="admin-json-status" class="text-xs font-black"></span>
          </div>
          <textarea id="admin-json-input" name="payload_json" rows="7" class="w-full p-3 rounded-2xl ocean-input font-mono text-xs"><?= e($defaultJsonSample) ?></textarea>
        </div>
        <div class="space-y-1.5">
          <label class="block text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Xem trước JSON</label>
          <pre id="admin-json-preview" class="p-3 rounded-2xl bg-[#0B192C] text-[#38BDF8] border-2 border-[#1E3A5F] font-mono text-xs overflow-auto max-h-48"></pre>
        </div>
      </div>
    <?php endif; ?>

    <button type="submit" class="btn-cartoon btn-primary h-10 px-6 rounded-2xl text-xs font-black whitespace-nowrap">
      Lưu mục mới
    </button>
  </form>

  <!-- Danh sách hiện có -->
  <div class="rounded-3xl ocean-surface p-5 space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF] num-tabular">Danh sách hiện có (<?= count($listData) ?>)</h2>
      <?php if ($section === 'exercises'): ?>
        <form method="GET" action="<?= e(url('/admin/content')) ?>" class="flex items-center gap-2">
          <input type="hidden" name="section" value="exercises">
          <select name="lesson_id" onchange="this.form.submit()" class="h-9 px-3 rounded-xl ocean-input text-xs font-bold max-w-xs">
            <?php foreach ($lessons as $l): ?>
              <option value="<?= e($l['id']) ?>" <?= ($lessonFilter ?? '') === $l['id'] ? 'selected' : '' ?>>
                <?= e($l['id']) ?> · <?= e($l['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
    </div>
    <div class="space-y-2.5">
      <?php foreach ($listData as $row): ?>
        <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 min-w-0">
              <span class="px-2 py-0.5 rounded-lg bg-white dark:bg-[#12263F] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[10px] font-mono font-bold"><?= e($row['id'] ?? '') ?></span>
              <?php if (!empty($row['cefr_level'])): ?>
                <?= engplay_cefr_pill((string) $row['cefr_level']) ?>
              <?php endif; ?>
              <?php if (!empty($row['niche_tag'])): ?>
                <span class="px-2 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#7DD3FC] text-[10px] font-black">#<?= e($row['niche_tag']) ?></span>
              <?php endif; ?>
              <span class="font-black text-sm text-[#0F2942] dark:text-[#F0F9FF]"><?= e($row['title'] ?? ($row['prompt'] ?? 'Mục dữ liệu')) ?></span>
            </div>

            <form method="POST" action="<?= e(url('/admin/content/delete')) ?>" onsubmit="return confirm('Xóa mục này?');">
              <?= csrf_field() ?>
              <input type="hidden" name="section" value="<?= e($section) ?>">
              <input type="hidden" name="id" value="<?= e($row['id'] ?? '') ?>">
              <button type="submit" class="btn-cartoon btn-secondary h-8 px-3 rounded-xl text-xs font-black text-[#EF4444] whitespace-nowrap">Xóa</button>
            </form>
          </div>
          <details>
            <summary class="text-[11px] font-black text-[#0284C7] dark:text-[#38BDF8] cursor-pointer">Xem trước bản ghi JSON</summary>
            <pre class="mt-2 p-3 rounded-xl bg-[#0B192C] text-[#38BDF8] font-mono text-[11px] overflow-x-auto"><?= e(json_encode($row, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
          </details>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
