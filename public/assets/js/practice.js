/**
 * EngPlay Practice Hub Interactive Engines (Ocean Cartoon + Dark Mode)
 */
(() => {
  // 1. MISTAKES RESOLVER
  document.querySelectorAll('[data-mistake-form]').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const mistakeId = form.getAttribute('data-mistake-id');
      const exerciseId = form.getAttribute('data-exercise-id');
      const endpoint = form.getAttribute('data-endpoint');
      const inputEl = form.querySelector('[name="answer"]:checked') || form.querySelector('[name="answer"]');
      const answer = inputEl ? inputEl.value : '';
      const feedback = form.querySelector('[data-mistake-feedback]');

      if (String(answer).trim() === '') {
        EngPlay.toast('Vui lòng chọn hoặc nhập đáp án.', 'info');
        return;
      }

      try {
        const res = await EngPlay.postJson(endpoint, { mistake_id: mistakeId, exercise_id: exerciseId, answer });
        if (res.is_correct) {
          EngPlay.sfxCorrect();
          feedback.innerHTML = `<div class="p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border-2 border-[#10B981] text-emerald-800 dark:text-emerald-200 text-xs font-extrabold">Chính xác! Lỗi sai này đã được đánh dấu hoàn tất (+10 XP). ${res.explanation || ''}</div>`;
          const card = form.closest('[data-mistake-card]');
          if (card) {
            card.classList.add('opacity-75');
            const badge = card.querySelector('[data-mistake-status]');
            if (badge) {
              badge.textContent = 'Đã sửa xong';
              badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-black bg-emerald-50 dark:bg-emerald-950/50 text-[#10B981] border border-[#10B981]';
            }
          }
        } else {
          EngPlay.sfxWrong();
          feedback.innerHTML = `<div class="p-3 rounded-2xl bg-red-50 dark:bg-red-950/50 border-2 border-[#EF4444] text-red-800 dark:text-red-200 text-xs font-extrabold">Chưa đúng. Đáp án chuẩn: <u>${res.correct_answer}</u>. ${res.explanation || ''}</div>`;
        }
      } catch (err) {
        EngPlay.toast(err.message, 'error');
      }
    });
  });

  // 2. DICTATION ENGINE
  document.querySelectorAll('[data-dictation-card]').forEach((card) => {
    const text = card.getAttribute('data-text') || '';
    const locale = card.getAttribute('data-locale') || 'ko-KR';
    const audioUrl = card.getAttribute('data-audio-url') || '';
    const trackId = card.getAttribute('data-track-id') || '';
    const endpoint = card.getAttribute('data-endpoint') || '';
    const speedSel = card.querySelector('[data-dict-speed]');
    const input = card.querySelector('[data-dict-input]');
    const resultBox = card.querySelector('[data-dict-result]');

    card.querySelector('[data-dict-play]')?.addEventListener('click', () => {
      const rate = parseFloat(speedSel ? speedSel.value : '1') || 1;
      EngPlay.speak(text, locale, rate, audioUrl);
    });

    card.querySelector('[data-dict-check]')?.addEventListener('click', async () => {
      const typed = input ? input.value.trim() : '';
      if (!typed) {
        EngPlay.toast('Hãy nghe và gõ lại câu bạn nghe được.', 'info');
        return;
      }
      try {
        const res = await EngPlay.postJson(endpoint, { track_id: trackId, typed });
        const diff = res.diff;
        if (diff.accuracy >= 80) EngPlay.sfxCorrect();
        else EngPlay.sfxWrong();

        const chips = (diff.tokens || [])
          .map((t) => {
            if (t.status === 'correct') {
              return `<span class="px-2.5 py-0.5 rounded-xl bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-200 font-extrabold">${t.word}</span>`;
            }
            if (t.status === 'missing') {
              return `<span class="px-2.5 py-0.5 rounded-xl bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-200 border border-[#F59E0B] font-extrabold underline decoration-dotted" title="Từ bị thiếu">${t.word} (thiếu)</span>`;
            }
            return `<span class="px-2.5 py-0.5 rounded-xl bg-red-100 dark:bg-red-950/60 text-[#EF4444] line-through font-bold" title="Từ gõ dư hoặc sai">${t.word}</span>`;
          })
          .join(' ');

        resultBox.innerHTML = `
          <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/80 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2.5 animate-pop">
            <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-black">
              <span class="text-[#0F2942] dark:text-[#F0F9FF] num-tabular">Độ chính xác: <strong class="${diff.accuracy >= 80 ? 'text-[#10B981]' : 'text-[#F59E0B]'}">${diff.accuracy}%</strong> (${diff.correct_words}/${diff.total_expected} từ)</span>
              <span class="text-[#476582] dark:text-[#94A3B8]">Xanh: đúng · Vàng: thiếu · Đỏ: sai/dư</span>
            </div>
            <div class="flex flex-wrap gap-1.5 text-sm">${chips}</div>
            <div class="text-xs text-[#476582] dark:text-[#94A3B8] pt-2 border-t border-[#BAE6FD] dark:border-[#1E3A5F] space-y-0.5">
              <div><strong class="text-[#0F2942] dark:text-[#F0F9FF]">Câu gốc:</strong> ${res.expected}</div>
              <div><strong class="text-[#0F2942] dark:text-[#F0F9FF]">Dịch nghĩa:</strong> ${res.vietnamese}</div>
            </div>
          </div>
        `;
      } catch (err) {
        EngPlay.toast(err.message, 'error');
      }
    });
  });

  // 3. READING 1-TAP DICTIONARY POPOVER
  const readingRoot = document.getElementById('reading-interactive');
  if (readingRoot && window.__READING_DICT__) {
    const dict = window.__READING_DICT__;
    const saveEndpoint = readingRoot.getAttribute('data-save-endpoint');
    const popover = document.getElementById('word-popover');
    const popTerm = document.getElementById('pop-term');
    const popMeta = document.getElementById('pop-meta');
    const popMeaning = document.getElementById('pop-meaning');
    const popExample = document.getElementById('pop-example');
    const popSpeakBtn = document.getElementById('pop-speak');
    const popSaveSrsBtn = document.getElementById('pop-save-srs');
    const popSaveDeckBtn = document.getElementById('pop-save-deck');
    const popDeckSelect = document.getElementById('pop-deck-select');

    let activeEntry = null;

    readingRoot.querySelectorAll('[data-word-token]').forEach((span) => {
      span.addEventListener('click', () => {
        const key = (span.getAttribute('data-word-key') || '').toLowerCase();
        const raw = span.getAttribute('data-word-token') || key;
        const entry = dict[key] || {
          ipa: '',
          pos: 'word',
          meaning: 'Từ thông dụng trong đoạn đọc (bạn có thể lưu vào SRS hoặc bộ từ cá nhân).',
          example: raw,
        };
        activeEntry = { term: raw, ...entry };
        popTerm.textContent = raw;
        popMeta.textContent = `${entry.pos || ''} ${entry.ipa || ''}`.trim();
        popMeaning.textContent = entry.meaning;
        popExample.textContent = entry.example ? `Ví dụ: ${entry.example}` : '';
        popover.classList.remove('hidden');
      });
    });

    document.getElementById('pop-close')?.addEventListener('click', () => popover.classList.add('hidden'));
    popSpeakBtn?.addEventListener('click', () => {
      if (activeEntry) EngPlay.speak(activeEntry.term, 'ko-KR', 1.0);
    });

    async function saveActiveWord(target) {
      if (!activeEntry) return;
      try {
        const res = await EngPlay.postJson(saveEndpoint, {
          target,
          deck_id: popDeckSelect ? popDeckSelect.value : '',
          term: activeEntry.term,
          reading: activeEntry.ipa || '',
          part_of_speech: activeEntry.pos || '',
          meaning: activeEntry.meaning,
          example: activeEntry.example || '',
        });
        EngPlay.sfxCorrect();
        EngPlay.toast(res.message || 'Đã lưu từ thành công!', 'success');
      } catch (err) {
        EngPlay.toast(err.message, 'error');
      }
    }

    popSaveSrsBtn?.addEventListener('click', () => saveActiveWord('srs'));
    popSaveDeckBtn?.addEventListener('click', () => saveActiveWord('deck'));
  }

  // 4. SHADOWING AUDIO RECORDER STUDIO
  document.querySelectorAll('[data-shadowing-card]').forEach((card) => {
    const recBtn = card.querySelector('[data-rec-start]');
    const stopBtn = card.querySelector('[data-rec-stop]');
    const statusEl = card.querySelector('[data-rec-status]');
    const playbackEl = card.querySelector('[data-rec-audio]');
    let mediaRecorder = null;
    let chunks = [];

    recBtn?.addEventListener('click', async () => {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
        statusEl.textContent = 'Trình duyệt chưa hỗ trợ ghi âm hoặc chưa cấp quyền micro.';
        statusEl.className = 'text-xs font-extrabold text-[#F59E0B] bg-amber-50 dark:bg-amber-950/40 p-2.5 rounded-xl border border-[#F59E0B]';
        return;
      }
      try {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        chunks = [];
        mediaRecorder = new MediaRecorder(stream);
        mediaRecorder.ondataavailable = (e) => {
          if (e.data.size > 0) chunks.push(e.data);
        };
        mediaRecorder.onstop = () => {
          const blob = new Blob(chunks, { type: mediaRecorder.mimeType || 'audio/webm' });
          const url = URL.createObjectURL(blob);
          playbackEl.src = url;
          playbackEl.classList.remove('hidden');
          statusEl.textContent = 'Đã ghi âm xong! Bấm phát bên dưới để tự so sánh với giọng mẫu.';
          statusEl.className = 'text-xs font-extrabold text-[#10B981] bg-emerald-50 dark:bg-emerald-950/40 p-2.5 rounded-xl border border-[#10B981]';
          stream.getTracks().forEach((t) => t.stop());
        };
        mediaRecorder.start();
        recBtn.classList.add('hidden');
        stopBtn.classList.remove('hidden');
        statusEl.textContent = 'Đang ghi âm giọng đọc của bạn... Nhấn "Dừng ghi" khi đọc xong.';
        statusEl.className = 'text-xs font-extrabold text-[#EF4444] bg-red-50 dark:bg-red-950/40 p-2.5 rounded-xl border border-[#EF4444]';
      } catch (err) {
        statusEl.textContent = 'Chưa thể mở micro (chưa cấp quyền hoặc thiết bị không có micro). Bạn vẫn có thể nghe câu mẫu để đọc nhẩm theo.';
        statusEl.className = 'text-xs font-extrabold text-[#F59E0B] bg-amber-50 dark:bg-amber-950/40 p-2.5 rounded-xl border border-[#F59E0B]';
      }
    });

    stopBtn?.addEventListener('click', () => {
      if (mediaRecorder && mediaRecorder.state === 'recording') {
        mediaRecorder.stop();
      }
      stopBtn.classList.add('hidden');
      recBtn.classList.remove('hidden');
    });
  });

  // 5. RAPID REVIEW
  const rapidRoot = document.getElementById('rapid-root');
  if (rapidRoot && window.__RAPID_DATA__) {
    const items = window.__RAPID_DATA__.exercises || [];
    const rewardUrl = window.__RAPID_DATA__.rewardUrl;
    const timerEl = document.getElementById('rapid-timer');
    const scoreEl = document.getElementById('rapid-score');
    const stageEl = document.getElementById('rapid-stage');
    const startBtn = document.getElementById('rapid-start-btn');

    let timer = null;
    let timeLeft = 60;
    let score = 0;
    let idx = 0;

    function showQuestion() {
      if (timeLeft <= 0 || items.length === 0) return;
      const ex = items[idx % items.length];
      const payload = ex.payload || {};
      const options = ex.type === 'mcq' ? payload.options || [] : payload.choices || [];
      const correctVal = ex.type === 'mcq' ? String(payload.correct_index) : String((payload.accepted_answers || [])[0] || '');

      stageEl.innerHTML = `
        <div class="animate-pop space-y-4 text-left">
          <div class="text-xs font-black text-[#0284C7] dark:text-[#38BDF8] num-tabular">${ex.cefr_level || 'TOPIK 1'} · Câu #${idx + 1}</div>
          <h2 class="font-black text-xl text-[#0F2942] dark:text-[#F0F9FF]">${ex.prompt}</h2>
          ${ex.type === 'fill_blank' ? `<p class="text-base font-extrabold text-[#0F2942] dark:text-[#F0F9FF] ocean-subtle p-3.5 rounded-2xl">${payload.sentence_before} _____ ${payload.sentence_after}</p>` : ''}
          <div class="grid sm:grid-cols-2 gap-2.5">
            ${options
              .map((opt, i) => {
                const val = ex.type === 'mcq' ? String(i) : opt;
                return `<button type="button" data-rapid-ans="${encodeURIComponent(val)}" class="btn-cartoon btn-secondary justify-start p-3.5 rounded-2xl text-left text-sm font-extrabold">${opt}</button>`;
              })
              .join('')}
          </div>
        </div>
      `;

      stageEl.querySelectorAll('[data-rapid-ans]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const picked = decodeURIComponent(btn.getAttribute('data-rapid-ans') || '');
          if (picked.toLowerCase() === correctVal.toLowerCase()) {
            score++;
            scoreEl.textContent = String(score);
            EngPlay.sfxCorrect();
          } else {
            EngPlay.sfxWrong();
          }
          idx++;
          showQuestion();
        });
      });
    }

    async function endRapid() {
      clearInterval(timer);
      EngPlay.sfxComplete();
      let xpMsg = '';
      try {
        const res = await EngPlay.postJson(rewardUrl, { score, mode: 'rapid' });
        xpMsg = ` (+${res.xp_earned} XP)`;
      } catch (_) {}
      stageEl.innerHTML = `
        <div class="text-center py-8 space-y-4 animate-pop">
          <h2 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF] num-tabular">Hết giờ! Bạn đạt ${score} câu đúng${xpMsg}</h2>
          <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Chơi lại không giới hạn bất cứ lúc nào!</p>
          <button type="button" id="rapid-replay" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black">Chơi lại ngay</button>
        </div>
      `;
      document.getElementById('rapid-replay')?.addEventListener('click', startGame);
    }

    function startGame() {
      score = 0;
      idx = 0;
      timeLeft = 60;
      scoreEl.textContent = '0';
      timerEl.textContent = '60s';
      clearInterval(timer);
      timer = setInterval(() => {
        timeLeft--;
        timerEl.textContent = `${timeLeft}s`;
        if (timeLeft <= 0) endRapid();
      }, 1000);
      showQuestion();
    }

    startBtn?.addEventListener('click', startGame);
  }

  // 6. MATCH PAIRS
  const matchRoot = document.getElementById('match-root');
  if (matchRoot && window.__MATCH_DATA__) {
    const words = window.__MATCH_DATA__.words || [];
    const rewardUrl = window.__MATCH_DATA__.rewardUrl || '';
    const leftCol = document.getElementById('match-left');
    const rightCol = document.getElementById('match-right');
    const statusEl = document.getElementById('match-status');
    const resetBtn = document.getElementById('match-reset-btn');

    let selectedLeft = null;
    let selectedRight = null;
    let matchedCount = 0;
    let pairSet = [];

    function shuffle(arr) {
      return [...arr].sort(() => Math.random() - 0.5);
    }

    function initMatch() {
      selectedLeft = null;
      selectedRight = null;
      matchedCount = 0;
      pairSet = shuffle(words).slice(0, Math.min(6, words.length));
      const leftItems = shuffle(pairSet);
      const rightItems = shuffle(pairSet);

      if (statusEl) statusEl.textContent = `Đã ghép: 0 / ${pairSet.length} cặp`;

      leftCol.innerHTML = leftItems
        .map(
          (w) =>
            `<button type="button" data-match-left="${w.id}" class="btn-cartoon btn-secondary w-full py-3 px-3 rounded-2xl text-sm font-black">${w.term}</button>`
        )
        .join('');
      rightCol.innerHTML = rightItems
        .map(
          (w) =>
            `<button type="button" data-match-right="${w.id}" class="btn-cartoon btn-secondary w-full py-3 px-3 rounded-2xl text-xs sm:text-sm font-bold">${w.meaning}</button>`
        )
        .join('');

      leftCol.querySelectorAll('[data-match-left]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          leftCol.querySelectorAll('[data-match-left]').forEach((b) => b.classList.remove('!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]'));
          btn.classList.add('!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]');
          selectedLeft = btn;
          tryPair();
        });
      });

      rightCol.querySelectorAll('[data-match-right]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (btn.disabled) return;
          rightCol.querySelectorAll('[data-match-right]').forEach((b) => b.classList.remove('!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]'));
          btn.classList.add('!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]');
          selectedRight = btn;
          tryPair();
        });
      });
    }

    async function tryPair() {
      if (!selectedLeft || !selectedRight) return;
      const lid = selectedLeft.getAttribute('data-match-left');
      const rid = selectedRight.getAttribute('data-match-right');
      const lBtn = selectedLeft;
      const rBtn = selectedRight;
      selectedLeft = null;
      selectedRight = null;

      if (lid === rid) {
        EngPlay.sfxCorrect();
        [lBtn, rBtn].forEach((b) => {
          b.disabled = true;
          b.className = 'w-full py-3 px-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border-2 border-[#10B981] text-[#10B981] text-sm font-black opacity-80';
        });
        matchedCount++;
        if (statusEl) statusEl.textContent = `Đã ghép: ${matchedCount} / ${pairSet.length} cặp`;
        if (matchedCount === pairSet.length) {
          EngPlay.sfxComplete();
          let bonus = '';
          if (rewardUrl) {
            try {
              const res = await EngPlay.postJson(rewardUrl, { score: matchedCount, mode: 'match' });
              bonus = ` (+${res.xp_earned} XP)`;
            } catch (_) {}
          }
          if (statusEl) statusEl.textContent = `Hoàn thành ghép ${pairSet.length}/${pairSet.length} cặp${bonus}!`;
        }
      } else {
        EngPlay.sfxWrong();
        [lBtn, rBtn].forEach((b) => b.classList.add('!border-[#EF4444]', '!bg-red-50', 'dark:!bg-red-950/50'));
        setTimeout(() => {
          [lBtn, rBtn].forEach((b) =>
            b.classList.remove('!border-[#EF4444]', '!bg-red-50', 'dark:!bg-red-950/50', '!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]')
          );
        }, 420);
      }
    }

    resetBtn?.addEventListener('click', initMatch);
    initMatch();
  }
})();
