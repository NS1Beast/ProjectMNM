<?php
require_once app_base_dir() . '/views/partials/icons.php';
$lessonJson = json_encode([
    'lesson' => $lesson,
    'mode' => $mode,
    'exercises' => $exercises,
    'endpoints' => [
        'check' => url('/api/lesson/check'),
        'complete' => url('/api/lesson/' . $lesson['id'] . '/complete'),
        'comment' => url('/api/exercises/comment'),
        'report' => url('/api/exercises/report'),
        'learn' => url('/learn'),
        'grammarBase' => url('/grammar/'),
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<div id="lesson-app" class="min-h-screen flex flex-col bg-[#F0F7FF] dark:bg-[#0B192C]">
  <!-- Topbar Lesson Player -->
  <header class="sticky top-0 z-20 ocean-topbar backdrop-blur border-b-2 px-4 py-3">
    <div class="max-w-3xl mx-auto flex items-center gap-3 sm:gap-4">
      <a href="<?= e(url('/learn')) ?>" class="btn-cartoon btn-secondary h-9 w-9 rounded-2xl shrink-0" title="Thoát bài học">
        <?= engplay_icon('close', 'w-4 h-4') ?>
      </a>

      <div class="flex-1 min-w-0">
        <div class="flex items-center justify-between text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">
          <span class="truncate"><?= $mode === 'legendary' ? 'Thử thách Huyền thoại' : e($lesson['title']) ?></span>
          <span id="lp-counter" class="num-tabular whitespace-nowrap ml-2">1 / <?= max(1, count($exercises)) ?></span>
        </div>
        <div class="w-full h-3.5 rounded-full progress-track overflow-hidden">
          <div id="lp-progress" class="h-full <?= $mode === 'legendary' ? 'bg-[#F59E0B]' : 'bg-[#0EA5E9]' ?> rounded-full progress-fill" style="width: 0%"></div>
        </div>
      </div>

      <button type="button" data-theme-toggle class="btn-cartoon btn-secondary h-9 w-9 rounded-2xl text-[#0284C7] dark:text-[#38BDF8] shrink-0" aria-label="Sáng/Tối">
        <span data-icon-sun class="hidden text-[#F59E0B]"><?= engplay_icon('sun', 'w-4 h-4') ?></span>
        <span data-icon-moon><?= engplay_icon('moon', 'w-4 h-4') ?></span>
      </button>

      <button type="button" data-mute-toggle class="btn-cartoon btn-secondary h-9 px-3 rounded-2xl text-xs font-extrabold shrink-0 whitespace-nowrap" title="Bật / Tắt âm thanh">
        <span data-mute-icon>🔊</span>
        <span class="hidden sm:inline" data-mute-label>Âm thanh</span>
      </button>
    </div>
  </header>

  <!-- Nội dung câu hỏi -->
  <main class="flex-1 max-w-3xl w-full mx-auto px-4 py-6 sm:py-10 flex flex-col justify-between gap-6">
    <div id="lp-stage" class="space-y-5"></div>

    <!-- Thanh công cụ phụ -->
    <div id="lp-aux-bar" class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t-2 border-[#BAE6FD] dark:border-[#1E3A5F]">
      <div id="lp-grammar-links" class="flex flex-wrap items-center gap-2"></div>
      <div class="flex items-center gap-2">
        <button type="button" id="lp-open-comments" class="btn-cartoon btn-secondary h-9 px-3 rounded-2xl text-xs font-extrabold whitespace-nowrap">
          <?= engplay_icon('chat', 'w-4 h-4 text-[#0284C7] dark:text-[#38BDF8]') ?>
          <span>Bình luận (<span id="lp-comment-count" class="num-tabular">0</span>)</span>
        </button>
        <button type="button" id="lp-open-report" class="btn-cartoon btn-secondary h-9 px-3 rounded-2xl text-xs font-extrabold text-[#EF4444] whitespace-nowrap">
          <?= engplay_icon('flag', 'w-4 h-4') ?>
          <span>Báo lỗi</span>
        </button>
      </div>
    </div>
  </main>

  <!-- Footer kiểm tra & phản hồi -->
  <footer id="lp-footer" class="sticky bottom-0 z-20 ocean-topbar backdrop-blur border-t-2 px-4 py-4 transition-colors">
    <div class="max-w-3xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div id="lp-feedback" class="flex-1 min-w-0">
        <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Trả lời sai không bị trừ lượt — câu sai sẽ tự lưu vào mục Ôn lỗi sai.</span>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button type="button" id="lp-check-btn" class="btn-cartoon btn-primary w-full sm:w-auto h-11 px-8 rounded-2xl text-sm font-black whitespace-nowrap">
          Kiểm tra
        </button>
        <button type="button" id="lp-next-btn" class="hidden btn-cartoon btn-primary w-full sm:w-auto h-11 px-8 rounded-2xl text-sm font-black whitespace-nowrap">
          Tiếp tục
        </button>
      </div>
    </div>
  </footer>
</div>

<!-- Modal Bình luận câu hỏi -->
<div id="comment-modal" class="hidden fixed inset-0 z-50 bg-[#0B192C]/60 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="rounded-3xl ocean-surface max-w-lg w-full max-h-[85vh] flex flex-col overflow-hidden animate-pop">
    <div class="px-5 py-4 border-b-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-between">
      <h3 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Thảo luận câu hỏi</h3>
      <button type="button" data-close-modal="comment-modal" class="btn-cartoon btn-secondary h-8 w-8 rounded-xl"><?= engplay_icon('close', 'w-4 h-4') ?></button>
    </div>
    <div id="comment-list" class="p-5 overflow-y-auto space-y-3 flex-1"></div>
    <form id="comment-form" class="p-4 border-t-2 border-[#BAE6FD] dark:border-[#1E3A5F] bg-[#F0F7FF] dark:bg-[#0B192C] space-y-2">
      <div id="replying-banner" class="hidden text-xs font-extrabold text-[#0369A1] dark:text-[#7DD3FC] bg-[#E0F2FE] dark:bg-[#1B3657] px-3 py-1.5 rounded-xl flex items-center justify-between">
        <span>Đang trả lời bình luận...</span>
        <button type="button" id="cancel-reply" class="font-black">Hủy</button>
      </div>
      <input type="hidden" id="comment-parent-id" value="">
      <div class="flex gap-2">
        <input type="text" id="comment-body" required placeholder="Đặt câu hỏi hoặc chia sẻ mẹo nhớ..."
               class="flex-1 px-3.5 h-10 rounded-2xl ocean-input text-sm font-bold">
        <button type="submit" class="btn-cartoon btn-primary h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap">Gửi</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Báo lỗi đáp án -->
<div id="report-modal" class="hidden fixed inset-0 z-50 bg-[#0B192C]/60 backdrop-blur-xs flex items-center justify-center p-4">
  <div class="rounded-3xl ocean-surface max-w-md w-full overflow-hidden animate-pop">
    <div class="px-5 py-4 border-b-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-between">
      <h3 class="font-black text-lg text-[#EF4444]">Báo lỗi đáp án</h3>
      <button type="button" data-close-modal="report-modal" class="btn-cartoon btn-secondary h-8 w-8 rounded-xl"><?= engplay_icon('close', 'w-4 h-4') ?></button>
    </div>
    <form id="report-form" class="p-5 space-y-4">
      <div>
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Lý do</label>
        <select id="report-reason" class="w-full px-3.5 h-10 rounded-2xl ocean-input text-sm font-bold">
          <option value="Đáp án của tôi cũng hợp lệ">Đáp án của tôi cũng hợp lệ</option>
          <option value="Lỗi chính tả / ngữ pháp đề bài">Lỗi chính tả / ngữ pháp đề bài</option>
          <option value="Audio phát âm chưa rõ">Audio phát âm chưa rõ</option>
          <option value="Gợi ý giải thích chưa rõ">Gợi ý giải thích chưa rõ</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Chi tiết góp ý</label>
        <textarea id="report-detail" rows="3" required placeholder="Nhập câu trả lời hoặc lỗi bạn gặp phải..."
                  class="w-full p-3.5 rounded-2xl ocean-input text-sm font-semibold"></textarea>
      </div>
      <button type="submit" class="btn-cartoon btn-danger w-full h-11 rounded-2xl text-sm font-black">
        Gửi báo lỗi
      </button>
    </form>
  </div>
</div>

<script>
  window.__LESSON_DATA__ = <?= $lessonJson ?>;
</script>
