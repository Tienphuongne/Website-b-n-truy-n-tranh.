<section class="container section-space">
    <div class="page-heading">
        <div>
            <span class="eyebrow">CỔNG THANH TOÁN</span>
            <h1>Thanh toán đơn hàng #<?= (int) $order['id'] ?></h1>
            <p><?= e(PaymentService::label($method)) ?> · <?= e(date('d/m/Y H:i', strtotime((string) $order['created_at']))) ?></p>
        </div>
        <span class="result-count"><?= number_format((float) $order['total_amount'], 0, ',', '.') ?>₫</span>
    </div>

    <div class="checkout-layout">
        <section class="checkout-card">
            <h2>Thông tin giao dịch</h2>
            <div class="summary-row"><span>Khách hàng</span><strong><?= e($order['customer_name']) ?></strong></div>
            <div class="summary-row"><span>Email</span><strong><?= e($order['email'] ?: '—') ?></strong></div>
            <div class="summary-row"><span>Phương thức</span><strong><?= e(PaymentService::label($method)) ?></strong></div>
            <div class="summary-row"><span>Trạng thái đơn</span><strong><?= e(MailService::statusLabel($order['status'])) ?></strong></div>
            <div class="summary-row"><span>Trạng thái thanh toán</span><strong data-payment-status><?= e(($order['payment_status'] ?? 'pending') === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán') ?></strong></div>
            <div class="summary-row summary-total"><span>Số tiền</span><strong><?= number_format((float) $order['total_amount'], 0, ',', '.') ?>₫</strong></div>

            <?php if (!empty($isDemo)): ?>
                <div class="alert alert-warning mt-3" role="alert">
                    <strong>Chế độ demo:</strong> chưa cấu hình cổng <?= e(PaymentService::label($method)) ?> thật.
                    Bấm bên dưới để mô phỏng kết quả thanh toán. Khi triển khai thật, điền
                    <code>VNPAY_TMN_CODE</code> và <code>VNPAY_HASH_SECRET</code> trong <code>.env</code>.
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('payment/demo')) ?>" class="mt-3 d-flex gap-2 flex-wrap" data-confirm="Xác nhận thanh toán đơn hàng #<?= (int) $order['id'] ?> với số tiền <?= number_format((float) $order['total_amount'], 0, ',', '.') ?>₫?">
                <?= csrf_field() ?>
                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                <input type="hidden" name="payment_token" value="<?= e($paymentToken ?? '') ?>">
                <button class="btn btn-primary" type="submit" name="result" value="success">Thanh toán thành công</button>
                <button class="btn btn-outline-secondary" type="submit" name="result" value="fail">Mô phỏng thất bại</button>
                <a class="btn btn-link" href="<?= e(url('account?tab=orders&order=' . (int) $order['id'])) ?>">Xem đơn hàng</a>
            </form>
            <p class="secure-note">Giao dịch demo chỉ được phép khi cổng thanh toán thật chưa cấu hình. Mọi thao tác đều được kiểm tra phiên và CSRF.</p>
        </section>

        <aside class="summary-card checkout-summary">
            <h2>Hướng dẫn</h2>
            <p class="text-muted">Đây là trang mô phỏng cổng thanh toán dùng để kiểm thử luồng đơn hàng.
                Không có giao dịch tiền thật nào được thực hiện.</p>
            <ul class="text-muted">
                <li>Thanh toán thành công: đơn chuyển sang <strong>Chờ lấy hàng</strong> và ghi nhận đã thanh toán.</li>
                <li>Thất bại: đơn giữ nguyên <strong>Chờ xác nhận</strong> để bạn thử lại.</li>
                <li>Mỗi kết quả đều được lưu vào <code>data/mail/</code> và xem tại <strong>Quản trị → Hộp thư demo</strong>.</li>
            </ul>
            <a class="btn btn-outline-primary w-100" href="<?= e(url('checkout?success=' . (int) $order['id'] . '&token=' . rawurlencode($paymentToken ?? ''))) ?>">Quay lại đơn hàng</a>
        </aside>
    </div>
</section>
