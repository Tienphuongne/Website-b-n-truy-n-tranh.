<?php
$orderId = (int) ($order['id'] ?? 0);
$amount = (float) ($order['total_amount'] ?? 0);
$returnUrl = url('checkout?success=' . $orderId . '&token=' . rawurlencode((string) ($paymentToken ?? '')));
?>
<section class="container section-space">
    <div class="page-heading">
        <div>
            <span class="eyebrow">CỔNG THANH TOÁN SEPAY</span>
            <h1>Thanh toán đơn hàng #<?= $orderId ?></h1>
            <p><?= e($order['customer_name'] ?? '') ?> · <?= e(date('d/m/Y H:i', strtotime((string) ($order['created_at'] ?? 'now')))) ?></p>
        </div>
        <span class="result-count"><?= number_format($amount, 0, ',', '.') ?>₫</span>
    </div>

    <div class="checkout-layout">
        <section class="checkout-card">
            <div class="sepay-redirect-state" data-sepay-redirect-state>
                <span class="sepay-spinner" aria-hidden="true"></span>
                <h2>Đang chuyển đến cổng thanh toán SePay…</h2>
                <p class="text-muted">
                    Hệ thống đang mở trang thanh toán an toàn của SePay.
                    Mã QR chuyển khoản (VietQR) sẽ hiển thị ngay trên trang đó để bạn quét và thanh toán.
                </p>
            </div>

            <div class="summary-row"><span>Mã đơn hàng</span><strong>#<?= $orderId ?></strong></div>
            <div class="summary-row"><span>Phương thức</span><strong>SePay · Chuyển khoản QR (VietQR)</strong></div>
            <div class="summary-row"><span>Trạng thái</span><strong>Chưa thanh toán</strong></div>
            <div class="summary-row summary-total"><span>Số tiền</span><strong><?= number_format($amount, 0, ',', '.') ?>₫</strong></div>

            <div class="sepay-form-slot">
                <?= $sepayFormHtml ?>
            </div>

            <p class="sepay-fallback-note text-muted">
                Nếu trang không tự chuyển sau vài giây, hãy bấm nút <strong>Thanh toán ngay bằng SePay</strong> bên dưới.
            </p>

            <p class="secure-note">
                Giao dịch được xác minh lại trên server bằng API SePay. Không tin tưởng số tiền/trạng thái do trình duyệt gửi lên.
            </p>
        </section>

        <aside class="summary-card checkout-summary">
            <h2>Hướng dẫn</h2>
            <ul class="text-muted">
                <li>Chọn <strong>Chuyển khoản ngân hàng qua VietQR</strong> nếu cổng SePay hỏi phương thức.</li>
                <li>Quét mã QR bằng ứng dụng ngân hàng và giữ nguyên nội dung chuyển khoản.</li>
                <li>Không đóng trình duyệt trong lúc giao dịch đang xử lý.</li>
                <li>Sau khi chuyển khoản, đơn hàng sẽ tự động được xác nhận.</li>
            </ul>
            <a class="btn btn-outline-primary w-100" href="<?= e($returnUrl) ?>">Quay lại đơn hàng</a>
        </aside>
    </div>
</section>

<style>
    .sepay-form-slot { margin: 18px 0; }
    .sepay-redirect-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 10px;
        padding: 22px 16px;
        margin-bottom: 18px;
        border: 1px dashed #cfe3df;
        border-radius: 16px;
        background: #f6fbfa;
    }
    .sepay-redirect-state h2 { margin: 0; font-size: 1.15rem; }
    .sepay-redirect-state p { margin: 0; max-width: 520px; }
    .sepay-spinner {
        width: 34px;
        height: 34px;
        border: 3px solid #cfe3df;
        border-top-color: #0b7a68;
        border-radius: 50%;
        animation: sepay-spin .8s linear infinite;
    }
    @keyframes sepay-spin { to { transform: rotate(360deg); } }
    .sepay-checkout-form button[type="submit"] {
        width: 100%;
        border: 0;
        border-radius: 999px;
        background: #0b7a68;
        color: #fff;
        font-weight: 700;
        padding: 13px 22px;
        font-size: 1rem;
        cursor: pointer;
        transition: background .15s ease;
    }
    .sepay-checkout-form button[type="submit"]:hover { background: #096152; }
    .sepay-fallback-note { margin-top: 4px; }
</style>
<script>
    (function () {
        var form = document.getElementById('sepay-checkout-form');
        if (!form) {
            return;
        }

        var button = form.querySelector('button[type="submit"]');
        if (button) {
            button.textContent = 'Thanh toán ngay bằng SePay';
        }

        // Tu dong mo cong thanh toan SePay de khach thay ma QR ngay,
        // khong phai bam them mot lan.
        var submitted = false;
        function go() {
            if (submitted) {
                return;
            }
            submitted = true;
            form.submit();
        }

        window.setTimeout(go, 600);

        if (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                go();
            });
        }
    })();
</script>
