<?php

/**
 * Thông báo dành riêng cho từng khách hàng (ví dụ: trạng thái đơn hàng).
 * Tách khỏi bảng notifications vốn dùng cho thông báo chung của cửa hàng.
 */
class UserNotificationModel extends BaseModel
{
    private static $tableEnsured = false;

    public function ensureTable()
    {
        if (self::$tableEnsured) {
            return;
        }

        $this->execute(
            "CREATE TABLE IF NOT EXISTS user_notifications (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                user_id BIGINT UNSIGNED NOT NULL,
                order_id BIGINT UNSIGNED NULL,
                type VARCHAR(40) NOT NULL DEFAULT 'order_status',
                title VARCHAR(180) NOT NULL,
                message TEXT NULL,
                link_url VARCHAR(500) NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_user_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_user_notifications_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
                INDEX idx_user_notifications_user (user_id, is_read, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        self::$tableEnsured = true;
    }

    /**
     * Nhãn trạng thái dùng chung cho thông báo và giao diện.
     */
    public static function statusLabels()
    {
        return [
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Chờ lấy hàng',
            'picked_up' => 'Lấy hàng thành công',
            'shipping' => 'Đang giao',
            'completed' => 'Hoàn tất',
            'cancelled' => 'Đã hủy',
        ];
    }

    public function create($userId, $orderId, $title, $message, $type = 'order_status', $linkUrl = null)
    {
        $this->ensureTable();

        $this->execute(
            "INSERT INTO user_notifications
                (user_id, order_id, type, title, message, link_url, is_read, created_at)
             VALUES
                (:user_id, :order_id, :type, :title, :message, :link_url, 0, NOW())",
            [
                'user_id' => (int) $userId,
                'order_id' => $orderId ? (int) $orderId : null,
                'type' => limit_text((string) $type, 40),
                'title' => limit_text((string) $title, 180),
                'message' => $message === null ? null : limit_text((string) $message, 2000),
                'link_url' => $linkUrl === null ? null : limit_text((string) $linkUrl, 500),
            ]
        );

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Tạo thông báo gắn với một đơn hàng, bỏ qua nếu đơn của khách vãng lai.
     */
    public function createForOrder($orderId, $title, $message, $type = 'order_status', $linkUrl = null)
    {
        $order = $this->execute(
            'SELECT id, user_id FROM orders WHERE id = :id LIMIT 1',
            ['id' => (int) $orderId]
        )->fetch();

        if (!$order || empty($order['user_id'])) {
            return false;
        }

        return $this->create(
            (int) $order['user_id'],
            (int) $order['id'],
            $title,
            $message,
            $type,
            $linkUrl
        ) !== 0;
    }

    public function createForOrderStatus($orderId, $oldStatus, $newStatus)
    {
        $labels = self::statusLabels();
        $newLabel = $labels[$newStatus] ?? (string) $newStatus;
        $oldLabel = $labels[$oldStatus] ?? (string) $oldStatus;

        return $this->createForOrder(
            (int) $orderId,
            'Đơn hàng #' . (int) $orderId . ': ' . $newLabel,
            $oldStatus !== '' && $oldLabel !== $newLabel
                ? 'Trạng thái đơn hàng đã chuyển từ “' . $oldLabel . '” sang “' . $newLabel . '”.'
                : 'Đơn hàng của bạn vừa được cập nhật trạng thái: ' . $newLabel . '.',
            'order_status',
            url('account?tab=orders&order=' . (int) $orderId)
        );
    }

    public function createForPaymentSuccess($orderId, $reference = '')
    {
        $order = $this->execute(
            'SELECT id, user_id, total_amount FROM orders WHERE id = :id LIMIT 1',
            ['id' => (int) $orderId]
        )->fetch();

        if (!$order || empty($order['user_id'])) {
            return false;
        }

        $message = 'Đã ghi nhận thanh toán '
            . number_format((float) $order['total_amount'], 0, ',', '.') . '₫';
        if ($reference !== '') {
            $message .= ' (mã giao dịch: ' . $reference . ')';
        }
        $message .= ' cho đơn hàng #' . (int) $order['id'] . '.';

        return $this->create(
            (int) $order['user_id'],
            (int) $order['id'],
            'Thanh toán đơn hàng #' . (int) $order['id'] . ' thành công',
            $message,
            'payment',
            url('account?tab=orders&order=' . (int) $order['id'])
        ) !== 0;
    }

    public function createForReturnDecision($orderId, $status)
    {
        $approved = $status === 'approved';
        $message = $approved
            ? 'Yêu cầu trả hàng của đơn #' . (int) $orderId . ' đã được chấp nhận. Cửa hàng sẽ liên hệ để hoàn tất hoàn tiền.'
            : 'Yêu cầu trả hàng của đơn #' . (int) $orderId . ' đã bị từ chối. Vui lòng xem chi tiết đơn hàng để biết thêm.';

        return $this->createForOrder(
            (int) $orderId,
            $approved ? 'Yêu cầu trả hàng được chấp nhận' : 'Yêu cầu trả hàng bị từ chối',
            $message,
            'return',
            url('account?tab=orders&order=' . (int) $orderId)
        );
    }

    public function listForUser($userId, $limit = 30)
    {
        $this->ensureTable();
        $limit = max(1, min(100, (int) $limit));

        return $this->execute(
            "SELECT id, order_id, type, title, message, link_url, is_read, created_at
             FROM user_notifications
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT " . $limit,
            ['user_id' => (int) $userId]
        )->fetchAll();
    }

    public function unreadCount($userId)
    {
        $this->ensureTable();

        return (int) $this->execute(
            'SELECT COUNT(*) FROM user_notifications WHERE user_id = :user_id AND is_read = 0',
            ['user_id' => (int) $userId]
        )->fetchColumn();
    }

    public function markAllRead($userId)
    {
        $this->ensureTable();

        return $this->execute(
            'UPDATE user_notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0',
            ['user_id' => (int) $userId]
        )->rowCount();
    }
}
