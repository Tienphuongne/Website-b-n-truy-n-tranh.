<?php if ($metrics): ?>
    <?php
    $statusLabels = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Chờ lấy hàng',
        'picked_up' => 'Lấy hàng thành công',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy',
    ];
    $dailyRevenue = $metrics['daily_revenue'] ?? [];
    $maxRevenue = 0;
    foreach ($dailyRevenue as $day) {
        $maxRevenue = max($maxRevenue, (float) $day['value']);
    }
    $maxRevenue = $maxRevenue > 0 ? $maxRevenue : 1;
    $pendingTransferOrders = (int) ($metrics['pending_transfer_orders'] ?? 0);
    ?>
    <?php if ($pendingTransferOrders > 0): ?>
        <div class="admin-panel" style="margin-bottom:16px;border-left:4px solid #f0a202;">
            <div class="admin-panel-heading" style="margin-bottom:0;align-items:center;gap:12px;">
                <div>
                    <h2 style="margin-bottom:4px;">Chờ xác nhận chuyển khoản</h2>
                    <p class="mb-0 text-muted">Có <strong><?= number_format($pendingTransferOrders) ?></strong> đơn chuyển khoản chưa được xác nhận thanh toán.</p>
                </div>
                <a class="btn btn-primary btn-sm" href="<?= e(url('admin/orders?payment_filter=pending_transfer')) ?>">Xem đơn cần xác nhận</a>
            </div>
        </div>
    <?php endif; ?>

    <?php
    $overdueOrders = $metrics['overdue_orders'] ?? [];
    $overdueCount = (int) ($metrics['overdue_count'] ?? 0);
    ?>
    <?php if ($overdueCount > 0): ?>
        <div class="admin-panel admin-overdue-panel" style="margin-bottom:16px;border-left:4px solid #d64545;">
            <div class="admin-panel-heading" style="margin-bottom:12px;align-items:center;gap:12px;">
                <div>
                    <h2 style="margin-bottom:4px;">Đơn quá hạn xử lý</h2>
                    <p class="mb-0 text-muted">Có <strong><?= number_format($overdueCount) ?></strong> đơn đang dừng quá lâu ở trạng thái hiện tại và cần được xử lý.</p>
                </div>
                <a class="btn btn-danger btn-sm" href="<?= e(url('admin/orders?overdue=1')) ?>">Xem đơn quá hạn</a>
            </div>
            <?php if ($overdueOrders): ?>
                <ul class="admin-overdue-list">
                    <?php foreach ($overdueOrders as $overdueOrder): ?>
                        <li>
                            <a href="<?= e(url('admin/orders/detail?id=' . (int) $overdueOrder['id'])) ?>">
                                #<?= (int) $overdueOrder['id'] ?> · <?= e($overdueOrder['customer_name']) ?>
                            </a>
                            <span>
                                <?= e($statusLabels[$overdueOrder['status']] ?? $overdueOrder['status']) ?>
                                · quá <?= (int) $overdueOrder['hours_in_status'] ?>h
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="admin-metric-grid">
        <article class="admin-metric"><span>Sản phẩm</span><strong><?= number_format($metrics['products']) ?></strong><small>Trong cửa hàng</small></article>
        <article class="admin-metric"><span>Đơn hàng</span><strong><?= number_format($metrics['orders']) ?></strong><small>Tất cả trạng thái</small></article>
        <article class="admin-metric"><span>Khách hàng</span><strong><?= number_format($metrics['users']) ?></strong><small>Tài khoản khách hàng</small></article>
        <article class="admin-metric metric-revenue"><span>Doanh thu hoàn tất</span><strong><?= number_format($metrics['revenue'], 0, ',', '.') ?>₫</strong><small>Tháng này: <?= number_format($metrics['month_revenue'], 0, ',', '.') ?>₫</small></article>
    </div>
    <div class="admin-panels">
        <section class="admin-panel"><div class="admin-panel-heading"><h2>Đơn hàng mới</h2><a href="<?= e(url('admin/orders')) ?>">Tất cả đơn hàng →</a></div>
            <?php if ($metrics['recent_orders']): ?><div class="table-responsive"><table class="table"><thead><tr><th>Mã</th><th>Khách hàng</th><th>Tổng tiền</th><th>Trạng thái</th></tr></thead><tbody><?php foreach ($metrics['recent_orders'] as $order): ?><tr><td>#<?= (int) $order['id'] ?></td><td><?= e($order['customer_name']) ?></td><td><?= number_format((float) $order['total_amount'], 0, ',', '.') ?>₫</td><td><?= e($statusLabels[$order['status']] ?? $order['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
            <?php else: ?><p class="text-muted">Chưa có đơn hàng.</p><?php endif; ?>
        </section>
        <section class="admin-panel"><div class="admin-panel-heading"><h2>Sản phẩm bán chạy</h2><a href="<?= e(url('admin/products')) ?>">Quản lý sản phẩm →</a></div>
            <?php if ($metrics['best_sellers']): ?><ul class="admin-best-sellers"><?php foreach ($metrics['best_sellers'] as $product): ?><li><span><?= e($product['name']) ?><small><?= (int) $product['sold_quantity'] ?> lượt bán</small></span><strong><?= number_format((float) $product['sale_price'], 0, ',', '.') ?>₫</strong></li><?php endforeach; ?></ul>
            <?php else: ?><p class="text-muted">Chưa có sản phẩm bán ra.</p><?php endif; ?>
        </section>
    </div>
    <div class="admin-panels">
        <section class="admin-panel">
            <div class="admin-panel-heading"><h2>Doanh thu 7 ngày gần nhất</h2><a href="<?= e(url('admin/reports')) ?>">Báo cáo chi tiết →</a></div>
            <div class="admin-daily-chart">
                <?php foreach ($dailyRevenue as $day): ?>
                    <?php $height = max(3, (int) round((float) $day['value'] / $maxRevenue * 100)); ?>
                    <div class="admin-daily-bar" title="<?= e($day['label']) ?>: <?= number_format((float) $day['value'], 0, ',', '.') ?>₫">
                        <span style="height: <?= $height ?>%"></span>
                        <small><?= e($day['label']) ?></small>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="admin-chart-note">Chỉ tính các đơn đã hoàn tất.</p>
        </section>
        <section class="admin-panel">
            <div class="admin-panel-heading"><h2>Trạng thái đơn hàng</h2></div>
            <ul class="admin-status-list">
                <?php foreach ($statusLabels as $status => $label): ?>
                    <li><span><?= e($label) ?></span><strong><?= number_format((int) ($metrics['status_counts'][$status] ?? 0)) ?></strong></li>
                <?php endforeach; ?>
            </ul>
            <div class="admin-panel-heading admin-subheading"><h2>Sắp hết hàng</h2><a href="<?= e(url('admin/products')) ?>">Kho hàng →</a></div>
            <?php if ($metrics['low_stock']): ?>
                <ul class="admin-best-sellers">
                    <?php foreach ($metrics['low_stock'] as $product): ?><li><span><?= e($product['name']) ?><small>Mã #<?= (int) $product['id'] ?></small></span><strong><?= (int) $product['stock_quantity'] ?> còn lại</strong></li><?php endforeach; ?>
                </ul>
            <?php else: ?><p class="text-muted mb-0">Không có sản phẩm nào sắp hết hàng.</p><?php endif; ?>
        </section>
    </div>
<?php else: ?><div class="admin-panel"><p>Chưa có dữ liệu để hiển thị.</p></div><?php endif; ?>
