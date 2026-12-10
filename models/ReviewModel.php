<?php

class ReviewModel extends BaseModel
{
    private static $mediaTableEnsured = false;

    private function ensureMediaTable()
    {
        if (self::$mediaTableEnsured) {
            return;
        }

        $this->execute(
            "CREATE TABLE IF NOT EXISTS review_media (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                review_id BIGINT UNSIGNED NOT NULL,
                media_type ENUM('image', 'video') NOT NULL,
                file_path VARCHAR(255) NOT NULL,
                CONSTRAINT fk_review_media_review FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
                INDEX idx_review_media_review (review_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        self::$mediaTableEnsured = true;
    }

    public function getApprovedForProduct($productId)
    {
        $reviews = $this->execute(
            "SELECT r.id, r.rating, r.content, r.created_at, u.full_name
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.product_id = :product_id AND r.status = 'approved'
             ORDER BY r.created_at DESC",
            ['product_id' => (int) $productId]
        )->fetchAll();

        return $this->attachMedia($reviews);
    }

    public function getCompletedOrderIdForUserProduct($userId, $email, $productId)
    {
        return $this->execute(
            "SELECT o.id
             FROM orders o
             INNER JOIN order_details od ON od.order_id = o.id
             WHERE od.product_id = :product_id
               AND o.status = 'completed'
               AND (o.user_id = :user_id OR (o.user_id IS NULL AND LOWER(o.email) = LOWER(:email)))
             ORDER BY o.created_at DESC, o.id DESC
             LIMIT 1",
            [
                'product_id' => (int) $productId,
                'user_id' => (int) $userId,
                'email' => (string) $email,
            ]
        )->fetchColumn() ?: null;
    }

    public function createForCompletedOrder($orderId, $productId, $userId, $email, $rating, $content, array $media)
    {
        if ($rating < 1 || $rating > 5 || count($media) > 5) {
            throw new DomainException('Thông tin đánh giá không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $orderedProduct = $this->execute(
                "SELECT o.id
                 FROM orders o
                 INNER JOIN order_details od ON od.order_id = o.id
                 WHERE o.id = :order_id
                   AND od.product_id = :product_id
                   AND o.status = 'completed'
                   AND (o.user_id = :user_id OR (o.user_id IS NULL AND o.email = :email))
                 LIMIT 1
                 FOR UPDATE",
                [
                    'order_id' => (int) $orderId,
                    'product_id' => (int) $productId,
                    'user_id' => (int) $userId,
                    'email' => (string) $email,
                ]
            )->fetch();
            if (!$orderedProduct) {
                throw new DomainException('Chỉ có thể đánh giá sản phẩm trong đơn hàng đã hoàn tất của bạn.');
            }

            $existingReview = $this->execute(
                'SELECT id, status FROM reviews
                 WHERE product_id = :product_id AND user_id = :user_id
                 LIMIT 1 FOR UPDATE',
                ['product_id' => (int) $productId, 'user_id' => (int) $userId]
            )->fetch();
            if ($existingReview && $existingReview['status'] === 'approved') {
                throw new DomainException('Bạn đã có đánh giá được duyệt cho truyện này.');
            }

            if ($existingReview) {
                $reviewId = (int) $existingReview['id'];
                $this->execute(
                    "UPDATE reviews
                     SET rating = :rating, content = :content, status = 'pending', created_at = NOW()
                     WHERE id = :id",
                    [
                        'rating' => (int) $rating,
                        'content' => $content,
                        'id' => $reviewId,
                    ]
                );
            } else {
                $this->execute(
                    "INSERT INTO reviews (product_id, user_id, rating, content, status, created_at)
                     VALUES (:product_id, :user_id, :rating, :content, 'pending', NOW())",
                    [
                        'product_id' => (int) $productId,
                        'user_id' => (int) $userId,
                        'rating' => (int) $rating,
                        'content' => $content,
                    ]
                );
                $reviewId = (int) $this->pdo->lastInsertId();
            }

            if ($media) {
                $this->ensureMediaTable();
                $mediaStatement = $this->pdo->prepare(
                    'INSERT INTO review_media (review_id, media_type, file_path)
                     VALUES (:review_id, :media_type, :file_path)'
                );
                foreach ($media as $item) {
                    $mediaStatement->execute([
                        'review_id' => $reviewId,
                        'media_type' => $item['media_type'],
                        'file_path' => $item['file_path'],
                    ]);
                }
            }

            $this->pdo->commit();

            return $reviewId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function getForUserProduct($userId, $productId)
    {
        $review = $this->getSummaryForUserProduct($userId, $productId);

        if ($review) {
            $review['media'] = $this->getMediaForReview((int) $review['id']);
        }

        return $review;
    }

    public function getSummaryForUserProduct($userId, $productId)
    {
        $review = $this->execute(
            'SELECT id, rating, content, status, created_at
             FROM reviews
             WHERE user_id = :user_id AND product_id = :product_id
             LIMIT 1',
            ['user_id' => (int) $userId, 'product_id' => (int) $productId]
        )->fetch();

        return $review;
    }

    private function attachMedia(array $reviews)
    {
        if (!$reviews) {
            return $reviews;
        }

        try {
            $this->ensureMediaTable();
            $ids = array_map(static function ($review) {
                return (int) $review['id'];
            }, $reviews);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $media = $this->pdo->prepare(
                "SELECT review_id, media_type, file_path
                 FROM review_media
                 WHERE review_id IN ($placeholders)
                 ORDER BY id"
            );
            $media->execute($ids);

            $mediaByReview = [];
            foreach ($media->fetchAll() as $item) {
                $mediaByReview[(int) $item['review_id']][] = $item;
            }
            foreach ($reviews as &$review) {
                $review['media'] = $mediaByReview[(int) $review['id']] ?? [];
            }
            unset($review);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            foreach ($reviews as &$review) {
                $review['media'] = $review['media'] ?? [];
            }
            unset($review);
        }

        return $reviews;
    }

    private function getMediaForReview($reviewId)
    {
        try {
            $this->ensureMediaTable();
            return $this->execute(
                'SELECT media_type, file_path FROM review_media
                 WHERE review_id = :review_id ORDER BY id',
                ['review_id' => (int) $reviewId]
            )->fetchAll();
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            return [];
        }
    }

    /**
     * Danh sách đánh giá cho trang quản trị: kèm sản phẩm, người đánh giá,
     * media và trạng thái "đã mua" để duyệt nhanh.
     */
    public function getAdminReviews(array $filters = [])
    {
        $where = [];
        $params = [];

        $status = (string) ($filters['status'] ?? 'pending');
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $where[] = 'r.status = :status';
            $params['status'] = $status;
        }

        $rating = (int) ($filters['rating'] ?? 0);
        if ($rating >= 1 && $rating <= 5) {
            $where[] = 'r.rating = :rating';
            $params['rating'] = $rating;
        }

        $keyword = trim((string) ($filters['q'] ?? ''));
        if ($keyword !== '') {
            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);
            $where[] = "(p.name LIKE :keyword OR u.full_name LIKE :keyword OR COALESCE(r.content, '') LIKE :keyword)";
            $params['keyword'] = '%' . $escaped . '%';
        }

        $reviews = $this->execute(
            "SELECT r.id, r.product_id, r.rating, r.content, r.status, r.created_at,
                    p.name AS product_name, p.slug AS product_slug,
                    u.full_name AS reviewer_name, u.email AS reviewer_email,
                    CASE WHEN EXISTS (
                        SELECT 1
                        FROM order_details od
                        INNER JOIN orders o ON o.id = od.order_id
                        WHERE od.product_id = r.product_id
                          AND o.status = 'completed'
                          AND (o.user_id = r.user_id
                               OR (o.user_id IS NULL AND LOWER(o.email) = LOWER(u.email)))
                    ) THEN 1 ELSE 0 END AS verified_purchase
             FROM reviews r
             INNER JOIN products p ON p.id = r.product_id
             INNER JOIN users u ON u.id = r.user_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . " ORDER BY (r.status = 'pending') DESC, r.created_at DESC, r.id DESC
                LIMIT 200",
            $params
        )->fetchAll();

        return $this->attachMedia($reviews);
    }

    /**
     * Thống kê tổng quan đánh giá cho trang quản trị.
     */
    public function getAdminStats()
    {
        $rows = $this->execute(
            'SELECT rating, status, COUNT(*) AS total FROM reviews GROUP BY rating, status'
        )->fetchAll();

        $stats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'sum' => 0,
            'average' => 0.0,
            'stars' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
        ];
        foreach ($rows as $row) {
            $count = (int) $row['total'];
            $rating = (int) $row['rating'];
            $status = (string) $row['status'];
            $stats['total'] += $count;
            if (isset($stats[$status])) {
                $stats[$status] += $count;
            }
            if ($rating >= 1 && $rating <= 5) {
                $stats['stars'][$rating] += $count;
                $stats['sum'] += $rating * $count;
            }
        }
        $stats['average'] = $stats['total'] > 0 ? $stats['sum'] / $stats['total'] : 0.0;
        unset($stats['sum']);

        return $stats;
    }

    /**
     * Kiểm tra đánh giá thuộc về khách đã có đơn hoàn tất với sản phẩm này.
     */
    public function hasCompletedPurchase($reviewId)
    {
        return (bool) $this->execute(
            "SELECT 1
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             INNER JOIN order_details od ON od.product_id = r.product_id
             INNER JOIN orders o ON o.id = od.order_id
             WHERE r.id = :review_id
               AND o.status = 'completed'
               AND (o.user_id = r.user_id
                    OR (o.user_id IS NULL AND LOWER(o.email) = LOWER(u.email)))
             LIMIT 1",
            ['review_id' => (int) $reviewId]
        )->fetchColumn();
    }

    public function setStatus($reviewId, $status)
    {
        if (!in_array($status, ['pending', 'approved', 'rejected'], true)) {
            throw new DomainException('Trạng thái đánh giá không hợp lệ.');
        }
        if ($status === 'approved' && !$this->hasCompletedPurchase($reviewId)) {
            throw new DomainException('Chỉ duyệt đánh giá của khách hàng có đơn hàng hoàn tất với truyện này.');
        }

        $this->execute(
            'UPDATE reviews SET status = :status WHERE id = :id',
            ['status' => $status, 'id' => (int) $reviewId]
        );
    }

    public function deleteById($reviewId)
    {
        $this->execute('DELETE FROM reviews WHERE id = :id', ['id' => (int) $reviewId]);
    }
}
