(() => {
  const data = window.__SRS_DATA__;
  if (!data) return;

  const queue = [...(data.queue || [])];
  const stage = document.getElementById('srs-stage');
  const progressBar = document.getElementById('srs-progress');
  const counterEl = document.getElementById('srs-counter');
  let reviewed = 0;
  let totalInitial = queue.length;
  let flipped = false;

  function esc(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function renderCurrent() {
    if (queue.length === 0) {
      if (progressBar) progressBar.style.width = '100%';
      if (counterEl) counterEl.textContent = `${reviewed} thẻ đã ôn`;
      stage.innerHTML = `
        <div class="animate-pop rounded-3xl ocean-surface p-8 text-center space-y-4">
          <h2 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">Hoàn thành hàng đợi ôn tập hôm nay!</h2>
          <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Bạn đã ôn xong <strong class="text-[#0284C7] dark:text-[#38BDF8] num-tabular">${reviewed}</strong> thẻ. Lịch ôn kế tiếp đã được tự động cập nhật.</p>
          <div class="flex flex-wrap justify-center gap-3 pt-2">
            <a href="${data.urls.srsAll}" class="btn-cartoon btn-secondary h-11 px-5 rounded-2xl text-xs font-black whitespace-nowrap">Ôn thêm cả thẻ chưa đến hạn</a>
            <a href="${data.urls.vocab}" class="btn-cartoon btn-primary h-11 px-5 rounded-2xl text-xs font-black whitespace-nowrap">Mở Kho từ vựng</a>
          </div>
        </div>
      `;
      if (reviewed > 0) EngPlay.sfxComplete();
      return;
    }

    flipped = false;
    const card = queue[0];
    const pct = totalInitial > 0 ? Math.min(100, Math.round((reviewed / totalInitial) * 100)) : 0;
    if (progressBar) progressBar.style.width = `${pct}%`;
    if (counterEl) counterEl.textContent = `Còn ${queue.length} thẻ · Đã ôn ${reviewed}`;

    const previews = card.previews || {};
    const canSpeak = card.speech_locale && EngPlay.supportsLocale(card.speech_locale);
    const dir = card.text_direction || 'auto';

    stage.innerHTML = `
      <div class="space-y-5 animate-pop">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">
          <span class="px-3 py-1 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] border border-[#BAE6FD] dark:border-[#1E3A5F] text-[#0369A1] dark:text-[#7DD3FC]">
            ${esc(card.language_label || 'Tiếng Anh')} · ${card.source_type === 'custom_card' ? 'Bộ từ cá nhân' : 'Từ hệ thống'}
          </span>
          <div class="flex items-center gap-2 num-tabular">
            <span>Lặp: <strong>${card.repetitions ?? 0}</strong></span>
            <span>·</span>
            <span>Hệ số: <strong>${Number(card.ease_factor ?? 2.5).toFixed(2)}</strong></span>
            <span>·</span>
            <span>Quên: <strong>${card.lapses ?? 0}</strong></span>
          </div>
        </div>

        <div class="flip-scene">
          <div id="srs-flip-card" class="flip-card">
            <div class="flip-face rounded-3xl ocean-surface p-6 sm:p-8 flex flex-col items-center justify-center text-center space-y-3">
              <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Chạm vào thẻ hoặc nhấn Space để lật</div>
              <div dir="${esc(dir)}" class="term-multilang font-black text-3xl sm:text-4xl text-[#0F2942] dark:text-[#F0F9FF] safe-wrap">${esc(card.term)}</div>
              ${card.reading ? `<div class="text-sm font-extrabold text-[#0284C7] dark:text-[#38BDF8]">${esc(card.reading)}</div>` : ''}
              ${
                canSpeak
                  ? `<div class="flex items-center gap-2 pt-2">
                      <button type="button" id="srs-speak-normal" class="btn-cartoon btn-primary h-9 px-3.5 rounded-xl text-xs font-black whitespace-nowrap">🔊 Đọc</button>
                      <button type="button" id="srs-speak-slow" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-xl text-xs font-black whitespace-nowrap">0.75x</button>
                    </div>`
                  : ''
              }
            </div>

            <div class="flip-face flip-face-back rounded-3xl bg-[#E0F2FE] dark:bg-[#12263F] border-2 border-[#0284C7] dark:border-[#38BDF8] shadow-[0_4px_0_#0369A1] dark:shadow-[0_4px_0_#071120] p-6 sm:p-8 flex flex-col items-center justify-center text-center space-y-3">
              <div class="text-xs font-black text-[#0369A1] dark:text-[#7DD3FC]">Nghĩa &amp; Ví dụ</div>
              <div class="font-black text-2xl sm:text-3xl text-[#0F2942] dark:text-[#F0F9FF] safe-wrap">${esc(card.meaning)}</div>
              ${card.reading ? `<div class="term-multilang text-xs font-bold text-[#476582] dark:text-[#94A3B8]">${esc(card.term)} · ${esc(card.reading)}</div>` : ''}
              ${
                card.example_sentence
                  ? `<div class="mt-2 p-3.5 rounded-2xl bg-white dark:bg-[#0B192C]/80 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] max-w-md w-full space-y-1">
                      <div dir="${esc(dir)}" class="term-multilang text-sm font-extrabold text-[#0F2942] dark:text-[#F0F9FF]">${esc(card.example_sentence)}</div>
                      ${card.example_translation ? `<div class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">${esc(card.example_translation)}</div>` : ''}
                    </div>`
                  : ''
              }
            </div>
          </div>
        </div>

        <div id="srs-flip-hint" class="text-center">
          <button type="button" id="srs-reveal-btn" class="btn-cartoon btn-primary h-11 px-8 rounded-2xl text-sm font-black whitespace-nowrap">
            Lật xem đáp án
          </button>
        </div>

        <div id="srs-rating-grid" class="hidden grid grid-cols-2 sm:grid-cols-4 gap-2.5">
          ${renderRatingBtn('again', 'Quên (Again)', 'btn-danger', previews.again, '1')}
          ${renderRatingBtn('hard', 'Khó (Hard)', 'btn-secondary', previews.hard, '2')}
          ${renderRatingBtn('good', 'Tốt (Good)', 'btn-primary', previews.good, '3')}
          ${renderRatingBtn('easy', 'Dễ (Easy)', 'btn-soft', previews.easy, '4')}
        </div>
      </div>
    `;

    const cardEl = document.getElementById('srs-flip-card');
    const hintEl = document.getElementById('srs-flip-hint');
    const ratingGrid = document.getElementById('srs-rating-grid');

    function doFlip() {
      flipped = !flipped;
      cardEl.classList.toggle('is-flipped', flipped);
      if (flipped) {
        hintEl.classList.add('hidden');
        ratingGrid.classList.remove('hidden');
      }
    }

    cardEl.addEventListener('click', doFlip);
    document.getElementById('srs-reveal-btn')?.addEventListener('click', doFlip);

    document.getElementById('srs-speak-normal')?.addEventListener('click', (e) => {
      e.stopPropagation();
      EngPlay.speak(card.term, card.speech_locale, 1.0);
    });
    document.getElementById('srs-speak-slow')?.addEventListener('click', (e) => {
      e.stopPropagation();
      EngPlay.speak(card.term, card.speech_locale, 0.75);
    });

    ratingGrid.querySelectorAll('[data-srs-rating]').forEach((btn) => {
      btn.addEventListener('click', () => submitRating(card, btn.getAttribute('data-srs-rating')));
    });
  }

  function renderRatingBtn(rating, label, classes, preview, hotkey) {
    const pv = preview || { label: '1 ngày', next_date: '' };
    return `
      <button type="button" data-srs-rating="${rating}" class="btn-cartoon ${classes} flex-col py-3 px-2 rounded-2xl text-center gap-0.5">
        <div class="text-[11px] font-extrabold opacity-90 num-tabular">[${hotkey}] ${label}</div>
        <div class="text-sm font-black num-tabular">${esc(pv.label)}</div>
        <div class="text-[10px] opacity-80 font-bold num-tabular">${esc(pv.next_date)}</div>
      </button>
    `;
  }

  async function submitRating(card, rating) {
    try {
      const res = await EngPlay.postJson(data.urls.review, {
        card_id: card.id,
        rating,
      });
      if (rating === 'again') {
        EngPlay.sfxWrong();
        const updated = { ...res.card, previews: res.next_previews, speech_locale: card.speech_locale };
        queue.shift();
        queue.push(updated);
        EngPlay.toast('Thẻ đã được xếp ôn lại cuối phiên.', 'info');
      } else {
        EngPlay.sfxCorrect();
        queue.shift();
        reviewed++;
      }
      renderCurrent();
    } catch (err) {
      EngPlay.toast(err.message || 'Lỗi lưu kết quả ôn tập', 'error');
    }
  }

  document.addEventListener('keydown', (e) => {
    if (queue.length === 0) return;
    if (e.code === 'Space' && !flipped) {
      e.preventDefault();
      document.getElementById('srs-reveal-btn')?.click();
    } else if (flipped && ['1', '2', '3', '4'].includes(e.key)) {
      const map = { '1': 'again', '2': 'hard', '3': 'good', '4': 'easy' };
      const btn = document.querySelector(`[data-srs-rating="${map[e.key]}"]`);
      if (btn) btn.click();
    }
  });

  renderCurrent();
})();
