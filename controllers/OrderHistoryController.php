<?php

/**
 * Trang "Đơn hàng của tôi" dành cho khách đã đăng nhập:
 * danh sách đơn có lọc theo trạng thái, tìm kiếm và phân trang.
 */
class OrderHistoryController extends BaseController
{
    private const PER_PAGE = 10;

    public function index()
    {
        if (empty($_SESSION['user'])) {
            flash('warning', 'Vui lòng đăng nhập để xem đơn hàng của bạn.');
            redirect('login');
        }

        $userId = (int) $_SESSION['user']['id'];
        $userEmail = (string) ($_SESSION['user']['email'] ?? '');

        $statusOptions = ['all', 'pending', 'confirmed', 'picked_up', 'shipping', 'completed', 'return', 'cancelled'];
        $statusFilter = request_string($_GET, 'status', 'all');
        if (!in_array($statusFilter, $statusOptions, true)) {
            $statusFilter = 'all';
        }

        $search = trim(limit_text(request_string($_GET, 'q'), 100));
        $requestedOrderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $allOrders = [];
        $orders = [];
        $pageDetails = [];
        $selectedOrder = null;
        $selectedItems = [];
        $selectedHistory = [];
        $orderHistories = [];
        $orderNotFound = false;
        $statusCounts = array_fill_keys($statusOptions, 0);
        $totalFiltered = 0;
        $totalPages = 1;
        $databaseError = null;

        try {
            $model = new OrderModel();
            $allOrders = $model->getForUser($userId, $userEmail);

            foreach ($allOrders as $order) {
                $statusCounts[$this->statusBucket($order)]++;
                $statusCounts['all']++;
            }

            if ($requestedOrderId > 0) {
                foreach ($allOrders as $order) {
                    if ((int) $order['id'] === $requestedOrderId) {
                        $selectedOrder = $order;
                        break;
                    }
                }

                if ($selectedOrder) {
                    $selectedItems = $model->getDetailsForOrders([$requestedOrderId])[$requestedOrderId] ?? [];
                    $selectedHistory = $model->getStatusHistory($requestedOrderId);
                } else {
                    $orderNotFound = true;
                }
            }

            if (!$selectedOrder && !$orderNotFound) {
                $filtered = $this->filterOrders($model, $allOrders, $userId, $userEmail, $statusFilter, $search);
                $totalFiltered = count($filtered);
                $totalPages = max(1, (int) ceil($totalFiltered / self::PER_PAGE));
                if ($page > $totalPages) {
                    $page = $totalPages;
                }

                $orders = array_slice($filtered, ($page - 1) * self::PER_PAGE, self::PER_PAGE);
                if ($orders) {
                    $pageDetails = $model->getDetailsForOrders(array_column($orders, 'id'));
                    $orderHistories = $model->getStatusHistoryForOrders(array_column($orders, 'id'), 12);
                }
            }
        } catch (PDOException | RuntimeException $exception) {
            $databaseError = $this->reportDatabaseFailure($exception);
        }

        $title = 'Đơn hàng của tôi';
        $view = 'pages/order-history';
        require PATH_VIEW . 'main.php';
    }

    private function statusBucket(array $order)
    {
        $hasReturn = !empty($order['return_status']) && $order['return_status'] !== 'cancelled';

        return $hasReturn ? 'return' : (string) ($order['status'] ?? '');
    }

    private function filterOrders(OrderModel $model, array $orders, $userId, $email, $statusFilter, $search)
    {
        $needle = '';
        $matchedProductIds = [];
        if ($search !== '') {
            $needle = function_exists('mb_strtolower')
                ? mb_strtolower($search, 'UTF-8')
                : strtolower($search);
            $needle = ltrim($needle, '#');
            $matchedProductIds = $model->getOrderIdsMatchingProduct($userId, $email, $search);
        }

        return array_values(array_filter($orders, function ($order) use ($statusFilter, $needle, $matchedProductIds) {
            if ($statusFilter !== 'all' && $this->statusBucket($order) !== $statusFilter) {
                return false;
            }

            if ($needle === '') {
                return true;
            }

            $haystacks = [
                (string) ($order['id'] ?? ''),
                (string) ($order['tracking_code'] ?? ''),
                (string) ($order['customer_name'] ?? ''),
                (string) ($order['coupon_code'] ?? ''),
            ];
            foreach ($haystacks as $haystack) {
                if ($haystack === '') {
                    continue;
                }
                $normalized = function_exists('mb_strtolower')
                    ? mb_strtolower($haystack, 'UTF-8')
                    : strtolower($haystack);
                if (strpos($normalized, $needle) !== false) {
                    return true;
                }
            }

            return in_array((int) ($order['id'] ?? 0), $matchedProductIds, true);
        }));
    }
}
