/**
 * EngPlay Context Players (Ocean Cartoon + Dark Mode)
 */
(() => {
  // 1. STORY PLAYER
  if (window.__STORY_DATA__) {
    const story = window.__STORY_DATA__.story;
    const completeUrl = window.__STORY_DATA__.completeUrl;
    const feed = document.getElementById('story-feed');
    const nextBtn = document.getElementById('story-next-btn');
    const doneBox = document.getElementById('story-done');
    const steps = story.steps || [];
    let cursor = 0;
    let waitingQuestion = false;

    function esc(s) {
      return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    async function revealStep() {
      if (waitingQuestion) return;
      if (cursor >= steps.length) {
        nextBtn.classList.add('hidden');
        doneBox.classList.remove('hidden');
        EngPlay.sfxComplete();
        try {
          const res = await EngPlay.postJson(completeUrl, { kind: 'story', xp: 20 });
          document.getElementById('story-xp').textContent = `+${res.xp_earned} XP`;
        } catch (_) {}
        return;
      }

      const step = steps[cursor];
      cursor++;

      if (step.type === 'line') {
        const el = document.createElement('div');
        el.className = 'animate-pop p-4 rounded-3xl ocean-surface flex items-start justify-between gap-3';
        el.innerHTML = `
          <div class="flex items-start gap-3">
            <span class="w-10 h-10 rounded-2xl ocean-subtle flex items-center justify-center text-xl shrink-0">${esc(step.avatar || '🧑')}</span>
            <div>
              <div class="text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">${esc(step.speaker)}</div>
              <div class="text-sm sm:text-base font-extrabold text-[#0F2942] dark:text-[#F0F9FF] mt-0.5">${esc(step.text)}</div>
              <div class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] mt-0.5">${esc(step.vi || '')}</div>
            </div>
          </div>
          <button type="button" class="btn-cartoon btn-soft h-9 w-9 rounded-xl text-xs font-black shrink-0">🔊</button>
        `;
        el.querySelector('button').addEventListener('click', () => EngPlay.speak(step.text, 'en-US', 1.0));
        feed.appendChild(el);
        EngPlay.speak(step.text, 'en-US', 1.0);
        if (cursor >= steps.length) nextBtn.textContent = 'Hoàn thành truyện';
      } else if (step.type === 'question') {
        waitingQuestion = true;
        nextBtn.disabled = true;
        const box = document.createElement('div');
        box.className = 'animate-pop p-5 rounded-3xl ocean-subtle space-y-3';
        box.innerHTML = `
          <div class="text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">Câu hỏi tương tác</div>
          <div class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">${esc(step.prompt)}</div>
          <div class="grid gap-2">
            ${(step.options || [])
              .map(
                (opt, i) =>
                  `<button type="button" data-sq="${i}" class="btn-cartoon btn-secondary justify-start text-left p-3 rounded-2xl text-sm font-extrabold">${esc(opt)}</button>`
              )
              .join('')}
          </div>
          <div data-sq-fb class="text-xs font-extrabold"></div>
        `;
        box.querySelectorAll('[data-sq]').forEach((btn) => {
          btn.addEventListener('click', () => {
            const picked = parseInt(btn.getAttribute('data-sq'), 10);
            const fb = box.querySelector('[data-sq-fb]');
            if (picked === step.correct_index) {
              EngPlay.sfxCorrect();
              btn.className = 'text-left p-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border-2 border-[#10B981] text-sm font-black text-[#10B981]';
              fb.innerHTML = `<span class="text-[#10B981]">Chính xác! ${esc(step.explanation || '')}</span>`;
              box.querySelectorAll('[data-sq]').forEach((b) => (b.disabled = true));
              waitingQuestion = false;
              nextBtn.disabled = false;
              if (cursor >= steps.length) nextBtn.textContent = 'Hoàn thành truyện';
            } else {
              EngPlay.sfxWrong();
              btn.classList.add('!border-[#EF4444]', '!bg-red-50', 'dark:!bg-red-950/40');
              fb.innerHTML = '<span class="text-[#EF4444]">Chưa đúng, hãy thử chọn lại nhé!</span>';
            }
          });
        });
        feed.appendChild(box);
      }

      feed.lastElementChild?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    nextBtn?.addEventListener('click', revealStep);
    revealStep();
  }

  // 2. RADIO / PODCAST SYNCHRONIZED TRANSCRIPT PLAYER
  if (window.__RADIO_DATA__) {
    const ep = window.__RADIO_DATA__.episode;
    const completeUrl = window.__RADIO_DATA__.completeUrl;
    const lines = ep.transcript || [];
    const playAllBtn = document.getElementById('radio-play-all');
    const stopBtn = document.getElementById('radio-stop');
    const speedSel = document.getElementById('radio-speed');
    const nowPlayingEl = document.getElementById('radio-now-playing');
    let playing = false;

    function highlightLine(idx) {
      document.querySelectorAll('[data-radio-line]').forEach((el, i) => {
        if (i === idx) {
          el.classList.add('!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]');
        } else {
          el.classList.remove('!border-[#0284C7]', 'dark:!border-[#38BDF8]', '!bg-[#E0F2FE]', 'dark:!bg-[#1B3657]');
        }
      });
    }

    function playFrom(idx) {
      if (idx >= lines.length) {
        playing = false;
        nowPlayingEl.textContent = 'Đã phát xong toàn bộ tập Podcast.';
        highlightLine(-1);
        return;
      }
      playing = true;
      const line = lines[idx];
      highlightLine(idx);
      nowPlayingEl.textContent = `Đang phát [${line.time}] ${line.speaker}...`;

      if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        const utter = new SpeechSynthesisUtterance(line.text);
        utter.lang = ep.speech_locale || 'en-US';
        utter.rate = parseFloat(speedSel?.value || '1') || 1;
        utter.onend = () => {
          if (playing) playFrom(idx + 1);
        };
        window.speechSynthesis.speak(utter);
      } else {
        setTimeout(() => {
          if (playing) playFrom(idx + 1);
        }, 3000);
      }
    }

    playAllBtn?.addEventListener('click', () => playFrom(0));
    stopBtn?.addEventListener('click', () => {
      playing = false;
      if ('speechSynthesis' in window) window.speechSynthesis.cancel();
      highlightLine(-1);
      nowPlayingEl.textContent = 'Đã tạm dừng phát.';
    });

    document.querySelectorAll('[data-radio-line]').forEach((el, idx) => {
      el.addEventListener('click', () => playFrom(idx));
    });

    document.getElementById('radio-quiz-form')?.addEventListener('submit', async (e) => {
      e.preventDefault();
      const qs = ep.questions || [];
      let correct = 0;
      qs.forEach((q, i) => {
        const chosen = document.querySelector(`input[name="rq_${i}"]:checked`);
        if (chosen && parseInt(chosen.value, 10) === q.correct_index) correct++;
      });
      const fb = document.getElementById('radio-quiz-result');
      if (correct === qs.length) {
        EngPlay.sfxComplete();
        let xpTxt = '';
        try {
          const res = await EngPlay.postJson(completeUrl, { kind: 'radio', xp: 20 });
          xpTxt = ` (+${res.xp_earned} XP)`;
        } catch (_) {}
        fb.innerHTML = `<div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border-2 border-[#10B981] text-[#10B981] text-sm font-black">Xuất sắc! Bạn trả lời đúng ${correct}/${qs.length} câu hỏi${xpTxt}!</div>`;
      } else {
        EngPlay.sfxWrong();
        fb.innerHTML = `<div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border-2 border-[#F59E0B] text-amber-800 dark:text-amber-200 text-sm font-extrabold">Bạn đúng ${correct}/${qs.length} câu. Hãy nghe lại đoạn tương ứng và thử lại!</div>`;
      }
    });
  }

  // 3. ADVENTURE BRANCHING STORY
  if (window.__ADVENTURE_DATA__) {
    const adv = window.__ADVENTURE_DATA__.adventure;
    const completeUrl = window.__ADVENTURE_DATA__.completeUrl;
    const stage = document.getElementById('adv-stage');
    const xpBadge = document.getElementById('adv-xp-badge');
    const nodes = adv.nodes || {};
    let currentNodeId = adv.start_node_id;
    let totalXp = 0;
    let history = [];

    function esc(s) {
      return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    async function renderNode() {
      const node = nodes[currentNodeId];
      if (!node) return;
      xpBadge.textContent = `${totalXp} XP`;

      if (node.is_ending) {
        EngPlay.sfxComplete();
        let finalEarned = totalXp;
        try {
          const res = await EngPlay.postJson(completeUrl, { kind: 'adventure', xp: Math.max(15, totalXp) });
          finalEarned = res.xp_earned;
        } catch (_) {}

        stage.innerHTML = `
          <div class="animate-pop rounded-3xl ocean-surface p-6 sm:p-8 space-y-5">
            <div class="text-center space-y-2">
              <h2 class="font-black text-2xl text-[#0F2942] dark:text-[#F0F9FF]">${esc(node.title)}</h2>
              <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">${esc(node.scene)}</p>
              <div class="p-4 rounded-2xl ocean-subtle text-sm font-extrabold text-[#0F2942] dark:text-[#F0F9FF]">
                ${esc(node.npc_name)}: “${esc(node.npc_line)}”
              </div>
              <p class="text-xs font-black text-[#10B981]">${esc(node.summary_note || '')} · Nhận +${finalEarned} XP!</p>
            </div>

            <div class="space-y-2">
              <div class="text-xs font-black text-[#476582] dark:text-[#94A3B8]">Hành trình lựa chọn của bạn</div>
              ${history
                .map(
                  (h, i) => `
                <div class="p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border border-[#BAE6FD] dark:border-[#1E3A5F] text-xs space-y-0.5">
                  <div class="font-black text-[#0F2942] dark:text-[#F0F9FF]">Bước ${i + 1}: “${esc(h.choice)}” (+${h.xp} XP)</div>
                  <div class="font-semibold text-[#476582] dark:text-[#94A3B8]">${esc(h.feedback)}</div>
                </div>
              `
                )
                .join('')}
            </div>

            <div class="text-center pt-2">
              <button type="button" id="adv-replay" class="btn-cartoon btn-primary h-11 px-6 rounded-2xl text-sm font-black whitespace-nowrap">Chơi lại nhánh khác</button>
            </div>
          </div>
        `;
        document.getElementById('adv-replay')?.addEventListener('click', () => {
          currentNodeId = adv.start_node_id;
          totalXp = 0;
          history = [];
          renderNode();
        });
        return;
      }

      stage.innerHTML = `
        <div class="animate-pop rounded-3xl ocean-surface p-6 space-y-5">
          <div class="space-y-2">
            <div class="text-xs font-black text-[#0284C7] dark:text-[#38BDF8]">${esc(node.title)}</div>
            <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8] leading-relaxed">${esc(node.scene)}</p>
          </div>

          <div class="p-4 rounded-2xl ocean-subtle flex items-start justify-between gap-3">
            <div>
              <div class="text-xs font-black text-[#0369A1] dark:text-[#7DD3FC]">${esc(node.npc_name)}</div>
              <div class="font-black text-base sm:text-lg text-[#0F2942] dark:text-[#F0F9FF] mt-0.5">“${esc(node.npc_line)}”</div>
            </div>
            <button type="button" id="adv-speak-npc" class="btn-cartoon btn-primary h-9 w-9 rounded-xl text-xs font-black shrink-0">🔊</button>
          </div>

          <div class="space-y-2.5">
            <div class="text-xs font-black text-[#476582] dark:text-[#94A3B8]">Chọn câu trả lời của bạn:</div>
            ${(node.choices || [])
              .map(
                (ch, i) => `
              <button type="button" data-adv-choice="${i}" class="btn-cartoon btn-secondary justify-start w-full text-left p-4 rounded-2xl font-extrabold text-sm sm:text-base">
                “${esc(ch.label)}”
              </button>
            `
              )
              .join('')}
          </div>

          <div id="adv-choice-feedback"></div>
        </div>
      `;

      document.getElementById('adv-speak-npc')?.addEventListener('click', () => EngPlay.speak(node.npc_line, 'en-US', 1.0));

      let pickedAlready = false;
      stage.querySelectorAll('[data-adv-choice]').forEach((btn) => {
        btn.addEventListener('click', () => {
          if (pickedAlready) return;
          pickedAlready = true;
          const idx = parseInt(btn.getAttribute('data-adv-choice'), 10);
          const ch = node.choices[idx];
          totalXp += Number(ch.xp || 10);
          history.push({ choice: ch.label, feedback: ch.feedback, xp: ch.xp || 10 });
          EngPlay.sfxCorrect();
          btn.className = 'w-full text-left p-4 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#0284C7] dark:border-[#38BDF8] font-black text-[#0F2942] dark:text-[#F0F9FF] text-sm sm:text-base';

          const fb = document.getElementById('adv-choice-feedback');
          fb.innerHTML = `
            <div class="animate-pop p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border-2 border-[#10B981] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <div class="text-xs sm:text-sm font-extrabold text-emerald-800 dark:text-emerald-200">${esc(ch.feedback)} <strong>(+${ch.xp || 10} XP)</strong></div>
              <button type="button" id="adv-go-next" class="btn-cartoon btn-primary h-9 px-5 rounded-2xl text-xs font-black shrink-0 whitespace-nowrap">Đi tiếp</button>
            </div>
          `;
          document.getElementById('adv-go-next')?.addEventListener('click', () => {
            currentNodeId = ch.next_node_id;
            renderNode();
          });
        });
      });
    }

    renderNode();
  }
})();
