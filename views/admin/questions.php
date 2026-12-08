<?php
$statusLabels = [
    'pending' => ['Chờ trả lời', 'warning'],
    'answered' => ['Đã trả lời', 'success'],
    'hidden' => ['Đã ẩn', 'secondary'],
];
$currentStatus = trim(request_string($_GET, 'status'));
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <p class="text-muted mb-0">Khách hàng có thể đặt câu hỏi tại trang chi tiết sản phẩm. Hãy trả lời để tăng uy tín cửa hàng.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-sm <?= $currentStatus === '' ? 'btn-primary' : 'btn-outline-primary' ?>" href="<?= e(url('admin/questions')) ?>">Tất cả</a>
        <a class="btn btn-sm <?= $currentStatus === 'pending' ? 'btn-warning' : 'btn-outline-warning' ?>" href="<?= e(url('admin/questions?status=pending')) ?>">Chờ trả lời</a>
        <a class="btn btn-sm <?= $currentStatus === 'answered' ? 'btn-success' : 'btn-outline-success' ?>" href="<?= e(url('admin/questions?status=answered')) ?>">Đã trả lời</a>
        <a class="btn btn-sm <?= $currentStatus === 'hidden' ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="<?= e(url('admin/questions?status=hidden')) ?>">Đã ẩn</a>
    </div>
</div>

<?php if (!$questions): ?>
    <div class="alert alert-info">Chưa có câu hỏi nào.</div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($questions as $q): ?>
            <?php [$label, $badge] = $statusLabels[$q['status']] ?? [$q['status'], 'secondary']; ?>
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap mb-2">
                        <div>
                            <span class="badge text-bg-<?= e($badge) ?>"><?= e($label) ?></span>
                            <strong class="ms-2"><?= e($q['product_name']) ?></strong>
                            <a class="ms-2 small" href="<?= e(product_url(['id' => $q['product_id'], 'slug' => $q['product_slug'] ?? ''])) ?>" target="_blank" rel="noopener">Xem sản phẩm</a>
                        </div>
                        <small class="text-muted"><?= e($q['created_at']) ?></small>
                    </div>
                    <p class="mb-1"><strong><?= e($q['asker_name']) ?></strong><?php if (!empty($q['asker_email'])): ?> <span class="text-muted">(<?= e($q['asker_email']) ?>)</span><?php endif; ?> hỏi:</p>
                    <p class="mb-2"><?= nl2br(e($q['question'])) ?></p>

                    <?php if (!empty($q['answer'])): ?>
                        <div class="alert alert-success py-2 mb-2">
                            <strong>Trả lời:</strong>
                            <div><?= nl2br(e($q['answer'])) ?></div>
                            <?php if (!empty($q['answered_at'])): ?><small class="text-muted">Lúc <?= e($q['answered_at']) ?></small><?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($q['status'] !== 'hidden'): ?>
                        <form action="<?= e(url('admin/questions/answer')) ?>" method="post" class="mt-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                            <label class="form-label small mb-1" for="answer-<?= (int) $q['id'] ?>">Trả lời / cập nhật câu trả lời</label>
                            <textarea class="form-control mb-2" id="answer-<?= (int) $q['id'] ?>" name="answer" rows="2" placeholder="Nhập câu trả lời..."><?= e($q['answer'] ?? '') ?></textarea>
                            <div class="d-flex gap-2">
                                <button class="btn btn-primary btn-sm" type="submit" name="action_type" value="answer">Gửi trả lời</button>
                                <button class="btn btn-outline-secondary btn-sm" type="submit" name="action_type" value="hide" onclick="return confirm('Ẩn câu hỏi này?');">Ẩn câu hỏi</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <form action="<?= e(url('admin/questions/answer')) ?>" method="post" class="mt-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $q['id'] ?>">
                            <input type="hidden" name="answer" value="<?= e($q['answer'] ?? '') ?>">
                            <button class="btn btn-outline-primary btn-sm" type="submit" name="action_type" value="answer">Hiện lại &amp; trả lời</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
