(() => {
  const data = window.__LESSON_DATA__;
  if (!data) return;

  const exercises = data.exercises || [];
  const stage = document.getElementById('lp-stage');
  const progressBar = document.getElementById('lp-progress');
  const counterEl = document.getElementById('lp-counter');
  const footer = document.getElementById('lp-footer');
  const feedbackEl = document.getElementById('lp-feedback');
  const checkBtn = document.getElementById('lp-check-btn');
  const nextBtn = document.getElementById('lp-next-btn');
  const grammarLinksEl = document.getElementById('lp-grammar-links');
  const commentCountEl = document.getElementById('lp-comment-count');
  const auxBar = document.getElementById('lp-aux-bar');

  let index = 0;
  let correctCount = 0;
  let checked = false;
  let currentAnswer = '';
  let selectedTileIndices = [];
  const startTime = Date.now();

  const typeLabels = {
    mcq: 'Trắc nghiệm',
    translate: 'Dịch câu',
    tile_order: 'Ghép thẻ từ',
    fill_blank: 'Điền chỗ trống',
    listen_select: 'Nghe chọn đáp án',
  };

  function escHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function currentEx() {
    return exercises[index] || null;
  }

  function renderExercise() {
    const ex = currentEx();
    if (!ex) {
      finishLesson();
      return;
    }

    checked = false;
    currentAnswer = '';
    selectedTileIndices = [];

    counterEl.textContent = `${index + 1} / ${exercises.length}`;
    progressBar.style.width = `${Math.round((index / Math.max(1, exercises.length)) * 100)}%`;

    footer.className = 'sticky bottom-0 z-20 ocean-topbar backdrop-blur border-t-2 px-4 py-4 transition-colors';
    feedbackEl.innerHTML = '<span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Trả lời sai không bị trừ lượt — câu sai sẽ tự lưu vào mục Ôn lỗi sai.</span>';
    checkBtn.classList.remove('hidden');
    nextBtn.classList.add('hidden');
    checkBtn.disabled = false;

    const gLinks = ex.grammar_links || [];
    grammarLinksEl.innerHTML = gLinks
      .map(
        (g) =>
          `<a href="${data.endpoints.grammarBase}${encodeURIComponent(g.slug)}" target="_blank" class="btn-cartoon btn-soft h-9 px-3 rounded-2xl text-xs font-extrabold whitespace-nowrap">Ngữ pháp: ${escHtml(g.title)}</a>`
      )
      .join('');
    commentCountEl.textContent = String((ex.comments || []).length);

    const payload = ex.payload || {};
    let bodyHtml = '';

    if (ex.type === 'mcq') {
      bodyHtml = `
        <div class="grid gap-3">
          ${(payload.options || [])
            .map(
              (opt, i) => `
            <button type="button" data-mcq-opt="${i}" class="lp-mcq-btn btn-cartoon btn-secondary justify-start text-left p-4 rounded-2xl font-extrabold text-sm sm:text-base flex items-center gap-3 w-full">
              <span class="w-7 h-7 rounded-xl bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-xs font-black text-[#0369A1] dark:text-[#7DD3FC] shrink-0 num-tabular">${i + 1}</span>
              <span class="flex-1">${escHtml(opt)}</span>
            </button>
          `
            )
            .join('')}
        </div>
      `;
    } else if (ex.type === 'translate') {
      bodyHtml = `
        <div class="space-y-4">
          <div class="p-4 rounded-2xl ocean-subtle font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">
            “${escHtml(payload.source_text || '')}”
          </div>
          <textarea id="lp-translate-input" rows="3" placeholder="${escHtml(payload.placeholder || 'Nhập câu tiếng Hàn của bạn...')}"
            class="w-full p-4 rounded-2xl ocean-input text-base font-bold"></textarea>
        </div>
      `;
    } else if (ex.type === 'tile_order') {
      bodyHtml = `
        <div class="space-y-5">
          <div id="lp-tile-dropzone" class="min-h-[76px] p-3.5 rounded-2xl ocean-surface-flat border-dashed flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Chạm các thẻ từ bên dưới (hoặc kéo thả) để ghép câu...</span>
          </div>
          <div id="lp-tile-bank" class="flex flex-wrap gap-2.5"></div>
        </div>
      `;
    } else if (ex.type === 'fill_blank') {
      bodyHtml = `
        <div class="space-y-4">
          <div class="p-5 rounded-3xl ocean-surface text-base sm:text-lg font-extrabold text-[#0F2942] dark:text-[#F0F9FF] leading-relaxed">
            ${escHtml(payload.sentence_before || '')}
            <input type="text" id="lp-fill-input" placeholder="___" class="mx-1.5 px-3 py-1 w-40 rounded-xl ocean-input text-[#0284C7] dark:text-[#38BDF8] font-black text-center">
            ${escHtml(payload.sentence_after || '')}
          </div>
          ${
            Array.isArray(payload.choices) && payload.choices.length
              ? `<div class="flex flex-wrap gap-2">
                  ${payload.choices
                    .map(
                      (ch) =>
                        `<button type="button" data-fill-chip="${escHtml(ch)}" class="btn-cartoon btn-secondary h-10 px-4 rounded-2xl text-sm font-black">${escHtml(ch)}</button>`
                    )
                    .join('')}
                </div>`
              : ''
          }
        </div>
      `;
    } else if (ex.type === 'listen_select') {
      bodyHtml = `
        <div class="space-y-4">
          <div class="p-5 rounded-3xl ocean-subtle flex flex-wrap items-center justify-center gap-3">
            <button type="button" id="lp-play-normal" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">
              🔊 Nghe chuẩn (1x)
            </button>
            <button type="button" id="lp-play-slow" class="btn-cartoon btn-secondary h-11 px-5 rounded-2xl text-sm font-black whitespace-nowrap">
              Nghe chậm (0.75x)
            </button>
          </div>
          <div class="grid gap-3">
            ${(payload.options || [])
              .map(
                (opt, i) => `
              <button type="button" data-mcq-opt="${i}" class="lp-mcq-btn btn-cartoon btn-secondary justify-start text-left p-4 rounded-2xl font-extrabold text-sm sm:text-base flex items-center gap-3 w-full">
                <span class="w-7 h-7 rounded-xl bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-xs font-black text-[#0369A1] dark:text-[#7DD3FC] shrink-0 num-tabular">${i + 1}</span>
                <span class="flex-1">${escHtml(opt)}</span>
              </button>
            `
              )
              .join('')}
          </div>
        </div>
      `;
    }

    stage.innerHTML = `
      <div class="animate-pop space-y-4">
        <div class="flex items-center gap-2">
          <span class="px-3 py-1 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[#0369A1] dark:text-[#7DD3FC] text-xs font-black">${escHtml(typeLabels[ex.type] || ex.type)}</span>
          <span class="px-2.5 py-0.5 rounded-full bg-[#0284C7] text-white text-xs font-black">${escHtml(ex.cefr_level || 'TOPIK 1')}</span>
        </div>
        <h2 class="font-black text-xl sm:text-2xl text-[#0F2942] dark:text-[#F0F9FF] leading-snug">${escHtml(ex.prompt)}</h2>
        ${bodyHtml}
      </div>
    `;

    bindExerciseControls(ex);
  }

  function bindExerciseControls(ex) {
    const payload = ex.payload || {};

    if (ex.type === 'mcq' || ex.type === 'listen_select') {
      const buttons = stage.querySelectorAll('.lp-mcq-btn');
      buttons.forEach((btn) => {
        btn.addEventListener('click', () => {
          if (checked) return;
          buttons.forEach((b) => {
            b.classList.remove('!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]');
          });
          btn.classList.add('!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]');
          currentAnswer = btn.getAttribute('data-mcq-opt') || '';
        });
      });

      if (ex.type === 'listen_select') {
        const audioText = payload.audio_text || '';
        const locale = payload.speech_locale || 'ko-KR';
        const audioUrl = ex.audio_url || '';
        document.getElementById('lp-play-normal')?.addEventListener('click', () => EngPlay.speak(audioText, locale, 1.0, audioUrl));
        document.getElementById('lp-play-slow')?.addEventListener('click', () => EngPlay.speak(audioText, locale, 0.75, audioUrl));
      }
    }

    if (ex.type === 'translate') {
      const input = document.getElementById('lp-translate-input');
      input?.addEventListener('input', () => {
        currentAnswer = input.value;
      });
      input?.focus();
    }

    if (ex.type === 'fill_blank') {
      const input = document.getElementById('lp-fill-input');
      input?.addEventListener('input', () => {
        currentAnswer = input.value;
      });
      stage.querySelectorAll('[data-fill-chip]').forEach((chip) => {
        chip.addEventListener('click', () => {
          if (checked) return;
          const val = chip.getAttribute('data-fill-chip') || '';
          if (input) input.value = val;
          currentAnswer = val;
        });
      });
      input?.focus();
    }

    if (ex.type === 'tile_order') {
      const tiles = payload.tiles || [];
      const dropzone = document.getElementById('lp-tile-dropzone');
      const bank = document.getElementById('lp-tile-bank');
      let dragPos = null;

      function redrawTiles() {
        currentAnswer = selectedTileIndices.map((idx) => tiles[idx]).join(' ');
        if (selectedTileIndices.length === 0) {
          dropzone.innerHTML = '<span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Chạm các thẻ từ bên dưới (hoặc kéo thả) để ghép câu...</span>';
        } else {
          dropzone.innerHTML = selectedTileIndices
            .map(
              (tileIdx, pos) =>
                `<button type="button" draggable="true" data-selected-pos="${pos}" class="btn-cartoon btn-primary h-10 px-3.5 rounded-2xl text-sm font-black cursor-grab">${escHtml(tiles[tileIdx])}</button>`
            )
            .join('');
          dropzone.querySelectorAll('[data-selected-pos]').forEach((btn) => {
            const pos = parseInt(btn.getAttribute('data-selected-pos'), 10);
            btn.addEventListener('click', () => {
              if (checked) return;
              selectedTileIndices.splice(pos, 1);
              redrawTiles();
            });
            btn.addEventListener('dragstart', () => {
              dragPos = pos;
            });
            btn.addEventListener('dragover', (e) => e.preventDefault());
            btn.addEventListener('drop', (e) => {
              e.preventDefault();
              if (checked || dragPos === null || dragPos === pos) return;
              const [moved] = selectedTileIndices.splice(dragPos, 1);
              selectedTileIndices.splice(pos, 0, moved);
              dragPos = null;
              redrawTiles();
            });
          });
        }

        bank.innerHTML = tiles
          .map((word, idx) => {
            const used = selectedTileIndices.includes(idx);
            return `<button type="button" data-bank-idx="${idx}" ${used ? 'disabled' : ''} class="btn-cartoon h-10 px-3.5 rounded-2xl text-sm font-extrabold ${
              used ? 'bg-[#E0F2FE] dark:bg-[#1B3657] text-transparent border-2 border-[#BAE6FD] dark:border-[#1E3A5F] select-none' : 'btn-secondary'
            }">${escHtml(word)}</button>`;
          })
          .join('');
        bank.querySelectorAll('[data-bank-idx]').forEach((btn) => {
          btn.addEventListener('click', () => {
            if (checked) return;
            const idx = parseInt(btn.getAttribute('data-bank-idx'), 10);
            if (!selectedTileIndices.includes(idx)) {
              selectedTileIndices.push(idx);
              redrawTiles();
            }
          });
        });
      }

      redrawTiles();
    }
  }

  async function submitCheck() {
    const ex = currentEx();
    if (!ex || checked) return;

    if (String(currentAnswer).trim() === '') {
      EngPlay.toast('Vui lòng chọn hoặc nhập câu trả lời trước khi kiểm tra.', 'info');
      return;
    }

    checkBtn.disabled = true;
    try {
      const res = await EngPlay.postJson(data.endpoints.check, {
        exercise_id: ex.id,
        answer: currentAnswer,
      });

      checked = true;
      checkBtn.classList.add('hidden');
      nextBtn.classList.remove('hidden');

      if (res.is_correct) {
        correctCount++;
        EngPlay.sfxCorrect();
        footer.className = 'sticky bottom-0 z-20 bg-emerald-50 dark:bg-emerald-950/80 border-t-2 border-[#10B981] px-4 py-4 transition-colors';
        feedbackEl.innerHTML = `
          <div class="text-[#10B981] font-black text-base">Chính xác!</div>
          ${res.explanation ? `<div class="text-xs font-bold text-emerald-800 dark:text-emerald-200 mt-0.5">${escHtml(res.explanation)}</div>` : ''}
        `;
      } else {
        EngPlay.sfxWrong();
        footer.className = 'sticky bottom-0 z-20 bg-red-50 dark:bg-red-950/80 border-t-2 border-[#EF4444] px-4 py-4 transition-colors';
        feedbackEl.innerHTML = `
          <div class="text-[#EF4444] font-black text-base">Chưa đúng (đã lưu vào Ôn lỗi sai)</div>
          <div class="text-xs font-extrabold text-red-800 dark:text-red-200 mt-0.5">Đáp án chuẩn: <span class="underline">${escHtml(res.correct_answer)}</span></div>
          ${res.explanation ? `<div class="text-xs font-semibold text-red-700 dark:text-red-300 mt-0.5">${escHtml(res.explanation)}</div>` : ''}
        `;
      }
    } catch (err) {
      checkBtn.disabled = false;
      EngPlay.toast(err.message || 'Lỗi kiểm tra đáp án', 'error');
    }
  }

  async function finishLesson() {
    progressBar.style.width = '100%';
    auxBar.classList.add('hidden');
    footer.classList.add('hidden');
    EngPlay.sfxComplete();

    const elapsedSeconds = Math.max(10, Math.round((Date.now() - startTime) / 1000));
    stage.innerHTML = '<div class="text-center py-12 font-black text-[#476582] dark:text-[#94A3B8]">Đang tổng kết kết quả học tập...</div>';

    try {
      const res = await EngPlay.postJson(data.endpoints.complete, {
        mode: data.mode,
        correct_count: correctCount,
        total_count: exercises.length,
        elapsed_seconds: elapsedSeconds,
      });

      stage.innerHTML = `
        <div class="animate-pop rounded-3xl ocean-surface p-6 sm:p-8 text-center space-y-6">
          <div class="space-y-1">
            <h1 class="font-black text-3xl text-[#0F2942] dark:text-[#F0F9FF]">${res.is_legendary ? 'Chinh phục Legendary thành công!' : 'Hoàn thành bài học!'}</h1>
            <p class="text-sm text-[#476582] dark:text-[#94A3B8] font-bold">${escHtml(data.lesson.title)}</p>
          </div>

          <div class="grid grid-cols-3 gap-3 max-w-md mx-auto">
            <div class="p-3.5 rounded-2xl ocean-subtle">
              <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">XP nhận</div>
              <div class="font-black text-2xl text-[#0284C7] dark:text-[#38BDF8] mt-1 num-tabular">+${res.xp_earned}</div>
              ${res.boosted ? '<div class="text-[10px] font-black text-[#F59E0B]">Boost 2x</div>' : ''}
            </div>
            <div class="p-3.5 rounded-2xl ocean-subtle">
              <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Chính xác</div>
              <div class="font-black text-2xl text-[#10B981] mt-1 num-tabular">${res.accuracy}%</div>
              <div class="text-[10px] font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">${correctCount}/${exercises.length} câu</div>
            </div>
            <div class="p-3.5 rounded-2xl ocean-subtle">
              <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Thời gian</div>
              <div class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] mt-1 num-tabular">${res.study_minutes}p</div>
              <div class="text-[10px] font-bold text-[#0284C7] dark:text-[#38BDF8] num-tabular">${escHtml(res.cefr_level)} · ${res.cefr_score}/160</div>
            </div>
          </div>

          ${
            res.awarded_freeze
              ? '<div class="p-3 rounded-2xl ocean-subtle text-[#0369A1] dark:text-[#7DD3FC] text-xs font-black">Chúc mừng mốc 7 ngày chăm chỉ! Bạn vừa nhận +1 Streak Freeze miễn phí!</div>'
              : ''
          }

          <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
            <a href="${data.endpoints.learn}" class="btn-cartoon btn-primary h-11 px-8 rounded-2xl text-sm font-black whitespace-nowrap">
              Tiếp tục Lộ trình
            </a>
          </div>
        </div>
      `;
    } catch (err) {
      stage.innerHTML = `<div class="p-6 rounded-2xl bg-red-50 dark:bg-red-950/50 border-2 border-[#EF4444] text-[#EF4444] font-bold">Lỗi lưu kết quả: ${escHtml(err.message)}</div>`;
    }
  }

  checkBtn.addEventListener('click', submitCheck);
  nextBtn.addEventListener('click', () => {
    index++;
    renderExercise();
  });

  document.addEventListener('keydown', (e) => {
    const tag = (e.target.tagName || '').toLowerCase();
    const inModal =
      !document.getElementById('comment-modal').classList.contains('hidden') ||
      !document.getElementById('report-modal').classList.contains('hidden');
    if (inModal) return;

    const ex = currentEx();
    if (!ex) return;

    if ((ex.type === 'mcq' || ex.type === 'listen_select') && !checked && ['1', '2', '3', '4'].includes(e.key)) {
      const btn = stage.querySelector(`[data-mcq-opt="${parseInt(e.key, 10) - 1}"]`);
      if (btn) btn.click();
    } else if (e.key === 'Enter' && tag !== 'textarea') {
      e.preventDefault();
      if (!checked) submitCheck();
      else nextBtn.click();
    }
  });

  const commentModal = document.getElementById('comment-modal');
  const reportModal = document.getElementById('report-modal');
  const commentList = document.getElementById('comment-list');
  const parentInput = document.getElementById('comment-parent-id');
  const replyingBanner = document.getElementById('replying-banner');

  function renderComments() {
    const ex = currentEx();
    if (!ex) return;
    const all = ex.comments || [];
    commentCountEl.textContent = String(all.length);
    const roots = all.filter((c) => !c.parent_id);
    if (roots.length === 0) {
      commentList.innerHTML = '<div class="text-center text-xs font-bold text-[#476582] dark:text-[#94A3B8] py-8">Chưa có bình luận nào cho câu hỏi này.</div>';
      return;
    }

    commentList.innerHTML = roots
      .map((root) => {
        const replies = all.filter((r) => r.parent_id === root.id);
        return `
        <div class="p-3.5 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
          <div class="flex items-start justify-between gap-2">
            <span class="text-xs font-black text-[#0F2942] dark:text-[#F0F9FF]">${escHtml(root.user_name)}</span>
            <button type="button" data-reply-id="${escHtml(root.id)}" class="text-[11px] font-extrabold text-[#0284C7] dark:text-[#38BDF8] hover:underline">Trả lời</button>
          </div>
          <p class="text-sm font-semibold text-[#0F2942] dark:text-[#F0F9FF]">${escHtml(root.body)}</p>
          ${
            replies.length
              ? `<div class="pl-4 border-l-2 border-[#0284C7] dark:border-[#38BDF8] space-y-2 pt-1">
                  ${replies
                    .map(
                      (rep) => `
                    <div class="p-2.5 rounded-xl bg-white dark:bg-[#12263F] border border-[#BAE6FD] dark:border-[#1E3A5F] text-xs space-y-1">
                      <div class="font-black text-[#0F2942] dark:text-[#F0F9FF]">${escHtml(rep.user_name)}</div>
                      <div class="text-[#476582] dark:text-[#94A3B8] font-semibold">${escHtml(rep.body)}</div>
                    </div>
                  `
                    )
                    .join('')}
                </div>`
              : ''
          }
        </div>
      `;
      })
      .join('');

    commentList.querySelectorAll('[data-reply-id]').forEach((btn) => {
      btn.addEventListener('click', () => {
        parentInput.value = btn.getAttribute('data-reply-id') || '';
        replyingBanner.classList.remove('hidden');
        document.getElementById('comment-body')?.focus();
      });
    });
  }

  document.getElementById('lp-open-comments')?.addEventListener('click', () => {
    renderComments();
    commentModal.classList.remove('hidden');
  });

  document.getElementById('cancel-reply')?.addEventListener('click', () => {
    parentInput.value = '';
    replyingBanner.classList.add('hidden');
  });

  document.getElementById('comment-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const ex = currentEx();
    const bodyEl = document.getElementById('comment-body');
    const body = bodyEl.value.trim();
    if (!ex || !body) return;
    try {
      const res = await EngPlay.postJson(data.endpoints.comment, {
        exercise_id: ex.id,
        parent_id: parentInput.value,
        body,
      });
      ex.comments = ex.comments || [];
      ex.comments.push(res.comment);
      bodyEl.value = '';
      parentInput.value = '';
      replyingBanner.classList.add('hidden');
      renderComments();
      EngPlay.toast('Đã đăng bình luận!', 'success');
    } catch (err) {
      EngPlay.toast(err.message, 'error');
    }
  });

  document.getElementById('lp-open-report')?.addEventListener('click', () => {
    reportModal.classList.remove('hidden');
  });

  document.getElementById('report-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const ex = currentEx();
    const reason = document.getElementById('report-reason').value;
    const detailEl = document.getElementById('report-detail');
    const detail = detailEl.value.trim();
    if (!ex || !detail) return;
    try {
      await EngPlay.postJson(data.endpoints.report, {
        exercise_id: ex.id,
        reason,
        detail,
      });
      detailEl.value = '';
      reportModal.classList.add('hidden');
      EngPlay.toast('Đã gửi báo lỗi đáp án!', 'success');
    } catch (err) {
      EngPlay.toast(err.message, 'error');
    }
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById(btn.getAttribute('data-close-modal'))?.classList.add('hidden');
    });
  });

  renderExercise();
})();
