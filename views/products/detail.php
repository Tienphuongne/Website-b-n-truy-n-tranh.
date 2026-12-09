<section class="container section-space">
    <?php if ($product): ?>
        <nav class="breadcrumb-line"><a href="<?= e(url('')) ?>">Trang chủ</a><span>/</span><a href="<?= e(url('products')) ?>">Truyện tranh</a><?php if (!empty($product['category_id'])): ?><span>/</span><a href="<?= e(url('products?category=' . (int) $product['category_id'])) ?>"><?= e($product['category_name'] ?? 'Danh mục') ?></a><?php endif; ?><span>/</span><span><?= e($product['name']) ?></span></nav>
        <div class="detail-layout">
            <div class="detail-cover">
                <?php $detailCoverUrl = product_image_url($product['cover_image'] ?? ''); ?>
                <?php if ($detailCoverUrl !== ''): ?>
                    <img src="<?= e($detailCoverUrl) ?>" alt="Bìa truyện <?= e($product['name']) ?>" onerror="showCoverFallback(this)">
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
                <?php if ((int) $product['stock_quantity'] <= 0): ?>
                    <div class="stock-notify-box" style="margin:12px 0;padding:14px 16px;border:1px solid #f0d6d3;border-radius:10px;background:#fff8f7">
                        <strong style="display:block;margin-bottom:4px">🔔 Nhận thông báo khi có hàng</strong>
                        <p style="margin:0 0 10px;color:#666;font-size:14px">Nhập email để chúng tôi báo ngay khi truyện này được nhập lại.</p>
                        <?php if (!empty($stockNotifySubscribed)): ?>
                            <div class="alert alert-success py-2 mb-0" style="font-size:14px">Bạn đã đăng ký nhận thông báo cho sản phẩm này.</div>
                        <?php else: ?>
                            <form action="<?= e(url('stock/notify')) ?>" method="post" class="d-flex gap-2 flex-wrap align-items-end">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI'] ?? product_url($product)) ?>">
                                <div style="flex:1;min-width:220px">
                                    <label class="form-label mb-1" for="stock-notify-email" style="font-size:13px">Email của bạn</label>
                                    <input class="form-control" id="stock-notify-email" type="email" name="email" required maxlength="190" placeholder="email@example.com" value="<?= e($_SESSION['user']['email'] ?? '') ?>">
                                </div>
                                <button class="btn btn-primary" type="submit">Thông báo cho tôi</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <p class="detail-description"><?= nl2br(e($product['short_description'] ?? 'Thông tin nội dung truyện đang được cập nhật.')) ?></p>
                <div class="detail-facts">
                    <div><span>Nhà xuất bản</span><strong><?= e($product['publisher_name'] ?? 'Đang cập nhật') ?></strong></div>
                    <div><span>Thể loại</span><strong class="genre-links"><?php if ($genres): ?><?php foreach ($genres as $genre): ?><a href="<?= e(url('products?genre=' . (int) $genre['id'])) ?>"><?= e($genre['name']) ?></a><?php endforeach; ?><?php else: ?>Đang cập nhật<?php endif; ?></strong></div>
                    <div><span>Mã truyện</span><strong>#<?= (int) $product['id'] ?></strong></div>
                </div>
                <form action="<?= e(url('cart/add')) ?>" method="post" class="detail-actions" data-cart-add-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI'] ?? product_url($product)) ?>">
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
                <?php foreach ($images as $image): ?>
                    <?php $galleryUrl = product_image_url($image); ?>
                    <?php if ($galleryUrl !== ''): ?>
                        <img src="<?= e($galleryUrl) ?>" alt="Ảnh truyện <?= e($product['name']) ?>" loading="lazy" onerror="this.dataset.fallbackApplied='1';this.classList.add('img-load-failed');">
                    <?php endif; ?>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
        <section class="reviews-section" id="reviews">
            <div class="section-heading"><div><span class="eyebrow">CỘNG ĐỒNG ĐỘC GIẢ</span><h2>Đánh giá và nhận xét</h2></div></div>
            <?php
            $reviewBaseUrl = product_url($product);
            $reviewUrl = static function ($stars, $sort) use ($reviewBaseUrl) {
                $query = [];
                if ($stars) {
                    $query['stars'] = (int) $stars;
                }
                if ($sort !== '' && $sort !== 'newest') {
                    $query['review_sort'] = $sort;
                }

                return $reviewBaseUrl . ($query ? '?' . http_build_query($query) : '') . '#reviews';
            };
            $reviewTotal = (int) $reviewStats['total'];
            $reviewAverage = (float) $reviewStats['average'];
            ?>
            <?php if ($reviewTotal > 0): ?>
                <div class="review-overview">
                    <div class="review-overview-score">
                        <strong><?= e(number_format($reviewAverage, 1, ',', '.')) ?></strong>
                        <div class="review-stars" aria-label="<?= e(number_format($reviewAverage, 1, ',', '.')) ?> trên 5 sao"><?php $roundedReviewAverage = (int) round($reviewAverage); ?><?= str_repeat('★', $roundedReviewAverage) ?><?= str_repeat('☆', 5 - $roundedReviewAverage) ?></div>
                        <span><?= $reviewTotal ?> đánh giá đã duyệt</span>
                    </div>
                    <div class="review-overview-bars">
                        <?php for ($star = 5; $star >= 1; $star--): ?>
                            <?php
                            $starCount = (int) ($reviewStats['stars'][$star] ?? 0);
                            $starPercent = $reviewTotal > 0 ? ($starCount / $reviewTotal) * 100 : 0;
                            ?>
                            <a class="review-overview-bar <?= $reviewStars === $star ? 'is-active' : '' ?>" href="<?= e($reviewUrl($star, $reviewSort)) ?>" title="Lọc đánh giá <?= $star ?> sao">
                                <span class="review-overview-label"><?= $star ?> ★</span>
                                <span class="review-overview-track"><span class="review-overview-fill" style="width:<?= e(number_format($starPercent, 2, '.', '')) ?>%"></span></span>
                                <span class="review-overview-count"><?= $starCount ?></span>
                            </a>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="review-toolbar">
                    <div class="review-star-filters">
                        <a class="<?= $reviewStars === 0 ? 'active' : '' ?>" href="<?= e($reviewUrl(0, $reviewSort)) ?>">Tất cả</a>
                        <?php for ($star = 5; $star >= 1; $star--): ?>
                            <a class="<?= $reviewStars === $star ? 'active' : '' ?>" href="<?= e($reviewUrl($star, $reviewSort)) ?>"><?= $star ?> ★</a>
                        <?php endfor; ?>
                    </div>
                    <form class="review-sort-form" method="get" action="<?= e($reviewBaseUrl) ?>#reviews">
                        <?php if ($reviewStars > 0): ?><input type="hidden" name="stars" value="<?= (int) $reviewStars ?>"><?php endif; ?>
                        <label class="visually-hidden" for="review-sort">Sắp xếp đánh giá</label>
                        <select class="form-select form-select-sm" id="review-sort" name="review_sort" onchange="this.form.submit()">
                            <option value="newest" <?= $reviewSort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                            <option value="oldest" <?= $reviewSort === 'oldest' ? 'selected' : '' ?>>Cũ nhất</option>
                            <option value="rating_desc" <?= $reviewSort === 'rating_desc' ? 'selected' : '' ?>>Điểm cao</option>
                            <option value="rating_asc" <?= $reviewSort === 'rating_asc' ? 'selected' : '' ?>>Điểm thấp</option>
                        </select>
                        <noscript><button class="btn btn-sm btn-outline-secondary" type="submit">Sắp xếp</button></noscript>
                    </form>
                </div>
            <?php endif; ?>
            <?php if ($reviews): ?>
                <div class="review-list">
                    <?php foreach ($reviews as $review): ?>
                        <?php
                        $reviewerName = (string) ($review['full_name'] ?? 'Khách hàng');
                        $reviewerInitial = function_exists('mb_substr') ? mb_substr($reviewerName, 0, 1, 'UTF-8') : substr($reviewerName, 0, 1);
                        $reviewRating = (int) ($review['rating'] ?? 0);
                        ?>
                        <article class="review-item">
                            <div class="review-heading">
                                <div class="review-author">
                                    <span class="review-avatar" aria-hidden="true"><?= e($reviewerInitial) ?></span>
                                    <div class="review-author-info">
                                        <strong><?= e($reviewerName) ?></strong>
                                        <span class="review-purchased-badge">✓ Đã mua hàng</span>
                                    </div>
                                </div>
                                <span class="review-item-stars" aria-label="<?= $reviewRating ?> sao"><?= str_repeat('★', $reviewRating) ?><?= str_repeat('☆', 5 - $reviewRating) ?></span>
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
                            <small><?= e(!empty($review['created_at']) ? date('d/m/Y', strtotime((string) $review['created_at'])) : '') ?></small>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($reviewTotal > 0): ?>
                <div class="muted-panel">Không có đánh giá <?= (int) $reviewStars ?> sao nào. <a href="<?= e($reviewUrl(0, $reviewSort)) ?>">Xem tất cả đánh giá</a>.</div>
            <?php else: ?>
                <div class="muted-panel">Chưa có đánh giá được duyệt cho truyện này.</div>
            <?php endif; ?>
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
        <section class="qa-section" id="qa" style="margin-top:28px">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">HỎI ĐÁP</span>
                    <h2>Hỏi về sản phẩm</h2>
                    <p>Bạn có thắc mắc về ấn bản, tình trạng, nội dung? Hãy đặt câu hỏi cho shop.</p>
                </div>
            </div>

            <?php if (!empty($productQuestions)): ?>
                <div class="qa-list" style="display:flex;flex-direction:column;gap:14px;margin-bottom:18px">
                    <?php foreach ($productQuestions as $q): ?>
                        <article class="qa-item" style="padding:14px 16px;border:1px solid #e9e9e9;border-radius:10px;background:#fff">
                            <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
                                <strong><?= e($q['asker_name']) ?></strong>
                                <small style="color:#777"><?= e($q['created_at']) ?></small>
                            </div>
                            <p style="margin:8px 0 0"><span style="color:#c0392b;font-weight:600">Hỏi:</span> <?= nl2br(e($q['question'])) ?></p>
                            <?php if (!empty($q['answer'])): ?>
                                <div style="margin-top:10px;padding:10px 12px;background:#f6fbf7;border-left:3px solid #2e7d32;border-radius:6px">
                                    <p style="margin:0"><span style="color:#2e7d32;font-weight:600">Shop trả lời:</span> <?= nl2br(e($q['answer'])) ?></p>
                                    <?php if (!empty($q['answered_at'])): ?><small style="color:#777">Lúc <?= e($q['answered_at']) ?></small><?php endif; ?>
                                </div>
                            <?php elseif (($q['status'] ?? '') === 'pending'): ?>
                                <p style="margin:8px 0 0;color:#888;font-size:13px"><em>Câu hỏi của bạn đang chờ shop phản hồi.</em></p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="muted-panel" style="margin-bottom:16px">Chưa có câu hỏi nào. Hãy là người đầu tiên đặt câu hỏi!</div>
            <?php endif; ?>

            <form class="qa-form" action="<?= e(url('product/question')) ?>" method="post" style="padding:16px;border:1px solid #e9e9e9;border-radius:10px;background:#fafafa">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <input type="hidden" name="return_url" value="<?= e($_SERVER['REQUEST_URI'] ?? product_url($product)) ?>#qa">
                <h3 style="margin:0 0 12px;font-size:18px">Đặt câu hỏi</h3>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label" for="qa-name">Tên của bạn</label>
                        <input class="form-control" id="qa-name" name="asker_name" maxlength="150" required value="<?= e($_SESSION['user']['name'] ?? '') ?>" placeholder="Nguyễn Văn A">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="qa-email">Email (để nhận phản hồi, không bắt buộc)</label>
                        <input class="form-control" id="qa-email" name="asker_email" type="email" maxlength="190" value="<?= e($_SESSION['user']['email'] ?? '') ?>" placeholder="email@example.com">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="qa-question">Câu hỏi</label>
                    <textarea class="form-control" id="qa-question" name="question" rows="3" required minlength="5" maxlength="2000" placeholder="Ví dụ: Truyện này là bản bìa mềm hay bìa cứng vậy shop?"></textarea>
                </div>
                <button class="btn btn-primary" type="submit">Gửi câu hỏi</button>
            </form>
        </section>
        <?php if ($related): ?>
            <section class="related-section">
                <div class="section-heading"><div><span class="eyebrow">CÓ THỂ BẠN SẼ THÍCH</span><h2>Truyện liên quan</h2><p>Cùng danh mục, tác giả hoặc thể loại với truyện bạn đang xem.</p></div></div>
                <div class="product-grid"><?php foreach ($related as $product): require PATH_VIEW . 'components/product-card.php'; endforeach; ?></div>
            </section>
        <?php endif; ?>
        <?php if (!empty($recentlyViewed)): ?>
            <section class="related-section recently-viewed-section">
                <div class="section-heading">
                    <div><span class="eyebrow">TIẾP TỤC KHÁM PHÁ</span><h2>Đã xem gần đây</h2><p>Những cuốn truyện bạn vừa xem qua.</p></div>
                    <a class="text-link" href="<?= e(url('recently-viewed/clear')) ?>">Xóa lịch sử</a>
                </div>
                <div class="product-grid"><?php foreach ($recentlyViewed as $product): require PATH_VIEW . 'components/product-card.php'; endforeach; ?></div>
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
