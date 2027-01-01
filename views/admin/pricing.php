<?php require_once app_base_dir() . '/views/partials/icons.php'; ?>
<?php $currentAdminId = (string) ($admin['id'] ?? ''); ?>
<div class="space-y-6">
  <!-- Admin Header & Nav -->
  <div class="rounded-3xl bg-[#0369A1] border-2 border-[#0C4A6E] shadow-[0_5px_0_#0C4A6E] text-white p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="space-y-1">
      <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-white/20 text-[11px] font-black">
        Maker-Checker (2 Admin) · Đang đăng nhập: <?= e($admin['name'] ?? 'Admin') ?> (<?= e($admin['email'] ?? '') ?>)
      </span>
      <h1 class="font-black text-2xl">Quản trị Giá, Khuyến mãi &amp; Duyệt bất thường</h1>
      <p class="text-xs text-sky-100 font-semibold">
        Mọi mức giảm &gt; <?= (int) $thresholds['abnormal_discount_percent'] ?>% hoặc &gt; <?= e(format_vnd((int) $thresholds['abnormal_discount_amount'])) ?> bắt buộc phải do một Quản trị viên KHÁC duyệt (chặn tự duyệt ở cả PHP &amp; PostgreSQL RLS).
      </p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
      <a href="<?= e(url('/admin')) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl bg-white/15 hover:bg-white/25 border-2 border-white/30 text-white text-xs font-black whitespace-nowrap">Tổng quan</a>
      <a href="<?= e(url('/admin/pricing')) ?>" class="btn-cartoon btn-secondary h-9 px-3.5 rounded-2xl text-xs font-black whitespace-nowrap">Duyệt giá &amp; KM</a>
      <a href="<?= e(url('/admin/content')) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl bg-white/15 hover:bg-white/25 border-2 border-white/30 text-white text-xs font-black whitespace-nowrap">Quản lý nội dung</a>
      <a href="<?= e(url('/admin/import')) ?>" class="btn-cartoon h-9 px-3.5 rounded-2xl bg-white/15 hover:bg-white/25 border-2 border-white/30 text-white text-xs font-black whitespace-nowrap">Nhập CSV</a>
    </div>
  </div>

  <?php if (!empty($setupError)): ?>
    <div class="rounded-3xl bg-amber-50 dark:bg-amber-950/40 border-2 border-amber-400 p-5 space-y-2">
      <div class="font-black text-amber-800 dark:text-amber-200 text-sm">Chưa chạy SQL khởi tạo bảng Cửa hàng &amp; Duyệt giá</div>
      <p class="text-xs font-bold text-amber-700 dark:text-amber-300"><?= e($setupError) ?></p>
    </div>
  <?php else: ?>
    <!-- KPI Row -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3.5">
      <div class="rounded-3xl ocean-surface p-4">
        <div class="text-xs font-extrabold text-amber-600 dark:text-amber-400">Mã KM chờ duyệt</div>
        <div class="font-black text-3xl text-amber-600 dark:text-amber-400 mt-1 num-tabular"><?= count($pendingPromos) ?></div>
      </div>
      <div class="rounded-3xl ocean-surface p-4">
        <div class="text-xs font-extrabold text-amber-600 dark:text-amber-400">Đơn giảm sâu chờ duyệt</div>
        <div class="font-black text-3xl text-amber-600 dark:text-amber-400 mt-1 num-tabular"><?= count($pendingOrders) ?></div>
      </div>
      <div class="rounded-3xl ocean-surface p-4">
        <div class="text-xs font-extrabold text-[#EF4444]">Cảnh báo sai lệch giá</div>
        <div class="font-black text-3xl text-[#EF4444] mt-1 num-tabular"><?= (int) $tamperedCount ?></div>
      </div>
      <div class="rounded-3xl ocean-surface p-4">
        <div class="text-xs font-extrabold text-[#476582] dark:text-[#94A3B8]">Ngưỡng bất thường</div>
        <div class="font-black text-xl text-[#0284C7] dark:text-[#38BDF8] mt-1 num-tabular">&gt; <?= (int) $thresholds['abnormal_discount_percent'] ?>% · &gt; <?= e(format_vnd((int) $thresholds['abnormal_discount_amount'])) ?></div>
      </div>
    </div>

    <!-- 1. Hàng đợi phê duyệt Mã Khuyến Mãi bất thường (Maker-Checker) -->
    <div class="rounded-3xl ocean-surface p-5 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">
          Hàng đợi phê duyệt Mã khuyến mãi bất thường (<?= count($pendingPromos) ?>)
        </h2>
        <span class="text-xs font-bold text-[#476582] dark:text-[#94A3B8]">Nguyên tắc Maker-Checker: Người tạo không được tự duyệt</span>
      </div>

      <?php if (empty($pendingPromos)): ?>
        <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Hiện không có mã khuyến mãi nào đang chờ duyệt.</p>
      <?php else: ?>
        <div class="space-y-3">
          <?php foreach ($pendingPromos as $pr):
            $isSelfMaker = ((string) ($pr['created_by'] ?? '')) === $currentAdminId;
            $valText = ($pr['discount_type'] ?? 'percent') === 'percent'
                ? ((int) $pr['discount_value'] . '% (tối đa ' . format_vnd((int) $pr['max_discount']) . ')')
                : format_vnd((int) $pr['discount_value']);
          ?>
            <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border-2 border-amber-400/80 space-y-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 text-xs font-black">
                  <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-white">Chờ Admin khác duyệt</span>
                  <span class="text-base text-[#0F2942] dark:text-[#F0F9FF]"><code><?= e($pr['code']) ?></code></span>
                  <span class="text-[#0F2942] dark:text-[#CBD5E1]">· <?= e($pr['title']) ?></span>
                </div>
                <span class="px-2.5 py-1 rounded-xl bg-red-100 dark:bg-red-950 text-[#EF4444] text-xs font-black num-tabular">
                  Giảm: <?= e($valText) ?>
                </span>
              </div>

              <div class="text-xs font-bold text-[#476582] dark:text-[#94A3B8] space-y-1">
                <div>Người tạo (Maker): <strong class="text-[#0F2942] dark:text-[#F0F9FF]"><?= e($pr['created_by_name'] ?: $pr['created_by']) ?></strong>
                  <?php if ($isSelfMaker): ?>
                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-red-100 dark:bg-red-950 text-[#EF4444] text-[10px] font-black">Chính bạn tạo — Không được tự duyệt!</span>
                  <?php else: ?>
                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-950 text-[#10B981] text-[10px] font-black">Bạn là Admin khác — Hợp lệ để duyệt</span>
                  <?php endif; ?>
                </div>
                <div class="text-amber-800 dark:text-amber-300">Cảnh báo bất thường: <?= e($pr['abnormal_reason'] ?: 'Vượt ngưỡng giảm giá chuẩn.') ?></div>
              </div>

              <?php if ($isSelfMaker): ?>
                <div class="p-3 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-800 flex flex-wrap items-center justify-between gap-2 text-xs font-extrabold text-[#B91C1C] dark:text-red-200">
                  <span>🔒 Đã khóa nút phê duyệt: Bạn là người tạo mã <code><?= e($pr['code']) ?></code> (Maker) nên không thể tự duyệt. Hãy đăng nhập bằng tài khoản Quản trị viên khác (Checker) để xác nhận.</span>
                </div>
              <?php else: ?>
                <form method="POST" action="<?= e(url('/admin/pricing/promotions/' . $pr['id'] . '/review')) ?>" class="flex flex-col sm:flex-row gap-2 pt-1">
                  <?= csrf_field() ?>
                  <input type="text" name="review_note" placeholder="Ghi chú phê duyệt / lý do từ chối..."
                         class="flex-1 h-9 px-3 rounded-xl ocean-input text-xs font-bold">
                  <button type="submit" name="decision" value="approve"
                          class="btn-cartoon h-9 px-4 rounded-xl bg-[#10B981] hover:bg-emerald-600 border-2 border-emerald-700 shadow-[0_3px_0_#047857] text-white text-xs font-black whitespace-nowrap">
                    Phê duyệt mã
                  </button>
                  <button type="submit" name="decision" value="reject"
                          class="btn-cartoon h-9 px-4 rounded-xl bg-[#EF4444] hover:bg-red-600 border-2 border-red-700 shadow-[0_3px_0_#B91C1C] text-white text-xs font-black whitespace-nowrap">
                    Từ chối
                  </button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- 2. Hàng đợi phê duyệt Đơn hàng giảm giá bất thường -->
    <div class="rounded-3xl ocean-surface p-5 space-y-4">
      <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">
        Hàng đợi phê duyệt Đơn hàng giảm giá bất thường (<?= count($pendingOrders) ?>)
      </h2>

      <?php if (empty($pendingOrders)): ?>
        <p class="text-sm font-semibold text-[#476582] dark:text-[#94A3B8]">Hiện không có đơn hàng giảm giá bất thường nào đang chờ duyệt.</p>
      <?php else: ?>
        <div class="space-y-3">
          <?php foreach ($pendingOrders as $ord):
            $isSelfOrder = ((string) ($ord['created_by'] ?? $ord['user_id'] ?? '')) === $currentAdminId;
          ?>
            <div class="p-4 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border-2 border-amber-400 space-y-3">
              <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 text-xs font-black">
                  <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-white">Chờ duyệt đơn</span>
                  <code><?= e($ord['id']) ?></code>
                  <span>· Học viên: <?= e($ord['user_name']) ?></span>
                  <?php if (!empty($ord['price_tampered'])): ?>
                    <span class="px-2 py-0.5 rounded-full bg-red-100 text-[#EF4444]">Sai lệch giá (Client gửi <?= e(format_vnd((int) $ord['client_reported_total'])) ?>)</span>
                  <?php endif; ?>
                </div>
                <div class="text-xs font-black num-tabular">
                  Gốc <?= e(format_vnd((int) $ord['server_subtotal'])) ?> → Còn <span class="text-base text-[#0284C7] dark:text-[#38BDF8]"><?= e(format_vnd((int) $ord['server_final_total'])) ?></span>
                  <span class="text-[#EF4444]">(-<?= e((string) $ord['discount_percent']) ?>%)</span>
                </div>
              </div>

              <div class="text-xs font-bold text-amber-800 dark:text-amber-300"><?= e($ord['abnormal_reason']) ?></div>

              <?php if ($isSelfOrder): ?>
                <div class="p-3 rounded-xl bg-red-50 dark:bg-red-950/50 border border-red-300 dark:border-red-800 text-xs font-extrabold text-[#B91C1C] dark:text-red-200">
                  🔒 Đã khóa nút phê duyệt: Bạn là người tạo đơn hàng <code><?= e($ord['id']) ?></code> nên không thể tự duyệt. Cần một Quản trị viên khác xác nhận.
                </div>
              <?php else: ?>
                <form method="POST" action="<?= e(url('/admin/pricing/orders/' . $ord['id'] . '/review')) ?>" class="flex flex-col sm:flex-row gap-2">
                  <?= csrf_field() ?>
                  <input type="text" name="review_note" placeholder="Ghi chú duyệt đơn hàng..."
                         class="flex-1 h-9 px-3 rounded-xl ocean-input text-xs font-bold">
                  <button type="submit" name="decision" value="approve"
                          class="btn-cartoon h-9 px-4 rounded-xl bg-[#10B981] border-2 border-emerald-700 shadow-[0_3px_0_#047857] text-white text-xs font-black whitespace-nowrap">
                    Duyệt &amp; Kích hoạt gói
                  </button>
                  <button type="submit" name="decision" value="reject"
                          class="btn-cartoon h-9 px-4 rounded-xl bg-[#EF4444] border-2 border-red-700 shadow-[0_3px_0_#B91C1C] text-white text-xs font-black whitespace-nowrap">
                    Từ chối đơn
                  </button>
                </form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- 3. Form Tạo mã khuyến mãi mới (Tự kiểm tra ngưỡng bất thường ở Server) -->
    <div class="rounded-3xl ocean-surface p-5 space-y-4">
      <div>
        <h2 class="font-black text-lg text-[#0F2942] dark:text-[#F0F9FF]">Tạo mã khuyến mãi mới</h2>
        <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">
          Nếu mức giảm &le; <?= (int) $thresholds['abnormal_discount_percent'] ?>% (và &le; <?= e(format_vnd((int) $thresholds['abnormal_discount_amount'])) ?>): kích hoạt ngay.
          Nếu vượt ngưỡng: tự động khóa ở trạng thái <strong>Chờ Admin khác duyệt</strong>.
        </p>
      </div>

      <form method="POST" action="<?= e(url('/admin/pricing/promotions')) ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
        <?= csrf_field() ?>
        <div>
          <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Mã Code *</label>
          <input type="text" name="code" required placeholder="VD: SALE70" class="w-full h-10 px-3 rounded-xl ocean-input text-xs font-black uppercase">
        </div>
        <div class="sm:col-span-2">
          <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Tên chương trình *</label>
          <input type="text" name="title" required placeholder="VD: Khuyến mãi đặc biệt giảm 70%" class="w-full h-10 px-3 rounded-xl ocean-input text-xs font-bold">
        </div>
        <div>
          <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Loại giảm</label>
          <select name="discount_type" class="w-full h-10 px-3 rounded-xl ocean-input text-xs font-black">
            <option value="percent">Phần trăm (%)</option>
            <option value="fixed">Số tiền cố định (VNĐ)</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Giá trị giảm *</label>
          <input type="number" name="discount_value" required min="1" max="10000000" value="80" class="w-full h-10 px-3 rounded-xl ocean-input text-xs font-bold num-tabular">
        </div>
        <div>
          <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Giảm tối đa (VNĐ, 0=không giới hạn)</label>
          <input type="number" name="max_discount" min="0" value="0" class="w-full h-10 px-3 rounded-xl ocean-input text-xs font-bold num-tabular">
        </div>
        <div>
          <label class="block text-xs font-black text-[#476582] dark:text-[#94A3B8] mb-1">Đơn tối thiểu (VNĐ)</label>
          <input type="number" name="min_order_amount" min="0" value="0" class="w-full h-10 px-3 rounded-xl ocean-input text-xs font-bold num-tabular">
        </div>
        <div class="flex flex-col justify-end gap-2">
          <label class="inline-flex items-center gap-2 text-xs font-extrabold text-[#0F2942] dark:text-[#CBD5E1] cursor-pointer">
            <input type="checkbox" name="unlimited" value="1" checked class="rounded border-[#BAE6FD]">
            <span>Không hết hạn &amp; không giới hạn lượt</span>
          </label>
          <button type="submit" class="btn-cartoon btn-primary w-full h-10 rounded-xl text-xs font-black">
            + Tạo mã khuyến mãi
          </button>
        </div>
      </form>
    </div>

    <!-- 4. Danh sách tất cả mã khuyến mãi & Nhật ký Kiểm toán bất biến -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div class="rounded-3xl ocean-surface p-5 space-y-3">
        <h2 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Toàn bộ mã khuyến mãi (<?= count($promotions) ?>)</h2>
        <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
          <?php foreach ($promotions as $pr):
            $st = (string) ($pr['approval_status'] ?? 'approved');
            $stCls = match ($st) {
                'approved' => 'bg-emerald-50 dark:bg-emerald-950/60 text-[#10B981] border-[#10B981]',
                'pending_approval' => 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 border-amber-400',
                default => 'bg-red-50 dark:bg-red-950/60 text-[#EF4444] border-[#EF4444]',
            };
            $stText = match ($st) {
                'approved' => 'Đã duyệt',
                'pending_approval' => 'Chờ duyệt',
                default => 'Từ chối',
            };
          ?>
            <div class="p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border border-[#BAE6FD] dark:border-[#1E3A5F] text-xs space-y-1">
              <div class="flex items-center justify-between gap-2">
                <span class="font-black text-[#0F2942] dark:text-[#F0F9FF]"><code><?= e($pr['code']) ?></code> · <?= e($pr['title']) ?></span>
                <span class="px-2 py-0.5 rounded-full border text-[10px] font-black whitespace-nowrap <?= $stCls ?>"><?= e($stText) ?></span>
              </div>
              <div class="text-[11px] font-bold text-[#476582] dark:text-[#94A3B8] flex flex-wrap gap-x-3">
                <span>Giảm: <?= ($pr['discount_type'] === 'percent') ? ((int) $pr['discount_value'] . '%') : format_vnd((int) $pr['discount_value']) ?></span>
                <span>Lượt dùng: <?= (int) $pr['used_count'] ?>/<?= ((int) $pr['usage_limit'] >= 99999999) ? '∞' : (int) $pr['usage_limit'] ?></span>
                <span><?= empty($pr['expires_at']) ? 'Không hết hạn' : ('HSD: ' . substr((string) $pr['expires_at'], 0, 10)) ?></span>
                <span>Maker: <?= e($pr['created_by_name'] ?: '-') ?></span>
                <?php if (!empty($pr['approved_by_name'])): ?>
                  <span>Checker: <?= e($pr['approved_by_name']) ?></span>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="rounded-3xl ocean-surface p-5 space-y-3">
        <h2 class="font-black text-base text-[#0F2942] dark:text-[#F0F9FF]">Nhật ký kiểm toán hệ thống</h2>
        <?php if (empty($logs)): ?>
          <p class="text-xs font-semibold text-[#476582] dark:text-[#94A3B8]">Chưa có nhật ký kiểm toán nào.</p>
        <?php else: ?>
          <div class="space-y-2 max-h-96 overflow-y-auto pr-1">
            <?php foreach ($logs as $lg):
              $act = (string) ($lg['action'] ?? '');
              $actCls = match ($act) {
                  'self_approve_blocked', 'price_tamper_detected', 'dom_tamper_detected' => 'bg-red-100 dark:bg-red-950 text-[#EF4444]',
                  'approved' => 'bg-emerald-100 dark:bg-emerald-950 text-[#10B981]',
                  'rejected' => 'bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300',
                  default => 'bg-[#E0F2FE] dark:bg-[#1B3657] text-[#0369A1] dark:text-[#38BDF8]',
              };
            ?>
              <div class="p-3 rounded-2xl bg-[#F0F7FF] dark:bg-[#0B192C]/70 border border-[#BAE6FD] dark:border-[#1E3A5F] text-xs space-y-1">
                <div class="flex items-center justify-between gap-2">
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $actCls ?>"><?= e($act) ?></span>
                  <span class="text-[10px] font-bold text-[#476582] dark:text-[#94A3B8]"><?= e((string) ($lg['created_at'] ?? '')) ?></span>
                </div>
                <div class="font-bold text-[#0F2942] dark:text-[#F0F9FF]">
                  <?= e($lg['actor_name'] ?: 'Hệ thống') ?> · <code><?= e($lg['entity_type'] . ':' . $lg['entity_id']) ?></code>
                </div>
                <?php if (!empty($lg['detail'])): ?>
                  <div class="text-[11px] font-semibold text-[#476582] dark:text-[#94A3B8] break-words">
                    <?= e(json_encode($lg['detail'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
