<?php

class AdminModel extends BaseModel
{
    private static $resources = [
        'products' => [
            'title' => 'Sản phẩm',
            'query' => 'SELECT id, name, sale_price, stock_quantity, status FROM products ORDER BY created_at DESC LIMIT 100',
            'table' => 'products', 'create' => true, 'edit' => true, 'delete' => true,
            'fields' => [
                ['name' => 'name', 'label' => 'Tên truyện', 'type' => 'text', 'required' => true],
                ['name' => 'slug', 'label' => 'Đường dẫn thân thiện (slug)', 'type' => 'text', 'required' => true],
                ['name' => 'category_id', 'label' => 'Danh mục', 'type' => 'foreign', 'table' => 'categories'],
                ['name' => 'author_id', 'label' => 'Tác giả', 'type' => 'foreign', 'table' => 'authors'],
                ['name' => 'publisher_id', 'label' => 'Nhà xuất bản', 'type' => 'foreign', 'table' => 'publishers'],
                ['name' => 'genre_ids', 'label' => 'Thể loại', 'type' => 'genres', 'table' => 'genres'],
                ['name' => 'short_description', 'label' => 'Mô tả ngắn', 'type' => 'textarea'],
                ['name' => 'description', 'label' => 'Mô tả chi tiết', 'type' => 'textarea'],
                ['name' => 'cover_image', 'label' => 'Đường dẫn ảnh bìa', 'type' => 'text'],
                ['name' => 'cover_upload', 'label' => 'Hoặc tải ảnh bìa lên', 'type' => 'file', 'column' => 'cover_image', 'accept' => 'image/jpeg,image/png,image/webp,image/gif'],
                ['name' => 'existing_images', 'label' => 'Ảnh trong thư viện', 'type' => 'images'],
                ['name' => 'gallery_upload', 'label' => 'Tải thêm ảnh vào thư viện', 'type' => 'file-multiple', 'accept' => 'image/jpeg,image/png,image/webp,image/gif'],
                ['name' => 'sale_price', 'label' => 'Giá bán', 'type' => 'number', 'required' => true, 'currency' => true],
                ['name' => 'original_price', 'label' => 'Giá gốc', 'type' => 'number', 'currency' => true],
                ['name' => 'stock_quantity', 'label' => 'Tồn kho', 'type' => 'number', 'required' => true],
                ['name' => 'sold_quantity', 'label' => 'Đã bán', 'type' => 'number', 'default' => 0],
                ['name' => 'is_featured', 'label' => 'Sản phẩm nổi bật', 'type' => 'checkbox'],
                ['name' => 'status', 'label' => 'Trạng thái', 'type' => 'select', 'options' => ['active' => 'Đang bán', 'draft' => 'Bản nháp', 'archived' => 'Ngừng kinh doanh']],
            ],
        ],
        'categories' => [
            'title' => 'Danh mục', 'query' => 'SELECT id, name, is_active FROM categories ORDER BY name LIMIT 100',
            'table' => 'categories', 'create' => true, 'edit' => true, 'delete' => true,
            'fields' => [
                ['name' => 'name', 'label' => 'Tên danh mục', 'type' => 'text', 'required' => true],
                ['name' => 'slug', 'label' => 'Đường dẫn thân thiện (slug)', 'type' => 'text', 'required' => true],
                ['name' => 'description', 'label' => 'Mô tả', 'type' => 'textarea'],
                ['name' => 'is_active', 'label' => 'Đang hoạt động', 'type' => 'checkbox'],
            ],
        ],
        'genres' => [
            'title' => 'Thể loại', 'query' => 'SELECT id, name FROM genres ORDER BY name LIMIT 100',
            'table' => 'genres', 'create' => true, 'edit' => true, 'delete' => true,
            'fields' => [
                ['name' => 'name', 'label' => 'Tên thể loại', 'type' => 'text', 'required' => true],
                ['name' => 'slug', 'label' => 'Đường dẫn thân thiện (slug)', 'type' => 'text', 'required' => true],
            ],
        ],
        'authors' => [
            'title' => 'Tác giả', 'query' => 'SELECT id, name FROM authors ORDER BY name LIMIT 100',
            'table' => 'authors', 'create' => true, 'edit' => true, 'delete' => true,
            'fields' => [
                ['name' => 'name', 'label' => 'Tên tác giả', 'type' => 'text', 'required' => true],
                ['name' => 'biography', 'label' => 'Tiểu sử', 'type' => 'textarea'],
            ],
        ],
        'publishers' => [
            'title' => 'Nhà xuất bản', 'query' => 'SELECT id, name FROM publishers ORDER BY name LIMIT 100',
            'table' => 'publishers', 'create' => true, 'edit' => true, 'delete' => true,
            'fields' => [['name' => 'name', 'label' => 'Tên nhà xuất bản', 'type' => 'text', 'required' => true]],
        ],
        'orders' => [
                'title' => 'Đơn hàng',
                'query' => "SELECT o.id, o.customer_name, o.total_amount, o.payment_method,
                                   COALESCE(p.status, 'pending') AS payment_status,
                                   o.status, o.created_at
                            FROM orders o
                            LEFT JOIN payments p ON p.id = (
                                SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id
                            )
                            ORDER BY o.created_at DESC, o.id DESC
                            LIMIT 100",
                'table' => 'orders', 'create' => false, 'edit' => true, 'delete' => false, 'detail' => true,
            ],
            'returns' => [
            'title' => 'Yêu cầu trả hàng',
            'query' => 'SELECT rr.id, rr.order_id, o.customer_name, rr.reason, rr.status, rr.created_at
                        FROM return_requests rr
                        INNER JOIN orders o ON o.id = rr.order_id
                        ORDER BY rr.created_at DESC LIMIT 100',
            'create' => false, 'edit' => false, 'delete' => false, 'detail' => true,
        ],
        'cancellations' => [
            'title' => 'Yêu cầu hủy đơn',
            'query' => "SELECT cr.id, cr.order_id, o.customer_name, cr.reason, cr.status, cr.created_at
                        FROM cancellation_requests cr
                        INNER JOIN orders o ON o.id = cr.order_id
                        ORDER BY cr.created_at DESC LIMIT 100",
            'create' => false, 'edit' => false, 'delete' => false, 'detail' => true,
        ],
        'contacts' => [
            'title' => 'Liên hệ', 'query' => 'SELECT id, full_name, email, phone, message, status, created_at FROM contacts ORDER BY created_at DESC LIMIT 100',
            'table' => 'contacts', 'create' => false, 'edit' => true, 'delete' => true,
            'fields' => [['name' => 'status', 'label' => 'Trạng thái liên hệ', 'type' => 'select', 'options' => ['new' => 'Mới', 'processing' => 'Đang xử lý', 'closed' => 'Đã đóng']]],
        ],
        'users' => [
            'title' => 'Người dùng', 'query' => 'SELECT id, full_name, email, phone, role, created_at FROM users ORDER BY created_at DESC LIMIT 100',
            'table' => 'users', 'create' => false, 'edit' => true, 'delete' => false,
            'fields' => [['name' => 'role', 'label' => 'Vai trò', 'type' => 'select', 'options' => ['customer' => 'Khách hàng', 'admin' => 'Quản trị viên']]],
        ],
        'reviews' => [
            'title' => 'Đánh giá',
            'query' => "SELECT r.id, p.name AS product_name, u.full_name AS reviewer_name,
                               r.rating, LEFT(COALESCE(r.content, ''), 240) AS review_content,
                               CASE WHEN EXISTS (
                                   SELECT 1
                                   FROM orders o
                                   INNER JOIN order_details od ON od.order_id = o.id
                                   WHERE od.product_id = r.product_id
                                     AND o.status = 'completed'
                                     AND (o.user_id = r.user_id
                                          OR (o.user_id IS NULL AND LOWER(o.email) = LOWER(u.email)))
                               ) THEN 'Đã mua' ELSE 'Chưa hoàn tất đơn' END AS purchase_status,
                               r.status, r.created_at
                        FROM reviews r
                        INNER JOIN products p ON p.id = r.product_id
                        INNER JOIN users u ON u.id = r.user_id
                        ORDER BY (r.status = 'pending') DESC, r.created_at DESC LIMIT 100",
            'table' => 'reviews', 'create' => false, 'edit' => true, 'delete' => true,
            'fields' => [['name' => 'status', 'label' => 'Trạng thái đánh giá', 'type' => 'select', 'options' => ['approved' => 'Duyệt', 'rejected' => 'Không duyệt']]],
        ],
        'notifications' => [
            'title' => 'Thông báo & banner',
            'query' => 'SELECT id, title, image_path, is_active, starts_at, ends_at, created_at FROM notifications ORDER BY created_at DESC LIMIT 100',
            'table' => 'notifications', 'create' => true, 'edit' => true, 'delete' => true,
            'fields' => [
                ['name' => 'title', 'label' => 'Tiêu đề thông báo', 'type' => 'text', 'required' => true],
                ['name' => 'message', 'label' => 'Nội dung', 'type' => 'textarea'],
                ['name' => 'image_path', 'label' => 'Đường dẫn ảnh banner', 'type' => 'text'],
                ['name' => 'image_upload', 'label' => 'Tải ảnh banner', 'type' => 'file', 'column' => 'image_path', 'accept' => 'image/jpeg,image/png,image/webp,image/gif'],
                ['name' => 'link_url', 'label' => 'Liên kết khi bấm thông báo', 'type' => 'text'],
                ['name' => 'starts_at', 'label' => 'Bắt đầu hiển thị', 'type' => 'datetime-local'],
                ['name' => 'ends_at', 'label' => 'Kết thúc hiển thị', 'type' => 'datetime-local'],
                ['name' => 'is_active', 'label' => 'Đang hiển thị', 'type' => 'checkbox', 'default' => 1],
            ],
        ],
        'coupons' => [
            'title' => 'Mã giảm giá',
            'query' => "SELECT id, code, discount_type, discount_value, starts_at, ends_at,
                               usage_limit, used_count,
                               CASE WHEN usage_limit IS NULL THEN NULL
                                    ELSE GREATEST(usage_limit - used_count, 0) END AS available_count,
                               CASE WHEN ends_at IS NOT NULL AND ends_at < NOW() THEN 0 ELSE is_active END AS is_active
                        FROM coupons
                        ORDER BY created_at DESC LIMIT 100",
            'table' => 'coupons', 'create' => true, 'edit' => true, 'delete' => true,
            'fields' => [
                ['name' => 'code', 'label' => 'Mã giảm giá', 'type' => 'text', 'required' => true],
                ['name' => 'discount_type', 'label' => 'Kiểu giảm giá', 'type' => 'select', 'options' => ['fixed' => 'Số tiền cố định', 'percent' => 'Phần trăm'], 'default' => 'fixed'],
                ['name' => 'discount_value', 'label' => 'Giá trị giảm', 'type' => 'number', 'required' => true, 'currency' => true, 'currency_when' => ['field' => 'discount_type', 'value' => 'fixed']],
                ['name' => 'minimum_order', 'label' => 'Giá trị đơn tối thiểu', 'type' => 'number', 'default' => 0, 'currency' => true],
                ['name' => 'starts_at', 'label' => 'Bắt đầu', 'type' => 'datetime-local'],
                ['name' => 'ends_at', 'label' => 'Kết thúc', 'type' => 'datetime-local'],
                ['name' => 'usage_limit', 'label' => 'Giới hạn lượt dùng', 'type' => 'number'],
                ['name' => 'is_active', 'label' => 'Đang hoạt động', 'type' => 'checkbox'],
            ],
        ],
        'reports' => ['title' => 'Thống kê và báo cáo', 'query' => 'SELECT id, customer_name, total_amount, status, created_at FROM orders ORDER BY created_at DESC LIMIT 100'],
    ];

    public function dashboard()
    {
        $dailyRows = $this->execute(
            "SELECT DATE(created_at) AS day, COALESCE(SUM(total_amount), 0) AS revenue
             FROM orders
             WHERE status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)"
        )->fetchAll();
        $revenueByDay = [];
        foreach ($dailyRows as $row) {
            $revenueByDay[(string) $row['day']] = (float) $row['revenue'];
        }
        $dailyRevenue = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $timestamp = strtotime('-' . $offset . ' days');
            $day = date('Y-m-d', $timestamp);
            $dailyRevenue[] = [
                'label' => date('d/m', $timestamp),
                'value' => $revenueByDay[$day] ?? 0,
            ];
        }

        $statusRows = $this->execute(
            'SELECT status, COUNT(*) AS total FROM orders GROUP BY status'
        )->fetchAll();
        $statusCounts = [];
        foreach ($statusRows as $row) {
            $statusCounts[(string) $row['status']] = (int) $row['total'];
        }

        $orderModel = new OrderModel();
        $overdueCount = 0;
        $overdueOrders = [];
        try {
            $overdueCount = $orderModel->countOverdueOrders();
            $overdueOrders = $orderModel->getOverdueOrders(8);
        } catch (PDOException | RuntimeException $overdueException) {
            // Bảng lịch sử trạng thái có thể chưa sẵn sàng: không làm hỏng toàn bộ dashboard.
            error_log($overdueException->getMessage());
        }

        return [
            'products' => (int) $this->execute('SELECT COUNT(*) FROM products')->fetchColumn(),
            'orders' => (int) $this->execute('SELECT COUNT(*) FROM orders')->fetchColumn(),
            'users' => (int) $this->execute("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn(),
            'revenue' => (float) $this->execute(
                "SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status = 'completed'"
            )->fetchColumn(),
            'month_revenue' => (float) $this->execute(
                "SELECT COALESCE(SUM(total_amount), 0) FROM orders
                 WHERE status = 'completed' AND created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"
            )->fetchColumn(),
            'daily_revenue' => $dailyRevenue,
            'status_counts' => $statusCounts,
            'pending_transfer_orders' => (int) $this->execute(
                "SELECT COUNT(*)
                 FROM orders o
                 INNER JOIN payments p ON p.id = (SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id)
                 WHERE o.payment_method = 'bank_transfer'
                   AND o.status <> 'cancelled'
                   AND p.status <> 'paid'"
            )->fetchColumn(),
            'overdue_count' => $overdueCount,
            'overdue_orders' => $overdueOrders,
            'recent_orders' => $this->execute(
                'SELECT id, customer_name, total_amount, status, created_at
                 FROM orders ORDER BY created_at DESC LIMIT 8'
            )->fetchAll(),
            'best_sellers' => $this->execute(
                'SELECT name, sold_quantity, sale_price FROM products ORDER BY sold_quantity DESC LIMIT 5'
            )->fetchAll(),
            'low_stock' => $this->execute(
                "SELECT id, name, stock_quantity FROM products
                 WHERE status = 'active' AND stock_quantity <= 5
                 ORDER BY stock_quantity ASC, name ASC LIMIT 5"
            )->fetchAll(),
        ];
    }

    public static function resources()
    {
        return array_map(function ($key, $resource) {
            return ['key' => $key, 'title' => $resource['title']];
        }, array_keys(self::$resources), self::$resources);
    }

    public function syncExpiredCoupons()
    {
        $this->execute(
            'UPDATE coupons
             SET is_active = 0
             WHERE ends_at IS NOT NULL
               AND ends_at < NOW()
               AND is_active <> 0'
        );
    }

    public function getResource($key)
    {
        if (!isset(self::$resources[$key])) {
            return null;
        }
        if ($key === 'coupons') {
            $this->syncExpiredCoupons();
        }

        return [
            'title' => self::$resources[$key]['title'],
            'rows' => $this->execute(self::$resources[$key]['query'])->fetchAll(),
        ];
    }

    public function getDefinition($key)
    {
        return self::$resources[$key] ?? null;
    }

    public function getRecord($key, $id)
    {
        $definition = $this->getDefinition($key);
        if (!$definition || empty($definition['edit'])) {
            return null;
        }
        if ($key === 'coupons') {
            $this->syncExpiredCoupons();
            $coupon = $this->execute(
                'SELECT ends_at FROM coupons WHERE id = :id LIMIT 1',
                ['id' => (int) $id]
            )->fetch();
            if ($coupon && $coupon['ends_at'] && strtotime((string) $coupon['ends_at']) < time()) {
                throw new DomainException('Voucher đã hết thời gian sử dụng nên không thể chỉnh sửa.');
            }
        }

        $record = $this->execute(
            'SELECT * FROM ' . $definition['table'] . ' WHERE id = :id LIMIT 1',
            ['id' => (int) $id]
        )->fetch();

        if ($record && $definition['table'] === 'products') {
            $record['genre_ids'] = $this->getGenresForProduct((int) $id);
        }

        return $record;
    }

    public function getGenresForProduct($productId)
    {
        return $this->execute(
            'SELECT genre_id FROM product_genres WHERE product_id = :id',
            ['id' => (int) $productId]
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getForeignOptions()
    {
        return [
            'categories' => $this->execute('SELECT id, name FROM categories ORDER BY name')->fetchAll(),
            'authors' => $this->execute('SELECT id, name FROM authors ORDER BY name')->fetchAll(),
            'publishers' => $this->execute('SELECT id, name FROM publishers ORDER BY name')->fetchAll(),
            'genres' => $this->execute('SELECT id, name FROM genres ORDER BY name')->fetchAll(),
        ];
    }

    public function getProductGenreIds($productId)
    {
        return array_map('intval', $this->execute(
            'SELECT genre_id FROM product_genres WHERE product_id = :product_id',
            ['product_id' => (int) $productId]
        )->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getProductImages($productId)
    {
        return $this->execute(
            'SELECT id, image_path FROM product_images WHERE product_id = :product_id ORDER BY sort_order, id',
            ['product_id' => (int) $productId]
        )->fetchAll();
    }

    public function getOrderDetail($orderId)
    {
        $orderModel = new OrderModel();
        $orderModel->ensureTrackingColumns();
        $orderModel->ensureAdminNoteColumn();
        $order = $this->execute(
            "SELECT o.*, c.code AS coupon_code,
                    p.status AS payment_status, p.transaction_reference, p.paid_at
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

        return [
            'order' => $order,
            'items' => $this->execute(
                'SELECT product_id, product_name, unit_price, quantity
                 FROM order_details WHERE order_id = :order_id ORDER BY id',
                ['order_id' => (int) $orderId]
            )->fetchAll(),
            'history' => $orderModel->getStatusHistory((int) $orderId),
            'overdue' => $orderModel->getOverdueInfo((int) $orderId),
        ];
    }

    public function getReport($from, $to)
    {
        $toExclusive = date('Y-m-d', strtotime($to . ' +1 day'));
        $params = ['from' => $from . ' 00:00:00', 'to' => $toExclusive . ' 00:00:00'];
        $range = 'o.created_at >= :from AND o.created_at < :to';

        $summary = $this->execute(
            "SELECT COUNT(*) AS total_orders,
                    COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS gross_revenue,
                    COALESCE(SUM(CASE WHEN o.status = 'completed' THEN o.total_amount ELSE 0 END), 0) AS completed_revenue,
                    COALESCE(AVG(CASE WHEN o.status <> 'cancelled' THEN o.total_amount END), 0) AS average_order,
                    COUNT(CASE WHEN o.status = 'pending' THEN 1 END) AS pending_orders
             FROM orders o WHERE $range",
            $params
        )->fetch();

        $statusRows = $this->execute(
            "SELECT o.status, COUNT(*) AS total, COALESCE(SUM(o.total_amount), 0) AS revenue
             FROM orders o WHERE $range GROUP BY o.status",
            $params
        )->fetchAll();

        $dayCount = (int) floor((strtotime($to) - strtotime($from)) / 86400) + 1;
        $granularity = $dayCount > 62 ? 'month' : 'day';

        if ($granularity === 'month') {
            $rows = $this->execute(
                "SELECT DATE_FORMAT(o.created_at, '%Y-%m') AS period, COUNT(*) AS total_orders,
                        COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS revenue
                 FROM orders o WHERE $range
                 GROUP BY period ORDER BY period",
                $params
            )->fetchAll();
        } else {
            $rows = $this->execute(
                "SELECT DATE(o.created_at) AS period, COUNT(*) AS total_orders,
                        COALESCE(SUM(CASE WHEN o.status <> 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS revenue
                 FROM orders o WHERE $range
                 GROUP BY DATE(o.created_at) ORDER BY period",
                $params
            )->fetchAll();
        }

        $periodMap = [];
        foreach ($rows as $row) {
            $periodMap[(string) $row['period']] = $row;
        }

        $daily = [];
        $guard = 0;
        if ($granularity === 'month') {
            $cursor = strtotime(date('Y-m-01', strtotime($from)));
            $last = strtotime(date('Y-m-01', strtotime($to)));
            while ($cursor !== false && $last !== false && $cursor <= $last && $guard < 600) {
                $period = date('Y-m', $cursor);
                $daily[] = [
                    'day' => $period . '-01',
                    'period' => $period,
                    'total_orders' => (int) ($periodMap[$period]['total_orders'] ?? 0),
                    'revenue' => (float) ($periodMap[$period]['revenue'] ?? 0),
                ];
                $cursor = strtotime('+1 month', $cursor);
                $guard++;
            }
        } else {
            $cursor = strtotime($from);
            $last = strtotime($to);
            while ($cursor !== false && $last !== false && $cursor <= $last && $guard < 62) {
                $period = date('Y-m-d', $cursor);
                $daily[] = [
                    'day' => $period,
                    'period' => $period,
                    'total_orders' => (int) ($periodMap[$period]['total_orders'] ?? 0),
                    'revenue' => (float) ($periodMap[$period]['revenue'] ?? 0),
                ];
                $cursor = strtotime('+1 day', $cursor);
                $guard++;
            }
        }

        $topProducts = $this->execute(
            "SELECT od.product_name, SUM(od.quantity) AS quantity,
                    SUM(od.unit_price * od.quantity) AS revenue
             FROM order_details od
             INNER JOIN orders o ON o.id = od.order_id
             WHERE $range AND o.status <> 'cancelled'
             GROUP BY od.product_name
             ORDER BY quantity DESC, revenue DESC LIMIT 8",
            $params
        )->fetchAll();

        $payments = $this->execute(
            "SELECT o.payment_method, COUNT(*) AS total, COALESCE(SUM(o.total_amount), 0) AS revenue
             FROM orders o WHERE $range GROUP BY o.payment_method",
            $params
        )->fetchAll();

        return [
            'from' => $from,
            'to' => $to,
            'granularity' => $granularity,
            'summary' => $summary,
            'statuses' => $statusRows,
            'daily' => $daily,
            'top_products' => $topProducts,
            'payments' => $payments,
        ];
    }

    public function saveRecord($key, $id, array $input)
    {
        $definition = $this->getDefinition($key);
        if (!$definition || ($id ? empty($definition['edit']) : empty($definition['create']))) {
            throw new DomainException('Thao tác này không được hỗ trợ.');
        }
        if (
            $key === 'reviews'
            && $id
            && is_scalar($input['status'] ?? null)
            && (string) $input['status'] === 'approved'
        ) {
            $hasCompletedPurchase = $this->execute(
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
                ['review_id' => (int) $id]
            )->fetchColumn();
            if (!$hasCompletedPurchase) {
                throw new DomainException('Chỉ duyệt đánh giá của khách hàng có đơn hàng hoàn tất với truyện này.');
            }
        }
        if ($key === 'coupons' && $id) {
            $this->syncExpiredCoupons();
            $coupon = $this->execute(
                'SELECT ends_at FROM coupons WHERE id = :id LIMIT 1',
                ['id' => (int) $id]
            )->fetch();
            if ($coupon && $coupon['ends_at'] && strtotime((string) $coupon['ends_at']) < time()) {
                throw new DomainException('Voucher đã hết thời gian sử dụng nên không thể chỉnh sửa.');
            }
        }

        $values = [];
        $specialFields = [];
        $genreIds = [];
        foreach ($definition['fields'] as $field) {
            if (in_array($field['type'], ['file', 'file-multiple', 'images'], true)) {
                $specialFields[] = $field;
                continue;
            }

            $name = $field['name'];
            if ($field['type'] === 'genres') {
                $raw = $input[$name] ?? [];
                $raw = is_array($raw) ? $raw : [];
                $genreIds = array_values(array_unique(array_filter(array_map('intval', $raw), function ($genreId) {
                    return $genreId > 0;
                })));
                continue;
            }
            $rawValue = $input[$name] ?? '';
            $value = $field['type'] === 'checkbox'
                ? (!empty($rawValue) ? 1 : 0)
                : (is_scalar($rawValue) ? trim((string) $rawValue) : '');
            $isCurrencyValue = !empty($field['currency']);
            if ($isCurrencyValue && !empty($field['currency_when'])) {
                $condition = $field['currency_when'];
                $isCurrencyValue = (string) ($input[$condition['field']] ?? '') === $condition['value'];
            }
            if ($isCurrencyValue && $value !== '') {
                $value = $this->normalizeCurrencyValue($value, $field['label']);
            }
            if (!empty($field['required']) && $value === '') {
                throw new DomainException('Vui lòng nhập trường "' . $field['label'] . '".');
            }
            if ($field['type'] === 'number' && $value !== '' && !is_numeric($value)) {
                throw new DomainException('Trường "' . $field['label'] . '" cần là một số hợp lệ.');
            }
            if ($field['type'] === 'number' && $value !== '' && (float) $value < 0) {
                throw new DomainException('Trường "' . $field['label'] . '" không được âm.');
            }
            if ($field['type'] === 'select' && !array_key_exists($value, $field['options'])) {
                throw new DomainException('Giá trị "' . $field['label'] . '" không hợp lệ.');
            }
            if ($field['type'] === 'datetime-local') {
                if ($value === '') {
                    $value = null;
                } else {
                    $date = DateTimeImmutable::createFromFormat(
                        str_contains($value, ':') && strlen(substr($value, strpos($value, ':') + 1)) === 2
                            ? '!Y-m-d\TH:i'
                            : '!Y-m-d\TH:i:s',
                        $value,
                        new DateTimeZone('Asia/Ho_Chi_Minh')
                    );
                    $errors = DateTimeImmutable::getLastErrors();
                    if (
                        !$date
                        || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
                    ) {
                        throw new DomainException('Trường "' . $field['label'] . '" cần là thời gian hợp lệ.');
                    }
                    $value = $date->format('Y-m-d H:i:s');
                }
            }
            if ($field['type'] === 'number' && $value === '') {
                $value = array_key_exists('default', $field) ? $field['default'] : null;
            }
            if ($field['type'] === 'foreign') {
                if ($value === '') {
                    $value = null;
                } elseif (!ctype_digit($value)) {
                    throw new DomainException('Vui lòng chọn "' . $field['label'] . '".');
                } else {
                    $table = $field['table'];
                    if (!in_array($table, ['categories', 'authors', 'publishers'], true)) {
                        throw new DomainException('Tham chiếu dữ liệu không hợp lệ.');
                    }
                    $exists = $this->execute(
                        'SELECT 1 FROM ' . $table . ' WHERE id = :id LIMIT 1',
                        ['id' => (int) $value]
                    )->fetchColumn();
                    if (!$exists) {
                        throw new DomainException('Không tìm thấy "' . $field['label'] . '".');
                    }
                    $value = (int) $value;
                }
            }
            $values[$name] = $value;
        }

        if ($genreIds) {
            $placeholders = implode(',', array_fill(0, count($genreIds), '?'));
            $genreIds = array_map('intval', $this->execute(
                "SELECT id FROM genres WHERE id IN ($placeholders)",
                $genreIds
            )->fetchAll(PDO::FETCH_COLUMN));
        }

        // Điền cột tìm kiếm không dấu mỗi khi thêm/sửa để tìm kiếm luôn chính xác.
        $searchColumns = [
            'products' => [
                'name' => ['name_search', 255],
                'short_description' => ['short_description_search', 500],
                'description' => ['description_search', null],
            ],
            'authors' => ['name' => ['name_search', 255]],
            'publishers' => ['name' => ['name_search', 255]],
        ];
        foreach ($searchColumns[$key] ?? [] as $source => [$target, $maxLength]) {
            if (array_key_exists($source, $values)) {
                $normalized = normalize_search($values[$source]);
                $values[$target] = $maxLength === null ? $normalized : limit_text($normalized, $maxLength);
            }
        }

        $galleryPaths = [];
        $uploadedPaths = [];
        $filesToDelete = [];
        $removeImageIds = [];
        $coverColumn = null;
        $oldCoverPath = null;

        try {
            foreach ($specialFields as $field) {
                if ($field['type'] === 'file') {
                    if (!empty($field['column'])) {
                        $coverColumn = $field['column'];
                    }
                    $file = $_FILES[$field['name']] ?? null;
                    if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                        $uploadedFolder = $key === 'notifications' ? 'notifications' : 'products';
                        $uploadedPath = save_uploaded_image($file, $uploadedFolder);
                        if ($uploadedPath !== null) {
                            $values[$field['column']] = $uploadedPath;
                            $uploadedPaths[] = $uploadedPath;
                        }
                    }
                    continue;
                }

                if ($field['type'] === 'file-multiple') {
                    $files = $_FILES[$field['name']] ?? null;
                    if (!is_array($files) || !is_array($files['name'] ?? null)) {
                        continue;
                    }
                    foreach ($files['name'] as $index => $fileName) {
                        $upload = [
                            'name' => $fileName,
                            'type' => $files['type'][$index] ?? '',
                            'tmp_name' => $files['tmp_name'][$index] ?? '',
                            'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
                            'size' => $files['size'][$index] ?? 0,
                        ];
                        if ((int) $upload['error'] === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }
                        $uploadedPath = save_uploaded_image($upload, 'products');
                        if ($uploadedPath !== null) {
                            $galleryPaths[] = $uploadedPath;
                            $uploadedPaths[] = $uploadedPath;
                        }
                    }
                    continue;
                }

                if ($field['type'] === 'images') {
                    $rawIds = $input['remove_images'] ?? [];
                    if (is_array($rawIds)) {
                        foreach ($rawIds as $rawId) {
                            if (is_scalar($rawId) && ctype_digit((string) $rawId)) {
                                $removeImageIds[] = (int) $rawId;
                            }
                        }
                    }
                }
            }

            $isProduct = $key === 'products';
            $productId = $id ? (int) $id : null;

            if (($isProduct || $key === 'notifications') && $productId && $coverColumn) {
                $oldTable = $isProduct ? 'products' : 'notifications';
                $oldCoverPath = $this->execute(
                    'SELECT ' . $coverColumn . ' FROM ' . $oldTable . ' WHERE id = :id LIMIT 1',
                    ['id' => $productId]
                )->fetchColumn();
            }

            if ($isProduct) {
                $this->pdo->beginTransaction();
            }

            if ($id) {
                $assignments = [];
                foreach (array_keys($values) as $name) {
                    $assignments[] = "$name = :$name";
                }
                $values['id'] = (int) $id;
                $this->execute(
                    'UPDATE ' . $definition['table'] . ' SET ' . implode(', ', $assignments) . ' WHERE id = :id',
                    $values
                );
            } else {
                $columns = array_keys($values);
                $placeholders = array_map(function ($name) {
                    return ':' . $name;
                }, $columns);
                $this->execute(
                    'INSERT INTO ' . $definition['table'] . ' (' . implode(', ', $columns) . ')
                     VALUES (' . implode(', ', $placeholders) . ')',
                    $values
                );
                $productId = (int) $this->pdo->lastInsertId();
            }

            if ($isProduct && $productId) {
                if ($genreIds !== null) {
                    $this->execute(
                        'DELETE FROM product_genres WHERE product_id = :product_id',
                        ['product_id' => $productId]
                    );
                    foreach ($genreIds as $genreId) {
                        $this->execute(
                            'INSERT INTO product_genres (product_id, genre_id) VALUES (:product_id, :genre_id)',
                            ['product_id' => $productId, 'genre_id' => $genreId]
                        );
                    }
                }

                foreach ($removeImageIds as $imageId) {
                    $image = $this->execute(
                        'SELECT image_path FROM product_images WHERE id = :id AND product_id = :product_id LIMIT 1',
                        ['id' => $imageId, 'product_id' => $productId]
                    )->fetch();
                    if ($image) {
                        $this->execute(
                            'DELETE FROM product_images WHERE id = :id',
                            ['id' => $imageId]
                        );
                        $filesToDelete[] = $image['image_path'];
                    }
                }

                foreach ($galleryPaths as $sortOrder => $imagePath) {
                    $this->execute(
                        'INSERT INTO product_images (product_id, image_path, sort_order)
                         VALUES (:product_id, :image_path, :sort_order)',
                        [
                            'product_id' => $productId,
                            'image_path' => $imagePath,
                            'sort_order' => $sortOrder,
                        ]
                    );
                }
            }

            if ($isProduct) {
                $this->pdo->commit();
            }

            if ($isProduct || $key === 'notifications') {
                if ($oldCoverPath && array_key_exists($coverColumn, $values) && $values[$coverColumn] !== $oldCoverPath) {
                    delete_upload_file($oldCoverPath);
                }
                foreach ($filesToDelete as $filePath) {
                    delete_upload_file($filePath);
                }
            }
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            foreach ($uploadedPaths as $uploadedPath) {
                delete_upload_file($uploadedPath);
            }
            throw $exception;
        }
    }

    private function normalizeCurrencyValue($value, $label)
    {
        $value = str_replace([' ', '₫'], '', $value);
        $isLocalizedNumber = preg_match('/^-?(?:\d+|\d{1,3}(?:\.\d{3})+)(?:,\d{1,2})?$/D', $value);
        $isPlainDecimal = preg_match('/^-?\d+\.\d{1,2}$/D', $value);

        if (!$isLocalizedNumber && !$isPlainDecimal) {
            throw new DomainException('Trường "' . $label . '" cần là một số tiền hợp lệ.');
        }

        if (strpos($value, ',') !== false) {
            return str_replace(',', '.', str_replace('.', '', $value));
        }
        if (preg_match('/^-?\d{1,3}(?:\.\d{3})+$/D', $value)) {
            return str_replace('.', '', $value);
        }

        return $value;
    }

    public function deleteRecord($key, $id)
    {
        $definition = $this->getDefinition($key);
        if (!$definition || empty($definition['delete']) || (int) $id < 1) {
            throw new DomainException('Không thể xóa mục dữ liệu này.');
        }
        if ($key === 'coupons') {
            $this->syncExpiredCoupons();
            $coupon = $this->execute(
                'SELECT ends_at FROM coupons WHERE id = :id LIMIT 1',
                ['id' => (int) $id]
            )->fetch();
            if ($coupon && $coupon['ends_at'] && strtotime((string) $coupon['ends_at']) < time()) {
                throw new DomainException('Voucher đã hết thời gian sử dụng nên không thể xóa.');
            }
        }

        $uploadedFiles = [];
        if ($definition['table'] === 'products') {
            $cover = $this->execute(
                'SELECT cover_image FROM products WHERE id = :id LIMIT 1',
                ['id' => (int) $id]
            )->fetchColumn();
            if ($cover) {
                $uploadedFiles[] = (string) $cover;
            }
            $gallery = $this->execute(
                'SELECT image_path FROM product_images WHERE product_id = :product_id',
                ['product_id' => (int) $id]
            )->fetchAll(PDO::FETCH_COLUMN);
            $uploadedFiles = array_merge($uploadedFiles, $gallery);
        }
        if ($definition['table'] === 'notifications') {
            $image = $this->execute(
                'SELECT image_path FROM notifications WHERE id = :id LIMIT 1',
                ['id' => (int) $id]
            )->fetchColumn();
            if ($image) {
                $uploadedFiles[] = (string) $image;
            }
        }

        $this->execute(
            'DELETE FROM ' . $definition['table'] . ' WHERE id = :id',
            ['id' => (int) $id]
        );

        foreach ($uploadedFiles as $uploadedFile) {
            delete_upload_file($uploadedFile);
        }
    }
}
