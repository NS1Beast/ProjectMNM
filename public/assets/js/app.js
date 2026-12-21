/**
 * EngPlay Global JS Helper:
 * - Theme switcher Light (Ocean Day) / Dark (Ocean Night) lưu localStorage
 * - Dev popover & Mobile More sheet
 * - Web Audio API SFX (đúng / sai / hoàn thành) + bật/tắt âm
 * - Web Speech API TTS + ưu tiên phát file <audio> nếu có audio_url
 * - Toast & fetch JSON helper (CSRF)
 */
window.EngPlay = (() => {
  const MUTE_KEY = 'engplay_sound_muted';
  const THEME_KEY = 'engplay_theme';
  let audioCtx = null;

  function getTheme() {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
  }

  function applyTheme(theme) {
    const isDark = theme === 'dark';
    document.documentElement.classList.toggle('dark', isDark);
    try {
      localStorage.setItem(THEME_KEY, isDark ? 'dark' : 'light');
    } catch (_) {}
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      btn.setAttribute('title', isDark ? 'Chuyển sang chế độ Sáng (Ocean Day)' : 'Chuyển sang chế độ Tối (Ocean Night)');
      const sunEl = btn.querySelector('[data-icon-sun]');
      const moonEl = btn.querySelector('[data-icon-moon]');
      const labelEl = btn.querySelector('[data-theme-label]');
      if (sunEl) sunEl.classList.toggle('hidden', !isDark);
      if (moonEl) moonEl.classList.toggle('hidden', isDark);
      if (labelEl) labelEl.textContent = isDark ? 'Sáng' : 'Tối';
    });
  }

  function toggleTheme() {
    applyTheme(getTheme() === 'dark' ? 'light' : 'dark');
  }

  function isMuted() {
    return localStorage.getItem(MUTE_KEY) === '1';
  }

  function setMuted(val) {
    localStorage.setItem(MUTE_KEY, val ? '1' : '0');
    document.querySelectorAll('[data-mute-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', val ? 'true' : 'false');
      const icon = btn.querySelector('[data-mute-icon]');
      const label = btn.querySelector('[data-mute-label]');
      if (icon) icon.textContent = val ? '🔇' : '🔊';
      if (label) label.textContent = val ? 'Đang tắt âm' : 'Âm thanh';
    });
  }

  function ensureCtx() {
    if (!audioCtx && (window.AudioContext || window.webkitAudioContext)) {
      const Ctx = window.AudioContext || window.webkitAudioContext;
      audioCtx = new Ctx();
    }
    if (audioCtx && audioCtx.state === 'suspended') {
      audioCtx.resume().catch(() => {});
    }
    return audioCtx;
  }

  function playTone(freq, startOffset, duration, type = 'sine', gainVal = 0.14) {
    if (isMuted()) return;
    const ctx = ensureCtx();
    if (!ctx) return;
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(freq, ctx.currentTime + startOffset);
    gain.gain.setValueAtTime(0.0001, ctx.currentTime + startOffset);
    gain.gain.exponentialRampToValueAtTime(gainVal, ctx.currentTime + startOffset + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + startOffset + duration);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(ctx.currentTime + startOffset);
    osc.stop(ctx.currentTime + startOffset + duration + 0.02);
  }

  function sfxCorrect() {
    playTone(587.33, 0, 0.14, 'triangle', 0.15);
    playTone(880.0, 0.11, 0.22, 'triangle', 0.16);
  }

  function sfxWrong() {
    playTone(230, 0, 0.16, 'sawtooth', 0.09);
    playTone(175, 0.13, 0.22, 'sawtooth', 0.09);
  }

  function sfxComplete() {
    playTone(523.25, 0, 0.14, 'triangle', 0.15);
    playTone(659.25, 0.12, 0.14, 'triangle', 0.15);
    playTone(783.99, 0.24, 0.14, 'triangle', 0.15);
    playTone(1046.5, 0.36, 0.35, 'triangle', 0.17);
  }

  function speak(text, locale = 'en-US', rate = 1.0, audioUrl = '') {
    if (audioUrl && audioUrl.trim() !== '') {
      const audio = new Audio(audioUrl);
      audio.playbackRate = rate;
      audio.play().catch(() => {});
      return true;
    }
    if (!('speechSynthesis' in window) || !text) {
      toast('Trình duyệt hiện không hỗ trợ đọc tự động.', 'info');
      return false;
    }
    window.speechSynthesis.cancel();
    const utter = new SpeechSynthesisUtterance(text);
    utter.lang = locale || 'en-US';
    utter.rate = Math.max(0.5, Math.min(1.5, Number(rate) || 1.0));
    const voices = window.speechSynthesis.getVoices();
    if (voices && voices.length > 0 && locale) {
      const prefix = locale.toLowerCase().split('-')[0];
      const match =
        voices.find((v) => v.lang.toLowerCase() === locale.toLowerCase()) ||
        voices.find((v) => v.lang.toLowerCase().startsWith(prefix));
      if (match) utter.voice = match;
    }
    window.speechSynthesis.speak(utter);
    return true;
  }

  function supportsLocale(locale) {
    if (!locale || !('speechSynthesis' in window)) return false;
    const voices = window.speechSynthesis.getVoices();
    if (!voices || voices.length === 0) return true;
    const prefix = locale.toLowerCase().split('-')[0];
    return voices.some((v) => v.lang.toLowerCase().startsWith(prefix));
  }

  function toast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const colors = {
      success: 'bg-[#10B981] text-white border-[#047857]',
      error: 'bg-[#EF4444] text-white border-[#B91C1C]',
      info: 'bg-[#0284C7] text-white border-[#0369A1]',
    };
    const el = document.createElement('div');
    el.className = `animate-pop px-4 py-3 rounded-2xl border-2 border-b-4 shadow-lg text-sm font-extrabold flex items-center gap-2 ${colors[type] || colors.info}`;
    el.textContent = message;
    container.appendChild(el);
    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transition = 'opacity 0.25s ease';
      setTimeout(() => el.remove(), 260);
    }, 3200);
  }

  async function postJson(endpoint, payload = {}) {
    const tokenMeta = document.querySelector('meta[name="csrf-token"]');
    const csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
    const res = await fetch(endpoint, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrf,
      },
      body: JSON.stringify(payload),
    });
    const data = await res.json().catch(() => ({ ok: false, error: 'Lỗi phản hồi máy chủ' }));
    if (!res.ok) {
      throw new Error(data.error || 'Yêu cầu thất bại');
    }
    return data;
  }

  document.addEventListener('DOMContentLoaded', () => {
    applyTheme(getTheme());
    setMuted(isMuted());

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
      btn.addEventListener('click', toggleTheme);
    });

    document.querySelectorAll('[data-mute-toggle]').forEach((btn) => {
      btn.addEventListener('click', () => setMuted(!isMuted()));
    });

    document.querySelectorAll('[data-speak]').forEach((btn) => {
      btn.addEventListener('click', (ev) => {
        ev.stopPropagation();
        const text = btn.getAttribute('data-speak') || '';
        const locale = btn.getAttribute('data-locale') || 'en-US';
        const rate = parseFloat(btn.getAttribute('data-rate') || '1');
        const audioUrl = btn.getAttribute('data-audio-url') || '';
        speak(text, locale, rate, audioUrl);
      });
    });

    // Dev popover menu & generic dropdown toggles
    document.querySelectorAll('[data-popover-toggle]').forEach((btn) => {
      btn.addEventListener('click', (ev) => {
        ev.stopPropagation();
        const targetId = btn.getAttribute('data-popover-toggle');
        const menu = document.getElementById(targetId);
        if (!menu) return;
        const willOpen = menu.classList.contains('hidden');
        document.querySelectorAll('[data-popover-menu]').forEach((m) => m.classList.add('hidden'));
        if (willOpen) menu.classList.remove('hidden');
      });
    });

    document.addEventListener('click', (ev) => {
      document.querySelectorAll('[data-popover-menu]').forEach((menu) => {
        if (!menu.contains(ev.target)) {
          menu.classList.add('hidden');
        }
      });
    });
  });

  return {
    getTheme,
    applyTheme,
    toggleTheme,
    isMuted,
    setMuted,
    sfxCorrect,
    sfxWrong,
    sfxComplete,
    speak,
    supportsLocale,
    toast,
    postJson,
  };
})();
