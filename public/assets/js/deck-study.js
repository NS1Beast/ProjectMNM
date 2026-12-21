/**
 * Engine học trực tiếp trên Bộ từ vựng cá nhân đa ngôn ngữ (Ocean Cartoon + Dark Mode)
 */
(() => {
  const data = window.__DECK_STUDY__;
  if (!data) return;

  const deck = data.deck;
  const cards = data.cards || [];
  const mode = data.mode;
  const speechLocale = data.speechLocale;
  const stage = document.getElementById('ds-stage');
  const progressBar = document.getElementById('ds-progress');
  const counterEl = document.getElementById('ds-counter');
  const dirToggle = document.getElementById('ds-direction');

  let direction = 'term_to_meaning';
  let index = 0;
  let score = 0;
  let flipped = false;

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function normUnicode(str) {
    return String(str ?? '')
      .normalize('NFC')
      .toLowerCase()
      .replace(/[.,!?;:'"()\[\]{}¿¡。、！？]/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();
  }

  function canSpeakTarget() {
    return Boolean(speechLocale) && EngPlay.supportsLocale(speechLocale);
  }

  function updateHeader() {
    const pct = cards.length > 0 ? Math.min(100, Math.round((index / cards.length) * 100)) : 0;
    if (progressBar) progressBar.style.width = `${pct}%`;
    if (counterEl) counterEl.textContent = `${Math.min(index + 1, cards.length)} / ${cards.length}`;
  }

  async function renderDone() {
    if (progressBar) progressBar.style.width = '100%';
    EngPlay.sfxComplete();
    let xpText = '';
    try {
      const res = await EngPlay.postJson(data.completeUrl, { score: mode === 'flashcard' ? cards.length : score, total: cards.length });
      xpText = ` (+${res.xp_earned} XP)`;
    } catch (_) {}

    stage.innerHTML = `
      <div class="animate-pop rounded-3xl ocean-surface p-8 text-center space-y-4">
        <h2 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Hoàn thành phiên học ${esc(deck.title)}!${xpText}</h2>
        ${mode !== 'flashcard' ? `<p class="text-sm font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">Kết quả: <strong class="text-[#10B981]">${score} / ${cards.length}</strong> câu đúng.</p>` : `<p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Bạn đã duyệt qua toàn bộ ${cards.length} thẻ flashcard.</p>`}
        <div class="flex flex-wrap justify-center gap-3 pt-2">
          <button type="button" id="ds-restart" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">Học lại</button>
          <a href="${data.deckUrl}" class="btn-cartoon btn-secondary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">Quay lại bộ từ</a>
        </div>
      </div>
    `;
    document.getElementById('ds-restart')?.addEventListener('click', () => {
      index = 0;
      score = 0;
      render();
    });
  }

  function renderFlashcard() {
    if (index >= cards.length) {
      renderDone();
      return;
    }
    updateHeader();
    flipped = false;
    const c = cards[index];
    const dir = deck.text_direction || 'auto';
    const isTermFront = direction === 'term_to_meaning';

    const frontMain = isTermFront ? c.term : c.meaning;
    const frontSub = isTermFront ? (c.reading || '') : (c.part_of_speech || '');
    const backMain = isTermFront ? c.meaning : c.term;
    const backSub = isTermFront ? `${c.term}${c.reading ? ' · ' + c.reading : ''}` : (c.reading || '');
    const frontDir = isTermFront ? dir : 'ltr';
    const backDir = isTermFront ? 'ltr' : dir;

    stage.innerHTML = `
      <div class="space-y-5 animate-pop">
        <div class="flip-scene">
          <div id="ds-flip-card" class="flip-card">
            <div class="flip-face rounded-3xl ocean-surface p-8 flex flex-col items-center justify-center text-center space-y-3">
              <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">${isTermFront ? esc(deck.target_language_label) : 'Nghĩa'} · Chạm để lật thẻ</div>
              <div dir="${esc(frontDir)}" class="term-multilang font-black text-3xl sm:text-4xl text-[#0F2942] dark:text-[#F0F9FF] safe-wrap">${esc(frontMain)}</div>
              ${frontSub ? `<div class="text-sm font-extrabold text-[#0284C7] dark:text-[#38BDF8]">${esc(frontSub)}</div>` : ''}
              ${
                canSpeakTarget() && isTermFront
                  ? `<button type="button" id="ds-speak-btn" class="btn-cartoon btn-primary mt-2 h-9 px-4 rounded-xl text-xs font-black whitespace-nowrap">🔊 Phát âm</button>`
                  : ''
              }
            </div>
            <div class="flip-face flip-face-back rounded-3xl bg-[#E0F2FE] dark:bg-[#12263F] border-2 border-[#0284C7] dark:border-[#38BDF8] shadow-[0_4px_0_#0369A1] dark:shadow-[0_4px_0_#071120] p-8 flex flex-col items-center justify-center text-center space-y-3">
              <div class="text-xs font-black text-[#0369A1] dark:text-[#7DD3FC]">${isTermFront ? 'Nghĩa & Ví dụ' : esc(deck.target_language_label)}</div>
              <div dir="${esc(backDir)}" class="term-multilang font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF] safe-wrap">${esc(backMain)}</div>
              ${backSub ? `<div class="term-multilang text-xs font-bold text-[#476582] dark:text-[#94A3B8]">${esc(backSub)}</div>` : ''}
              ${
                c.example_sentence
                  ? `<div class="p-3 rounded-2xl bg-white dark:bg-[#0B192C]/80 border border-[#BAE6FD] dark:border-[#1E3A5F] max-w-md w-full text-xs space-y-1">
                      <div dir="${esc(dir)}" class="term-multilang font-extrabold text-[#0F2942] dark:text-[#F0F9FF]">${esc(c.example_sentence)}</div>
                      ${c.example_translation ? `<div class="font-semibold text-[#476582] dark:text-[#94A3B8]">${esc(c.example_translation)}</div>` : ''}
                    </div>`
                  : ''
              }
              ${
                canSpeakTarget() && !isTermFront
                  ? `<button type="button" id="ds-speak-back" class="btn-cartoon btn-primary h-9 px-4 rounded-xl text-xs font-black whitespace-nowrap">🔊 Phát âm</button>`
                  : ''
              }
            </div>
          </div>
        </div>

        <div class="flex items-center justify-between gap-2">
          <button type="button" id="ds-prev" ${index === 0 ? 'disabled' : ''} class="btn-cartoon btn-secondary h-11 px-4 sm:px-5 rounded-2xl text-xs sm:text-sm font-black whitespace-nowrap">Thẻ trước</button>
          <button type="button" id="ds-flip-btn" class="btn-cartoon btn-soft h-11 px-5 rounded-2xl text-xs sm:text-sm font-black whitespace-nowrap">Lật thẻ</button>
          <button type="button" id="ds-next" class="btn-cartoon btn-primary h-11 px-4 sm:px-5 rounded-2xl text-xs sm:text-sm font-black whitespace-nowrap">${index === cards.length - 1 ? 'Hoàn thành' : 'Thẻ tiếp'}</button>
        </div>
      </div>
    `;

    const cardEl = document.getElementById('ds-flip-card');
    const doFlip = () => {
      flipped = !flipped;
      cardEl.classList.toggle('is-flipped', flipped);
    };
    cardEl.addEventListener('click', doFlip);
    document.getElementById('ds-flip-btn')?.addEventListener('click', doFlip);
    document.getElementById('ds-speak-btn')?.addEventListener('click', (e) => {
      e.stopPropagation();
      EngPlay.speak(c.term, speechLocale, 1.0);
    });
    document.getElementById('ds-speak-back')?.addEventListener('click', (e) => {
      e.stopPropagation();
      EngPlay.speak(c.term, speechLocale, 1.0);
    });
    document.getElementById('ds-prev')?.addEventListener('click', () => {
      if (index > 0) {
        index--;
        render();
      }
    });
    document.getElementById('ds-next')?.addEventListener('click', () => {
      index++;
      render();
    });
  }

  function renderQuiz() {
    if (index >= cards.length) {
      renderDone();
      return;
    }
    updateHeader();
    const c = cards[index];
    const dir = deck.text_direction || 'auto';
    const isTermFront = direction === 'term_to_meaning';
    const distractors = cards
      .filter((x) => x.id !== c.id)
      .sort(() => Math.random() - 0.5)
      .slice(0, 3);
    const options = [c, ...distractors].sort(() => Math.random() - 0.5);

    stage.innerHTML = `
      <div class="rounded-3xl ocean-surface p-6 space-y-5 animate-pop">
        <div class="text-center space-y-2">
          <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Chọn đáp án đúng cho:</div>
          <div dir="${isTermFront ? esc(dir) : 'ltr'}" class="term-multilang font-black text-3xl text-[#0F2942] dark:text-[#F0F9FF] safe-wrap">${esc(isTermFront ? c.term : c.meaning)}</div>
          ${isTermFront && c.reading ? `<div class="text-sm font-extrabold text-[#0284C7] dark:text-[#38BDF8]">${esc(c.reading)}</div>` : ''}
          ${canSpeakTarget() && isTermFront ? `<button type="button" id="ds-quiz-speak" class="btn-cartoon btn-soft h-9 px-3.5 rounded-xl text-xs font-black">🔊 Nghe</button>` : ''}
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
          ${options
            .map(
              (opt) => `
            <button type="button" data-quiz-id="${esc(opt.id)}" dir="${isTermFront ? 'ltr' : esc(dir)}"
                    class="term-multilang btn-cartoon btn-secondary justify-start p-4 rounded-2xl text-left font-extrabold text-sm sm:text-base">
              ${esc(isTermFront ? opt.meaning : opt.term)}
            </button>
          `
            )
            .join('')}
        </div>
        <div id="ds-quiz-feedback"></div>
      </div>
    `;

    document.getElementById('ds-quiz-speak')?.addEventListener('click', () => EngPlay.speak(c.term, speechLocale, 1.0));

    let answered = false;
    stage.querySelectorAll('[data-quiz-id]').forEach((btn) => {
      btn.addEventListener('click', () => {
        if (answered) return;
        answered = true;
        const picked = btn.getAttribute('data-quiz-id');
        const fb = document.getElementById('ds-quiz-feedback');
        if (picked === c.id) {
          score++;
          EngPlay.sfxCorrect();
          btn.className = 'p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border-2 border-[#10B981] text-left font-black text-[#10B981]';
          fb.innerHTML = `<div class="flex items-center justify-between p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border-2 border-[#10B981]"><span class="text-sm font-black text-[#10B981]">Chính xác!</span><button type="button" id="ds-q-next" class="btn-cartoon btn-primary h-9 px-4 rounded-xl text-xs font-black">Tiếp</button></div>`;
        } else {
          EngPlay.sfxWrong();
          btn.className = 'p-4 rounded-2xl bg-red-50 dark:bg-red-950/50 border-2 border-[#EF4444] text-left font-black text-[#EF4444]';
          const rightText = isTermFront ? c.meaning : c.term;
          fb.innerHTML = `<div class="flex items-center justify-between gap-2 p-3.5 rounded-2xl bg-red-50 dark:bg-red-950/50 border-2 border-[#EF4444]"><span class="text-xs sm:text-sm font-extrabold text-[#EF4444]">Đáp án đúng: <strong class="term-multilang">${esc(rightText)}</strong></span><button type="button" id="ds-q-next" class="btn-cartoon btn-primary h-9 px-4 rounded-xl text-xs font-black shrink-0">Tiếp</button></div>`;
        }
        document.getElementById('ds-q-next')?.addEventListener('click', () => {
          index++;
          render();
        });
      });
    });
  }

  function renderType() {
    if (index >= cards.length) {
      renderDone();
      return;
    }
    updateHeader();
    const c = cards[index];
    const dir = deck.text_direction || 'auto';
    const promptIsTerm = direction === 'term_to_meaning';
    const promptText = promptIsTerm ? c.term : c.meaning;
    const expectedText = promptIsTerm ? c.meaning : c.term;
    const inputDir = promptIsTerm ? 'ltr' : dir;

    stage.innerHTML = `
      <div class="rounded-3xl ocean-surface p-6 space-y-5 animate-pop">
        <div class="text-center space-y-2">
          <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">${promptIsTerm ? 'Gõ nghĩa của từ sau:' : `Gõ lại từ gốc (${esc(deck.target_language_label)}):`}</div>
          <div dir="${promptIsTerm ? esc(dir) : 'ltr'}" class="term-multilang font-black text-3xl text-[#0F2942] dark:text-[#F0F9FF] safe-wrap">${esc(promptText)}</div>
          ${!promptIsTerm && c.reading ? `<div class="text-xs font-bold text-[#0284C7] dark:text-[#38BDF8]">Gợi ý phiên âm: ${esc(c.reading)}</div>` : ''}
        </div>

        <form id="ds-type-form" class="space-y-3">
          <input type="text" id="ds-type-input" dir="${esc(inputDir)}" autocomplete="off" required
                 placeholder="${promptIsTerm ? 'Nhập nghĩa...' : 'Nhập từ/cụm từ gốc...'}"
                 class="term-multilang w-full h-12 px-4 rounded-2xl ocean-input text-lg font-extrabold text-center">
          <button type="submit" id="ds-type-submit" class="btn-cartoon btn-primary w-full h-11 rounded-2xl text-sm font-black">Kiểm tra</button>
        </form>
        <div id="ds-type-feedback"></div>
      </div>
    `;

    const inputEl = document.getElementById('ds-type-input');
    inputEl?.focus();
    let checked = false;

    document.getElementById('ds-type-form')?.addEventListener('submit', (e) => {
      e.preventDefault();
      if (checked) {
        index++;
        render();
        return;
      }
      checked = true;
      const val = inputEl.value;
      const ok = normUnicode(val) === normUnicode(expectedText);
      const fb = document.getElementById('ds-type-feedback');
      document.getElementById('ds-type-submit').textContent = 'Câu tiếp theo';

      if (ok) {
        score++;
        EngPlay.sfxCorrect();
        fb.innerHTML = `<div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border-2 border-[#10B981] text-sm font-black text-[#10B981]">Chính xác! <span class="term-multilang">${esc(c.term)}</span> = ${esc(c.meaning)}</div>`;
      } else {
        EngPlay.sfxWrong();
        fb.innerHTML = `<div class="p-3.5 rounded-2xl bg-red-50 dark:bg-red-950/50 border-2 border-[#EF4444] text-sm font-extrabold text-[#EF4444]">Chưa khớp. Đáp án chuẩn: <strong class="term-multilang" dir="${esc(inputDir)}">${esc(expectedText)}</strong></div>`;
      }
    });
  }

  function render() {
    if (mode === 'quiz') renderQuiz();
    else if (mode === 'type') renderType();
    else renderFlashcard();
  }

  dirToggle?.addEventListener('change', () => {
    direction = dirToggle.value;
    index = 0;
    score = 0;
    render();
  });

  render();
})();
