<?php
/**
 * Chi tiết một đơn hàng dùng cho trang tra cứu công khai.
 * Biến cần có: $order (array), $items (array).
 * Biến tuỳ chọn: $lookupEmbedded (bool) — true khi nằm trong danh sách nhiều đơn.
 *               $lookupStatusHistory (array) — lịch sử trạng thái của đơn.
 */
$lookupEmbedded = !empty($lookupEmbedded);
$lookupStatusHistory = $lookupStatusHistory ?? [];
$lookupBackUrl = $lookupBackUrl ?? url('order-lookup');
$lookupBackLabel = $lookupBackLabel ?? '← Tra cứu đơn khác';
$lookupManageUrl = $lookupManageUrl ?? '';
$lookupStatusLabels = UserNotificationModel::statusLabels();
$lookupPaymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'bank_transfer' => 'Chuyển khoản ngân hàng',
    'vnpay' => 'VNPAY',
    'momo' => 'MoMo',
    'card' => 'Thẻ Visa / Master / JCB / Napas',
    'online' => 'Thanh toán online',
];
$lookupPaymentStatusLabels = [
    'pending' => 'Chưa thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'refunded' => 'Đã hoàn tiền',
];
$lookupShippingLabels = [
    'standard' => 'Giao hàng tiêu chuẩn',
    'express' => 'Giao hàng nhanh',
];
$lookupStatusSteps = [
    'pending' => 'Đặt hàng',
    'confirmed' => 'Xác nhận',
    'picked_up' => 'Lấy hàng',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn tất',
];
$lookupCurrentStatus = (string) ($order['status'] ?? '');
$lookupStepKeys = array_keys($lookupStatusSteps);
$lookupStepIndex = array_search($lookupCurrentStatus, $lookupStepKeys, true);
$lookupIsCancelled = $lookupCurrentStatus === 'cancelled';
$lookupHasReturn = !empty($order['return_status']) && $order['return_status'] !== 'cancelled';
$lookupSubtotal = 0.0;
foreach ($items as $lookupItem) {
    $lookupSubtotal += (float) $lookupItem['unit_price'] * (int) $lookupItem['quantity'];
}
$lookupFullAddress = implode(', ', array_filter([
    (string) ($order['address'] ?? ''),
    (string) ($order['ward'] ?? ''),
    (string) ($order['district'] ?? ''),
    (string) ($order['city'] ?? ''),
], static function ($part) {
    return trim((string) $part) !== '';
}));
$lookupFormatMoney = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . '₫';
};
$lookupFormatDate = static function ($value) {
    return !empty($value) ? date('d/m/Y H:i', strtotime((string) $value)) : '—';
};
?>
<article class="order-lookup-result<?= $lookupEmbedded ? ' is-embedded' : '' ?>">
    <?php if (!$lookupEmbedded): ?>
        <header class="order-lookup-result-head">
            <div>
                <span class="eyebrow">KẾT QUẢ TRA CỨU</span>
                <h2>Đơn hàng #<?= (int) $order['id'] ?></h2>
                <p>Đặt lúc <?= e($lookupFormatDate($order['created_at'])) ?> · <?= (int) $order['item_quantity'] ?> cuốn</p>
            </div>
            <span class="order-status-badge status-<?= e($lookupHasReturn ? 'return' : $lookupCurrentStatus) ?>">
                <?= e($lookupHasReturn ? 'Đang trả hàng' : ($lookupStatusLabels[$lookupCurrentStatus] ?? $lookupCurrentStatus)) ?>
            </span>
        </header>
    <?php endif; ?>

    <div class="order-lookup-actions" style="margin:10px 0 14px;display:flex;gap:10px;flex-wrap:wrap">
        <a class="btn btn-outline-primary btn-sm" href="<?= e(url('order-lookup/invoice?id=' . (int) $order['id'] . '&contact=' . urlencode((string) ($contactInput ?? '')))) ?>" target="_blank" rel="noopener">In hóa đơn</a>
    </div>

    <?php if ($lookupIsCancelled): ?>
        <div class="order-lookup-cancelled">Đơn hàng này đã bị hủy. Nếu bạn đã thanh toán, cửa hàng sẽ xử lý hoàn tiền theo chính sách.</div>
    <?php elseif (!$lookupHasReturn): ?>
        <ol class="lookup-timeline">
            <?php foreach ($lookupStatusSteps as $lookupStepStatus => $lookupStepLabel): ?>
                <?php
                $lookupStepPosition = array_search($lookupStepStatus, $lookupStepKeys, true);
                $lookupState = 'is-upcoming';
                if ($lookupStepIndex !== false) {
                    if ($lookupStepPosition < $lookupStepIndex) {
                        $lookupState = 'is-done';
                    } elseif ($lookupStepPosition === $lookupStepIndex) {
                        $lookupState = 'is-current';
                    }
                }
                ?>
                <li class="lookup-timeline-step <?= e($lookupState) ?>">
                    <span class="lookup-timeline-dot" aria-hidden="true"></span>
                    <span class="lookup-timeline-label"><?= e($lookupStepLabel) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <?php if ($lookupStatusHistory): ?>
        <section class="order-history-log">
            <h3>Lịch sử trạng thái</h3>
            <ol class="order-history-log-list">
                <?php foreach ($lookupStatusHistory as $historyRow): ?>
                    <?php
                    $historyNewLabel = $lookupStatusLabels[$historyRow['new_status']] ?? $historyRow['new_status'];
                    $historyOldLabel = !empty($historyRow['old_status'])
                        ? ($lookupStatusLabels[$historyRow['old_status']] ?? $historyRow['old_status'])
                        : '';
                    ?>
                    <li>
                        <span class="order-history-log-dot" aria-hidden="true"></span>
                        <div>
                            <strong><?= e($historyNewLabel) ?></strong>
                            <?php if ($historyOldLabel !== '' && $historyOldLabel !== $historyNewLabel): ?>
                                <span class="text-muted">từ <?= e($historyOldLabel) ?></span>
                            <?php endif; ?>
                            <p>
                                <?= e($lookupFormatDate($historyRow['created_at'])) ?>
                                <?php if (!empty($historyRow['actor'])): ?> · <?= e($historyRow['actor']) ?><?php endif; ?>
                            </p>
                            <?php if (!empty($historyRow['note'])): ?><p class="text-muted"><?= e($historyRow['note']) ?></p><?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endif; ?>

    <div class="order-lookup-grid">
        <div class="order-lookup-items">
            <h3>Sản phẩm</h3>
            <?php foreach ($items as $lookupItem): ?>
                <?php
                $lookupProductLink = !empty($lookupItem['slug'])
                    ? product_url(['slug' => $lookupItem['slug'], 'id' => $lookupItem['product_id']])
                    : (!empty($lookupItem['product_id']) ? product_url((int) $lookupItem['product_id']) : '');
                $lookupCover = product_image_url($lookupItem['cover_image'] ?? '');
                ?>
                <div class="order-lookup-item">
                    <?php if ($lookupCover): ?>
                        <img src="<?= e($lookupCover) ?>" alt="<?= e($lookupItem['product_name']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="order-lookup-item-placeholder" aria-hidden="true">✦</span>
                    <?php endif; ?>
                    <div>
                        <?php if ($lookupProductLink): ?>
                            <a href="<?= e($lookupProductLink) ?>"><?= e($lookupItem['product_name']) ?></a>
                        <?php else: ?>
                            <strong><?= e($lookupItem['product_name']) ?></strong>
                        <?php endif; ?>
                        <p><?= (int) $lookupItem['quantity'] ?> × <?= e($lookupFormatMoney($lookupItem['unit_price'])) ?></p>
                    </div>
                    <b><?= e($lookupFormatMoney((float) $lookupItem['unit_price'] * (int) $lookupItem['quantity'])) ?></b>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="order-lookup-summary">
            <h3>Thanh toán</h3>
            <dl>
                <div><dt>Tạm tính</dt><dd><?= e($lookupFormatMoney($lookupSubtotal)) ?></dd></div>
                <?php if ((float) $order['discount_amount'] > 0): ?>
                    <div><dt>Giảm giá<?= !empty($order['coupon_code']) ? ' (' . e($order['coupon_code']) . ')' : '' ?></dt><dd>-<?= e($lookupFormatMoney($order['discount_amount'])) ?></dd></div>
                <?php endif; ?>
                <div><dt>Phí vận chuyển</dt><dd><?= e($lookupFormatMoney($order['shipping_fee'])) ?></dd></div>
                <div class="order-lookup-total"><dt>Tổng cộng</dt><dd><?= e($lookupFormatMoney($order['total_amount'])) ?></dd></div>
            </dl>
            <p class="order-lookup-meta">
                <span>Phương thức: <?= e($lookupPaymentLabels[$order['payment_method']] ?? $order['payment_method']) ?></span>
                <span class="payment-status payment-<?= e($order['payment_status'] ?? 'pending') ?>"><?= e($lookupPaymentStatusLabels[$order['payment_status'] ?? 'pending'] ?? 'Chưa thanh toán') ?></span>
            </p>
        </div>
    </div>

    <div class="order-lookup-info">
        <div>
            <h3>Giao đến</h3>
            <p><strong><?= e($order['customer_name']) ?></strong></p>
            <p><?= e($lookupFullAddress) ?></p>
            <p><?= e($order['phone']) ?><?= !empty($order['email']) ? ' · ' . e($order['email']) : '' ?></p>
            <p><?= e($lookupShippingLabels[$order['shipping_method']] ?? 'Giao hàng tiêu chuẩn') ?></p>
        </div>
        <div>
            <h3>Vận chuyển</h3>
            <?php if (!empty($order['shipping_carrier']) || !empty($order['tracking_code'])): ?>
                <p>Đơn vị: <strong><?= e($order['shipping_carrier'] ?: 'Đang cập nhật') ?></strong></p>
                <p>Mã vận đơn: <strong><?= e($order['tracking_code'] ?: 'Đang cập nhật') ?></strong></p>
            <?php else: ?>
                <p class="text-muted">Cửa hàng sẽ cập nhật đơn vị vận chuyển và mã vận đơn khi giao hàng.</p>
            <?php endif; ?>
            <?php if (!empty($order['transaction_reference'])): ?>
                <p>Mã giao dịch: <strong><?= e($order['transaction_reference']) ?></strong></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($order['note'])): ?>
        <div class="order-lookup-note"><strong>Ghi chú:</strong> <?= e($order['note']) ?></div>
    <?php endif; ?>

    <footer class="order-lookup-result-foot">
        <?php if (!$lookupEmbedded): ?>
            <a class="text-link" href="<?= e($lookupBackUrl) ?>"><?= e($lookupBackLabel) ?></a>
        <?php endif; ?>
        <span class="order-lookup-result-actions">
            <?php if ($lookupManageUrl !== ''): ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= e($lookupManageUrl) ?>">Quản lý đơn (hủy/trả/đánh giá)</a>
            <?php endif; ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('contact')) ?>">Cần hỗ trợ thêm</a>
        </span>
    </footer>
</article>
