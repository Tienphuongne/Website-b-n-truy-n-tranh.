<?php
$statusLabels = [
    'pending' => 'Chờ xác nhận',
    'confirmed' => 'Chờ lấy hàng',
    'picked_up' => 'Đã lấy hàng',
    'shipping' => 'Đang giao',
    'completed' => 'Hoàn tất',
    'cancelled' => 'Đã hủy',
];
$paymentLabels = [
    'cod' => 'Thanh toán khi nhận hàng (COD)',
    'bank_transfer' => 'Chuyển khoản ngân hàng',
    'vnpay' => 'VNPAY',
    'momo' => 'MoMo',
    'card' => 'Thẻ',
    'online' => 'Thanh toán online',
];
$paymentStatusLabels = [
    'pending' => 'Chưa thanh toán',
    'paid' => 'Đã thanh toán',
    'failed' => 'Thanh toán thất bại',
    'refunded' => 'Đã hoàn tiền',
];
$shopName = 'TruyenThuVi';
$shopPhone = '0900 000 000';
$shopEmail = 'support@truyenthuvi.local';
$shopAddress = 'Việt Nam';
?><!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Hóa đơn') ?></title>
    <style>
        :root { --ink:#1f2937; --muted:#6b7280; --line:#e5e7eb; --accent:#c0392b; }
        * { box-sizing: border-box; }
        body { margin:0; font-family: Arial, Helvetica, sans-serif; color:var(--ink); background:#f5f5f5; line-height:1.45; }
        .toolbar { max-width: 900px; margin: 16px auto 0; padding: 0 16px; display:flex; gap:10px; justify-content:space-between; align-items:center; flex-wrap:wrap; }
        .btn { display:inline-block; padding:10px 16px; border-radius:8px; border:1px solid #d1d5db; background:#fff; color:var(--ink); text-decoration:none; cursor:pointer; font-size:14px; }
        .btn-primary { background:var(--accent); color:#fff; border-color:var(--accent); }
        .invoice { max-width: 900px; margin: 16px auto 32px; background:#fff; padding: 32px; border:1px solid var(--line); border-radius:12px; box-shadow:0 4px 18px rgba(0,0,0,.04); }
        .inv-head { display:flex; justify-content:space-between; gap:20px; flex-wrap:wrap; border-bottom:2px solid #111; padding-bottom:18px; margin-bottom:18px; }
        .brand { font-size:28px; font-weight:800; margin:0; }
        .brand span { color:var(--accent); }
        .muted { color:var(--muted); font-size:13px; }
        .inv-title { text-align:right; }
        .inv-title h1 { margin:0; font-size:24px; letter-spacing:.5px; }
        .inv-meta { margin-top:6px; font-size:14px; }
        .grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px; }
        .box h3 { margin:0 0 8px; font-size:13px; text-transform:uppercase; letter-spacing:.6px; color:var(--muted); }
        .box p { margin:3px 0; font-size:14px; }
        table { width:100%; border-collapse:collapse; margin-top:8px; }
        th, td { padding:10px 8px; border-bottom:1px solid var(--line); text-align:left; font-size:14px; vertical-align:top; }
        th { background:#fafafa; font-size:12px; text-transform:uppercase; letter-spacing:.4px; color:#374151; }
        .num { text-align:right; white-space:nowrap; }
        .totals { width:min(360px, 100%); margin-left:auto; margin-top:16px; }
        .totals .row { display:flex; justify-content:space-between; gap:16px; padding:6px 0; font-size:14px; }
        .totals .row.total { border-top:2px solid #111; margin-top:6px; padding-top:10px; font-size:18px; font-weight:800; }
        .footer { margin-top:28px; padding-top:14px; border-top:1px dashed var(--line); font-size:13px; color:var(--muted); display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap; }
        .badge { display:inline-block; padding:3px 10px; border-radius:999px; background:#f3f4f6; font-size:12px; font-weight:600; }
        .error { max-width:900px; margin:24px auto; padding:16px; background:#fff3f2; border:1px solid #f5c6c2; border-radius:10px; color:#8a1f17; }
        @media print {
            body { background:#fff; }
            .toolbar { display:none !important; }
            .invoice { box-shadow:none; border:none; margin:0; max-width:none; padding:0; border-radius:0; }
        }
        @media (max-width: 640px) {
            .grid { grid-template-columns:1fr; }
            .inv-title { text-align:left; }
            .invoice { padding:20px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <?php if (($mode ?? '') === 'account'): ?>
                <a class="btn" href="<?= e(url('account?tab=orders' . (!empty($order['id']) ? '&order=' . (int) $order['id'] : ''))) ?>">← Quay lại tài khoản</a>
            <?php else: ?>
                <a class="btn" href="<?= e(url('order-lookup')) ?>">← Quay lại tra cứu đơn</a>
            <?php endif; ?>
        </div>
        <?php if (!empty($order)): ?>
            <button class="btn btn-primary" type="button" onclick="window.print()">In / Lưu PDF</button>
        <?php endif; ?>
    </div>

    <?php if (!empty($error)): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($order)): ?>
        <?php
            $subtotal = 0.0;
            foreach ($items as $it) { $subtotal += (float) $it['unit_price'] * (int) $it['quantity']; }
            $shipping = (float) ($order['shipping_fee'] ?? 0);
            $discount = (float) ($order['discount_amount'] ?? 0);
            $total = (float) ($order['total_amount'] ?? ($subtotal + $shipping - $discount));
            $payStatus = (string) ($order['payment_status'] ?? 'pending');
        ?>
        <div class="invoice">
            <div class="inv-head">
                <div>
                    <p class="brand">Truyen<span>ThuVi</span></p>
                    <div class="muted"><?= e($shopAddress) ?></div>
                    <div class="muted">Điện thoại: <?= e($shopPhone) ?> · Email: <?= e($shopEmail) ?></div>
                </div>
                <div class="inv-title">
                    <h1>HÓA ĐƠN BÁN HÀNG</h1>
                    <div class="inv-meta"><strong>Mã đơn:</strong> #<?= (int) $order['id'] ?></div>
                    <div class="inv-meta"><strong>Ngày đặt:</strong> <?= e($order['created_at'] ?? '') ?></div>
                    <div class="inv-meta"><strong>Trạng thái:</strong> <span class="badge"><?= e($statusLabels[$order['status']] ?? $order['status']) ?></span></div>
                </div>
            </div>

            <div class="grid">
                <div class="box">
                    <h3>Khách hàng</h3>
                    <p><strong><?= e($order['customer_name'] ?? '') ?></strong></p>
                    <p>Điện thoại: <?= e($order['phone'] ?? '') ?></p>
                    <?php if (!empty($order['email'])): ?><p>Email: <?= e($order['email']) ?></p><?php endif; ?>
                </div>
                <div class="box">
                    <h3>Giao đến</h3>
                    <p><?= e($order['address'] ?? '') ?></p>
                    <p><?= e(implode(', ', array_filter([$order['ward'] ?? '', $order['district'] ?? '', $order['city'] ?? '']))) ?></p>
                    <?php if (!empty($order['note'])): ?><p><em>Ghi chú: <?= e($order['note']) ?></em></p><?php endif; ?>
                </div>
            </div>

            <div class="box" style="margin-bottom:8px">
                <h3>Thanh toán</h3>
                <p>Phương thức: <?= e($paymentLabels[$order['payment_method'] ?? ''] ?? ($order['payment_method'] ?? '')) ?></p>
                <p>Trạng thái thanh toán: <strong><?= e($paymentStatusLabels[$payStatus] ?? $payStatus) ?></strong></p>
                <?php if (!empty($order['transaction_reference'])): ?><p>Mã giao dịch: <?= e($order['transaction_reference']) ?></p><?php endif; ?>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="width:48px">#</th>
                        <th>Sản phẩm</th>
                        <th class="num" style="width:110px">Đơn giá</th>
                        <th class="num" style="width:80px">SL</th>
                        <th class="num" style="width:130px">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $i => $item): ?>
                        <?php $line = (float) $item['unit_price'] * (int) $item['quantity']; ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($item['product_name'] ?? 'Sản phẩm') ?></td>
                            <td class="num"><?= number_format((float) $item['unit_price'], 0, ',', '.') ?>₫</td>
                            <td class="num"><?= (int) $item['quantity'] ?></td>
                            <td class="num"><?= number_format($line, 0, ',', '.') ?>₫</td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$items): ?>
                        <tr><td colspan="5" class="muted">Không có sản phẩm.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <div class="totals">
                <div class="row"><span>Tạm tính</span><span><?= number_format($subtotal, 0, ',', '.') ?>₫</span></div>
                <div class="row"><span>Phí vận chuyển</span><span><?= number_format($shipping, 0, ',', '.') ?>₫</span></div>
                <?php if ($discount > 0): ?>
                    <div class="row"><span>Giảm giá</span><span>-<?= number_format($discount, 0, ',', '.') ?>₫</span></div>
                <?php endif; ?>
                <div class="row total"><span>Tổng cộng</span><span><?= number_format($total, 0, ',', '.') ?>₫</span></div>
            </div>

            <div class="footer">
                <div>Cảm ơn bạn đã mua sắm tại <?= e($shopName) ?>!</div>
                <div>Hóa đơn được tạo từ hệ thống — có giá trị tham chiếu nội bộ.</div>
            </div>
        </div>
    <?php endif; ?>
</body>
</html>
