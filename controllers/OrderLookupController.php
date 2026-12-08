<?php

/**
 * Cho phép khách vãng lai (hoặc khách đã đăng nhập) tự tra cứu đơn hàng
 * bằng email hoặc số điện thoại đã dùng khi đặt hàng. Mã đơn là tuỳ chọn:
 * - Có mã đơn: chỉ tra đơn đó (vẫn phải khớp liên hệ).
 * - Không có mã đơn: liệt kê tất cả đơn khớp liên hệ.
 */
class OrderLookupController extends BaseController
{
    private const MAX_ATTEMPTS = 8;
    private const ATTEMPT_WINDOW = 600; // 10 phút

    public function index()
    {
        $order = null;
        $items = [];
        $orders = [];
        $orderDetails = [];
        $singleHistory = [];
        $orderHistories = [];
        $searched = false;
        $error = null;
        $orderIdInput = '';
        $contactInput = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePost();
            $orderIdInput = trim(request_string($_POST, 'order_id'));
            $contactInput = trim(request_string($_POST, 'contact'));
            $contactLength = function_exists('mb_strlen')
                ? mb_strlen($contactInput, 'UTF-8')
                : strlen($contactInput);
            $hasOrderId = $orderIdInput !== '';

            if ($contactInput === '' || $contactLength > 190) {
                $error = 'Vui lòng nhập email hoặc số điện thoại đã dùng khi đặt hàng.';
            } elseif ($hasOrderId && (!preg_match('/^\d{1,10}$/', $orderIdInput) || (int) $orderIdInput <= 0)) {
                $error = 'Mã đơn hàng không hợp lệ. Vui lòng nhập dãy số trên xác nhận đơn hàng, hoặc để trống để xem tất cả đơn.';
            } elseif ($this->attemptsExceeded()) {
                $error = 'Bạn đã thử tra cứu quá nhiều lần. Vui lòng thử lại sau vài phút.';
            } else {
                try {
                    $model = new OrderModel();
                    if ($hasOrderId) {
                        $order = $model->findForLookup((int) $orderIdInput, $contactInput);
                        if ($order) {
                            $items = $model->getDetailsForLookup((int) $order['id']);
                            $singleHistory = $model->getStatusHistory((int) $order['id']);
                        }
                    } else {
                        $orders = $model->findAllForLookup($contactInput);
                        if ($orders) {
                            $orderDetails = $model->getDetailsForOrders(array_column($orders, 'id'));
                            $orderHistories = $model->getStatusHistoryForOrders(array_column($orders, 'id'));
                        }
                    }

                    $found = $hasOrderId ? ($order !== null) : (bool) $orders;
                    if ($found) {
                        $searched = true;
                        $this->clearAttempts();
                    } else {
                        $this->recordAttempt();
                        $error = $hasOrderId
                            ? 'Không tìm thấy đơn hàng khớp với mã đơn và thông tin liên hệ đã nhập.'
                            : 'Không tìm thấy đơn hàng nào khớp với email hoặc số điện thoại đã nhập.';
                    }
                } catch (PDOException | RuntimeException $exception) {
                    $error = $this->reportDatabaseFailure($exception);
                }
            }
        }

        $title = 'Tra cứu đơn hàng';
        $view = 'pages/order-lookup';
        require PATH_VIEW . 'main.php';
    }

    private function attemptsExceeded()
    {
        return count($this->recentAttempts()) >= self::MAX_ATTEMPTS;
    }

    private function recordAttempt()
    {
        $attempts = $this->recentAttempts();
        $attempts[] = time();
        $_SESSION['_order_lookup_attempts'] = array_slice($attempts, -self::MAX_ATTEMPTS);
    }

    private function clearAttempts()
    {
        unset($_SESSION['_order_lookup_attempts']);
    }

    private function recentAttempts()
    {
        $attempts = $_SESSION['_order_lookup_attempts'] ?? [];
        if (!is_array($attempts)) {
            $_SESSION['_order_lookup_attempts'] = [];

            return [];
        }

        $threshold = time() - self::ATTEMPT_WINDOW;
        $attempts = array_values(array_filter(
            array_map('intval', $attempts),
            static function ($timestamp) use ($threshold) {
                return $timestamp >= $threshold;
            }
        ));
        $_SESSION['_order_lookup_attempts'] = $attempts;

        return $attempts;
    }

    public function invoice()
    {
        $orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $contact = trim((string) ($_GET['contact'] ?? ''));
        $order = null;
        $items = [];
        $error = null;

        if ($orderId <= 0 || $contact === '') {
            $error = 'Thiếu thông tin tra cứu hóa đơn.';
        } elseif ($this->attemptsExceeded()) {
            $error = 'Bạn đã thử tra cứu quá nhiều lần. Vui lòng thử lại sau vài phút.';
        } else {
            try {
                $model = new OrderModel();
                $order = $model->findForLookup($orderId, $contact);
                if ($order) {
                    $items = $model->getDetailsForLookup($orderId);
                    $this->clearAttempts();
                } else {
                    $this->recordAttempt();
                    $error = 'Không tìm thấy đơn hàng khớp với thông tin đã nhập.';
                }
            } catch (PDOException | RuntimeException $exception) {
                error_log($exception->getMessage());
                $error = 'Không thể tải hóa đơn lúc này.';
            }
        }

        $title = $order ? 'Hóa đơn #' . (int) $order['id'] : 'Hóa đơn';
        $mode = 'lookup';
        $contactInput = $contact;
        require PATH_VIEW . 'account/invoice.php';
    }
}
