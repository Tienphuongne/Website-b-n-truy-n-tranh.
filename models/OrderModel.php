<?php

class OrderModel extends BaseModel
{
    public function ensureReturnWorkflow()
    {
        $this->execute(
            "CREATE TABLE IF NOT EXISTS return_requests (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                reason VARCHAR(40) NOT NULL,
                description TEXT NULL,
                status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                reviewed_at DATETIME NULL,
                CONSTRAINT fk_return_requests_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                INDEX idx_return_requests_status_created (status, created_at),
                INDEX idx_return_requests_order (order_id)
            ) ENGINE=InnoDB"
        );

        $this->execute(
            "CREATE TABLE IF NOT EXISTS return_request_media (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                request_id BIGINT UNSIGNED NOT NULL,
                media_type ENUM('image', 'video') NOT NULL,
                file_path VARCHAR(500) NOT NULL,
                CONSTRAINT fk_return_request_media_request FOREIGN KEY (request_id) REFERENCES return_requests(id) ON DELETE CASCADE,
                INDEX idx_return_request_media_request (request_id)
            ) ENGINE=InnoDB"
        );
    }

    public function ensureCancellationWorkflow()
    {
        $this->execute(
            "CREATE TABLE IF NOT EXISTS cancellation_requests (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id BIGINT UNSIGNED NOT NULL,
                reason VARCHAR(40) NOT NULL,
                description TEXT NULL,
                status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                reviewed_at DATETIME NULL,
                CONSTRAINT fk_cancellation_requests_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
                INDEX idx_cancellation_requests_status_created (status, created_at),
                INDEX idx_cancellation_requests_order (order_id)
            ) ENGINE=InnoDB"
        );

        $this->ensureStatusEnum();
    }

    /**
     * Bảo đảm cột orders.status chứa đủ các trạng thái của luồng hiện tại.
     * Cần cho database cũ chỉ có enum pending/confirmed/shipping/completed/cancelled
     * (thiếu "picked_up"), tránh lỗi khi admin/khách cập nhật trạng thái.
     */
    public function ensureStatusEnum()
    {
        $column = $this->execute(
            "SELECT COLUMN_TYPE
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'orders'
               AND COLUMN_NAME = 'status'
             LIMIT 1"
        )->fetch();
        $columnType = (string) ($column['COLUMN_TYPE'] ?? '');
        if ($columnType === '') {
            return;
        }

        $required = ['pending', 'confirmed', 'picked_up', 'shipping', 'completed', 'cancelled'];
        foreach ($required as $status) {
            if (stripos($columnType, "'" . $status . "'") === false) {
                $this->execute(
                    "ALTER TABLE orders
                     MODIFY COLUMN status ENUM(
                         'pending',
                         'confirmed',
                         'picked_up',
                         'shipping',
                         'completed',
                         'cancelled'
                     ) NOT NULL DEFAULT 'pending'"
                );
                return;
            }
        }
    }

    public function ensureTrackingColumns()
    {
        $columns = $this->execute(
            "SELECT COLUMN_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'orders'
               AND COLUMN_NAME IN ('shipping_carrier', 'tracking_code')"
        )->fetchAll(PDO::FETCH_COLUMN);

        $existing = array_flip(array_map('strval', $columns));
        if (!isset($existing['shipping_carrier'])) {
            $this->execute("ALTER TABLE orders ADD COLUMN shipping_carrier VARCHAR(100) NULL AFTER shipping_method");
        }
        if (!isset($existing['tracking_code'])) {
            $this->execute("ALTER TABLE orders ADD COLUMN tracking_code VARCHAR(120) NULL AFTER shipping_carrier");
        }
    }

    public static function cancellationReasons()
    {
        return [
            'no_need' => 'Tôi không còn nhu cầu mua',
            'better_price' => 'Tôi tìm được giá bán tốt hơn',
            'wrong_order' => 'Tôi đặt nhầm sản phẩm hoặc số lượng',
            'shipping_address' => 'Tôi muốn thay đổi địa chỉ giao hàng',
            'payment_issue' => 'Có vấn đề về thanh toán',
            'other' => 'Lý do khác',
        ];
    }

    public static function returnReasons()
    {
        return [
            'defective' => 'Hàng bị lỗi',
            'damaged' => 'Hàng bị hỏng',
            'wrong_item' => 'Giao sai hàng',
            'missing_item' => 'Thiếu sản phẩm',
            'other' => 'Lý do khác',
        ];
    }

    public function createOrder(array $customer, array $cart, $paymentMethod, $shippingFee, $userId = null, $couponId = null, $shippingMethod = 'standard')
    {
        if (!in_array($shippingMethod, ['standard', 'express'], true)) {
            throw new DomainException('Phương thức vận chuyển không hợp lệ.');
        }
        $this->pdo->beginTransaction();

        try {
            $subtotal = 0;
            foreach ($cart as $item) {
                $subtotal += (float) $item['sale_price'] * (int) $item['quantity'];
            }
            $discount = 0;
            if ($couponId) {
                $coupon = $this->execute(
                    "SELECT * FROM coupons
                     WHERE id = :id
                       AND is_active = 1
                       AND (starts_at IS NULL OR starts_at <= NOW())
                       AND (ends_at IS NULL OR ends_at >= NOW())
                       AND (usage_limit IS NULL OR used_count < usage_limit)
                     FOR UPDATE",
                    ['id' => (int) $couponId]
                )->fetch();
                if (
                    !$coupon
                    || ($coupon['starts_at'] && strtotime($coupon['starts_at']) > time())
                    || ($coupon['ends_at'] && strtotime($coupon['ends_at']) < time())
                    || ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit'])
                    || $subtotal < (float) $coupon['minimum_order']
                ) {
                    throw new DomainException('Mã giảm giá không còn hiệu lực hoặc không đủ điều kiện.');
                }
                $rawDiscount = $coupon['discount_type'] === 'percent'
                    ? $subtotal * (float) $coupon['discount_value'] / 100
                    : (float) $coupon['discount_value'];
                $discount = min($subtotal, max(0, $rawDiscount));
            }

            $this->execute(
                "INSERT INTO orders
                 (user_id, customer_name, phone, email, city, district, address, note, payment_method, shipping_method, status, shipping_fee, coupon_id, discount_amount, created_at)
                 VALUES (:user_id, :name, :phone, :email, :city, :district, :address, :note, :payment_method, :shipping_method, 'pending', :shipping_fee, :coupon_id, :discount_amount, NOW())",
                [
                    'user_id' => $userId ? (int) $userId : null,
                    'name' => $customer['full_name'],
                    'phone' => $customer['phone'],
                    'email' => $customer['email'],
                    'city' => $customer['city'],
                    'district' => $customer['district'],
                    'address' => $customer['address'],
                    'note' => $customer['note'],
                    'payment_method' => $paymentMethod,
                    'shipping_method' => $shippingMethod,
                    'shipping_fee' => $shippingFee,
                    'coupon_id' => $couponId ? (int) $couponId : null,
                    'discount_amount' => $discount,
                ]
            );
            $orderId = (int) $this->pdo->lastInsertId();
            $details = $this->pdo->prepare(
                'INSERT INTO order_details (order_id, product_id, product_name, unit_price, quantity)
                 VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity)'
            );

            foreach ($cart as $item) {
                if ((int) $item['stock_quantity'] < (int) $item['quantity']) {
                    throw new DomainException('Số lượng trong kho không đủ cho sản phẩm: ' . $item['name']);
                }

                $details->execute([
                    'order_id' => $orderId,
                    'product_id' => (int) $item['id'],
                    'product_name' => $item['name'],
                    'unit_price' => $item['sale_price'],
                    'quantity' => (int) $item['quantity'],
                ]);
                $stockUpdate = $this->execute(
                    'UPDATE products SET stock_quantity = stock_quantity - :decrease,
                     sold_quantity = sold_quantity + :increase
                     WHERE id = :id AND stock_quantity >= :minimum',
                    [
                        'decrease' => (int) $item['quantity'],
                        'increase' => (int) $item['quantity'],
                        'minimum' => (int) $item['quantity'],
                        'id' => (int) $item['id'],
                    ]
                );
                if ($stockUpdate->rowCount() === 0) {
                    throw new DomainException('Số lượng trong kho không đủ cho sản phẩm: ' . $item['name']);
                }
            }

            $total = $subtotal + $shippingFee - $discount;
            $this->execute(
                'UPDATE orders SET total_amount = :total WHERE id = :id',
                ['total' => $total, 'id' => $orderId]
            );
            $this->execute(
                "INSERT INTO payments (order_id, method, amount, status, created_at)
                 VALUES (:order_id, :method, :amount, 'pending', NOW())",
                [
                    'order_id' => $orderId,
                    'method' => $paymentMethod,
                    'amount' => $total,
                ]
            );
            if ($couponId) {
                $this->execute(
                    'UPDATE coupons SET used_count = used_count + 1 WHERE id = :id',
                    ['id' => (int) $couponId]
                );
            }
            $this->pdo->commit();

            return $orderId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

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

    /**
     * Số giờ tối đa một đơn được phép dừng ở mỗi trạng thái trước khi
     * được xem là quá hạn xử lý. Đơn hoàn tất/đã hủy không tính.
     */
    public const OVERDUE_HOURS = [
        'pending' => 24,
        'confirmed' => 48,
        'picked_up' => 24,
        'shipping' => 72,
    ];

    public static function overdueThresholdHours($status)
    {
        return self::OVERDUE_HOURS[(string) $status] ?? null;
    }

    /**
     * Kiểm tra một đơn có đang quá hạn ở trạng thái hiện tại hay không.
     * Dùng thời gian của MySQL để tránh lệch múi giờ với PHP.
     *
     * @return array{threshold:int, hours:int}|null
     */
    public function getOverdueInfo($orderId)
    {
        (new OrderStatusHistoryModel())->ensureTable();
        $where = $this->overdueWhereSql();
        if ($where === '') {
            return null;
        }

        $row = $this->execute(
            "SELECT o.status,
                    TIMESTAMPDIFF(HOUR, COALESCE(h.last_at, o.created_at), NOW()) AS hours_in_status
             FROM orders o
             " . $this->overdueJoinSql() . "
             WHERE o.id = :id AND (" . $where . ")
             LIMIT 1",
            ['id' => (int) $orderId]
        )->fetch();
        if (!$row) {
            return null;
        }

        return [
            'threshold' => (int) self::overdueThresholdHours($row['status']),
            'hours' => (int) $row['hours_in_status'],
        ];
    }

    private function overdueJoinSql()
    {
        return "LEFT JOIN (
                    SELECT order_id, MAX(created_at) AS last_at
                    FROM order_status_history
                    GROUP BY order_id
                ) h ON h.order_id = o.id";
    }

    private function overdueWhereSql()
    {
        $conditions = [];
        foreach (self::OVERDUE_HOURS as $status => $hours) {
            $conditions[] = '(o.status = ' . $this->pdo->quote($status)
                . ' AND COALESCE(h.last_at, o.created_at) <= DATE_SUB(NOW(), INTERVAL '
                . (int) $hours . ' HOUR))';
        }

        return implode(' OR ', $conditions);
    }

    /**
     * Danh sách đơn đang quá hạn ở trạng thái hiện tại, cũ nhất trước.
     * Mốc thời gian lấy từ lần đổi trạng thái gần nhất, fallback ngày tạo đơn.
     */
    public function getOverdueOrders($limit = 100)
    {
        (new OrderStatusHistoryModel())->ensureTable();
        $limit = max(1, min(500, (int) $limit));
        $where = $this->overdueWhereSql();
        if ($where === '') {
            return [];
        }

        return $this->execute(
            "SELECT o.id, o.customer_name, o.total_amount, o.payment_method,
                    COALESCE(p.status, 'pending') AS payment_status,
                    o.status, o.created_at,
                    COALESCE(h.last_at, o.created_at) AS status_since,
                    TIMESTAMPDIFF(HOUR, COALESCE(h.last_at, o.created_at), NOW()) AS hours_in_status
             FROM orders o
             " . $this->overdueJoinSql() . "
             LEFT JOIN payments p ON p.id = (
                 SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id
             )
             WHERE " . $where . "
             ORDER BY status_since ASC, o.id ASC
             LIMIT " . $limit
        )->fetchAll();
    }

    public function countOverdueOrders()
    {
        (new OrderStatusHistoryModel())->ensureTable();
        $where = $this->overdueWhereSql();
        if ($where === '') {
            return 0;
        }

        return (int) $this->execute(
            "SELECT COUNT(*) FROM orders o " . $this->overdueJoinSql() . " WHERE " . $where
        )->fetchColumn();
    }

    public static function allowedNextStatuses($currentStatus)
    {
        // Luồng dễ quản lý:
        // Admin: Chờ xác nhận -> Chờ lấy hàng -> Đã lấy hàng -> Đang giao
        // Khách hàng: Đang giao/Đã lấy hàng -> xác nhận "Đã nhận hàng" (Hoàn tất)
        $map = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['picked_up', 'cancelled'],
            'picked_up' => ['shipping'],
            'shipping' => [],
            'completed' => [],
            'cancelled' => [],
        ];

        return $map[(string) $currentStatus] ?? [];
    }

    public function canTransition($from, $to)
    {
        return in_array((string) $to, self::allowedNextStatuses((string) $from), true);
    }

    public function logStatusChange($orderId, $fromStatus, $toStatus, $actor = 'Hệ thống', $note = '')
    {
        $fromStatus = (string) $fromStatus;
        $toStatus = (string) $toStatus;
        if ($fromStatus === $toStatus) {
            return;
        }

        $labels = self::statusLabels();
        $fromLabel = $labels[$fromStatus] ?? $fromStatus;
        $toLabel = $labels[$toStatus] ?? $toStatus;
        $actor = trim((string) $actor) !== '' ? trim((string) $actor) : 'Hệ thống';
        $message = '[' . date('d/m/Y H:i') . '] ' . $actor . ' đổi trạng thái: ' . $fromLabel . ' -> ' . $toLabel . '.';
        $note = trim((string) $note);
        if ($note !== '') {
            $message .= ' Ghi chú: ' . $note;
        }

        $this->appendAdminNote((int) $orderId, $message);
    }

    public function updateStatus($orderId, $status, $actor = 'Hệ thống', $note = '')
    {
        $this->ensureStatusEnum();

        $allowed = ['pending', 'confirmed', 'picked_up', 'shipping', 'completed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            throw new DomainException('Trạng thái đơn hàng không hợp lệ.');
        }

        $this->pdo->beginTransaction();

        try {
            $order = $this->execute(
                'SELECT id, status, coupon_id FROM orders WHERE id = :id FOR UPDATE',
                ['id' => (int) $orderId]
            )->fetch();

            if (!$order) {
                throw new DomainException('Không tìm thấy đơn hàng.');
            }
            if ($order['status'] === $status) {
                $this->pdo->commit();

                return $order['status'];
            }
            if ($order['status'] === 'cancelled') {
                throw new DomainException('Đơn hàng đã hủy không thể chuyển sang trạng thái khác.');
            }
            if (!$this->canTransition((string) $order['status'], $status)) {
                $labels = self::statusLabels();
                $fromLabel = $labels[$order['status']] ?? $order['status'];
                $toLabel = $labels[$status] ?? $status;
                $allowedNext = self::allowedNextStatuses((string) $order['status']);
                if (!$allowedNext) {
                    throw new DomainException('Đơn hàng ở trạng thái "' . $fromLabel . '" nên không thể chuyển tiếp.');
                }
                $allowedLabels = array_map(static function ($s) use ($labels) {
                    return $labels[$s] ?? $s;
                }, $allowedNext);
                throw new DomainException('Không thể chuyển từ "' . $fromLabel . '" sang "' . $toLabel . '". Bước tiếp theo hợp lệ: ' . implode(', ', $allowedLabels) . '.');
            }

            $this->execute(
                'UPDATE orders SET status = :status WHERE id = :id',
                ['status' => $status, 'id' => (int) $orderId]
            );

            if ($status === 'completed') {
                $this->execute(
                    "UPDATE payments SET status = 'paid', paid_at = NOW()
                     WHERE order_id = :id AND status IN ('pending', 'failed')",
                    ['id' => (int) $orderId]
                );
            }

            if ($status === 'cancelled') {
                $details = $this->execute(
                    'SELECT product_id, quantity FROM order_details
                     WHERE order_id = :id AND product_id IS NOT NULL',
                    ['id' => (int) $orderId]
                )->fetchAll();

                foreach ($details as $detail) {
                    $this->execute(
                        'UPDATE products
                         SET stock_quantity = stock_quantity + :increase,
                             sold_quantity = GREATEST(sold_quantity - :decrease, 0)
                         WHERE id = :id',
                        [
                            'increase' => (int) $detail['quantity'],
                            'decrease' => (int) $detail['quantity'],
                            'id' => (int) $detail['product_id'],
                        ]
                    );
                }

                $this->execute(
                    "UPDATE payments SET status = IF(status = 'paid', 'refunded', 'failed')
                     WHERE order_id = :id",
                    ['id' => (int) $orderId]
                );

                if (!empty($order['coupon_id'])) {
                    $this->execute(
                        'UPDATE coupons SET used_count = GREATEST(used_count - 1, 0) WHERE id = :id',
                        ['id' => (int) $order['coupon_id']]
                    );
                }
            }

            $this->pdo->commit();

            try {
                (new OrderStatusHistoryModel())->add(
                    (int) $orderId,
                    (string) $status,
                    (string) $order['status'],
                    (string) $actor,
                    (string) $note
                );
            } catch (Throwable $historyException) {
                error_log($historyException->getMessage());
            }

            try {
                (new UserNotificationModel())->createForOrderStatus(
                    (int) $orderId,
                    (string) $order['status'],
                    $status
                );
            } catch (Throwable $notificationException) {
                error_log($notificationException->getMessage());
            }

            return $order['status'];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function ensureAdminNoteColumn()
    {
        $column = $this->execute(
            "SELECT COLUMN_NAME
             FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'orders'
               AND COLUMN_NAME = 'admin_note'
             LIMIT 1"
        )->fetch();
        if (!$column) {
            $this->execute("ALTER TABLE orders ADD COLUMN admin_note TEXT NULL AFTER tracking_code");
        }
    }

    public function updateTracking($orderId, $carrier, $trackingCode, $adminNote = null)
    {
        $this->ensureTrackingColumns();
        $this->ensureAdminNoteColumn();
        $carrier = limit_text(trim((string) $carrier), 100);
        $trackingCode = limit_text(trim((string) $trackingCode), 120);
        $adminNote = $adminNote === null ? null : trim((string) $adminNote);

        $this->execute(
            'UPDATE orders
             SET shipping_carrier = :carrier,
                 tracking_code = :tracking_code,
                 admin_note = :admin_note
             WHERE id = :id',
            [
                'carrier' => $carrier !== '' ? $carrier : null,
                'tracking_code' => $trackingCode !== '' ? $trackingCode : null,
                'admin_note' => ($adminNote !== null && $adminNote !== '') ? $adminNote : null,
                'id' => (int) $orderId,
            ]
        );
    }

    public function appendAdminNote($orderId, $note)
    {
        $this->ensureAdminNoteColumn();
        $note = trim((string) $note);
        if ($note === '') {
            return;
        }
        $order = $this->execute('SELECT admin_note FROM orders WHERE id = :id LIMIT 1', ['id' => (int) $orderId])->fetch();
        if (!$order) {
            return;
        }
        $existing = trim((string) ($order['admin_note'] ?? ''));
        $merged = $existing === '' ? $note : ($existing . "\n" . $note);
        $this->execute('UPDATE orders SET admin_note = :note WHERE id = :id', [
            'note' => $merged,
            'id' => (int) $orderId,
        ]);
    }

    /**
     * Tra cứu đơn cho khách vãng lai: cần mã đơn VÀ email hoặc số điện thoại
     * trùng với thông tin đã đặt. Chỉ trả về các trường cần thiết cho hỗ trợ.
     */
    public function findForSupport($orderId, $email = '', $phone = '')
    {
        $this->ensureTrackingColumns();
        $orderId = (int) $orderId;
        $email = trim((string) $email);
        $phone = preg_replace('/\D+/', '', (string) $phone) ?: '';
        if ($orderId <= 0 || ($email === '' && $phone === '')) {
            return null;
        }

        $matches = [];
        $params = ['id' => $orderId];
        if ($email !== '') {
            $matches[] = 'LOWER(o.email) = :email';
            $params['email'] = mb_strtolower($email);
        }
        if ($phone !== '') {
            $matches[] = "REPLACE(REPLACE(REPLACE(o.phone, ' ', ''), '-', ''), '.', '') = :phone";
            $params['phone'] = $phone;
        }

        $order = $this->execute(
            "SELECT o.id, o.customer_name, o.status, o.created_at, o.total_amount,
                    o.payment_method, o.shipping_fee, o.discount_amount, o.city,
                    o.shipping_carrier, o.tracking_code,
                    (SELECT COUNT(*) FROM order_details od WHERE od.order_id = o.id) AS item_count
             FROM orders o
             WHERE o.id = :id AND (" . implode(' OR ', $matches) . ")
             LIMIT 1",
            $params
        )->fetch();

        if (!$order) {
            return null;
        }

        $items = $this->execute(
            'SELECT product_name, unit_price, quantity FROM order_details WHERE order_id = :id ORDER BY id',
            ['id' => $orderId]
        )->fetchAll();

        return ['order' => $order, 'items' => $items];
    }

    public function getSavedAddresses($userId)
    {
        $rows = $this->execute(
            'SELECT customer_name, phone, email, city, district, address
             FROM orders
             WHERE user_id = :user_id
             ORDER BY id DESC
             LIMIT 6',
            ['user_id' => (int) $userId]
        )->fetchAll();

        $addresses = [];
        $seen = [];
        foreach ($rows as $row) {
            $key = mb_strtolower(trim($row['phone'] . '|' . $row['city'] . '|' . $row['district'] . '|' . $row['address']));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $addresses[] = $row;
        }

        return $addresses;
    }

    public function confirmReceivedByCustomer($orderId, $userId, $email = '')
    {
        $this->ensureStatusEnum();

        $this->pdo->beginTransaction();

        try {
            $order = $this->execute(
                'SELECT id, status, coupon_id, user_id, email FROM orders WHERE id = :id FOR UPDATE',
                ['id' => (int) $orderId]
            )->fetch();

            if (!$order) {
                throw new DomainException('Không tìm thấy đơn hàng.');
            }

            $belongs = false;
            if ($userId && (int) ($order['user_id'] ?? 0) === (int) $userId) {
                $belongs = true;
            } elseif ($email !== '' && !empty($order['email']) && strtolower((string) $order['email']) === strtolower((string) $email)) {
                $belongs = true;
            }
            if (!$belongs) {
                throw new DomainException('Bạn không có quyền xác nhận đơn hàng này.');
            }

            if ((string) $order['status'] === 'completed') {
                $this->pdo->commit();
                return null;
            }

            if (!in_array((string) $order['status'], ['shipping', 'picked_up'], true)) {
                throw new DomainException('Chỉ có thể xác nhận đã nhận hàng khi đơn đang được giao hoặc đã lấy hàng.');
            }

            $previousStatus = (string) $order['status'];
            $this->execute(
                "UPDATE orders SET status = 'completed' WHERE id = :id",
                ['id' => (int) $orderId]
            );

            // COD/chưa ghi nhận thanh toán: khi khách xác nhận đã nhận thì coi như đã thanh toán.
            $this->execute(
                "UPDATE payments SET status = 'paid', paid_at = NOW()
                 WHERE order_id = :id AND status IN ('pending', 'failed')",
                ['id' => (int) $orderId]
            );

            $this->pdo->commit();

            try {
                (new OrderStatusHistoryModel())->add(
                    (int) $orderId,
                    'completed',
                    $previousStatus,
                    'Khách hàng',
                    'Khách hàng xác nhận đã nhận hàng.'
                );
            } catch (Throwable $historyException) {
                error_log($historyException->getMessage());
            }

            try {
                (new UserNotificationModel())->createForOrderStatus((int) $orderId, $previousStatus, 'completed');
            } catch (Throwable $notificationException) {
                error_log($notificationException->getMessage());
            }

            return $previousStatus;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function getForUser($userId, $email = '')
    {
        $this->ensureReturnWorkflow();
        $this->ensureTrackingColumns();

        return $this->execute(
            "SELECT o.id, o.total_amount, o.status, o.created_at, o.coupon_id,
                    c.code AS coupon_code, o.discount_amount, o.shipping_fee,
                    o.payment_method, o.shipping_method, o.shipping_carrier, o.tracking_code,
                    o.customer_name, o.phone, o.address, o.district, o.city,
                    pp.status AS payment_status, pp.transaction_reference,
                    rr.status AS return_status,
                    (SELECT COUNT(*) FROM order_details od WHERE od.order_id = o.id) AS item_count,
                    (SELECT COALESCE(SUM(od.quantity), 0) FROM order_details od WHERE od.order_id = o.id) AS item_quantity
             FROM orders o
             LEFT JOIN coupons c ON c.id = o.coupon_id
             LEFT JOIN payments pp ON pp.id = (
                 SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id
             )
             LEFT JOIN (
                 SELECT r.order_id, r.status
                 FROM return_requests r
                 INNER JOIN (
                     SELECT order_id, MAX(id) AS latest_id
                     FROM return_requests
                     GROUP BY order_id
                 ) latest ON latest.latest_id = r.id
             ) rr ON rr.order_id = o.id
             WHERE o.user_id = :user_id OR (o.user_id IS NULL AND o.email = :email)
             ORDER BY o.created_at DESC, o.id DESC",
            ['user_id' => (int) $userId, 'email' => (string) $email]
        )->fetchAll();
    }

    /**
     * Trả về danh sách ID đơn của khách có chứa sản phẩm khớp từ khóa.
     * Dùng cho ô tìm kiếm ở trang "Đơn hàng của tôi".
     */
    public function getOrderIdsMatchingProduct($userId, $email, $keyword)
    {
        $keyword = trim((string) $keyword);
        if ($keyword === '') {
            return [];
        }

        // Thoát ký tự đại diện để người dùng không vô tình khớp tất cả.
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword);

        return array_map('intval', $this->execute(
            "SELECT DISTINCT od.order_id
             FROM order_details od
             INNER JOIN orders o ON o.id = od.order_id
             WHERE (o.user_id = :user_id OR (o.user_id IS NULL AND o.email = :email))
               AND od.product_name LIKE :keyword",
            [
                'user_id' => (int) $userId,
                'email' => (string) $email,
                'keyword' => '%' . $escaped . '%',
            ]
        )->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getStatusHistory($orderId, $limit = 40)
    {
        try {
            $historyModel = new OrderStatusHistoryModel();
            $history = $historyModel->forOrder((int) $orderId, $limit);
            if ($history) {
                return $history;
            }

            $order = $this->execute(
                'SELECT status, created_at FROM orders WHERE id = :id LIMIT 1',
                ['id' => (int) $orderId]
            )->fetch();
            if ($order) {
                $historyModel->seedForOrder((int) $orderId, (string) $order['status'], (string) $order['created_at']);
                return $historyModel->forOrder((int) $orderId, $limit);
            }
        } catch (Throwable $historyException) {
            error_log($historyException->getMessage());
        }

        return [];
    }

    public function getStatusHistoryForOrders(array $orderIds, $perOrder = 40)
    {
        try {
            $historyModel = new OrderStatusHistoryModel();
            $history = $historyModel->forOrders($orderIds, $perOrder);
            $missing = [];
            foreach ($orderIds as $orderId) {
                $orderId = (int) $orderId;
                if ($orderId > 0 && empty($history[$orderId])) {
                    $missing[] = $orderId;
                }
            }
            if ($missing) {
                $placeholders = implode(', ', array_fill(0, count($missing), '?'));
                $orders = $this->execute(
                    "SELECT id, status, created_at FROM orders WHERE id IN ($placeholders)",
                    $missing
                )->fetchAll();
                foreach ($orders as $order) {
                    $historyModel->seedForOrder(
                        (int) $order['id'],
                        (string) $order['status'],
                        (string) $order['created_at']
                    );
                }
                $history = $historyModel->forOrders($orderIds, $perOrder);
            }

            return $history;
        } catch (Throwable $historyException) {
            error_log($historyException->getMessage());
        }

        return [];
    }

    public function getDetailsForUser($orderId, $userId, $email = '')
    {
        return $this->execute(
            "SELECT od.product_id, od.product_name, od.unit_price, od.quantity
             FROM order_details od
             INNER JOIN orders o ON o.id = od.order_id
             WHERE o.id = :order_id
               AND (o.user_id = :user_id OR (o.user_id IS NULL AND o.email = :email))
             ORDER BY od.id",
            [
                'order_id' => (int) $orderId,
                'user_id' => (int) $userId,
                'email' => (string) $email,
            ]
        )->fetchAll();
    }

    /**
     * SELECT dùng chung cho tra cứu công khai (kèm thanh toán, trả hàng, số lượng).
     */
    private function lookupSelectSql()
    {
        return "SELECT o.id, o.customer_name, o.phone, o.email, o.city, o.district, o.ward, o.address,
                       o.note, o.payment_method, o.shipping_method, o.shipping_carrier, o.tracking_code,
                       o.shipping_fee, o.discount_amount, o.total_amount, o.status, o.created_at,
                       c.code AS coupon_code,
                       pp.status AS payment_status, pp.transaction_reference, pp.paid_at,
                       rr.status AS return_status,
                       (SELECT COUNT(*) FROM order_details od WHERE od.order_id = o.id) AS item_count,
                       (SELECT COALESCE(SUM(od.quantity), 0) FROM order_details od WHERE od.order_id = o.id) AS item_quantity
                FROM orders o
                LEFT JOIN coupons c ON c.id = o.coupon_id
                LEFT JOIN payments pp ON pp.id = (
                    SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id
                )
                LEFT JOIN (
                    SELECT r.order_id, r.status
                    FROM return_requests r
                    INNER JOIN (
                        SELECT order_id, MAX(id) AS latest_id
                        FROM return_requests
                        GROUP BY order_id
                    ) latest ON latest.latest_id = r.id
                ) rr ON rr.order_id = o.id";
    }

    /**
     * Điều kiện khớp email (không phân biệt hoa thường) hoặc số điện thoại đã chuẩn hóa.
     */
    private function lookupContactCondition()
    {
        return "(
                    LOWER(o.email) = LOWER(:email)
                    OR REPLACE(REPLACE(REPLACE(o.phone, ' ', ''), '.', ''), '-', '')
                       = REPLACE(REPLACE(REPLACE(:phone, ' ', ''), '.', ''), '-', '')
                )";
    }

    /**
     * Tra cứu công khai theo mã đơn + email/số điện thoại đã dùng khi đặt.
     */
    public function findForLookup($orderId, $contact)
    {
        $this->ensureReturnWorkflow();
        $this->ensureTrackingColumns();

        return $this->execute(
            $this->lookupSelectSql()
            . ' WHERE o.id = :order_id AND ' . $this->lookupContactCondition()
            . ' LIMIT 1',
            [
                'order_id' => (int) $orderId,
                'email' => trim((string) $contact),
                'phone' => trim((string) $contact),
            ]
        )->fetch() ?: null;
    }

    /**
     * Tra cứu công khai tất cả đơn hàng khớp email hoặc số điện thoại (không cần mã đơn).
     */
    public function findAllForLookup($contact, $limit = 100)
    {
        $this->ensureReturnWorkflow();
        $this->ensureTrackingColumns();
        $limit = max(1, min(200, (int) $limit));

        return $this->execute(
            $this->lookupSelectSql()
            . ' WHERE ' . $this->lookupContactCondition()
            . ' ORDER BY o.created_at DESC, o.id DESC LIMIT ' . $limit,
            [
                'email' => trim((string) $contact),
                'phone' => trim((string) $contact),
            ]
        )->fetchAll();
    }

    public function getDetailsForLookup($orderId)
    {
        return $this->execute(
            "SELECT od.product_id, od.product_name, od.unit_price, od.quantity,
                    p.slug, p.cover_image
             FROM order_details od
             LEFT JOIN products p ON p.id = od.product_id
             WHERE od.order_id = :order_id
             ORDER BY od.id",
            ['order_id' => (int) $orderId]
        )->fetchAll();
    }

    /**
     * Lấy sản phẩm của nhiều đơn trong một truy vấn, nhóm theo order_id.
     *
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function getDetailsForOrders(array $orderIds)
    {
        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static function ($id) {
            return $id > 0;
        })));

        if (!$orderIds) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($orderIds), '?'));
        $rows = $this->execute(
            "SELECT od.order_id, od.product_id, od.product_name, od.unit_price, od.quantity,
                    p.slug, p.cover_image
             FROM order_details od
             LEFT JOIN products p ON p.id = od.product_id
             WHERE od.order_id IN ($placeholders)
             ORDER BY od.order_id, od.id",
            $orderIds
        )->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['order_id']][] = $row;
        }

        return $grouped;
    }

    public function cancelForUser($orderId, $userId, $email = '')
    {
        $order = $this->execute(
            'SELECT id, status FROM orders
             WHERE id = :order_id
               AND (user_id = :user_id OR (user_id IS NULL AND email = :email))
             LIMIT 1',
            [
                'order_id' => (int) $orderId,
                'user_id' => (int) $userId,
                'email' => (string) $email,
            ]
        )->fetch();

        if (!$order) {
            throw new DomainException('Không tìm thấy đơn hàng trong lịch sử của bạn.');
        }
        if ((string) $order['status'] === 'pending') {
            $this->updateStatus((int) $orderId, 'cancelled', 'Khách hàng', 'Khách tự hủy đơn khi đang chờ xác nhận.');
            return 'cancelled';
        }
        if ((string) $order['status'] === 'confirmed') {
            throw new DomainException('Đơn chờ lấy hàng cần được gửi yêu cầu và chờ quản trị viên phê duyệt.');
        }

        throw new DomainException('Đơn hàng đã qua giai đoạn chờ lấy hàng nên không thể yêu cầu hủy.');
    }

    public function requestCancellationForUser($orderId, $userId, $email, $reason, $description = '')
    {
        if (!array_key_exists($reason, self::cancellationReasons())) {
            throw new DomainException('Vui lòng chọn lý do hủy đơn hợp lệ.');
        }
        $this->ensureCancellationWorkflow();

        $order = $this->execute(
            'SELECT id, status FROM orders
             WHERE id = :order_id
               AND (user_id = :user_id OR (user_id IS NULL AND email = :email))
             LIMIT 1',
            [
                'order_id' => (int) $orderId,
                'user_id' => (int) $userId,
                'email' => (string) $email,
            ]
        )->fetch();

        if (!$order) {
            throw new DomainException('Không tìm thấy đơn hàng trong lịch sử của bạn.');
        }

        if ((string) $order['status'] === 'pending') {
            $this->saveCancellationRequest((int) $orderId, $reason, trim($description), 'approved');
            $this->updateStatus((int) $orderId, 'cancelled', 'Khách hàng', 'Khách gửi yêu cầu hủy đơn khi đang chờ xác nhận.');
            return 'cancelled';
        }

        if ((string) $order['status'] !== 'confirmed') {
            throw new DomainException('Chỉ đơn đang chờ xác nhận hoặc chờ lấy hàng mới được yêu cầu hủy.');
        }

        $active = $this->execute(
            "SELECT id FROM cancellation_requests
             WHERE order_id = :order_id AND status = 'pending'
             LIMIT 1",
            ['order_id' => (int) $orderId]
        )->fetch();
        if ($active) {
            throw new DomainException('Đơn hàng này đang có yêu cầu hủy chờ quản trị viên phê duyệt.');
        }

        $this->saveCancellationRequest((int) $orderId, $reason, trim($description), 'pending');
        return 'pending';
    }

    private function saveCancellationRequest($orderId, $reason, $description, $status)
    {
        $this->execute(
            'INSERT INTO cancellation_requests (order_id, reason, description, status, created_at)
             VALUES (:order_id, :reason, :description, :status, NOW())',
            [
                'order_id' => (int) $orderId,
                'reason' => $reason,
                'description' => $description,
                'status' => $status,
            ]
        );
    }

    public function getCancellationRequestForUser($orderId, $userId, $email = '')
    {
        $this->ensureCancellationWorkflow();
        $tableExists = $this->execute(
            "SELECT COUNT(*)
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'cancellation_requests'"
        )->fetchColumn();
        if (!(bool) $tableExists) {
            return null;
        }

        return $this->execute(
            "SELECT cr.id, cr.reason, cr.description, cr.status, cr.created_at, cr.reviewed_at
             FROM cancellation_requests cr
             INNER JOIN orders o ON o.id = cr.order_id
             WHERE o.id = :order_id
               AND (o.user_id = :user_id OR (o.user_id IS NULL AND o.email = :email))
             ORDER BY cr.id DESC
             LIMIT 1",
            [
                'order_id' => (int) $orderId,
                'user_id' => (int) $userId,
                'email' => (string) $email,
            ]
        )->fetch() ?: null;
    }

    public function getCancellationRequestDetail($requestId)
    {
        $this->ensureCancellationWorkflow();
        $request = $this->execute(
            'SELECT cr.*, o.customer_name, o.phone, o.email, o.status AS order_status,
                    o.total_amount, o.payment_method, o.id AS order_id
             FROM cancellation_requests cr
             INNER JOIN orders o ON o.id = cr.order_id
             WHERE cr.id = :id LIMIT 1',
            ['id' => (int) $requestId]
        )->fetch();
        if (!$request) {
            return null;
        }
        $request['items'] = $this->execute(
            'SELECT product_name, unit_price, quantity FROM order_details
             WHERE order_id = :order_id ORDER BY id',
            ['order_id' => (int) $request['order_id']]
        )->fetchAll();
        return $request;
    }

    public function reviewCancellationRequest($requestId, $decision)
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new DomainException('Quyết định phê duyệt không hợp lệ.');
        }
        $this->ensureCancellationWorkflow();
        $request = $this->execute(
            'SELECT id, order_id, status FROM cancellation_requests
             WHERE id = :id LIMIT 1',
            ['id' => (int) $requestId]
        )->fetch();
        if (!$request) {
            throw new DomainException('Không tìm thấy yêu cầu hủy đơn.');
        }
        if ((string) $request['status'] !== 'pending') {
            throw new DomainException('Yêu cầu hủy đơn đã được xử lý.');
        }

        if ($decision === 'approved') {
            $this->updateStatus((int) $request['order_id'], 'cancelled', 'Quản trị viên', 'Duyệt yêu cầu hủy đơn của khách.');
        }
        $this->execute(
            'UPDATE cancellation_requests
             SET status = :status, reviewed_at = NOW()
             WHERE id = :id',
            ['status' => $decision, 'id' => (int) $requestId]
        );
    }

    public function getReturnRequestForUser($orderId, $userId, $email = '')
    {
        $this->ensureReturnWorkflow();

        $request = $this->execute(
            "SELECT rr.id, rr.reason, rr.description, rr.status, rr.created_at, rr.reviewed_at
             FROM return_requests rr
             INNER JOIN orders o ON o.id = rr.order_id
             WHERE o.id = :order_id
               AND (o.user_id = :user_id OR (o.user_id IS NULL AND o.email = :email))
             ORDER BY rr.id DESC
             LIMIT 1",
            [
                'order_id' => (int) $orderId,
                'user_id' => (int) $userId,
                'email' => (string) $email,
            ]
        )->fetch();

        if (!$request) {
            return null;
        }

        $request['media'] = $this->execute(
            'SELECT media_type, file_path FROM return_request_media
             WHERE request_id = :request_id ORDER BY id',
            ['request_id' => (int) $request['id']]
        )->fetchAll();

        return $request;
    }

    public function submitReturnRequest($orderId, $userId, $email, $reason, $description, array $images, $video)
    {
        if (!array_key_exists($reason, self::returnReasons())) {
            throw new DomainException('Vui lòng chọn lý do trả hàng hợp lệ.');
        }
        if (trim($description) === '' || count($images) !== 4 || !is_string($video) || $video === '') {
            throw new DomainException('Vui lòng nhập chi tiết và gửi đủ 4 ảnh cùng 1 video.');
        }

        $this->pdo->beginTransaction();
        try {
            $order = $this->execute(
                'SELECT id, status FROM orders
                 WHERE id = :order_id
                   AND (user_id = :user_id OR (user_id IS NULL AND email = :email))
                 FOR UPDATE',
                [
                    'order_id' => (int) $orderId,
                    'user_id' => (int) $userId,
                    'email' => (string) $email,
                ]
            )->fetch();
            if (!$order || $order['status'] !== 'completed') {
                throw new DomainException('Chỉ có thể yêu cầu trả hàng cho đơn đã giao thành công.');
            }

            $activeRequest = $this->execute(
                "SELECT id FROM return_requests
                 WHERE order_id = :order_id AND status IN ('pending', 'approved')
                 LIMIT 1 FOR UPDATE",
                ['order_id' => (int) $orderId]
            )->fetch();
            if ($activeRequest) {
                throw new DomainException('Đơn hàng này đã có yêu cầu trả hàng đang chờ hoặc đã được duyệt.');
            }

            $this->execute(
                'INSERT INTO return_requests (order_id, reason, description, status, created_at)
                 VALUES (:order_id, :reason, :description, \'pending\', NOW())',
                [
                    'order_id' => (int) $orderId,
                    'reason' => $reason,
                    'description' => trim($description),
                ]
            );
            $requestId = (int) $this->pdo->lastInsertId();
            $media = $this->pdo->prepare(
                'INSERT INTO return_request_media (request_id, media_type, file_path)
                 VALUES (:request_id, :media_type, :file_path)'
            );
            foreach ($images as $image) {
                $media->execute([
                    'request_id' => $requestId,
                    'media_type' => 'image',
                    'file_path' => $image,
                ]);
            }
            $media->execute([
                'request_id' => $requestId,
                'media_type' => 'video',
                'file_path' => $video,
            ]);

            $this->pdo->commit();

            return $requestId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function cancelReturnRequestForUser($requestId, $orderId, $userId, $email = '')
    {
        $this->pdo->beginTransaction();
        try {
            $request = $this->execute(
                'SELECT rr.id, rr.status
                 FROM return_requests rr
                 INNER JOIN orders o ON o.id = rr.order_id
                 WHERE rr.id = :request_id
                   AND o.id = :order_id
                   AND (o.user_id = :user_id OR (o.user_id IS NULL AND o.email = :email))
                 FOR UPDATE',
                [
                    'request_id' => (int) $requestId,
                    'order_id' => (int) $orderId,
                    'user_id' => (int) $userId,
                    'email' => (string) $email,
                ]
            )->fetch();
            if (!$request) {
                throw new DomainException('Không tìm thấy yêu cầu trả hàng trong đơn của bạn.');
            }
            if ($request['status'] !== 'pending') {
                throw new DomainException('Chỉ có thể hủy yêu cầu trả hàng khi quản trị viên chưa xử lý.');
            }

            $this->execute(
                "UPDATE return_requests SET status = 'cancelled' WHERE id = :id AND status = 'pending'",
                ['id' => (int) $requestId]
            );
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function getReturnRequestDetail($requestId)
    {
        $request = $this->execute(
            'SELECT rr.*, o.customer_name, o.phone, o.email, o.status AS order_status,
                    o.total_amount, o.payment_method, o.id AS order_id
             FROM return_requests rr
             INNER JOIN orders o ON o.id = rr.order_id
             WHERE rr.id = :id LIMIT 1',
            ['id' => (int) $requestId]
        )->fetch();
        if (!$request) {
            return null;
        }

        $request['media'] = $this->execute(
            'SELECT media_type, file_path FROM return_request_media
             WHERE request_id = :request_id ORDER BY id',
            ['request_id' => (int) $requestId]
        )->fetchAll();
        $request['items'] = $this->execute(
            'SELECT product_name, unit_price, quantity FROM order_details
             WHERE order_id = :order_id ORDER BY id',
            ['order_id' => (int) $request['order_id']]
        )->fetchAll();

        return $request;
    }

    public function reviewReturnRequest($requestId, $status)
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new DomainException('Trạng thái duyệt yêu cầu không hợp lệ.');
        }

        $this->pdo->beginTransaction();
        try {
            $request = $this->execute(
                'SELECT id, order_id, status FROM return_requests WHERE id = :id FOR UPDATE',
                ['id' => (int) $requestId]
            )->fetch();
            if (!$request) {
                throw new DomainException('Không tìm thấy yêu cầu trả hàng.');
            }
            if ($request['status'] !== 'pending') {
                throw new DomainException('Yêu cầu này đã được xử lý trước đó.');
            }

            $this->execute(
                'UPDATE return_requests SET status = :status, reviewed_at = NOW() WHERE id = :id',
                ['status' => $status, 'id' => (int) $requestId]
            );
            if ($status === 'approved') {
                $this->execute(
                    "UPDATE payments SET status = 'refunded'
                     WHERE order_id = :order_id AND status = 'paid'",
                    ['order_id' => (int) $request['order_id']]
                );
            }

            $this->pdo->commit();

            try {
                (new UserNotificationModel())->createForReturnDecision(
                    (int) $request['order_id'],
                    (string) $status
                );
            } catch (Throwable $notificationException) {
                error_log($notificationException->getMessage());
            }
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * Dữ liệu đơn hàng kèm sản phẩm và trạng thái thanh toán để gửi email.
     */
    public function getForEmail($orderId)
    {
        $order = $this->execute(
            "SELECT o.*, c.code AS coupon_code,
                    p.status AS payment_status, p.transaction_reference
             FROM orders o
             LEFT JOIN coupons c ON c.id = o.coupon_id
             LEFT JOIN payments p ON p.id = (
                 SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id
             )
             WHERE o.id = :id LIMIT 1",
            ['id' => (int) $orderId]
        )->fetch();

        if (!$order) {
            return null;
        }

        $order['items'] = $this->execute(
            'SELECT product_name, unit_price, quantity FROM order_details
             WHERE order_id = :order_id ORDER BY id',
            ['order_id' => (int) $orderId]
        )->fetchAll();

        $subtotal = 0;
        foreach ($order['items'] as $item) {
            $subtotal += (float) $item['unit_price'] * (int) $item['quantity'];
        }
        $order['subtotal'] = $subtotal;

        return $order;
    }

    public function getForPayment($orderId)
    {
        $order = $this->execute(
            "SELECT o.id, o.user_id, o.customer_name, o.email, o.phone, o.total_amount,
                    o.payment_method, o.status, o.created_at,
                    p.status AS payment_status, p.transaction_reference
             FROM orders o
             LEFT JOIN payments p ON p.id = (
                 SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id
             )
             WHERE o.id = :id LIMIT 1",
            ['id' => (int) $orderId]
        )->fetch();

        return $order ?: null;
    }

    /**
     * Dữ liệu tối thiểu cho trang xác nhận đơn hàng, không kèm thông tin liên hệ.
     */
    public function getForConfirmation($orderId)
    {
        $order = $this->execute(
            "SELECT o.id, o.user_id, o.payment_method, o.status, o.created_at, o.total_amount,
                    p.status AS payment_status
             FROM orders o
             LEFT JOIN payments p ON p.id = (
                 SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id
             )
             WHERE o.id = :id LIMIT 1",
            ['id' => (int) $orderId]
        )->fetch();

        return $order ?: null;
    }

    private function ensurePaymentLogsTable()
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        $this->execute(
            "CREATE TABLE IF NOT EXISTS payment_logs (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                order_id INT UNSIGNED NOT NULL,
                gateway VARCHAR(30) NOT NULL,
                action VARCHAR(40) NOT NULL,
                amount DECIMAL(12,2) NULL,
                transaction_reference VARCHAR(190) NULL,
                signature_valid TINYINT(1) NULL,
                result_status VARCHAR(30) NULL,
                message VARCHAR(255) NULL,
                ip_address VARCHAR(64) NULL,
                payload_excerpt TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_payment_logs_order (order_id),
                INDEX idx_payment_logs_ref (transaction_reference)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $ready = true;
    }

    public function logPaymentEvent($orderId, $gateway, $action, array $context = [])
    {
        try {
            $this->ensurePaymentLogsTable();
            $this->execute(
                "INSERT INTO payment_logs
                    (order_id, gateway, action, amount, transaction_reference, signature_valid, result_status, message, ip_address, payload_excerpt, created_at)
                 VALUES
                    (:order_id, :gateway, :action, :amount, :transaction_reference, :signature_valid, :result_status, :message, :ip_address, :payload_excerpt, NOW())",
                [
                    'order_id' => (int) $orderId,
                    'gateway' => limit_text((string) $gateway, 30),
                    'action' => limit_text((string) $action, 40),
                    'amount' => isset($context['amount']) ? (float) $context['amount'] : null,
                    'transaction_reference' => (($context['transaction_reference'] ?? '') !== '') ? limit_text((string) $context['transaction_reference'], 190) : null,
                    'signature_valid' => array_key_exists('signature_valid', $context) ? ($context['signature_valid'] ? 1 : 0) : null,
                    'result_status' => (($context['result_status'] ?? '') !== '') ? limit_text((string) $context['result_status'], 30) : null,
                    'message' => (($context['message'] ?? '') !== '') ? limit_text((string) $context['message'], 255) : null,
                    'ip_address' => limit_text((string) ($context['ip_address'] ?? ($_SERVER['REMOTE_ADDR'] ?? '')), 64),
                    'payload_excerpt' => (($context['payload_excerpt'] ?? '') !== '') ? limit_text((string) $context['payload_excerpt'], 2000) : null,
                ]
            );
        } catch (Throwable $e) {
            error_log('payment log failed: ' . $e->getMessage());
        }
    }

    /**
     * Ghi nhan ket qua thanh toan online (idempotent, co kiem tra so tien/phuong thuc/ma giao dich).
     */
    public function markPaymentResult($orderId, $paid, $reference = '', $actor = 'Cong thanh toan', $expectedMethod = '', $expectedAmount = null)
    {
        $reference = trim((string) $reference);
        $this->pdo->beginTransaction();
        try {
            $order = $this->execute(
                'SELECT id, status, payment_method, total_amount FROM orders WHERE id = :id FOR UPDATE',
                ['id' => (int) $orderId]
            )->fetch();
            if (!$order) {
                throw new DomainException('Khong tim thay don hang.');
            }
            if ($order['status'] === 'cancelled') {
                throw new DomainException('Don hang da huy, khong the ghi nhan thanh toan.');
            }

            $orderMethod = (string) ($order['payment_method'] ?? '');
            if ($expectedMethod !== '' && $orderMethod !== (string) $expectedMethod) {
                throw new DomainException('Phuong thuc thanh toan khong khop voi don hang.');
            }
            if ($expectedAmount !== null && abs((float) $order['total_amount'] - (float) $expectedAmount) > 0.01) {
                throw new DomainException('So tien thanh toan khong khop voi don hang.');
            }

            $payment = $this->execute(
                'SELECT id, status, method, amount, transaction_reference FROM payments
                 WHERE order_id = :order_id ORDER BY id DESC LIMIT 1 FOR UPDATE',
                ['order_id' => (int) $orderId]
            )->fetch();
            if (!$payment) {
                throw new DomainException('Khong tim thay giao dich thanh toan cua don hang.');
            }
            if ($expectedMethod !== '' && (string) ($payment['method'] ?? '') !== (string) $expectedMethod) {
                throw new DomainException('Phuong thuc thanh toan khong khop.');
            }
            if ($expectedAmount !== null && abs((float) $payment['amount'] - (float) $expectedAmount) > 0.01) {
                throw new DomainException('So tien thanh toan khong khop.');
            }

            $newlyPaid = false;
            $statusAdvanced = false;
            if ($paid) {
                if (($payment['status'] ?? '') === 'paid') {
                    $existingRef = trim((string) ($payment['transaction_reference'] ?? ''));
                    if ($reference !== '' && $existingRef !== '' && !hash_equals($existingRef, $reference)) {
                        $this->pdo->rollBack();
                        throw new DomainException('Don hang da duoc thanh toan voi ma giao dich khac.');
                    }
                    $this->pdo->commit();
                    return false;
                }
                if (!in_array((string) ($payment['status'] ?? ''), ['pending', 'failed'], true)) {
                    $this->pdo->commit();
                    return false;
                }

                if ($reference !== '') {
                    $dup = $this->execute(
                        "SELECT p.id, p.order_id FROM payments p
                         WHERE p.transaction_reference = :ref AND p.status = 'paid' AND p.order_id <> :order_id
                         LIMIT 1 FOR UPDATE",
                        ['ref' => limit_text($reference, 190), 'order_id' => (int) $orderId]
                    )->fetch();
                    if ($dup) {
                        $this->pdo->rollBack();
                        throw new DomainException('Ma giao dich da duoc ghi nhan cho don hang khac.');
                    }
                }

                $update = $this->execute(
                    "UPDATE payments
                     SET status = 'paid', paid_at = NOW(), transaction_reference = :reference
                     WHERE id = :id AND status IN ('pending', 'failed')",
                    [
                        'reference' => $reference !== '' ? limit_text($reference, 190) : null,
                        'id' => (int) $payment['id'],
                    ]
                );
                $newlyPaid = $update->rowCount() > 0;
                $statusAdvanced = $newlyPaid && $order['status'] === 'pending';
                if ($statusAdvanced) {
                    $this->execute(
                        "UPDATE orders SET status = 'confirmed' WHERE id = :id",
                        ['id' => (int) $orderId]
                    );
                }
            } elseif (($payment['status'] ?? '') === 'pending') {
                $this->execute(
                    "UPDATE payments SET status = 'failed', transaction_reference = COALESCE(transaction_reference, :reference) WHERE id = :id",
                    [
                        'id' => (int) $payment['id'],
                        'reference' => $reference !== '' ? limit_text($reference, 190) : null,
                    ]
                );
            }

            $this->pdo->commit();

            if ($statusAdvanced) {
                try {
                    (new OrderStatusHistoryModel())->add(
                        (int) $orderId,
                        'confirmed',
                        'pending',
                        $actor,
                        'Ghi nhan thanh toan thanh cong.' . ($reference !== '' ? ' Ma GD: ' . limit_text($reference, 190) : '')
                    );
                } catch (Throwable $historyException) {
                    error_log($historyException->getMessage());
                }
            }

            if ($newlyPaid) {
                try {
                    (new UserNotificationModel())->createForPaymentSuccess((int) $orderId, (string) $reference);
                } catch (Throwable $notificationException) {
                    error_log($notificationException->getMessage());
                }
            }

            $this->logPaymentEvent((int) $orderId, $orderMethod ?: 'payment', $paid ? 'paid' : 'failed', [
                'amount' => (float) ($order['total_amount'] ?? 0),
                'transaction_reference' => $reference,
                'result_status' => $paid ? ($newlyPaid ? 'paid' : 'already_paid') : 'failed',
                'message' => $paid ? ($newlyPaid ? 'Payment confirmed' : 'Payment already confirmed') : 'Payment failed',
            ]);

            return $newlyPaid;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            $this->logPaymentEvent((int) $orderId, $expectedMethod !== '' ? $expectedMethod : 'payment', 'error', [
                'amount' => $expectedAmount,
                'transaction_reference' => $reference,
                'result_status' => 'error',
                'message' => $exception->getMessage(),
            ]);
            throw $exception;
        }
    }
}