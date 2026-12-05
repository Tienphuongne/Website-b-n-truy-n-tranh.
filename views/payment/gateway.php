<section class="container section-space">
    <?php
    $method = (string) ($method ?? ($order['payment_method'] ?? ''));
    $amount = (float) ($order['total_amount'] ?? 0);
    $orderId = (int) ($order['id'] ?? 0);
    $demoCode = strtoupper($method) . '-DEMO-' . str_pad((string) $orderId, 6, '0', STR_PAD_LEFT);
    $demoPayload = 'TRUYENTHUVI|DEMO|' . strtoupper($method) . '|ORDER:' . $orderId . '|AMOUNT:' . (int) round($amount);
    $demoQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=10&data=' . rawurlencode($demoPayload);
    $methodNames = [
        'vnpay' => 'VNPAY',
        'momo' => 'MoMo',
        'card' => 'Thẻ ngân hàng',
        'online' => 'Thanh toán online',
    ];
    $walletName = $methodNames[$method] ?? PaymentService::label($method);
    ?>
    <div class="page-heading">
        <div>
            <span class="eyebrow">CỔNG THANH TOÁN</span>
            <h1>Thanh toán đơn hàng #<?= $orderId ?></h1>
            <p><?= e(PaymentService::label($method)) ?> · <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></p>
        </div>
        <span class="result-count"><?= number_format($amount, 0, ',', '.') ?>₫</span>
    </div>

    <div class="checkout-layout">
        <section class="checkout-card">
            <h2>Thông tin giao dịch</h2>
            <div class="summary-row"><span>Khách hàng</span><strong><?= e($order['customer_name']) ?></strong></div>
            <div class="summary-row"><span>Email</span><strong><?= e($order['email'] ?: '-') ?></strong></div>
            <div class="summary-row"><span>Phương thức</span><strong><?= e(PaymentService::label($method)) ?></strong></div>
            <div class="summary-row"><span>Trạng thái đơn</span><strong><?= e(MailService::statusLabel($order['status'])) ?></strong></div>
            <div class="summary-row"><span>Trạng thái thanh toán</span><strong data-payment-status><?= e(($order['payment_status'] ?? 'pending') === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán') ?></strong></div>
            <div class="summary-row summary-total"><span>Số tiền</span><strong><?= number_format($amount, 0, ',', '.') ?>₫</strong></div>

            <?php if (!empty($isDemo)): ?>
                <div class="alert alert-warning mt-3" role="alert">
                    <strong>Chế độ demo:</strong> cổng <?= e($walletName) ?> chưa cấu hình thật.
                    Bạn có thể quét mã demo bên dưới hoặc bấm nút mô phỏng kết quả thanh toán.
                </div>

                <div class="bank-transfer-card" style="max-width:520px;margin:16px 0 0;">
                    <div class="bank-transfer-head">
                        <h3>Mã demo <?= e($walletName) ?></h3>
                        <span class="bank-transfer-badge">MÃ DEMO</span>
                    </div>
                    <div class="bank-transfer-qr">
                        <img src="<?= e($demoQrUrl) ?>" alt="Mã QR demo <?= e($walletName) ?> cho đơn hàng #<?= $orderId ?>" loading="lazy" onerror="this.style.display='none'">
                    </div>
                    <dl class="bank-transfer-details">
                        <div><dt>Ví/Cổng</dt><dd><?= e($walletName) ?></dd></div>
                        <div><dt>Mã đơn</dt><dd><strong>#<?= $orderId ?></strong></dd></div>
                        <div><dt>Số tiền</dt><dd><strong class="bank-transfer-amount"><?= number_format($amount, 0, ',', '.') ?>₫</strong> <button type="button" class="btn btn-sm btn-outline-secondary ms-2" data-copy-text="<?= e((string) (int) round($amount)) ?>">Sao chép</button></dd></div>
                        <div><dt>Mã demo</dt><dd><code><?= e($demoCode) ?></code> <button type="button" class="btn btn-sm btn-outline-secondary ms-2" data-copy-text="<?= e($demoCode) ?>">Sao chép</button></dd></div>
                        <div><dt>Nội dung</dt><dd><code><?= e($demoPayload) ?></code> <button type="button" class="btn btn-sm btn-outline-secondary ms-2" data-copy-text="<?= e($demoPayload) ?>">Sao chép</button></dd></div>
                    </dl>
                    <p class="small text-muted" data-copy-feedback aria-live="polite" style="margin-top:8px;min-height:1.2em;"></p>
                    <p class="bank-transfer-note">Đây là mã QR/mã giao dịch demo để kiểm thử luồng thanh toán. Không có giao dịch tiền thật.</p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('payment/demo')) ?>" class="mt-3 d-flex gap-2 flex-wrap" data-confirm="Xác nhận mô phỏng thanh toán đơn hàng #<?= $orderId ?> với số tiền <?= number_format($amount, 0, ',', '.') ?>₫?">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= $orderId ?>">
                <input type="hidden" name="payment_token" value="<?= e($paymentToken ?? '') ?>">
                <button class="btn btn-primary" type="submit" name="result" value="success">Mô phỏng thanh toán thành công</button>
                <button class="btn btn-outline-secondary" type="submit" name="result" value="fail">Mô phỏng thất bại</button>
                <a class="btn btn-link" href="<?= e(url('account?tab=orders&order=' . $orderId)) ?>">Xem đơn hàng</a>
            </form>
            <p class="secure-note">Giao dịch demo chỉ được phép khi cổng thanh toán thật chưa cấu hình. Mọi thao tác đều được kiểm tra phiên và CSRF.</p>
        </section>

        <aside class="summary-card checkout-summary">
            <h2>Hướng dẫn</h2>
            <p class="text-muted">Đây là trang mô phỏng cổng thanh toán để kiểm thử luồng đơn hàng. Không có giao dịch tiền thật nào được thực hiện.</p>
            <ul class="text-muted">
                <li>Thanh toán thành công: đơn chuyển sang <strong>Chờ lấy hàng</strong> và ghi nhận đã thanh toán.</li>
                <li>Thất bại: đơn giữ nguyên <strong>Chờ xác nhận</strong> để bạn thử lại.</li>
                <li>Hỗ trợ demo cho: <strong>VNPAY, MoMo, Thẻ ngân hàng</strong> (và các phương thức online demo khác).</li>
            </ul>
            <a class="btn btn-outline-primary w-100" href="<?= e(url('checkout?success=' . $orderId . '&token=' . rawurlencode($paymentToken ?? ''))) ?>">Quay lại đơn hàng</a>
        </aside>
    </div>
</section>
