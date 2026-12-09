<?php
$statusTabs = [
    'pending' => 'Chờ duyệt',
    'approved' => 'Đã duyệt',
    'rejected' => 'Không duyệt',
    'all' => 'Tất cả',
];
$statusBadges = [
    'pending' => ['label' => 'Chờ duyệt', 'class' => 'text-bg-warning'],
    'approved' => ['label' => 'Đã duyệt', 'class' => 'text-bg-success'],
    'rejected' => ['label' => 'Không duyệt', 'class' => 'text-bg-secondary'],
];
$counts = [
    'pending' => (int) ($stats['pending'] ?? 0),
    'approved' => (int) ($stats['approved'] ?? 0),
    'rejected' => (int) ($stats['rejected'] ?? 0),
    'all' => (int) ($stats['total'] ?? 0),
];
$filterUrl = static function ($status, $rating, $keyword) {
    $query = [];
    if ($status !== '') {
        $query['status'] = $status;
    }
    if ($rating) {
        $query['rating'] = (int) $rating;
    }
    if ($keyword !== '') {
        $query['q'] = $keyword;
    }

    return url('admin/reviews' . ($query ? '?' . http_build_query($query) : ''));
};
$formatReviewDate = static function ($value) {
    return !empty($value) ? date('d/m/Y H:i', strtotime((string) $value)) : '—';
};
?>
<section class="admin-panel">
    <div class="admin-panel-heading">
        <div>
            <h2>Duyệt đánh giá sản phẩm</h2>
            <p>Xem nội dung, ảnh/video và duyệt nhanh đánh giá của khách hàng. Đánh giá đã duyệt mới hiển thị trên trang sản phẩm.</p>
        </div>
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('admin/reviews?status=all')) ?>">Xem tất cả</a>
    </div>

    <div class="admin-review-stats">
        <div class="admin-review-stat"><span>Tổng đánh giá</span><strong><?= (int) $counts['all'] ?></strong></div>
        <div class="admin-review-stat is-pending"><span>Chờ duyệt</span><strong><?= (int) $counts['pending'] ?></strong></div>
        <div class="admin-review-stat is-approved"><span>Đã duyệt</span><strong><?= (int) $counts['approved'] ?></strong></div>
        <div class="admin-review-stat is-rejected"><span>Không duyệt</span><strong><?= (int) $counts['rejected'] ?></strong></div>
        <div class="admin-review-stat"><span>Điểm trung bình</span><strong><?= e(number_format((float) ($stats['average'] ?? 0), 1, ',', '.')) ?><small style="font-size:11px;color:#8d8e94">/5</small></strong></div>
    </div>

    <div class="admin-review-filters">
        <?php foreach ($statusTabs as $statusKey => $statusLabel): ?>
            <a class="btn btn-sm <?= $filters['status'] === $statusKey ? 'btn-primary' : 'btn-outline-secondary' ?>"
               href="<?= e($filterUrl($statusKey, (int) $filters['rating'], (string) $filters['q'])) ?>">
                <?= e($statusLabel) ?> (<?= (int) $counts[$statusKey] ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <div class="admin-review-filters">
        <a class="btn btn-sm <?= (int) $filters['rating'] === 0 ? 'btn-primary' : 'btn-outline-secondary' ?>"
           href="<?= e($filterUrl((string) $filters['status'], 0, (string) $filters['q'])) ?>">Mọi số sao</a>
        <?php for ($star = 5; $star >= 1; $star--): ?>
            <a class="btn btn-sm <?= (int) $filters['rating'] === $star ? 'btn-primary' : 'btn-outline-secondary' ?>"
               href="<?= e($filterUrl((string) $filters['status'], $star, (string) $filters['q'])) ?>">
                <?= $star ?> ★ (<?= (int) ($stats['stars'][$star] ?? 0) ?>)
            </a>
        <?php endfor; ?>
        <form class="d-flex gap-2 ms-auto" method="get" action="<?= e(url('admin/reviews')) ?>" style="min-width:260px">
            <input type="hidden" name="status" value="<?= e((string) $filters['status']) ?>">
            <?php if ((int) $filters['rating'] > 0): ?>
                <input type="hidden" name="rating" value="<?= (int) $filters['rating'] ?>">
            <?php endif; ?>
            <input class="form-control form-control-sm" type="search" name="q" value="<?= e((string) $filters['q']) ?>" placeholder="Tìm truyện, khách, nội dung...">
            <button class="btn btn-sm btn-outline-primary" type="submit">Tìm</button>
        </form>
    </div>

    <?php if (!empty($databaseError)): ?>
        <div class="alert alert-warning mb-3" role="alert"><?= e($databaseError) ?></div>
    <?php endif; ?>

    <?php if ($reviews): ?>
        <?php foreach ($reviews as $review): ?>
            <?php
            $reviewStatus = (string) ($review['status'] ?? 'pending');
            $reviewBadge = $statusBadges[$reviewStatus] ?? ['label' => $reviewStatus, 'class' => 'text-bg-light'];
            $reviewStars = max(0, min(5, (int) ($review['rating'] ?? 0)));
            $reviewInitial = function_exists('mb_substr')
                ? mb_substr((string) ($review['reviewer_name'] ?? '?'), 0, 1, 'UTF-8')
                : substr((string) ($review['reviewer_name'] ?? '?'), 0, 1);
            $returnStatus = (string) $filters['status'];
            ?>
            <article class="admin-review-card <?= $reviewStatus === 'pending' ? 'is-pending' : '' ?>">
                <div class="admin-review-card-head">
                    <div>
                        <div class="admin-review-reviewer">
                            <?= e($review['reviewer_name'] ?? 'Khách hàng') ?>
                            <small><?= e($review['reviewer_email'] ?? '') ?></small>
                        </div>
                        <div class="admin-review-product">
                            Sản phẩm:
                            <a href="<?= e(product_url(['slug' => $review['product_slug'] ?? '', 'id' => $review['product_id'] ?? 0])) ?>" target="_blank" rel="noopener">
                                <?= e($review['product_name'] ?? 'Sản phẩm') ?>
                            </a>
                        </div>
                        <div class="admin-review-badges">
                            <span class="badge <?= e($reviewBadge['class']) ?>"><?= e($reviewBadge['label']) ?></span>
                            <?php if (!empty($review['verified_purchase'])): ?>
                                <span class="badge text-bg-light" style="color:#1f8f5f">✓ Đã mua hàng</span>
                            <?php else: ?>
                                <span class="badge text-bg-light" style="color:#b26a00">Chưa xác thực đơn</span>
                            <?php endif; ?>
                            <small style="color:#8d8e94;font-size:9px"><?= e($formatReviewDate($review['created_at'] ?? '')) ?></small>
                        </div>
                    </div>
                    <div class="admin-review-stars" aria-label="<?= $reviewStars ?> sao">
                        <?= str_repeat('★', $reviewStars) ?><?= str_repeat('☆', 5 - $reviewStars) ?>
                    </div>
                </div>

                <div class="admin-review-content"><?= $review['content'] !== null && trim((string) $review['content']) !== ''
                    ? nl2br(e($review['content']))
                    : '<em style="color:#9a9aa0">Khách hàng không để lại nội dung.</em>' ?></div>

                <?php if (!empty($review['media'])): ?>
                    <div class="admin-review-media">
                        <?php foreach ($review['media'] as $media): ?>
                            <?php $mediaUrl = BASE_ASSETS_UPLOADS . ltrim((string) ($media['file_path'] ?? ''), '/\\'); ?>
                            <?php if (($media['media_type'] ?? '') === 'image'): ?>
                                <a href="<?= e($mediaUrl) ?>" target="_blank" rel="noopener">
                                    <img src="<?= e($mediaUrl) ?>" alt="Ảnh đánh giá của <?= e($review['reviewer_name'] ?? 'khách hàng') ?>" loading="lazy">
                                </a>
                            <?php else: ?>
                                <video controls preload="metadata"><source src="<?= e($mediaUrl) ?>">Trình duyệt không hỗ trợ phát video.</video>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="admin-review-actions">
                    <?php if ($reviewStatus !== 'approved'): ?>
                        <form method="post" action="<?= e(url('admin/reviews/moderate')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                            <input type="hidden" name="review_action" value="approve">
                            <input type="hidden" name="return_status" value="<?= e($returnStatus) ?>">
                            <button class="btn btn-sm btn-success" type="submit">Duyệt</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($reviewStatus !== 'rejected'): ?>
                        <form method="post" action="<?= e(url('admin/reviews/moderate')) ?>" data-confirm="Từ chối (ẩn) đánh giá này?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                            <input type="hidden" name="review_action" value="reject">
                            <input type="hidden" name="return_status" value="<?= e($returnStatus) ?>">
                            <button class="btn btn-sm btn-outline-secondary" type="submit">Không duyệt</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('admin/reviews/moderate')) ?>" data-confirm="Xóa vĩnh viễn đánh giá này? Thao tác không thể hoàn tác.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                        <input type="hidden" name="review_action" value="delete">
                        <input type="hidden" name="return_status" value="<?= e($returnStatus) ?>">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
        <p class="small text-muted mb-0">Hiển thị tối đa 200 đánh giá gần nhất theo bộ lọc.</p>
    <?php else: ?>
        <div class="empty-state compact-empty">
            <div class="empty-icon">⭐</div>
            <h3>Không có đánh giá</h3>
            <p>Chưa có đánh giá nào khớp bộ lọc hiện tại.</p>
        </div>
    <?php endif; ?>
</section>
