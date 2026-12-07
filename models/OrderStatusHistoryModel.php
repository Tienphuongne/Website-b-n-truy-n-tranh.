<?php

/**
 * Lịch sử chuyển trạng thái đơn hàng: phục vụ timeline cho admin và khách.
 */
class OrderStatusHistoryModel extends BaseModel
{
    private static $tableEnsured = false;

    public function ensureTable()
    {
        if (self::$tableEnsured) {
            return;
        }

        $this->execute(
            "CREATE TABLE IF NOT EXISTS order_status_history (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                old_status VARCHAR(30) NULL,
                new_status VARCHAR(30) NOT NULL,
                actor VARCHAR(120) NOT NULL DEFAULT 'Hệ thống',
                note VARCHAR(1000) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT fk_order_status_history_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                INDEX idx_order_status_history_order (order_id, created_at, id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        self::$tableEnsured = true;
    }

    public function add($orderId, $newStatus, $oldStatus = '', $actor = 'Hệ thống', $note = '')
    {
        $newStatus = (string) $newStatus;
        if ($newStatus === '') {
            return false;
        }

        $this->ensureTable();
        $oldStatus = trim((string) $oldStatus);
        $this->execute(
            "INSERT INTO order_status_history
                (order_id, old_status, new_status, actor, note, created_at)
             VALUES
                (:order_id, :old_status, :new_status, :actor, :note, NOW())",
            [
                'order_id' => (int) $orderId,
                'old_status' => $oldStatus !== '' ? limit_text($oldStatus, 30) : null,
                'new_status' => limit_text($newStatus, 30),
                'actor' => limit_text(trim((string) $actor) !== '' ? trim((string) $actor) : 'Hệ thống', 120),
                'note' => trim((string) $note) !== '' ? limit_text(trim((string) $note), 1000) : null,
            ]
        );

        return true;
    }

    public function forOrder($orderId, $limit = 40)
    {
        $this->ensureTable();
        $limit = max(1, min(100, (int) $limit));

        return $this->execute(
            "SELECT id, old_status, new_status, actor, note, created_at
             FROM order_status_history
             WHERE order_id = :order_id
             ORDER BY created_at DESC, id DESC
             LIMIT " . $limit,
            ['order_id' => (int) $orderId]
        )->fetchAll();
    }

    /**
     * Lấy lịch sử của nhiều đơn trong một truy vấn, nhóm theo order_id.
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function forOrders(array $orderIds, $perOrder = 40)
    {
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static function ($id) {
            return $id > 0;
        })));
        if (!$orderIds) {
            return [];
        }

        $this->ensureTable();
        $perOrder = max(1, min(100, (int) $perOrder));
        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
        $rows = $this->execute(
            "SELECT id, order_id, old_status, new_status, actor, note, created_at
             FROM order_status_history
             WHERE order_id IN ($placeholders)
             ORDER BY order_id, created_at DESC, id DESC",
            $orderIds
        )->fetchAll();

        $grouped = [];
        $seen = [];
        foreach ($rows as $row) {
            $orderId = (int) $row['order_id'];
            if (($seen[$orderId] ?? 0) >= $perOrder) {
                continue;
            }
            $seen[$orderId] = ($seen[$orderId] ?? 0) + 1;
            $grouped[$orderId][] = $row;
        }

        return $grouped;
    }

    /**
     * Tạo mốc ban đầu cho các đơn cũ chưa có lịch sử.
     */
    public function seedForOrder($orderId, $status, $createdAt = null)
    {
        $status = trim((string) $status);
        if ($status === '') {
            return false;
        }

        $this->ensureTable();
        $existing = $this->execute(
            'SELECT id FROM order_status_history WHERE order_id = :order_id LIMIT 1',
            ['order_id' => (int) $orderId]
        )->fetch();
        if ($existing) {
            return false;
        }

        $createdAt = trim((string) $createdAt);
        $this->execute(
            "INSERT INTO order_status_history
                (order_id, old_status, new_status, actor, note, created_at)
             VALUES
                (:order_id, NULL, :new_status, 'Hệ thống', :note, " . ($createdAt !== '' ? ':created_at' : 'NOW()') . ")",
            array_filter([
                'order_id' => (int) $orderId,
                'new_status' => limit_text($status, 30),
                'note' => 'Mốc khởi tạo cho đơn hàng đã có trước khi lưu lịch sử trạng thái.',
                'created_at' => $createdAt !== '' ? limit_text($createdAt, 19) : null,
            ], static function ($value, $key) use ($createdAt) {
                return $key !== 'created_at' || $createdAt !== '';
            }, ARRAY_FILTER_USE_BOTH)
        );

        return true;
    }
}
