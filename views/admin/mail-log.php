<?php
$contextLabels = [
    'order_confirmation' => 'Xác nhận đơn hàng',
    'order_status' => 'Cập nhật trạng thái đơn',
    'payment_success' => 'Thanh toán thành công',
    'password_reset' => 'Đặt lại mật khẩu',
    'general' => 'Khác',
];
$typeClasses = [
    'order_confirmation' => 'primary',
    'order_status' => 'info',
    'payment_success' => 'success',
    'password_reset' => 'warning',
];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <p class="text-muted mb-1">Mọi email giao dịch đều được lưu tại <code>data/mail/YYYY-MM-DD/</code> để kiểm tra khi chưa cấu hình SMTP.</p>
        <p class="text-muted mb-0">Hiển thị <?= count($records) ?> email gần nhất. Gửi thật khi có <code>MAIL_FROM</code> trong <code>.env</code>.</p>
    </div>
    <a class="btn btn-outline-primary btn-sm" href="<?= e(url('admin/mail-log')) ?>">Làm mới</a>
</div>

<?php if (!$records): ?>
    <div class="alert alert-info">Chưa có email nào. Hãy đặt một đơn hàng hoặc đổi trạng thái đơn để tạo email demo.</div>
<?php else: ?>
    <div class="accordion" id="mailLogAccordion">
        <?php foreach ($records as $index => $record): ?>
            <?php
            $context = (string) ($record['context'] ?? 'general');
            $isSent = !empty($record['sent']);
            ?>
            <div class="accordion-item mb-2">
                <h2 class="accordion-header" id="mailHeading<?= $index ?>">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#mailBody<?= $index ?>" aria-expanded="false" aria-controls="mailBody<?= $index ?>">
                        <span class="d-flex flex-column text-start">
                            <strong><?= e($record['subject'] ?? '(Không có tiêu đề)') ?></strong>
                            <small class="text-muted">
                                Gửi đến <?= e($record['to'] ?? '—') ?>
                                · <?= e($record['created_at'] ?? '') ?>
                            </small>
                        </span>
                    </button>
                </h2>
                <div id="mailBody<?= $index ?>" class="accordion-collapse collapse" aria-labelledby="mailHeading<?= $index ?>" data-bs-parent="#mailLogAccordion">
                    <div class="accordion-body">
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span class="badge text-bg-<?= e($typeClasses[$context] ?? 'secondary') ?>"><?= e($contextLabels[$context] ?? $context) ?></span>
                            <span class="badge text-bg-<?= $isSent ? 'success' : 'secondary' ?>"><?= $isSent ? 'Đã gửi qua SMTP' : 'Chỉ lưu nội bộ' ?></span>
                            <span class="badge text-bg-light"><?= e($record['file'] ?? '') ?></span>
                        </div>
                        <iframe title="Nội dung email" style="width:100%;height:460px;border:1px solid #e5ded5;border-radius:12px;background:#fff" srcdoc="<?= e($record['body'] ?? '') ?>"></iframe>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
