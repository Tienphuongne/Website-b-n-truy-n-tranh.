<?php

class StockNotificationModel extends BaseModel
{
    private static $ensured = false;

    public function ensureTable()
    {
        if (self::$ensured) {
            return;
        }
        $this->execute(
            "CREATE TABLE IF NOT EXISTS stock_notifications (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                product_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NULL,
                email VARCHAR(190) NOT NULL,
                status ENUM('pending', 'notified', 'cancelled') NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                notified_at DATETIME NULL,
                CONSTRAINT fk_stock_notifications_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                CONSTRAINT fk_stock_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                UNIQUE KEY uq_stock_notifications_product_email (product_id, email, status),
                INDEX idx_stock_notifications_product_status (product_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        self::$ensured = true;
    }

    public function subscribe($productId, $email, $userId = null)
    {
        $this->ensureTable();
        $email = strtolower(trim((string) $email));
        $productId = (int) $productId;
        $userId = $userId ? (int) $userId : null;

        if ($productId <= 0 || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Email không hợp lệ.');
        }

        $product = $this->execute(
            "SELECT id, name, stock_quantity, status FROM products WHERE id = :id LIMIT 1",
            ['id' => $productId]
        )->fetch();
        if (!$product || $product['status'] !== 'active') {
            throw new DomainException('Sản phẩm không tồn tại.');
        }
        if ((int) $product['stock_quantity'] > 0) {
            throw new DomainException('Sản phẩm hiện đang còn hàng, bạn có thể đặt mua ngay.');
        }

        $existing = $this->execute(
            "SELECT id FROM stock_notifications WHERE product_id = :pid AND email = :email AND status = 'pending' LIMIT 1",
            ['pid' => $productId, 'email' => $email]
        )->fetch();
        if ($existing) {
            return false; // already subscribed
        }

        $this->execute(
            "INSERT INTO stock_notifications (product_id, user_id, email, status, created_at)
             VALUES (:pid, :uid, :email, 'pending', NOW())",
            ['pid' => $productId, 'uid' => $userId, 'email' => $email]
        );
        return true;
    }

    public function isSubscribed($productId, $email)
    {
        $this->ensureTable();
        $email = strtolower(trim((string) $email));
        if ($email === '') return false;
        return (bool) $this->execute(
            "SELECT 1 FROM stock_notifications WHERE product_id = :pid AND email = :email AND status = 'pending' LIMIT 1",
            ['pid' => (int) $productId, 'email' => $email]
        )->fetchColumn();
    }

    public function notifyForProduct($productId)
    {
        $this->ensureTable();
        $productId = (int) $productId;
        $product = $this->execute(
            "SELECT id, name, slug, stock_quantity, status, cover_image, sale_price FROM products WHERE id = :id LIMIT 1",
            ['id' => $productId]
        )->fetch();
        if (!$product || $product['status'] !== 'active' || (int) $product['stock_quantity'] <= 0) {
            return 0;
        }

        $subs = $this->execute(
            "SELECT id, user_id, email FROM stock_notifications WHERE product_id = :pid AND status = 'pending'",
            ['pid' => $productId]
        )->fetchAll();
        if (!$subs) return 0;

        $productUrl = product_url($product);
        $count = 0;
        foreach ($subs as $sub) {
            try {
                $subject = 'Sản phẩm đã có hàng: ' . $product['name'];
                $html = '<div style="font-family:Arial,sans-serif;max-width:640px;margin:0 auto;color:#1f2937">'
                    . '<h2 style="margin-bottom:8px">Tin vui! Sản phẩm bạn quan tâm đã có hàng</h2>'
                    . '<p><strong>' . e($product['name']) . '</strong> hiện đã có trở lại tại cửa hàng.</p>'
                    . '<p>Giá: <strong>' . number_format((float) $product['sale_price'], 0, ',', '.') . '₫</strong></p>'
                    . '<p><a href="' . e($productUrl) . '" style="display:inline-block;padding:10px 16px;background:#c0392b;color:#fff;text-decoration:none;border-radius:6px">Xem sản phẩm</a></p>'
                    . '<p style="color:#6b7280;font-size:13px">Bạn nhận email này vì đã đăng ký nhận thông báo khi có hàng.</p>'
                    . '</div>';
                MailService::send($sub['email'], $subject, $html, 'stock_notification');

                if (!empty($sub['user_id'])) {
                    try {
                        (new UserNotificationModel())->create(
                            (int) $sub['user_id'],
                            null,
                            'Đã có hàng: ' . $product['name'],
                            'Sản phẩm "' . $product['name'] . '" bạn theo dõi đã có hàng trở lại. Đặt mua ngay trước khi hết!',
                            'stock',
                            $productUrl
                        );
                    } catch (Throwable $e) {
                        error_log($e->getMessage());
                    }
                }

                $this->execute(
                    "UPDATE stock_notifications SET status = 'notified', notified_at = NOW() WHERE id = :id",
                    ['id' => (int) $sub['id']]
                );
                $count++;
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
        return $count;
    }
}
