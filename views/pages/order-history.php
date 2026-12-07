<?php
$statusLabels = [
    'all' => 'Tất cả',
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Chờ lấy hàng',
    'picked_up' => 'Lấy hàng thành công',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn tất',
    'return' => 'Trả hàng',
    'cancelled' => 'Đã hủy',
];
$paymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'bank_transfer' => 'Chuyển khoản ngân hàng',
    'vnpay' => 'VNPAY',
    'momo' => 'MoMo',
    'card' => 'Thẻ Visa / Master / JCB / Napas',
    'online' => 'Thanh toán online',
];
$paymentStatusLabels = [
    'pending' => 'Chưa thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'refunded' => 'Đã hoàn tiền',
];
$formatMoney = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . '₫';
};
$formatDate = static function ($value) {
    return !empty($value) ? date('d/m/Y H:i', strtotime((string) $value)) : '—';
};
$statusBucketOf = static function (array $order) {
    $hasReturn = !empty($order['return_status']) && $order['return_status'] !== 'cancelled';

    return $hasReturn ? 'return' : (string) ($order['status'] ?? '');
};

$baseParams = [];
if ($statusFilter !== 'all') {
    $baseParams['status'] = $statusFilter;
}
if ($search !== '') {
    $baseParams['q'] = $search;
}
$buildUrl = static function (array $overrides = []) use ($baseParams) {
    $params = array_filter(array_merge($baseParams, $overrides), static function ($value) {
        return $value !== '' && $value !== null;
    });

    return url('my-orders' . ($params ? '?' . http_build_query($params) : ''));
};
?>
<section class="container section-space">
    <div class="page-heading">
        <div>
            <span class="eyebrow">TÀI KHOẢN</span>
            <h1>Đơn hàng của tôi</h1>
            <p>Tra cứu nhanh toàn bộ đơn hàng, lọc theo trạng thái và tìm theo mã đơn, mã vận đơn hoặc tên truyện.</p>
        </div>
        <div class="history-heading-actions">
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('account')) ?>">Tài khoản</a>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('order-lookup')) ?>">Tra cứu công khai</a>
        </div>
    </div>

    <?php if (!empty($databaseError)): ?>
        <div class="alert alert-warning" role="alert"><?= e($databaseError) ?></div>
    <?php endif; ?>

    <?php if ($selectedOrder): ?>
        <?php
        $order = $selectedOrder;
        $items = $selectedItems;
        $lookupEmbedded = false;
        $lookupBackUrl = $buildUrl([]);
        $lookupBackLabel = '← Tất cả đơn hàng';
        $lookupManageUrl = url('account?tab=orders&order=' . (int) $selectedOrder['id']);
        $lookupStatusHistory = $selectedHistory;
        require PATH_VIEW . 'pages/_order-lookup-detail.php';
        ?>
    <?php elseif ($orderNotFound): ?>
        <div class="alert alert-warning" role="alert">Không tìm thấy đơn hàng trong lịch sử của bạn.</div>
        <a class="text-link" href="<?= e($buildUrl([])) ?>">← Quay lại danh sách đơn hàng</a>
    <?php else: ?>
        <form class="history-search" method="get" action="<?= e(url('my-orders')) ?>" role="search">
            <?php if ($statusFilter !== 'all'): ?>
                <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
            <?php endif; ?>
            <label class="visually-hidden" for="history-search-input">Tìm đơn hàng</label>
            <input id="history-search-input" type="search" name="q" value="<?= e($search) ?>"
                   placeholder="Mã đơn, mã vận đơn, tên truyện..." autocomplete="off">
            <button class="btn btn-primary" type="submit">Tìm</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary" href="<?= e($buildUrl(['q' => ''])) ?>">Xóa</a>
            <?php endif; ?>
        </form>

        <nav class="history-status-tabs" aria-label="Lọc trạng thái đơn hàng">
            <?php foreach ($statusLabels as $statusKey => $statusName): ?>
                <a class="<?= $statusFilter === $statusKey ? 'active' : '' ?>"
                   href="<?= e($buildUrl(['status' => $statusKey === 'all' ? '' : $statusKey])) ?>">
                    <?= e($statusName) ?>
                    <span><?= (int) ($statusCounts[$statusKey] ?? 0) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($search !== ''): ?>
            <p class="history-result-note">
                Tìm thấy <strong><?= (int) $totalFiltered ?></strong> đơn khớp “<?= e($search) ?>”.
            </p>
        <?php endif; ?>

        <?php if ($orders): ?>
            <div class="history-order-list">
                <?php foreach ($orders as $orderRow): ?>
                    <?php
                    $rowId = (int) $orderRow['id'];
                    $rowBucket = $statusBucketOf($orderRow);
                    $rowItems = $pageDetails[$rowId] ?? [];
                    $rowHistory = $orderHistories[$rowId] ?? [];
                    $latestHistory = $rowHistory[0] ?? null;
                    $productNames = array_values(array_filter(array_map(static function ($item) {
                        return trim((string) ($item['product_name'] ?? ''));
                    }, $rowItems)));
                    $previewNames = array_slice($productNames, 0, 3);
                    $remainingProducts = count($productNames) - count($previewNames);
                    ?>
                    <article class="history-order-card">
                        <div class="history-order-card-head">
                            <div class="history-order-id">
                                <strong>Đơn #<?= $rowId ?></strong>
                                <span>Đặt lúc <?= e($formatDate($orderRow['created_at'])) ?></span>
                            </div>
                            <span class="order-status-badge status-<?= e($rowBucket) ?>">
                                <?= e($statusLabels[$rowBucket] ?? $rowBucket) ?>
                            </span>
                        </div>

                        <p class="history-order-products">
                            <?php if ($previewNames): ?>
                                <?= e(implode(', ', $previewNames)) ?>
                                <?php if ($remainingProducts > 0): ?>
                                    <span>và <?= (int) $remainingProducts ?> truyện khác</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span>Chưa có thông tin sản phẩm.</span>
                            <?php endif; ?>
                        </p>

                        <div class="history-order-meta">
                            <span><?= (int) $orderRow['item_quantity'] ?> cuốn · <?= (int) $orderRow['item_count'] ?> đầu truyện</span>
                            <span><?= e($paymentLabels[$orderRow['payment_method']] ?? $orderRow['payment_method']) ?></span>
                            <span class="payment-status payment-<?= e($orderRow['payment_status'] ?? 'pending') ?>">
                                <?= e($paymentStatusLabels[$orderRow['payment_status'] ?? 'pending'] ?? 'Chưa thanh toán') ?>
                            </span>
                            <?php if ($latestHistory): ?>
                                <span>Cập nhật: <?= e($formatDate($latestHistory['created_at'])) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="history-order-card-foot">
                            <strong class="history-order-total"><?= e($formatMoney($orderRow['total_amount'])) ?></strong>
                            <a class="btn btn-outline-primary btn-sm" href="<?= e($buildUrl(['order' => $rowId])) ?>">Xem chi tiết</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="history-pagination" aria-label="Phân trang đơn hàng">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e($buildUrl(['page' => $page - 1])) ?>">← Trang trước</a>
                    <?php else: ?>
                        <span class="btn btn-outline-secondary btn-sm disabled" aria-disabled="true">← Trang trước</span>
                    <?php endif; ?>

                    <span class="history-pagination-note">Trang <?= (int) $page ?> / <?= (int) $totalPages ?></span>

                    <?php if ($page < $totalPages): ?>
                        <a class="btn btn-outline-secondary btn-sm" href="<?= e($buildUrl(['page' => $page + 1])) ?>">Trang sau →</a>
                    <?php else: ?>
                        <span class="btn btn-outline-secondary btn-sm disabled" aria-disabled="true">Trang sau →</span>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php else: ?>
            <div class="muted-panel">
                <?php if ($search !== '' || $statusFilter !== 'all'): ?>
                    Không có đơn hàng nào khớp bộ lọc.
                    <a href="<?= e(url('my-orders')) ?>">Xem tất cả đơn hàng</a>.
                <?php else: ?>
                    Bạn chưa có đơn hàng nào. <a href="<?= e(url('products')) ?>">Khám phá truyện ngay</a>.
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
