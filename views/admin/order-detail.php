<?php
$order = $detail['order'];
$items = $detail['items'];
$history = $detail['history'] ?? [];
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Chờ lấy hàng',
    'picked_up' => 'Lấy hàng thành công',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
];
$overdue = $detail['overdue'] ?? null;
$paymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'bank_transfer' => 'Chuyển khoản ngân hàng qua mã QR',
    'vnpay' => 'VNPAY',
    'momo' => 'MoMo',
    'card' => 'Thẻ Visa / Master / JCB / Napas',
];
$paymentStatus = (string) ($order['payment_status'] ?? 'pending');
$paymentStatusLabels = [
    'pending' => 'Chưa thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'refunded' => 'Đã hoàn tiền',
];
$paymentMethod = (string) ($order['payment_method'] ?? '');
$canConfirmPayment = in_array($paymentMethod, ['bank_transfer', 'cod'], true)
    && $paymentStatus !== 'paid'
    && ($order['status'] ?? '') !== 'cancelled';
$subtotal = 0;
foreach ($items as $item) {
    $subtotal += (float) $item['unit_price'] * (int) $item['quantity'];
}
?>
<section class="admin-panel">
    <div class="admin-panel-heading"><div><h2>Đơn hàng #<?= (int) $order['id'] ?></h2><p>Đặt lúc <?= e($order['created_at']) ?></p></div><a href="<?= e(url('admin/orders')) ?>">← Danh sách đơn hàng</a></div>

    <?php if ($overdue): ?>
        <div class="admin-overdue-alert">
            <strong>Đơn đang quá hạn xử lý.</strong>
            Đã ở trạng thái “<?= e($statusLabels[$order['status']] ?? $order['status']) ?>”
            <?= (int) $overdue['hours'] ?> giờ (ngưỡng <?= (int) $overdue['threshold'] ?> giờ).
        </div>
    <?php endif; ?>

    <div class="admin-order-grid">
        <div class="admin-order-box">
            <h3>Thông tin khách hàng</h3>
            <p><span>Họ tên</span><strong><?= e($order['customer_name']) ?></strong></p>
            <p><span>Điện thoại</span><strong><?= e($order['phone']) ?></strong></p>
            <p><span>Email</span><strong><?= e($order['email'] ?: '-') ?></strong></p>
            <p><span>Địa chỉ</span><strong><?= e($order['address']) ?>, <?= e($order['district']) ?>, <?= e($order['city']) ?></strong></p>
            <p><span>Ghi chú</span><strong><?= e($order['note'] ?: '-') ?></strong></p>
        </div>
        <div class="admin-order-box">
            <h3>Thông tin đơn hàng</h3>
            <p><span>Trạng thái</span><strong><?= e($statusLabels[$order['status']] ?? $order['status']) ?></strong></p>
            <p><span>Thanh toán</span><strong><?= e($paymentLabels[$paymentMethod] ?? $paymentMethod) ?></strong></p>
            <p><span>TT thanh toán</span><strong><?= e($paymentStatusLabels[$paymentStatus] ?? $paymentStatus) ?></strong></p>
            <p><span>Mã giao dịch</span><strong><?= e(($order['transaction_reference'] ?? '') !== '' ? $order['transaction_reference'] : '-') ?></strong></p>
            <p><span>Đơn vị vận chuyển</span><strong><?= e(($order['shipping_carrier'] ?? '') !== '' ? $order['shipping_carrier'] : '-') ?></strong></p>
            <p><span>Mã vận đơn</span><strong><?= e(($order['tracking_code'] ?? '') !== '' ? $order['tracking_code'] : '-') ?></strong></p>
            <p><span>Mã giảm giá</span><strong><?= e($order['coupon_code'] ?: '-') ?></strong></p>
            <p><span>Tài khoản</span><strong><?= $order['user_id'] ? '#' . (int) $order['user_id'] : 'Khách vãng lai' ?></strong></p>
            <p><span>Cập nhật</span><strong><?= e($order['updated_at'] ?: '-') ?></strong></p>
        </div>
    </div>

    <?php if ($canConfirmPayment): ?>
        <div class="admin-order-box" style="margin-bottom:16px;">
            <h3>Xác nhận thanh toán</h3>
            <p style="margin:0 0 12px;color:#666;">Đơn này đang <strong><?= e($paymentStatusLabels[$paymentStatus] ?? $paymentStatus) ?></strong>. Khi đã nhận được tiền (chuyển khoản/COD), bấm xác nhận để cập nhật trạng thái thanh toán.</p>
            <form method="post" action="<?= e(url('admin/orders/confirm-payment')) ?>" data-confirm="Xác nhận đã nhận thanh toán cho đơn hàng #<?= (int) $order['id'] ?>?">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <button class="btn btn-primary" type="submit">Xác nhận đã nhận chuyển khoản/thanh toán</button>
            </form>
        </div>
    <?php elseif ($paymentStatus === 'paid'): ?>
        <div class="admin-order-box" style="margin-bottom:16px;">
            <h3>Thanh toán</h3>
            <p style="margin:0;color:#1f8f5f;"><strong>Đã nhận thanh toán.</strong> <?= !empty($order['paid_at']) ? 'Lúc: ' . e($order['paid_at']) : '' ?></p>
        </div>
    <?php endif; ?>

    <?php if ($history): ?>
        <div class="admin-order-box" style="margin-bottom:16px;">
            <h3>Lịch sử trạng thái</h3>
            <ol class="order-history-log-list">
                <?php foreach ($history as $historyRow): ?>
                    <?php
                    $historyNewLabel = $statusLabels[$historyRow['new_status']] ?? $historyRow['new_status'];
                    $historyOldLabel = !empty($historyRow['old_status'])
                        ? ($statusLabels[$historyRow['old_status']] ?? $historyRow['old_status'])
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
                                <?= e(date('d/m/Y H:i', strtotime((string) $historyRow['created_at']))) ?>
                                <?php if (!empty($historyRow['actor'])): ?> · <?= e($historyRow['actor']) ?><?php endif; ?>
                            </p>
                            <?php if (!empty($historyRow['note'])): ?><p class="text-muted"><?= e($historyRow['note']) ?></p><?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    <?php endif; ?>

    <div class="table-responsive admin-order-items">
        <table class="table align-middle">
            <thead><tr><th>Sản phẩm</th><th>Đơn giá</th><th>Số lượng</th><th>Thành tiền</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['product_name']) ?><?= $item['product_id'] ? ' <small class="text-muted">#' . (int) $item['product_id'] . '</small>' : '' ?></td>
                        <td><?= number_format((float) $item['unit_price'], 0, ',', '.') ?>₫</td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= number_format((float) $item['unit_price'] * (int) $item['quantity'], 0, ',', '.') ?>₫</td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$items): ?><tr><td colspan="4" class="text-muted">Đơn hàng chưa có sản phẩm.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="admin-order-summary">
        <div><span>Tạm tính</span><strong><?= number_format($subtotal, 0, ',', '.') ?>₫</strong></div>
        <div><span>Phí vận chuyển</span><strong><?= number_format((float) $order['shipping_fee'], 0, ',', '.') ?>₫</strong></div>
        <div><span>Giảm giá</span><strong>-<?= number_format((float) $order['discount_amount'], 0, ',', '.') ?>₫</strong></div>
        <div class="admin-order-total"><span>Tổng cộng</span><strong><?= number_format((float) $order['total_amount'], 0, ',', '.') ?>₫</strong></div>
    </div>

    <?php
    $currentStatus = (string) ($order['status'] ?? 'pending');
    $nextStatuses = OrderModel::allowedNextStatuses($currentStatus);
    $quickActions = [
        'confirmed' => ['label' => 'Xác nhận (chờ lấy hàng)', 'class' => 'btn-outline-primary'],
        'picked_up' => ['label' => 'Đã lấy hàng thành công', 'class' => 'btn-outline-info'],
        'shipping' => ['label' => 'Bắt đầu giao hàng', 'class' => 'btn-primary'],
        'completed' => ['label' => 'Hoàn tất đơn', 'class' => 'btn-success'],
        'cancelled' => ['label' => 'Hủy đơn', 'class' => 'btn-outline-danger'],
    ];;
    ?>

    <form class="admin-order-status-form" method="post" action="<?= e(url('admin/orders/edit?id=' . (int) $order['id'])) ?>">
        <?= csrf_field() ?>

        <?php if ($nextStatuses): ?>
            <div class="admin-order-box" style="margin-bottom:16px;">
                <h3>Bước xử lý tiếp theo</h3>
                <p style="margin:0 0 12px;color:#666;">
                    Trạng thái hiện tại: <strong><?= e($statusLabels[$currentStatus] ?? $currentStatus) ?></strong>.
                    Chọn bước tiếp theo phù hợp để tránh nhầm luồng xử lý.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($nextStatuses as $nextStatus): ?>
                        <?php $action = $quickActions[$nextStatus] ?? ['label' => ($statusLabels[$nextStatus] ?? $nextStatus), 'class' => 'btn-outline-secondary']; ?>
                        <button
                            class="btn <?= e($action['class']) ?>"
                            type="submit"
                            name="quick_status"
                            value="<?= e($nextStatus) ?>"
                            <?= $nextStatus === 'cancelled' ? 'data-confirm="Bạn chắc chắn muốn hủy đơn hàng này?"' : '' ?>
                        ><?= e($action['label']) ?></button>
                    <?php endforeach; ?>
                </div>
                <?php if (in_array('shipping', $nextStatuses, true)): ?>
                    <p style="margin:12px 0 0;color:#8a5a00;font-size:13px;">Khi chuyển sang "Đang giao", vui lòng nhập đơn vị vận chuyển hoặc mã vận đơn.</p>
                <?php endif; ?>
                <?php if ($currentStatus === 'picked_up'): ?>
                    <p style="margin:12px 0 0;color:#555;font-size:13px;">"Lấy hàng thành công" nghĩa là đơn vị vận chuyển/khách đã nhận hàng từ shop. Hãy chuyển sang <strong>Đang giao</strong> khi bắt đầu giao. Khi khách nhận được hàng, khách sẽ bấm <strong>"Đã nhận hàng"</strong> để hoàn tất đơn.</p>
                <?php endif; ?>
                <?php if ($currentStatus === 'shipping'): ?>
                    <p style="margin:12px 0 0;color:#555;font-size:13px;">Đơn đang giao. Khách hàng sẽ xác nhận <strong>"Đã nhận hàng"</strong> để hoàn tất đơn. Bạn chỉ cần theo dõi mã vận đơn.</p>
                <?php endif; ?>                <?php if (in_array('completed', $nextStatuses, true) && $paymentMethod === 'cod' && $paymentStatus !== 'paid'): ?>
                    <p style="margin:12px 0 0;color:#8a5a00;font-size:13px;">Lưu ý: đơn COD chưa ghi nhận thanh toán. Khi hoàn tất, hệ thống sẽ tự đánh dấu đã thanh toán.</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="admin-order-box" style="margin-bottom:16px;">
                <h3>Trạng thái đơn hàng</h3>
                <p style="margin:0;color:#666;">Đơn đang ở trạng thái <strong><?= e($statusLabels[$currentStatus] ?? $currentStatus) ?></strong>, không có bước chuyển tiếp.</p>
            </div>
        <?php endif; ?>

        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="order-status">Trạng thái đơn hàng</label>
                <select class="form-select" id="order-status" name="status">
                    <option value="<?= e($currentStatus) ?>" selected><?= e($statusLabels[$currentStatus] ?? $currentStatus) ?> (hiện tại)</option>
                    <?php foreach ($nextStatuses as $value): ?>
                        <option value="<?= e($value) ?>"><?= e($statusLabels[$value] ?? $value) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="text-muted">Chỉ hiển thị các bước hợp lệ tiếp theo.</small>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="shipping-carrier">Đơn vị vận chuyển</label>
                <input class="form-control" id="shipping-carrier" name="shipping_carrier" maxlength="100" value="<?= e($order['shipping_carrier'] ?? '') ?>" placeholder="VD: GHN, GHTK, Viettel Post">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tracking-code">Mã vận đơn</label>
                <input class="form-control" id="tracking-code" name="tracking_code" maxlength="120" value="<?= e($order['tracking_code'] ?? '') ?>" placeholder="Nhập mã vận đơn">
            </div>
            <div class="col-12">
                <label class="form-label" for="admin-note">Ghi chú nội bộ (admin)</label>
                <textarea class="form-control" id="admin-note" name="admin_note" rows="3" placeholder="Ghi chú đối soát, xác nhận chuyển khoản, lưu ý xử lý..."><?= e($order['admin_note'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button class="btn btn-primary" type="submit">Lưu cập nhật</button>
        </div>
    </form>
</section>
