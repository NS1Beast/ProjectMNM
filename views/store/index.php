<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<?php
$canonicalSnapshot = [];
foreach ($products as $p) {
    $canonicalSnapshot[(string) $p['id']] = [
        'id' => (string) $p['id'],
        'title' => (string) $p['title'],
        'subtitle' => (string) ($p['subtitle'] ?? ''),
        'price_num' => (int) $p['base_price'],
        'price_text' => format_vnd((int) $p['base_price']),
        'floor_text' => 'Giá sàn: ' . format_vnd((int) $p['min_floor_price']),
        'features' => array_values(array_map('strval', (array) ($p['features'] ?? []))),
    ];
}
?>
<div class="space-y-6">
  <!-- Header Banner -->
  <div class="rounded-3xl bg-[#0284C7] border-2 border-[#0369A1] shadow-[0_5px_0_#0369A1] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="space-y-1">
      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/20 text-[11px] font-black">
        <?= engplay_icon('store', 'w-3.5 h-3.5') ?> Cửa hàng TOPIK Pro;
      </span>
      <h1 class="font-black text-2xl">Gói học nâng cao &amp; Bộ từ chuyên sâu</h1>
      <p class="text-xs sm:text-sm text-sky-100 font-semibold">
        Mua từ <?= (int) $thresholds['combo_min_items'] ?> gói trở lên tự động giảm thêm <?= (int) $thresholds['combo_discount_percent'] ?>%.
        Đơn giảm quá <?= (int) $thresholds['abnormal_discount_percent'] ?>% hoặc quá <?= e(format_vnd((int) $thresholds['abnormal_discount_amount'])) ?> sẽ chờ Quản trị viên duyệt.
      </p>
    </div>
    <?php if (($user['role'] ?? 'learner') === 'admin'): ?>
      <a href="<?= e(url('/admin/pricing')) ?>" class="btn-cartoon btn-secondary h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap shrink-0">
        Vào trang Duyệt giá &amp; KM
      </a>
    <?php endif; ?>
  </div>

  <!-- Banner CẢNH BÁO BẢO MẬT khi phát hiện F12 Inspect sửa giá / nội dung gói học -->
  <div id="store-tamper-banner"
       role="alert"
       class="hidden rounded-3xl bg-red-50 dark:bg-red-950/70 border-2 border-[#EF4444] shadow-[0_5px_0_#B91C1C] p-4 sm:p-5 space-y-3 animate-pop">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div class="flex items-start gap-3 min-w-0 flex-1">
        <div class="w-10 h-10 rounded-2xl bg-[#EF4444] text-white flex items-center justify-center shrink-0 font-black text-lg">
          !
        </div>
        <div class="min-w-0 space-y-1">
          <div class="flex flex-wrap items-center gap-2">
            <span class="font-black text-sm sm:text-base text-[#B91C1C] dark:text-red-300">
              CẢNH BÁO BẢO MẬT: Phát hiện thao tác F12 chỉnh sửa giá hoặc nội dung gói học!
            </span>
            <span id="store-tamper-count" class="px-2 py-0.5 rounded-full bg-[#EF4444] text-white text-[10px] font-black num-tabular">1 vi phạm</span>
          </div>
          <p class="text-xs font-bold text-red-800 dark:text-red-200">
            Hệ thống đã tự động ghi nhận sự kiện vào <strong>Nhật ký kiểm toán (Server)</strong>. Mọi đơn hàng đặt mua luôn được <strong>tính lại giá 100% từ cơ sở dữ liệu máy chủ</strong> — việc sửa giá trên trình duyệt sẽ không có tác dụng.
          </p>
        </div>
      </div>
      <button type="button" id="store-restore-dom-btn"
              class="btn-cartoon h-9 px-3.5 rounded-2xl bg-[#EF4444] hover:bg-red-600 border-2 border-[#B91C1C] shadow-[0_3px_0_#991B1B] text-white text-xs font-black whitespace-nowrap shrink-0">
        Khôi phục giá chuẩn từ Server
      </button>
    </div>
    <ul id="store-tamper-list" class="space-y-1 text-xs font-extrabold text-red-900 dark:text-red-100 bg-white/80 dark:bg-[#0B192C]/70 border border-red-300 dark:border-red-800 rounded-2xl p-3"></ul>
  </div>

  <?php if (!empty($setupError)): ?>
    <div class="rounded-3xl bg-amber-50 dark:bg-amber-950/40 border-2 border-amber-400 p-5 space-y-2">
      <div class="font-black text-amber-800 dark:text-amber-200 text-sm">Cần khởi tạo bảng Cửa hàng trên Supabase</div>
      <p class="text-xs font-bold text-amber-700 dark:text-amber-300"><?= e($setupError) ?></p>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Danh sách sản phẩm (7 cột) — Được giám sát toàn vẹn DOM chống sửa F12 -->
      <div class="lg:col-span-7 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Danh mục gói học &amp; bộ từ</h2>
          <span class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] num-tabular"><?= count($products) ?> sản phẩm</span>
        </div>

        <div id="store-catalog-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <?php foreach ($products as $prod):
            $pid = (string) $prod['id'];
            $priceText = format_vnd((int) $prod['base_price']);
            $floorText = 'Giá sàn: ' . format_vnd((int) $prod['min_floor_price']);
          ?>
            <div data-product-card="<?= e($pid) ?>"
                 class="rounded-3xl ocean-surface p-4 flex flex-col justify-between gap-4 transition-all">
              <div class="space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                  <div class="w-11 h-11 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-2xl shrink-0">
                    <?= e($prod['emoji'] ?? '📘') ?>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span data-tamper-badge class="hidden px-2 py-0.5 rounded-full bg-[#EF4444] text-white text-[10px] font-black whitespace-nowrap">
                      ⚠ Bị sửa F12
                    </span>
                    <?= engplay_cefr_pill((string) ($prod['cefr_level'] ?? 'TOPIK 1–2')) ?>
                  </div>
                </div>
                <div>
                  <h3 data-guard-field="title" class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($prod['title']) ?></h3>
                  <p data-guard-field="subtitle" class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] mt-1"><?= e($prod['subtitle'] ?? '') ?></p>
                </div>
                <?php if (!empty($prod['features'])): ?>
                  <ul data-guard-features class="space-y-1 pt-1">
                    <?php foreach ($prod['features'] as $fIdx => $feat): ?>
                      <li class="flex items-start gap-1.5 text-xs font-bold text-[#0F2942] dark:text-[#CBD5E1]">
                        <span class="text-[#10B981] mt-0.5 shrink-0"><?= engplay_icon('check', 'w-3.5 h-3.5') ?></span>
                        <span data-guard-field="feature-<?= (int) $fIdx ?>"><?= e($feat) ?></span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>

              <div class="pt-3 border-t-2 border-[#E0F2FE] dark:border-[#1E3A5F] flex items-center justify-between gap-2">
                <div>
                  <div data-guard-field="price" class="font-black text-lg text-[#0284C7] dark:text-[#38BDF8] num-tabular"><?= e($priceText) ?></div>
                  <div data-guard-field="floor_price" class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] num-tabular"><?= e($floorText) ?></div>
                </div>
                <button type="button"
                        data-add-cart
                        data-id="<?= e($pid) ?>"
                        data-title="<?= e($prod['title']) ?>"
                        data-price="<?= (int) $prod['base_price'] ?>"
                        class="btn-cartoon btn-primary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">
                  + Thêm vào giỏ
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Mã khuyến mãi đang áp dụng -->
        <?php if (!empty($activePromos)): ?>
          <div class="rounded-3xl ocean-surface p-4 space-y-3">
            <div class="text-xs font-black text-[#476582] dark:text-[#94A3B8] uppercase tracking-wide">Mã khuyến mãi đang có hiệu lực (bấm để chọn nhanh)</div>
            <div class="flex flex-wrap gap-2">
              <?php foreach ($activePromos as $pr):
                $badgeVal = ($pr['discount_type'] ?? 'percent') === 'percent'
                    ? ('-' . (int) $pr['discount_value'] . '%')
                    : ('-' . format_vnd((int) $pr['discount_value']));
              ?>
                <button type="button"
                        data-pick-promo="<?= e($pr['code']) ?>"
                        class="px-3 py-1.5 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] hover:bg-[#BAE6FD] dark:hover:bg-[#244770] border-2 border-[#7DD3FC] dark:border-[#38BDF8]/40 text-xs font-black text-[#0369A1] dark:text-[#38BDF8] transition flex items-center gap-1.5">
                  <span><?= e($pr['code']) ?></span>
                  <span class="px-1.5 py-0.5 rounded-full bg-white dark:bg-[#0B192C] text-[10px] num-tabular"><?= e($badgeVal) ?></span>
                  <?php if (!empty($pr['is_abnormal'])): ?>
                    <span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px]">Giảm sâu</span>
                  <?php endif; ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>

      <!-- Giỏ hàng & Bảng tính lại giá tại Server (5 cột) -->
      <div class="lg:col-span-5 space-y-4">
        <div class="rounded-3xl ocean-surface p-5 space-y-4 sticky top-20">
          <div class="flex items-center justify-between">
            <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Giỏ hàng &amp; Báo giá Server</h2>
            <button type="button" id="store-clear-cart" class="text-xs font-black text-[#EF4444] hover:underline hidden">Xóa giỏ</button>
          </div>

          <div id="store-cart-list" class="space-y-2 text-sm">
            <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/60 border-2 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] text-center text-xs font-bold text-[#476582] dark:text-[#94A3B8]">
              Chưa chọn sản phẩm nào. Hãy bấm <strong>+ Thêm vào giỏ</strong> bên trái.
            </div>
          </div>

          <!-- Mã khuyến mãi -->
          <div class="space-y-1.5">
            <label for="store-promo-input" class="block text-xs font-black text-[#476582] dark:text-[#94A3B8]">Mã khuyến mãi</label>
            <div class="flex gap-2">
              <input type="text" id="store-promo-input" placeholder="VD: HANPLAY20, SINHVIEN30, FLASH65..."
                     class="flex-1 h-10 px-3.5 rounded-2xl ocean-input text-xs font-black uppercase">
              <button type="button" id="store-apply-promo" class="btn-cartoon btn-secondary h-10 px-4 rounded-2xl text-xs font-black whitespace-nowrap">
                Tính lại ở Server
              </button>
            </div>
            <div id="store-promo-feedback" class="text-xs font-bold hidden"></div>
          </div>

          <!-- Chi tiết giá tính lại từ Server -->
          <div id="store-quote-box" class="rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] p-4 space-y-2 text-xs font-bold hidden">
            <div class="flex justify-between">
              <span class="text-[#476582] dark:text-[#94A3B8]">Tạm tính (giá gốc Server)</span>
              <span id="q-subtotal" class="font-black num-tabular">0đ</span>
            </div>
            <div class="flex justify-between text-[#0284C7] dark:text-[#38BDF8]">
              <span>Ưu đãi Combo (&ge; <?= (int) $thresholds['combo_min_items'] ?> gói · -<?= (int) $thresholds['combo_discount_percent'] ?>%)</span>
              <span id="q-combo" class="font-black num-tabular">0đ</span>
            </div>
            <div class="flex justify-between text-[#10B981]">
              <span>Giảm mã khuyến mãi</span>
              <span id="q-promo" class="font-black num-tabular">0đ</span>
            </div>
            <div class="pt-2 border-t border-[#BAE6FD] dark:border-[#1E3A5F] flex justify-between items-center text-sm">
              <span class="font-black text-[#0F2942] dark:text-[#F0F9FF]">Tổng thanh toán (Server)</span>
              <span id="q-final" class="font-black text-lg text-[#0284C7] dark:text-[#38BDF8] num-tabular">0đ</span>
            </div>
            <div id="q-abnormal-alert" class="hidden mt-2 p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-400 text-amber-800 dark:text-amber-200 text-[11px] font-extrabold"></div>
          </div>

          <!-- Form Checkout gửi lên Server -->
          <form method="POST" action="<?= e(url('/store/checkout')) ?>" id="store-checkout-form" class="space-y-3">
            <?= csrf_field() ?>
            <input type="hidden" name="items_json" id="checkout-items-json" value="[]">
            <input type="hidden" name="promo_code" id="checkout-promo-code" value="">
            <input type="hidden" name="client_reported_total" id="checkout-client-total" value="0">

            <!-- Tiện ích Demo kiểm thử bảo mật (mô phỏng kẻ xấu sửa giá bằng F12) -->
            <details class="rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/50 border border-[#BAE6FD] dark:border-[#1E3A5F] px-3.5 py-2.5">
              <summary class="cursor-pointer text-[11px] font-black text-[#476582] dark:text-[#94A3B8] select-none">
                Kiểm thử bảo mật: Giả lập sửa giá phía Client (F12)
              </summary>
              <div class="mt-2.5 space-y-2">
                <p class="text-[11px] font-semibold text-[#476582] dark:text-[#94A3B8]">
                  Thử nhập số tiền giả mạo (vd: <code>1000</code>đ) hoặc mở <strong>F12 Inspect</strong> sửa trực tiếp giá/tên gói học bên trái để xem hệ thống phát hiện tức thì.
                </p>
                <input type="number" id="store-fake-total" min="0" placeholder="Để trống = gửi đúng giá báo từ Server"
                       class="w-full h-9 px-3 rounded-xl ocean-input text-xs font-bold num-tabular">
                <button type="button" id="store-sim-f12-btn"
                        class="btn-cartoon btn-secondary w-full h-9 px-3 rounded-xl text-[11px] font-black text-[#EF4444]">
                  Thử giả lập F12 sửa giá &amp; tên gói đầu tiên
                </button>
              </div>
            </details>

            <button type="submit" id="store-submit-btn" disabled
                    class="btn-cartoon btn-primary w-full h-11 rounded-2xl text-sm font-black disabled:opacity-50 disabled:cursor-not-allowed">
              Xác nhận đặt gói (Tính giá tại Server)
            </button>
          </form>
        </div>
      </div>
    </div>

    <!-- Lịch sử đơn hàng của tôi -->
    <div class="rounded-3xl ocean-surface p-5 space-y-4">
      <div class="flex items-center justify-between">
        <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Lịch sử đơn hàng của bạn (<?= count($myOrders) ?>)</h2>
        <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Mọi giá trị đều được lưu từ kết quả tính toán phía Server</span>
      </div>

      <?php if (empty($myOrders)): ?>
        <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Bạn chưa có đơn hàng nào.</p>
      <?php else: ?>
        <div class="space-y-3">
          <?php foreach ($myOrders as $ord):
            $st = (string) ($ord['status'] ?? 'completed');
            $stBadge = match ($st) {
                'completed' => ['label' => 'Hoàn tất · Đã kích hoạt', 'cls' => 'bg-emerald-50 dark:bg-emerald-950/60 text-[#10B981] border-[#10B981]'],
                'pending_approval' => ['label' => 'Chờ Admin duyệt (Giảm bất thường)', 'cls' => 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-300 border-amber-400'],
                default => ['label' => 'Bị từ chối', 'cls' => 'bg-red-50 dark:bg-red-950/60 text-[#EF4444] border-[#EF4444]'],
            };
          ?>
            <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] space-y-2">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 text-xs font-black">
                  <span class="px-2.5 py-0.5 rounded-full border <?= $stBadge['cls'] ?>"><?= e($stBadge['label']) ?></span>
                  <span class="text-[#0F2942] dark:text-[#F0F9FF]"><code><?= e($ord['id']) ?></code></span>
                  <?php if (!empty($ord['promo_code'])): ?>
                    <span class="px-2 py-0.5 rounded-full bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#38BDF8]">Mã: <?= e($ord['promo_code']) ?></span>
                  <?php endif; ?>
                  <?php if (!empty($ord['price_tampered'])): ?>
                    <span class="px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-950 text-[#EF4444]">Phát hiện sửa giá Client (<?= e(format_vnd((int) $ord['client_reported_total'])) ?>)</span>
                  <?php endif; ?>
                </div>
                <div class="font-black text-base text-[#0284C7] dark:text-[#38BDF8] num-tabular">
                  <?= e(format_vnd((int) $ord['server_final_total'])) ?>
                  <?php if ((int) $ord['server_discount_total'] > 0): ?>
                    <span class="text-xs text-[#476582] dark:text-[#94A3B8] line-through ml-1"><?= e(format_vnd((int) $ord['server_subtotal'])) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <div class="text-xs font-bold text-[#476582] dark:text-[#94A3B8] flex flex-wrap gap-x-4 gap-y-1">
                <span>Sản phẩm: <?= e(implode(', ', array_map(static fn ($i) => ($i['title'] ?? '') . ' x' . ($i['qty'] ?? 1), (array) ($ord['items'] ?? [])))) ?></span>
                <span>Giảm tổng: <?= e(format_vnd((int) $ord['server_discount_total'])) ?> (<?= e((string) $ord['discount_percent']) ?>%)</span>
                <?php if (!empty($ord['reviewed_by_name'])): ?>
                  <span>Người duyệt: <strong class="text-[#0F2942] dark:text-[#F0F9FF]"><?= e($ord['reviewed_by_name']) ?></strong></span>
                <?php endif; ?>
              </div>

              <?php if (!empty($ord['abnormal_reason'])): ?>
                <div class="text-[11px] font-bold text-amber-700 dark:text-amber-300">Lý do cần duyệt: <?= e($ord['abnormal_reason']) ?></div>
              <?php endif; ?>
              <?php if (!empty($ord['review_note'])): ?>
                <div class="text-[11px] font-bold text-[#0F2942] dark:text-[#CBD5E1]">Ghi chú duyệt: <?= e($ord['review_note']) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  // Bản chụp giá & nội dung chuẩn từ Server (đóng băng trong bộ nhớ để đối chiếu phát hiện F12 Inspect)
  var CANONICAL_PRODUCTS = Object.freeze(<?= json_encode($canonicalSnapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>);
  var TAMPER_REPORT_URL = '<?= e(url('/api/store/tamper-alert')) ?>';
  var QUOTE_URL = '<?= e(url('/api/store/quote')) ?>';

  var cart = [];
  var lastServerFinal = 0;
  var lastServerSubtotal = 0;
  var isInternalUpdate = false;
  var tamperEvents = [];
  var reportedKeys = {};
  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

  var cartListEl = document.getElementById('store-cart-list');
  var clearBtn = document.getElementById('store-clear-cart');
  var promoInput = document.getElementById('store-promo-input');
  var applyPromoBtn = document.getElementById('store-apply-promo');
  var promoFeedbackEl = document.getElementById('store-promo-feedback');
  var quoteBoxEl = document.getElementById('store-quote-box');
  var submitBtn = document.getElementById('store-submit-btn');
  var itemsHidden = document.getElementById('checkout-items-json');
  var promoHidden = document.getElementById('checkout-promo-code');
  var clientTotalHidden = document.getElementById('checkout-client-total');
  var fakeTotalInput = document.getElementById('store-fake-total');
  var formEl = document.getElementById('store-checkout-form');

  var tamperBanner = document.getElementById('store-tamper-banner');
  var tamperCountEl = document.getElementById('store-tamper-count');
  var tamperListEl = document.getElementById('store-tamper-list');
  var restoreDomBtn = document.getElementById('store-restore-dom-btn');
  var catalogGrid = document.getElementById('store-catalog-grid');

  function fmtVnd(n) {
    return Math.max(0, Math.round(n || 0)).toLocaleString('vi-VN') + 'đ';
  }

  function normText(str) {
    return String(str || '').replace(/\s+/g, ' ').trim();
  }

  function escHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function showWarningToast(msg) {
    if (typeof window.showToast === 'function') {
      window.showToast(msg, 'error');
      return;
    }
    var box = document.getElementById('toast-container');
    if (!box) return;
    var el = document.createElement('div');
    el.className = 'rounded-2xl bg-[#EF4444] text-white border-2 border-[#B91C1C] shadow-[0_4px_0_#991B1B] px-4 py-2.5 text-xs font-black animate-pop';
    el.textContent = msg;
    box.appendChild(el);
    setTimeout(function () { el.remove(); }, 4500);
  }

  function recordTamper(productId, fieldLabel, expectedVal, actualVal, cardEl) {
    var key = productId + '|' + fieldLabel + '|' + actualVal;
    if (reportedKeys[key]) return;
    reportedKeys[key] = true;

    var entry = {
      productId: productId,
      fieldLabel: fieldLabel,
      expectedVal: expectedVal,
      actualVal: actualVal,
      time: new Date().toLocaleTimeString('vi-VN')
    };
    tamperEvents.unshift(entry);
    if (tamperEvents.length > 8) tamperEvents.pop();

    // Đánh dấu đỏ trực tiếp trên thẻ sản phẩm bị chỉnh sửa
    if (cardEl) {
      cardEl.classList.add('!border-[#EF4444]', 'ring-2', 'ring-red-400/60');
      var badge = cardEl.querySelector('[data-tamper-badge]');
      if (badge) badge.classList.remove('hidden');
    }

    // Hiển thị Banner Cảnh báo Bảo mật ngay lập tức
    if (tamperBanner && tamperListEl && tamperCountEl) {
      tamperBanner.classList.remove('hidden');
      tamperCountEl.textContent = tamperEvents.length + ' vi phạm';
      tamperListEl.innerHTML = tamperEvents.map(function (ev) {
        return '<li class="flex flex-wrap items-center gap-1.5">'
          + '<span class="px-1.5 py-0.5 rounded bg-red-100 dark:bg-red-900/60 text-[#EF4444] font-mono text-[10px]">' + escHtml(ev.time) + '</span>'
          + '<span>Phát hiện sửa <strong>' + escHtml(ev.fieldLabel) + '</strong>:</span>'
          + '<span class="line-through opacity-75">' + escHtml(ev.expectedVal) + '</span>'
          + '<span>→</span>'
          + '<span class="underline text-[#EF4444]">' + escHtml(ev.actualVal) + '</span>'
          + '</li>';
      }).join('');
    }

    showWarningToast('⚠ Cảnh báo F12: Phát hiện sửa ' + fieldLabel + '!');

    // Gửi log cảnh báo về Server (approval_logs -> dom_tamper_detected)
    try {
      fetch(TAMPER_REPORT_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': csrf
        },
        body: JSON.stringify({
          product_id: productId,
          field: fieldLabel,
          expected: expectedVal,
          actual: actualVal
        })
      }).catch(function () {});
    } catch (e) {}
  }

  function scanDomIntegrity() {
    if (isInternalUpdate) return;

    // 1. Quét toàn bộ thẻ gói học (tiêu đề, mô tả, giá bán, giá sàn, quyền lợi, thuộc tính nút thêm giỏ)
    Object.keys(CANONICAL_PRODUCTS).forEach(function (pid) {
      var snap = CANONICAL_PRODUCTS[pid];
      var card = catalogGrid ? catalogGrid.querySelector('[data-product-card="' + pid + '"]') : null;
      if (!card) {
        recordTamper(pid, 'Xóa thẻ gói học (' + snap.title + ')', 'Hiển thị đầy đủ', 'Đã bị xóa khỏi DOM', null);
        return;
      }

      var checkField = function (selector, label, expected) {
        var el = card.querySelector(selector);
        if (!el) {
          recordTamper(pid, label + ' (' + snap.title + ')', expected, '[Đã bị xóa bằng F12]', card);
          return;
        }
        var current = normText(el.textContent);
        if (current !== normText(expected)) {
          recordTamper(pid, label + ' (' + snap.title + ')', expected, current || '[Trống]', card);
        }
      };

      checkField('[data-guard-field="price"]', 'Giá bán gói học', snap.price_text);
      checkField('[data-guard-field="floor_price"]', 'Giá sàn gói học', snap.floor_text);
      checkField('[data-guard-field="title"]', 'Tên gói học', snap.title);
      checkField('[data-guard-field="subtitle"]', 'Mô tả gói học', snap.subtitle);
      (snap.features || []).forEach(function (ft, idx) {
        checkField('[data-guard-field="feature-' + idx + '"]', 'Quyền lợi #' + (idx + 1), ft);
      });

      var addBtn = card.querySelector('[data-add-cart]');
      if (addBtn) {
        if (String(addBtn.getAttribute('data-price') || '') !== String(snap.price_num)) {
          recordTamper(pid, 'Thuộc tính data-price (' + snap.title + ')', String(snap.price_num), String(addBtn.getAttribute('data-price') || ''), card);
        }
        if (normText(addBtn.getAttribute('data-title')) !== normText(snap.title)) {
          recordTamper(pid, 'Thuộc tính data-title (' + snap.title + ')', snap.title, String(addBtn.getAttribute('data-title') || ''), card);
        }
        if (String(addBtn.getAttribute('data-id') || '') !== snap.id) {
          recordTamper(pid, 'Thuộc tính data-id (' + snap.title + ')', snap.id, String(addBtn.getAttribute('data-id') || ''), card);
        }
      }
    });

    // 2. Quét hộp báo giá Server & hidden input thanh toán
    if (quoteBoxEl && !quoteBoxEl.classList.contains('hidden') && lastServerSubtotal > 0) {
      var finalEl = document.getElementById('q-final');
      var subEl = document.getElementById('q-subtotal');
      if (finalEl && normText(finalEl.textContent) !== normText(fmtVnd(lastServerFinal))) {
        recordTamper('quote-box', 'Tổng thanh toán hiển thị', fmtVnd(lastServerFinal), normText(finalEl.textContent), quoteBoxEl);
      }
      if (subEl && normText(subEl.textContent) !== normText(fmtVnd(lastServerSubtotal))) {
        recordTamper('quote-box', 'Tạm tính hiển thị', fmtVnd(lastServerSubtotal), normText(subEl.textContent), quoteBoxEl);
      }
    }
    if (clientTotalHidden && cart.length > 0 && (!fakeTotalInput || fakeTotalInput.value === '')) {
      var curHidden = String(clientTotalHidden.value || '0');
      if (curHidden !== String(lastServerFinal)) {
        recordTamper('checkout-form', 'Trường ẩn client_reported_total', String(lastServerFinal), curHidden, formEl);
      }
    }
  }

  function restoreCanonicalDom() {
    isInternalUpdate = true;
    try {
      Object.keys(CANONICAL_PRODUCTS).forEach(function (pid) {
        var snap = CANONICAL_PRODUCTS[pid];
        var card = catalogGrid ? catalogGrid.querySelector('[data-product-card="' + pid + '"]') : null;
        if (!card) return;

        var setField = function (sel, val) {
          var el = card.querySelector(sel);
          if (el) el.textContent = val;
        };
        setField('[data-guard-field="price"]', snap.price_text);
        setField('[data-guard-field="floor_price"]', snap.floor_text);
        setField('[data-guard-field="title"]', snap.title);
        setField('[data-guard-field="subtitle"]', snap.subtitle);
        (snap.features || []).forEach(function (ft, idx) {
          setField('[data-guard-field="feature-' + idx + '"]', ft);
        });

        var addBtn = card.querySelector('[data-add-cart]');
        if (addBtn) {
          addBtn.setAttribute('data-id', snap.id);
          addBtn.setAttribute('data-title', snap.title);
          addBtn.setAttribute('data-price', String(snap.price_num));
        }

        card.classList.remove('!border-[#EF4444]', 'ring-2', 'ring-red-400/60');
        var badge = card.querySelector('[data-tamper-badge]');
        if (badge) badge.classList.add('hidden');
      });

      if (quoteBoxEl && lastServerSubtotal > 0) {
        var finalEl = document.getElementById('q-final');
        var subEl = document.getElementById('q-subtotal');
        if (finalEl) finalEl.textContent = fmtVnd(lastServerFinal);
        if (subEl) subEl.textContent = fmtVnd(lastServerSubtotal);
        quoteBoxEl.classList.remove('!border-[#EF4444]', 'ring-2', 'ring-red-400/60');
      }
      if (clientTotalHidden) {
        clientTotalHidden.value = String(lastServerFinal);
      }
      reportedKeys = {};
      if (tamperBanner) tamperBanner.classList.add('hidden');
      showWarningToast('Đã khôi phục toàn bộ giá & nội dung chuẩn từ Server.');
    } finally {
      setTimeout(function () { isInternalUpdate = false; }, 50);
    }
  }

  if (restoreDomBtn) {
    restoreDomBtn.addEventListener('click', restoreCanonicalDom);
  }

  var simF12Btn = document.getElementById('store-sim-f12-btn');
  if (simF12Btn) {
    simF12Btn.addEventListener('click', function () {
      var firstCard = catalogGrid ? catalogGrid.querySelector('[data-product-card]') : null;
      if (!firstCard) return;
      var priceEl = firstCard.querySelector('[data-guard-field="price"]');
      var titleEl = firstCard.querySelector('[data-guard-field="title"]');
      if (priceEl) priceEl.textContent = '1.000đ';
      if (titleEl) titleEl.textContent = 'Gói Miễn Phí (Bị sửa F12)';
      // MutationObserver sẽ tự kích hoạt tức thì ngay sau thao tác sửa DOM trên
    });
  }

  // Gắn MutationObserver theo dõi thời gian thực mọi thao tác F12 Inspect
  if (typeof MutationObserver !== 'undefined') {
    var obs = new MutationObserver(function () {
      if (!isInternalUpdate) scanDomIntegrity();
    });
    if (catalogGrid) {
      obs.observe(catalogGrid, { subtree: true, childList: true, characterData: true, attributes: true });
    }
    if (quoteBoxEl) {
      obs.observe(quoteBoxEl, { subtree: true, childList: true, characterData: true, attributes: true });
    }
    if (formEl) {
      obs.observe(formEl, { subtree: true, attributes: true, attributeFilter: ['value'] });
    }
  }
  // Quét dự phòng định kỳ mỗi 1.5s phòng trường hợp sửa bằng Console JS (el.value = ...)
  setInterval(scanDomIntegrity, 1500);

  function renderCart() {
    if (!cartListEl) return;
    isInternalUpdate = true;
    try {
      if (cart.length === 0) {
        cartListEl.innerHTML = '<div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/60 border-2 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] text-center text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Chưa chọn sản phẩm nào. Hãy bấm <strong>+ Thêm vào giỏ</strong> bên trái.</div>';
        clearBtn.classList.add('hidden');
        quoteBoxEl.classList.add('hidden');
        promoFeedbackEl.classList.add('hidden');
        submitBtn.disabled = true;
        itemsHidden.value = '[]';
        lastServerFinal = 0;
        lastServerSubtotal = 0;
        clientTotalHidden.value = '0';
        return;
      }

      clearBtn.classList.remove('hidden');
      cartListEl.innerHTML = cart.map(function (item, idx) {
        var snap = CANONICAL_PRODUCTS[item.id] || item;
        var price = snap.price_num || item.price;
        return '<div class="p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-between gap-2">'
          + '<div class="min-w-0"><div class="text-xs font-black text-[#0F2942] dark:text-[#F0F9FF] truncate">' + snap.title + '</div>'
          + '<div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">' + fmtVnd(price) + ' × ' + item.qty + '</div></div>'
          + '<div class="flex items-center gap-1.5 shrink-0">'
          + '<button type="button" data-dec="' + idx + '" class="w-7 h-7 rounded-xl bg-white dark:bg-[#12263F] border border-[#BAE6FD] dark:border-[#1E3A5F] font-black text-xs">-</button>'
          + '<span class="w-5 text-center text-xs font-black num-tabular">' + item.qty + '</span>'
          + '<button type="button" data-inc="' + idx + '" class="w-7 h-7 rounded-xl bg-white dark:bg-[#12263F] border border-[#BAE6FD] dark:border-[#1E3A5F] font-black text-xs">+</button>'
          + '</div></div>';
      }).join('');

      cartListEl.querySelectorAll('[data-dec]').forEach(function (b) {
        b.addEventListener('click', function () {
          var i = parseInt(b.getAttribute('data-dec'), 10);
          if (cart[i].qty > 1) cart[i].qty--;
          else cart.splice(i, 1);
          renderCart();
          fetchQuote();
        });
      });
      cartListEl.querySelectorAll('[data-inc]').forEach(function (b) {
        b.addEventListener('click', function () {
          var i = parseInt(b.getAttribute('data-inc'), 10);
          if (cart[i].qty < 10) cart[i].qty++;
          renderCart();
          fetchQuote();
        });
      });
    } finally {
      setTimeout(function () { isInternalUpdate = false; }, 40);
    }
  }

  async function fetchQuote() {
    if (cart.length === 0) return;
    var payloadItems = cart.map(function (c) { return { product_id: c.id, qty: c.qty }; });
    isInternalUpdate = true;
    itemsHidden.value = JSON.stringify(payloadItems);
    promoHidden.value = (promoInput.value || '').trim().toUpperCase();
    isInternalUpdate = false;

    try {
      var res = await fetch(QUOTE_URL, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-Token': csrf
        },
        body: JSON.stringify({
          items: payloadItems,
          promo_code: promoHidden.value
        })
      });
      var data = await res.json();
      if (!data.ok) {
        promoFeedbackEl.className = 'text-xs font-bold text-[#EF4444]';
        promoFeedbackEl.textContent = data.error || 'Không thể tính báo giá.';
        promoFeedbackEl.classList.remove('hidden');
        submitBtn.disabled = true;
        return;
      }

      isInternalUpdate = true;
      try {
        lastServerSubtotal = data.server_subtotal;
        lastServerFinal = data.server_final_total;
        clientTotalHidden.value = String(lastServerFinal);
        document.getElementById('q-subtotal').textContent = fmtVnd(data.server_subtotal);
        document.getElementById('q-combo').textContent = data.server_combo_discount > 0 ? ('-' + fmtVnd(data.server_combo_discount)) : '0đ';
        document.getElementById('q-promo').textContent = data.server_promo_discount > 0 ? ('-' + fmtVnd(data.server_promo_discount)) : '0đ';
        document.getElementById('q-final').textContent = fmtVnd(data.server_final_total);
        quoteBoxEl.classList.remove('hidden');

        var abnEl = document.getElementById('q-abnormal-alert');
        if (data.is_abnormal_discount) {
          abnEl.textContent = '⚠ Giảm bất thường (' + data.discount_percent + '%): ' + data.abnormal_reason + ' Đơn sẽ chuyển sang trạng thái Chờ Quản trị viên duyệt.';
          abnEl.classList.remove('hidden');
        } else {
          abnEl.classList.add('hidden');
        }

        if (data.promo_error) {
          promoFeedbackEl.className = 'text-xs font-bold text-[#EF4444]';
          promoFeedbackEl.textContent = data.promo_error;
          promoFeedbackEl.classList.remove('hidden');
          submitBtn.disabled = true;
        } else if (data.promo_message) {
          promoFeedbackEl.className = 'text-xs font-bold text-[#10B981]';
          promoFeedbackEl.textContent = data.promo_message;
          promoFeedbackEl.classList.remove('hidden');
          submitBtn.disabled = false;
        } else {
          promoFeedbackEl.classList.add('hidden');
          submitBtn.disabled = false;
        }
      } finally {
        setTimeout(function () { isInternalUpdate = false; }, 40);
      }
    } catch (e) {
      promoFeedbackEl.className = 'text-xs font-bold text-[#EF4444]';
      promoFeedbackEl.textContent = 'Lỗi kết nối máy chủ khi tính báo giá.';
      promoFeedbackEl.classList.remove('hidden');
    }
  }

  document.querySelectorAll('[data-add-cart]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      // Quét toàn vẹn trước khi thêm giỏ — luôn lấy giá chuẩn từ snapshot Server!
      scanDomIntegrity();
      var card = btn.closest('[data-product-card]');
      var id = card ? card.getAttribute('data-product-card') : btn.getAttribute('data-id');
      var snap = CANONICAL_PRODUCTS[id];
      if (!snap) return;

      var found = cart.find(function (c) { return c.id === snap.id; });
      if (found) found.qty = Math.min(10, found.qty + 1);
      else cart.push({ id: snap.id, title: snap.title, price: snap.price_num, qty: 1 });
      renderCart();
      fetchQuote();
    });
  });

  document.querySelectorAll('[data-pick-promo]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      promoInput.value = btn.getAttribute('data-pick-promo') || '';
      if (cart.length > 0) fetchQuote();
    });
  });

  if (applyPromoBtn) applyPromoBtn.addEventListener('click', fetchQuote);
  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      cart = [];
      renderCart();
    });
  }

  if (formEl) {
    formEl.addEventListener('submit', function () {
      isInternalUpdate = true;
      var fakeVal = fakeTotalInput && fakeTotalInput.value !== '' ? parseInt(fakeTotalInput.value, 10) : lastServerFinal;
      clientTotalHidden.value = String(isNaN(fakeVal) ? lastServerFinal : fakeVal);
      promoHidden.value = (promoInput.value || '').trim().toUpperCase();
    });
  }
})();
</script>
