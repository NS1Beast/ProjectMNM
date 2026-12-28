<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="max-w-md mx-auto rounded-3xl ocean-surface p-6 sm:p-8 text-center space-y-5">
  <div class="flex justify-center"><?= engplay_mascot('w-14 h-14') ?></div>
  <h1 class="font-black text-xl text-[#0F2942] dark:text-[#F0F9FF]">Đang xác thực tài khoản Google...</h1>
  <p id="oauth-bridge-msg" class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">
    Vui lòng chờ trong giây lát, hệ thống đang đồng bộ phiên học tập an toàn của bạn.
  </p>

  <form id="oauth-bridge-form" method="POST" action="<?= e(url('/auth/google/session')) ?>" class="hidden">
    <?= csrf_field() ?>
    <input type="hidden" name="app_state" value="<?= e($appState ?? '') ?>">
    <input type="hidden" name="access_token" id="oauth-access-token" value="">
    <input type="hidden" name="refresh_token" id="oauth-refresh-token" value="">
    <input type="hidden" name="expires_in" id="oauth-expires-in" value="3600">
  </form>

  <div id="oauth-bridge-fallback" class="hidden pt-2">
    <a href="<?= e(url('/login')) ?>" class="btn-cartoon btn-secondary inline-flex items-center justify-center px-5 h-10 rounded-2xl text-sm font-black">
      Quay lại trang Đăng nhập
    </a>
  </div>
</div>

<script>
(function () {
  var hash = window.location.hash ? window.location.hash.substring(1) : '';
  var params = new URLSearchParams(hash);
  var accessToken = params.get('access_token') || '';
  var refreshToken = params.get('refresh_token') || '';
  var expiresIn = params.get('expires_in') || '3600';
  var errDesc = params.get('error_description') || params.get('error') || '';

  // Xóa ngay token khỏi thanh địa chỉ trình duyệt để không lưu vào lịch sử duyệt web
  if (window.history && window.history.replaceState) {
    window.history.replaceState(null, document.title, window.location.pathname);
  }

  if (accessToken) {
    document.getElementById('oauth-access-token').value = accessToken;
    document.getElementById('oauth-refresh-token').value = refreshToken;
    document.getElementById('oauth-expires-in').value = expiresIn;
    document.getElementById('oauth-bridge-form').submit();
  } else {
    var msgEl = document.getElementById('oauth-bridge-msg');
    msgEl.textContent = errDesc
      ? ('Đăng nhập Google không thành công: ' + errDesc)
      : 'Không nhận được mã xác thực hợp lệ từ Google. Vui lòng thử lại.';
    document.getElementById('oauth-bridge-fallback').classList.remove('hidden');
  }
})();
</script>
