<?php
$lookupStatusLabels = UserNotificationModel::statusLabels();
$formatMoney = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . '₫';
};
$formatDate = static function ($value) {
    return !empty($value) ? date('d/m/Y H:i', strtotime((string) $value)) : '—';
};

$resultOrders = [];
if ($searched) {
    if ($order) {
        $resultOrders = [$order];
    } elseif ($orders) {
        $resultOrders = $orders;
    }
}
$resultCount = count($resultOrders);
$singleOrder = $resultCount === 1 ? $resultOrders[0] : null;
$singleItems = $singleOrder
    ? ($orderDetails[(int) $singleOrder['id']] ?? $items)
    : [];
?>
<section class="container section-space">
    <div class="page-heading">
        <div>
            <span class="eyebrow">TRA CỨU NHANH</span>
            <h1>Tra cứu đơn hàng</h1>
            <p>Không cần đăng nhập — nhập email hoặc số điện thoại đã dùng khi đặt hàng để xem tất cả đơn của bạn. Không nhớ mã đơn? Cứ để trống.</p>
        </div>
    </div>

    <div class="order-lookup-layout">
        <form class="order-lookup-form" method="post" action="<?= e(url('order-lookup')) ?>">
            <?= csrf_field() ?>
            <h2>Thông tin đơn hàng</h2>

            <label class="form-label" for="lookup-contact">Email hoặc số điện thoại *</label>
            <input class="form-control mb-2" id="lookup-contact" name="contact" required
                   placeholder="Email hoặc SĐT đã dùng khi đặt hàng" value="<?= e($contactInput) ?>">

            <label class="form-label" for="lookup-order-id">Mã đơn hàng <span class="text-muted">(không bắt buộc)</span></label>
            <input class="form-control mb-2" id="lookup-order-id" name="order_id" inputmode="numeric" pattern="[0-9]*"
                   placeholder="Ví dụ: 1024 — để trống để xem tất cả đơn" value="<?= e($orderIdInput) ?>">
            <p class="order-lookup-hint">Nhập mã đơn nếu bạn muốn xem đúng một đơn; để trống để xem toàn bộ đơn khớp email/SĐT. Thông tin liên hệ phải khớp chính xác.</p>

            <button class="btn btn-primary w-100" type="submit">Tra cứu đơn hàng</button>
        </form>

        <aside class="order-lookup-help">
            <h2>Bạn cần hỗ trợ?</h2>
            <p>Bạn có thể tra cứu bằng <strong>email</strong> hoặc <strong>số điện thoại</strong> đã dùng khi đặt hàng, không cần nhớ mã đơn.</p>
            <ul>
                <li>Nhập đúng email/SĐT đã dùng khi thanh toán để thấy mọi đơn hàng.</li>
                <li>Chỉ cần nhập mã đơn khi bạn muốn xem riêng một đơn.</li>
                <li>Kiểm tra cả hộp thư spam nếu chưa thấy email xác nhận.</li>
            </ul>
            <a class="text-link" href="<?= e(url('contact')) ?>">Vẫn không tra cứu được? Liên hệ cửa hàng →</a>
        </aside>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert alert-warning order-lookup-alert" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($resultCount === 1 && $singleOrder): ?>
        <?php
        $order = $singleOrder;
        $items = $singleItems;
        $lookupEmbedded = false;
        $lookupStatusHistory = $singleHistory;
        require PATH_VIEW . 'pages/_order-lookup-detail.php';
        ?>
    <?php elseif ($resultCount > 1): ?>
        <section class="order-lookup-results" aria-label="Danh sách đơn hàng tìm thấy">
            <div class="order-lookup-results-head">
                <div>
                    <span class="eyebrow">KẾT QUẢ TRA CỨU</span>
                    <h2>Tìm thấy <?= (int) $resultCount ?> đơn hàng</h2>
                    <p>Khớp với thông tin liên hệ <strong><?= e($contactInput) ?></strong>. Nhấn vào từng đơn để xem chi tiết.</p>
                </div>
            </div>

            <?php foreach ($resultOrders as $index => $resultOrder): ?>
                <?php
                $entryId = (int) $resultOrder['id'];
                $entryStatus = (string) ($resultOrder['status'] ?? '');
                $entryHasReturn = !empty($resultOrder['return_status']) && $resultOrder['return_status'] !== 'cancelled';
                $entryItems = $orderDetails[$entryId] ?? [];
                ?>
                <details class="order-lookup-entry"<?= $index === 0 ? ' open' : '' ?>>
                    <summary>
                        <span class="order-lookup-entry-main">
                            <strong>Đơn hàng #<?= $entryId ?></strong>
                            <span>Đặt lúc <?= e($formatDate($resultOrder['created_at'])) ?> · <?= (int) $resultOrder['item_quantity'] ?> cuốn</span>
                        </span>
                        <span class="order-status-badge status-<?= e($entryHasReturn ? 'return' : $entryStatus) ?>">
                            <?= e($entryHasReturn ? 'Đang trả hàng' : ($lookupStatusLabels[$entryStatus] ?? $entryStatus)) ?>
                        </span>
                        <span class="order-lookup-entry-total"><?= e($formatMoney($resultOrder['total_amount'])) ?></span>
                        <span class="order-lookup-entry-chevron" aria-hidden="true">⌄</span>
                    </summary>
                    <div class="order-lookup-entry-body">
                        <?php
                        $order = $resultOrder;
                        $items = $entryItems;
                        $lookupEmbedded = true;
                        $lookupStatusHistory = $orderHistories[$entryId] ?? [];
                        require PATH_VIEW . 'pages/_order-lookup-detail.php';
                        ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</section>
