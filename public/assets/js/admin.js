/**
 * Admin CMS Helper: live JSON payload formatter & validator preview
 */
(() => {
  const textarea = document.getElementById('admin-json-input');
  const preview = document.getElementById('admin-json-preview');
  const statusEl = document.getElementById('admin-json-status');

  if (textarea && preview) {
    function syncPreview() {
      try {
        const parsed = JSON.parse(textarea.value);
        preview.textContent = JSON.stringify(parsed, null, 2);
        if (statusEl) {
          statusEl.textContent = '✅ JSON hợp lệ (tương thích cột JSONB PostgreSQL)';
          statusEl.className = 'text-xs font-black text-emerald-700';
        }
      } catch (err) {
        preview.textContent = err.message;
        if (statusEl) {
          statusEl.textContent = '❌ Lỗi cú pháp JSON';
          statusEl.className = 'text-xs font-black text-rose-600';
        }
      }
    }
    textarea.addEventListener('input', syncPreview);
    syncPreview();
  }
})();
