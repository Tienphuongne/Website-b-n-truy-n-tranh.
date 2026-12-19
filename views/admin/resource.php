<?php
$resourceKey = (string) ($_GET['resource'] ?? '');
$columnLabels = [
    'id' => 'Mã',
    'name' => 'Tên',
    'sale_price' => 'Giá bán',
    'stock_quantity' => 'Tồn kho',
    'status' => 'Trạng thái',
    'is_active' => 'Trạng thái',
    'customer_name' => 'Khách hàng',
    'total_amount' => 'Tổng tiền',
    'created_at' => 'Ngày tạo',
    'full_name' => 'Họ và tên',
    'email' => 'Email',
    'phone' => 'Số điện thoại',
    'role' => 'Vai trò',
    'product_id' => 'Mã sản phẩm',
    'user_id' => 'Mã người dùng',
    'product_name' => 'Tên truyện',
    'reviewer_name' => 'Khách hàng',
    'review_content' => 'Nội dung nhận xét',
    'purchase_status' => 'Đơn hàng',
    'order_id' => 'Mã đơn hàng',
    'rating' => 'Điểm đánh giá',
    'reason' => 'Lý do',
    'code' => 'Mã giảm giá',
    'discount_type' => 'Kiểu giảm giá',
    'discount_value' => 'Giá trị giảm',
    'starts_at' => 'Ngày bắt đầu',
    'ends_at' => 'Ngày kết thúc',
    'usage_limit' => 'Giới hạn lượt dùng',
    'used_count' => 'Số lượt đã dùng',
    'available_count' => 'Số lượt còn lại',
    'message' => 'Nội dung',
    'payment_method' => 'Thanh toán',
    'payment_status' => 'TT thanh toán',
];
$valueLabels = [
    'products' => [
        'status' => ['active' => 'Đang bán', 'draft' => 'Bản nháp', 'archived' => 'Ngừng kinh doanh'],
    ],
    'categories' => [
        'is_active' => ['0' => 'Đã tắt', '1' => 'Đang hoạt động'],
    ],
    'orders' => [
        'status' => [
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Chờ lấy hàng',
            'picked_up' => 'Lấy hàng thành công',
            'shipping' => 'Đang giao',
            'completed' => 'Hoàn tất',
            'cancelled' => 'Đã hủy',
        ],
        'payment_method' => [
            'cod' => 'COD',
            'bank_transfer' => 'Chuyển khoản',
            'vnpay' => 'VNPAY',
            'sepay' => 'SePay',
            'online' => 'Online',
        ],
        'payment_status' => [
            'pending' => 'Chưa thanh toán',
            'paid' => 'Đã thanh toán',
            'failed' => 'Thất bại',
            'refunded' => 'Đã hoàn tiền',
        ],
    ],
    'returns' => [
        'status' => ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Đã từ chối'],
        'reason' => [
            'defective' => 'Hàng bị lỗi',
            'damaged' => 'Hàng bị hỏng',
            'wrong_item' => 'Giao sai hàng',
            'missing_item' => 'Thiếu sản phẩm',
            'other' => 'Lý do khác',
        ],
    ],
    'cancellations' => [
        'status' => ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Đã từ chối'],
        'reason' => [
            'no_need' => 'Không còn nhu cầu mua',
            'better_price' => 'Tìm được giá tốt hơn',
            'wrong_order' => 'Đặt nhầm sản phẩm/số lượng',
            'shipping_address' => 'Muốn thay đổi địa chỉ giao hàng',
            'payment_issue' => 'Có vấn đề về thanh toán',
            'other' => 'Lý do khác',
        ],
    ],
    'contacts' => [
        'status' => ['new' => 'Mới', 'processing' => 'Đang xử lý', 'closed' => 'Đã đóng'],
    ],
    'users' => [
        'role' => ['customer' => 'Khách hàng', 'admin' => 'Quản trị viên'],
    ],
    'reviews' => [
        'status' => ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Không duyệt'],
    ],
    'coupons' => [
        'discount_type' => ['fixed' => 'Số tiền cố định', 'percent' => 'Phần trăm'],
        'is_active' => ['0' => 'Đã tắt', '1' => 'Đang hoạt động'],
    ],
];
$formatCurrency = static function ($value) {
    return number_format((float) $value, 0, ',', '.') . '₫';
};
$formatPercent = static function ($value) {
    return rtrim(rtrim(number_format((float) $value, 2, ',', '.'), '0'), ',') . '%';
};
$orderPaymentFilter = trim((string) ($_GET['payment_filter'] ?? ''));
$paymentCounts = $resource['payment_counts'] ?? [];
$orderOverdueMap = $orderOverdueMap ?? [];
$orderOverdueActive = ($_GET['overdue'] ?? '') === '1';
$orderOverdueCount = (int) ($resource['overdue_count'] ?? 0);
?>
<section class="admin-panel">
    <div class="admin-panel-heading"><div><h2><?= e($resource['title'] ?? 'Danh sách') ?></h2><p><?= $resourceKey === 'reviews' ? 'Đánh giá chờ duyệt được ưu tiên hiển thị. Chọn "Duyệt" để duyệt hoặc từ chối nhận xét.' : 'Danh sách dữ liệu hiện có trong cửa hàng.' ?></p></div>
        <?php if (!empty($definition['create'])): ?><a class="btn btn-primary btn-sm" href="<?= e(url('admin/' . ($_GET['resource'] ?? '') . '/create')) ?>">+ Thêm mới</a><?php endif; ?>
    </div>

    <?php if ($resourceKey === 'orders'): ?>
        <div class="admin-list-search" style="gap:8px;flex-wrap:wrap;margin-bottom:12px;">
            <a class="btn btn-sm <?= $orderPaymentFilter === '' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= e(url('admin/orders')) ?>">Tất cả (<?= (int) ($paymentCounts['all'] ?? count($resource['rows'] ?? [])) ?>)</a>
            <a class="btn btn-sm <?= $orderPaymentFilter === 'pending_transfer' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= e(url('admin/orders?payment_filter=pending_transfer')) ?>">Chờ xác nhận chuyển khoản (<?= (int) ($paymentCounts['pending_transfer'] ?? 0) ?>)</a>
            <a class="btn btn-sm <?= $orderPaymentFilter === 'unpaid' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= e(url('admin/orders?payment_filter=unpaid')) ?>">Chưa thanh toán (<?= (int) ($paymentCounts['unpaid'] ?? 0) ?>)</a>
            <a class="btn btn-sm <?= $orderPaymentFilter === 'paid' ? 'btn-primary' : 'btn-outline-secondary' ?>" href="<?= e(url('admin/orders?payment_filter=paid')) ?>">Đã thanh toán (<?= (int) ($paymentCounts['paid'] ?? 0) ?>)</a>
            <a class="btn btn-sm <?= $orderOverdueActive ? 'btn-danger' : 'btn-outline-danger' ?>" href="<?= e(url('admin/orders?overdue=1')) ?>">Quá hạn xử lý (<?= $orderOverdueCount ?>)</a>
        </div>
    <?php endif; ?>

    <div class="admin-list-search"><input type="search" class="form-control" placeholder="Tìm trong danh sách..." data-admin-search><span><?= count($resource['rows'] ?? []) ?> bản ghi</span></div>
    <?php if (!empty($resource['rows'])): ?>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><?php foreach (array_keys($resource['rows'][0]) as $column): ?><th><?= e($columnLabels[$column] ?? $column) ?></th><?php endforeach; ?><th>Thao tác</th></tr></thead><tbody>
            <?php foreach ($resource['rows'] as $row): ?><tr<?= isset($orderOverdueMap[(int) $row['id']]) ? ' class="admin-order-overdue"' : '' ?>><?php foreach ($row as $column => $value): ?><td><?php
                if ($resourceKey === 'coupons' && $column === 'available_count' && $value === null) {
                    $displayValue = 'Không giới hạn';
                } elseif ($value === null) {
                    $displayValue = '-';
                } elseif ($resourceKey === 'coupons' && $column === 'discount_value') {
                    $displayValue = $row['discount_type'] === 'fixed' ? $formatCurrency($value) : $formatPercent($value);
                } elseif (in_array($column, ['sale_price', 'total_amount'], true)) {
                    $displayValue = $formatCurrency($value);
                } elseif (in_array($column, ['starts_at', 'ends_at'], true) && $value !== null) {
                    $displayValue = date('d/m/Y H:i', strtotime((string) $value));
                } else {
                    $displayValue = $valueLabels[$resourceKey][$column][(string) $value] ?? $value;
                }
                if ($resourceKey === 'orders' && $column === 'status' && isset($orderOverdueMap[(int) $row['id']])) {
                    $overdueInfo = $orderOverdueMap[(int) $row['id']];
                    echo e($displayValue);
                    echo ' <span class="badge text-bg-danger admin-overdue-badge" title="' . e('Quá hạn: đã quá ' . (int) $overdueInfo['threshold'] . ' giờ ở trạng thái này.') . '">Quá hạn ' . (int) $overdueInfo['hours_in_status'] . 'h</span>';
                } elseif ($resourceKey === 'orders' && $column === 'payment_status') {
                    $status = (string) ($value ?? 'pending');
                    $color = $status === 'paid' ? '#1f8f5f' : ($status === 'failed' ? '#d64545' : '#b26a00');
                    echo '<span style="font-weight:700;color:' . $color . ';">' . e($displayValue) . '</span>';
                } else {
                    echo e($displayValue);
                }
                ?></td><?php endforeach; ?><td class="admin-row-actions">
                <?php
                $couponExpired = $resourceKey === 'coupons'
                    && !empty($row['ends_at'])
                    && strtotime((string) $row['ends_at']) < time();
                ?>
                <?php if ($couponExpired): ?>
                    <span class="badge bg-secondary">Ngừng hoạt động</span>
                <?php else: ?>
                <?php if (!empty($definition['detail'])): ?><a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/' . ($_GET['resource'] ?? '') . '/detail?id=' . (int) $row['id'])) ?>">Xem</a><?php endif; ?>
                <?php if (!empty($definition['edit'])): ?><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('admin/' . ($_GET['resource'] ?? '') . '/edit?id=' . (int) $row['id'])) ?>"><?= $resourceKey === 'reviews' && ($row['status'] ?? '') === 'pending' ? 'Duyệt' : 'Sửa' ?></a><?php endif; ?>
                <?php if (!empty($definition['delete'])): ?><form method="post" action="<?= e(url('admin/' . ($_GET['resource'] ?? '') . '/delete')) ?>" data-confirm="Bạn có chắc muốn xóa bản ghi này?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button></form><?php endif; ?>
                <?php endif; ?>
            </td></tr><?php endforeach; ?>
        </tbody></table></div>
        <p class="small text-muted mb-0"><?= $resourceKey === 'orders' && $orderOverdueActive ? 'Đang hiển thị toàn bộ đơn quá hạn (tối đa 500 bản ghi).' : 'Đang hiển thị tối đa 100 bản ghi gần nhất.' ?></p>
    <?php else: ?><div class="empty-state compact-empty"><div class="empty-icon">📭</div><h3>Chưa có dữ liệu</h3><p>Dữ liệu mục này sẽ xuất hiện tại đây sau khi được thêm vào hệ thống.</p></div><?php endif; ?>
</section>
