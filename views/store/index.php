<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<div class="space-y-6">
  <!-- Header Banner -->
  <div class="rounded-3xl bg-[#0284C7] border-2 border-[#0369A1] shadow-[0_5px_0_#0369A1] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="space-y-1">
      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/20 text-[11px] font-black">
        <?= engplay_icon('store', 'w-3.5 h-3.5') ?> Cửa hàng TOPIK Pro · Tính giá 100% tại Server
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

  <?php if (!empty($setupError)): ?>
    <div class="rounded-3xl bg-amber-50 dark:bg-amber-950/40 border-2 border-amber-400 p-5 space-y-2">
      <div class="font-black text-amber-800 dark:text-amber-200 text-sm">Cần khởi tạo bảng Cửa hàng trên Supabase</div>
      <p class="text-xs font-bold text-amber-700 dark:text-amber-300"><?= e($setupError) ?></p>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Danh sách sản phẩm (7 cột) -->
      <div class="lg:col-span-7 space-y-4">
        <div class="flex items-center justify-between">
          <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Danh mục gói học &amp; bộ từ</h2>
          <span class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8] num-tabular"><?= count($products) ?> sản phẩm</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <?php foreach ($products as $prod): ?>
            <div class="rounded-3xl ocean-surface p-4 flex flex-col justify-between gap-4">
              <div class="space-y-2.5">
                <div class="flex items-start justify-between gap-2">
                  <div class="w-11 h-11 rounded-2xl bg-[#E0F2FE] dark:bg-[#1B3657] border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-center text-2xl shrink-0">
                    <?= e($prod['emoji'] ?? '📘') ?>
                  </div>
                  <?= engplay_cefr_pill((string) ($prod['cefr_level'] ?? 'TOPIK 1–2')) ?>
                </div>
                <div>
                  <h3 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF] leading-snug"><?= e($prod['title']) ?></h3>
                  <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8] mt-1"><?= e($prod['subtitle'] ?? '') ?></p>
                </div>
                <?php if (!empty($prod['features'])): ?>
                  <ul class="space-y-1 pt-1">
                    <?php foreach ($prod['features'] as $feat): ?>
                      <li class="flex items-start gap-1.5 text-xs font-bold text-[#0F2942] dark:text-[#CBD5E1]">
                        <span class="text-[#10B981] mt-0.5 shrink-0"><?= engplay_icon('check', 'w-3.5 h-3.5') ?></span>
                        <span><?= e($feat) ?></span>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                <?php endif; ?>
              </div>

              <div class="pt-3 border-t-2 border-[#E0F2FE] dark:border-[#1E3A5F] flex items-center justify-between gap-2">
                <div>
                  <div class="font-black text-lg text-[#0284C7] dark:text-[#38BDF8] num-tabular"><?= e(format_vnd((int) $prod['base_price'])) ?></div>
                  <div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">Giá sàn: <?= e(format_vnd((int) $prod['min_floor_price'])) ?></div>
                </div>
                <button type="button"
                        data-add-cart
                        data-id="<?= e($prod['id']) ?>"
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
                  Thử nhập một số tiền giả mạo (vd: <code>1000</code>đ) để kiểm chứng PHP Server bỏ qua giá client, tính lại đúng giá gốc và ghi nhận cảnh báo <code>price_tampered</code>.
                </p>
                <input type="number" id="store-fake-total" min="0" placeholder="Để trống = gửi đúng giá báo từ Server"
                       class="w-full h-9 px-3 rounded-xl ocean-input text-xs font-bold num-tabular">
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
  var cart = [];
  var lastServerFinal = 0;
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

  function fmtVnd(n) {
    return Math.max(0, Math.round(n || 0)).toLocaleString('vi-VN') + 'đ';
  }

  function renderCart() {
    if (!cartListEl) return;
    if (cart.length === 0) {
      cartListEl.innerHTML = '<div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/60 border-2 border-dashed border-[#BAE6FD] dark:border-[#1E3A5F] text-center text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Chưa chọn sản phẩm nào. Hãy bấm <strong>+ Thêm vào giỏ</strong> bên trái.</div>';
      clearBtn.classList.add('hidden');
      quoteBoxEl.classList.add('hidden');
      promoFeedbackEl.classList.add('hidden');
      submitBtn.disabled = true;
      itemsHidden.value = '[]';
      return;
    }

    clearBtn.classList.remove('hidden');
    cartListEl.innerHTML = cart.map(function (item, idx) {
      return '<div class="p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-[#BAE6FD] dark:border-[#1E3A5F] flex items-center justify-between gap-2">'
        + '<div class="min-w-0"><div class="text-xs font-black text-[#0F2942] dark:text-[#F0F9FF] truncate">' + item.title + '</div>'
        + '<div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] num-tabular">' + fmtVnd(item.price) + ' × ' + item.qty + '</div></div>'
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
  }

  async function fetchQuote() {
    if (cart.length === 0) return;
    var payloadItems = cart.map(function (c) { return { product_id: c.id, qty: c.qty }; });
    itemsHidden.value = JSON.stringify(payloadItems);
    promoHidden.value = (promoInput.value || '').trim().toUpperCase();

    try {
      var res = await fetch('<?= e(url('/api/store/quote')) ?>', {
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

      lastServerFinal = data.server_final_total;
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
    } catch (e) {
      promoFeedbackEl.className = 'text-xs font-bold text-[#EF4444]';
      promoFeedbackEl.textContent = 'Lỗi kết nối máy chủ khi tính báo giá.';
      promoFeedbackEl.classList.remove('hidden');
    }
  }

  document.querySelectorAll('[data-add-cart]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = btn.getAttribute('data-id');
      var title = btn.getAttribute('data-title');
      var price = parseInt(btn.getAttribute('data-price'), 10) || 0;
      var found = cart.find(function (c) { return c.id === id; });
      if (found) found.qty = Math.min(10, found.qty + 1);
      else cart.push({ id: id, title: title, price: price, qty: 1 });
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
      var fakeVal = fakeTotalInput && fakeTotalInput.value !== '' ? parseInt(fakeTotalInput.value, 10) : lastServerFinal;
      clientTotalHidden.value = String(isNaN(fakeVal) ? lastServerFinal : fakeVal);
      promoHidden.value = (promoInput.value || '').trim().toUpperCase();
    });
  }
})();
</script>
