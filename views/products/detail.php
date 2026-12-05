<section class="container section-space">
    <?php if ($product): ?>
        <nav class="breadcrumb-line"><a href="<?= e(url('')) ?>">Trang chủ</a><span>/</span><a href="<?= e(url('products')) ?>">Truyện tranh</a><?php if (!empty($product['category_id'])): ?><span>/</span><a href="<?= e(url('products?category=' . (int) $product['category_id'])) ?>"><?= e($product['category_name'] ?? 'Danh mục') ?></a><?php endif; ?><span>/</span><span><?= e($product['name']) ?></span></nav>
        <div class="detail-layout">
            <div class="detail-cover">
                <?php if (!empty($product['cover_image'])): ?>
                    <img src="<?= e(product_image_url($product['cover_image'])) ?>" alt="Bìa truyện <?= e($product['name']) ?>" onerror="showCoverFallback(this)">
                <?php else: ?>
                    <div class="cover-placeholder detail-placeholder" aria-hidden="true"><span>✦</span><small>TRUYENTHUVI</small></div>
                <?php endif; ?>
            </div>
            <div class="detail-info">
                <?php if (!empty($product['category_id'])): ?>
                    <a class="eyebrow" href="<?= e(url('products?category=' . (int) $product['category_id'])) ?>"><?= e($product['category_name'] ?? 'TRUYỆN TRANH') ?></a>
                <?php else: ?>
                    <span class="eyebrow">TRUYỆN TRANH</span>
                <?php endif; ?>
                <h1><?= e($product['name']) ?></h1>
                <p class="detail-byline">Tác giả:
                    <?php if (!empty($product['author_id'])): ?>
                        <a href="<?= e(url('products?author=' . (int) $product['author_id'])) ?>"><strong><?= e($product['author_name'] ?? 'Đang cập nhật') ?></strong></a>
                    <?php else: ?>
                        <strong><?= e($product['author_name'] ?? 'Đang cập nhật') ?></strong>
                    <?php endif; ?>
                </p>
                <?php $averageRating = (float) ($product['avg_rating'] ?? 0); $reviewCount = (int) ($product['review_count'] ?? 0); $roundedRating = (int) round($averageRating); ?>
                <div class="rating-summary">
                    <?php if ($reviewCount > 0): ?>
                        <span class="rating-stars" aria-label="<?= e(number_format($averageRating, 1, ',', '.')) ?> trên 5 sao"><?= str_repeat('★', $roundedRating) ?><?= str_repeat('☆', 5 - $roundedRating) ?></span>
                        <span><?= e(number_format($averageRating, 1, ',', '.')) ?>/5 · <?= $reviewCount ?> đánh giá</span>
                    <?php else: ?>
                        <span>Chưa có đánh giá</span>
                    <?php endif; ?>
                </div>
                <div class="detail-price"><strong><?= number_format((float) $product['sale_price'], 0, ',', '.') ?>₫</strong>
                    <?php if (!empty($product['original_price']) && $product['original_price'] > $product['sale_price']): ?><del><?= number_format((float) $product['original_price'], 0, ',', '.') ?>₫</del><?php endif; ?>
                </div>
                <p class="stock-status <?= (int) $product['stock_quantity'] > 0 ? 'in-stock' : 'out-stock' ?>">
                    <?= (int) $product['stock_quantity'] > 0 ? '● Còn hàng (' . (int) $product['stock_quantity'] . ' sản phẩm)' : '● Tạm hết hàng' ?>
                </p>
                <p class="detail-description"><?= nl2br(e($product['short_description'] ?? 'Thông tin nội dung truyện đang được cập nhật.')) ?></p>
                <div class="detail-facts">
                    <div><span>Nhà xuất bản</span><strong><?= e($product['publisher_name'] ?? 'Đang cập nhật') ?></strong></div>
                    <div><span>Thể loại</span><strong class="genre-links"><?php if ($genres): ?><?php foreach ($genres as $genre): ?><a href="<?= e(url('products?genre=' . (int) $genre['id'])) ?>"><?= e($genre['name']) ?></a><?php endforeach; ?><?php else: ?>Đang cập nhật<?php endif; ?></strong></div>
                    <div><span>Mã truyện</span><strong>#<?= (int) $product['id'] ?></strong></div>
                </div>
                <form action="<?= e(url('cart/add')) ?>" method="post" class="detail-actions" data-cart-add-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI'] ?? ('/product/detail/' . (int) $product['id'])) ?>">
                    <label class="visually-hidden" for="quantity">Số lượng</label>
                    <div class="quantity-control">
                        <button class="quantity-step" type="button" data-quantity-step="-1" aria-label="Giảm số lượng" aria-controls="quantity" <?= (int) $product['stock_quantity'] < 1 ? 'disabled' : '' ?>>−</button>
                        <input class="form-control quantity-input" id="quantity" type="number" name="quantity" value="1" min="1" max="<?= max(1, (int) $product['stock_quantity']) ?>" step="1" <?= (int) $product['stock_quantity'] < 1 ? 'disabled' : '' ?>>
                        <button class="quantity-step" type="button" data-quantity-step="1" aria-label="Tăng số lượng" aria-controls="quantity" <?= (int) $product['stock_quantity'] < 1 ? 'disabled' : '' ?>>+</button>
                    </div>
                    <button class="btn btn-primary" type="submit" <?= (int) $product['stock_quantity'] < 1 ? 'disabled' : '' ?>>Thêm vào giỏ hàng</button>
                    <button class="btn btn-outline-primary" type="submit" name="buy_now" value="1" <?= (int) $product['stock_quantity'] < 1 ? 'disabled' : '' ?>>Mua ngay</button>
                </form>
                <?php $isWishedDetail = in_array((int) $product['id'], wishlist_ids(), true); ?>
                <?php if (!empty($_SESSION['user'])): ?>
                    <form class="wishlist-detail-form" action="<?= e(url('wishlist/toggle')) ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                        <input type="hidden" name="return" value="<?= e(current_path()) ?>">
                        <button class="btn btn-outline-danger btn-sm" type="submit"><?= $isWishedDetail ? '♥ Đã lưu yêu thích — bỏ lưu' : '♡ Lưu vào yêu thích' ?></button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline-danger btn-sm" href="<?= e(url('login')) ?>">♡ Đăng nhập để lưu yêu thích</a>
                <?php endif; ?>
            </div>
        </div>
        <section class="detail-description-panel">
            <h2>Mô tả chi tiết</h2>
            <p><?= nl2br(e($product['description'] ?? $product['short_description'] ?? 'Thông tin chi tiết đang được cập nhật.')) ?></p>
        </section>
        <?php if (!empty($images)): ?>
            <section class="product-gallery">
                <?php foreach ($images as $image): ?><img src="<?= e(product_image_url($image)) ?>" alt="Ảnh truyện <?= e($product['name']) ?>" loading="lazy"><?php endforeach; ?>
            </section>
        <?php endif; ?>
        <section class="reviews-section">
            <div class="section-heading"><div><span class="eyebrow">CỘNG ĐỒNG ĐỘC GIẢ</span><h2>Đánh giá và nhận xét</h2></div></div>
            <?php if ($reviews): ?>
                <div class="review-list" id="product-reviews-<?= (int) $product['id'] ?>" data-review-list>
                    <?php foreach ($reviews as $review): ?>
                        <article class="review-item" data-review-item>
                            <div class="review-heading">
                                <strong><?= e($review['full_name']) ?></strong>
                                <span><?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?></span>
                            </div>
                            <p><?= nl2br(e($review['content'] ?? '')) ?></p>
                            <?php if (!empty($review['media'])): ?>
                                <div class="review-media-list">
                                    <?php foreach ($review['media'] as $media): ?>
                                        <?php $mediaUrl = BASE_ASSETS_UPLOADS . ltrim((string) $media['file_path'], '/\\'); ?>
                                        <?php if ($media['media_type'] === 'image'): ?>
                                            <a href="<?= e($mediaUrl) ?>" target="_blank" rel="noopener"><img class="review-media-image" src="<?= e($mediaUrl) ?>" alt="Ảnh đánh giá" loading="lazy"></a>
                                        <?php else: ?>
                                            <video class="review-media-video" controls preload="metadata"><source src="<?= e($mediaUrl) ?>">Trình duyệt không hỗ trợ phát video.</video>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <small><?= e($review['created_at']) ?></small>
                        </article>
                    <?php endforeach; ?>
                </div>
                <button class="btn btn-outline-primary review-more-action" type="button" aria-controls="product-reviews-<?= (int) $product['id'] ?>" data-review-more hidden>Xem thêm đánh giá</button>
            <?php else: ?><div class="muted-panel">Chưa có đánh giá được duyệt cho truyện này.</div><?php endif; ?>
            <?php if (!empty($_SESSION['user']) && $userReview): ?>
                <?php
                $reviewStatusLabels = [
                    'pending' => 'đang chờ quản trị viên duyệt',
                    'approved' => 'đã được duyệt',
                    'rejected' => 'đã bị từ chối',
                ];
                ?>
                <div class="muted-panel review-submitted-panel">
                    <strong>Bạn đã gửi đánh giá này</strong>
                    <span class="review-stars" aria-label="<?= (int) $userReview['rating'] ?> sao"><?= str_repeat('★', (int) $userReview['rating']) ?><?= str_repeat('☆', 5 - (int) $userReview['rating']) ?></span>
                    <p><?= e($userReview['content'] ?: 'Bạn chưa viết nhận xét.') ?></p>
                    <small>Đánh giá <?= e($reviewStatusLabels[$userReview['status']] ?? 'đang được xử lý') ?>.</small>
                </div>
            <?php elseif (!empty($reviewOrderId)): ?>
                <form class="review-form" action="<?= e(url('product/review')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="order_id" value="<?= (int) $reviewOrderId ?>">
                    <h3>Chia sẻ cảm nhận của bạn</h3>
                    <fieldset class="rating-choice mb-2">
                        <legend class="form-label">Bạn đánh giá truyện này bao nhiêu sao?</legend>
                        <div class="rating-stars-input" role="radiogroup" aria-label="Chọn số sao đánh giá">
                            <?php for ($star = 5; $star >= 1; $star--): ?>
                                <input class="rating-input-radio" id="product-rating-<?= (int) $product['id'] ?>-<?= $star ?>" name="rating" type="radio" value="<?= $star ?>" aria-label="<?= $star ?> sao" required>
                                <label for="product-rating-<?= (int) $product['id'] ?>-<?= $star ?>" title="<?= $star ?> sao" aria-label="<?= $star ?> sao">★</label>
                            <?php endfor; ?>
                        </div>
                    </fieldset>
                    <label class="form-label" for="product-review-<?= (int) $product['id'] ?>">Nhận xét (không bắt buộc)</label>
                    <textarea class="form-control mb-3" id="product-review-<?= (int) $product['id'] ?>" name="content" rows="3" maxlength="3000" placeholder="Chia sẻ cảm nhận của bạn về truyện"></textarea>
                    <button class="btn btn-primary" type="submit">Gửi đánh giá</button>
                    <small class="d-block mt-2">Chỉ đơn hàng đã hoàn thành mới được gửi đánh giá. Nội dung sẽ hiển thị sau khi được quản trị viên duyệt.</small>
                </form>
            <?php elseif (!empty($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'customer'): ?>
                <p class="review-login-prompt">Bạn có thể đánh giá truyện sau khi đơn hàng của mình được hoàn thành. <a href="<?= e(url('account?tab=orders&status=review')) ?>">Xem đơn hàng</a>.</p>
            <?php elseif (empty($_SESSION['user'])): ?>
                <p class="review-login-prompt"><a href="<?= e(url('login')) ?>">Đăng nhập</a> và hoàn tất đơn hàng để đánh giá truyện này.</p>
            <?php else: ?>
                <p class="review-login-prompt">Chỉ khách hàng có đơn hàng hoàn thành mới có thể gửi đánh giá.</p>
            <?php endif; ?>
        </section>
        <?php if ($related): ?>
            <section class="related-section">
                <div class="section-heading"><div><span class="eyebrow">CÓ THỂ BẠN SẼ THÍCH</span><h2>Truyện liên quan</h2><p>Cùng danh mục, tác giả hoặc thể loại với truyện bạn đang xem.</p></div></div>
                <div class="product-grid"><?php foreach ($related as $product): require PATH_VIEW . 'components/product-card.php'; endforeach; ?></div>
            </section>
        <?php endif; ?>
    <?php else: ?>
        <?php
        $emptyTitle = 'Không tìm thấy truyện';
        $emptyMessage = $databaseError ?: 'Sản phẩm không tồn tại hoặc hiện không được mở bán.';
        $emptyLink = 'products';
        $emptyAction = 'Xem danh sách truyện';
        require PATH_VIEW . 'components/empty-state.php';
        ?>
    <?php endif; ?>
</section>
