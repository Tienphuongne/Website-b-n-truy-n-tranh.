<?php

class PaymentController extends BaseController
{
    public function start()
    {
        $order = $this->orderFromRequest();
        if (!$order) {
            flash('danger', 'Không tìm thấy đơn hàng cần thanh toán.');
            redirect('checkout');
        }
        if (!$this->canAccess($order)) {
            http_response_code(403);
            flash('warning', 'Vui lòng đăng nhập đúng tài khoản đã đặt đơn để thanh toán.');
            redirect('login');
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            flash('success', 'Đơn hàng này đã được thanh toán.');
            redirect('checkout?success=' . (int) $order['id'] . '&payment=paid');
        }
        if (!PaymentService::isOnline($order['payment_method'])) {
            redirect('checkout?success=' . (int) $order['id']);
        }

        if ($order['payment_method'] === 'vnpay' && PaymentService::vnpayConfigured()) {
            header('Location: ' . PaymentService::startUrl($order));
            exit;
        }

        $title = 'Thanh toán đơn hàng #' . (int) $order['id'];
        $view = 'payment/gateway';
        $method = (string) $order['payment_method'];
        $isDemo = true;
        require PATH_VIEW . 'main.php';
    }

    public function gateway()
    {
        $this->start();
    }

    public function completeDemo()
    {
        $this->requirePost();
        $order = $this->orderFromRequest(true);
        if (!$order || !$this->canAccess($order) || !PaymentService::isOnline($order['payment_method'])) {
            flash('danger', 'Không thể xử lý thanh toán cho đơn hàng này.');
            redirect('checkout');
        }

        $result = request_string($_POST, 'result');
        if ($result === 'success') {
            try {
                (new OrderModel())->markPaymentResult((int) $order['id'], true, 'DEMO-' . strtoupper(bin2hex(random_bytes(4))));
                MailService::paymentSuccess((int) $order['id'], 'DEMO');
                unset($_SESSION['payment_access'][(int) $order['id']]);
                flash('success', 'Thanh toán demo thành công. Đơn hàng đã được xác nhận.');
                redirect('checkout?success=' . (int) $order['id'] . '&payment=paid');
            } catch (PDOException | RuntimeException $exception) {
                flash('danger', $this->reportDatabaseFailure($exception));
                redirect('payment/gateway?order=' . (int) $order['id']);
            }
        }

        try {
            (new OrderModel())->markPaymentResult((int) $order['id'], false);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }
        flash('warning', 'Thanh toán chưa hoàn tất. Bạn có thể thử lại hoặc chọn COD ở bước đặt hàng.');
        redirect('payment/gateway?order=' . (int) $order['id']);
    }

    public function vnpayReturn()
    {
        $params = PaymentService::verifyVnpay($_GET);
        if ($params === null) {
            flash('danger', 'Chữ ký thanh toán VNPay không hợp lệ.');
            redirect('checkout');
        }

        $orderId = PaymentService::orderIdFromTxnRef($params['vnp_TxnRef'] ?? '');
        $order = $orderId > 0 ? (new OrderModel())->getForPayment($orderId) : null;
        if (!$order || $order['payment_method'] !== 'vnpay') {
            flash('danger', 'Không tìm thấy đơn hàng VNPay tương ứng.');
            redirect('checkout');
        }

        $amount = (int) round((float) $order['total_amount'] * 100);
        $paid = (string) ($params['vnp_ResponseCode'] ?? '') === '00'
            && (string) ($params['vnp_TransactionStatus'] ?? '') === '00'
            && (int) ($params['vnp_Amount'] ?? 0) === $amount;

        try {
            (new OrderModel())->markPaymentResult(
                $orderId,
                $paid,
                (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? ''))
            );
            if ($paid) {
                MailService::paymentSuccess($orderId, (string) ($params['vnp_TransactionNo'] ?? ''));
                unset($_SESSION['payment_access'][$orderId]);
                flash('success', 'Thanh toán VNPay thành công. Đơn hàng đã được xác nhận.');
                redirect('checkout?success=' . $orderId . '&payment=paid');
            }
            flash('warning', 'Giao dịch VNPay chưa thành công. Vui lòng thử lại.');
            redirect('payment/gateway?order=' . $orderId);
        } catch (PDOException | RuntimeException $exception) {
            flash('danger', $this->reportDatabaseFailure($exception));
            redirect('checkout');
        }
    }

    /**
     * IPN dành cho VNPay gọi trực tiếp. Luôn trả JSON theo đúng mã quy ước.
     */
    public function vnpayIpn()
    {
        header('Content-Type: application/json; charset=utf-8');
        $params = PaymentService::verifyVnpay($_GET);
        if ($params === null) {
            echo json_encode(['RspCode' => '97', 'Message' => 'Invalid signature']);
            exit;
        }

        $orderId = PaymentService::orderIdFromTxnRef($params['vnp_TxnRef'] ?? '');
        $order = $orderId > 0 ? (new OrderModel())->getForPayment($orderId) : null;
        if (!$order) {
            echo json_encode(['RspCode' => '01', 'Message' => 'Order not found']);
            exit;
        }
        if ((int) ($params['vnp_Amount'] ?? 0) !== (int) round((float) $order['total_amount'] * 100)) {
            echo json_encode(['RspCode' => '04', 'Message' => 'Invalid amount']);
            exit;
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            echo json_encode(['RspCode' => '02', 'Message' => 'Order already confirmed']);
            exit;
        }

        $paid = (string) ($params['vnp_ResponseCode'] ?? '') === '00'
            && (string) ($params['vnp_TransactionStatus'] ?? '') === '00';
        try {
            (new OrderModel())->markPaymentResult(
                $orderId,
                $paid,
                (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? ''))
            );
            if ($paid) {
                MailService::paymentSuccess($orderId, (string) ($params['vnp_TransactionNo'] ?? ''));
            }
            echo json_encode(['RspCode' => '00', 'Message' => 'Confirm Success']);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            echo json_encode(['RspCode' => '99', 'Message' => 'Unknown error']);
        }
        exit;
    }

    private function orderFromRequest($fromPost = false)
    {
        $raw = $fromPost ? ($_POST['order_id'] ?? null) : ($_GET['order'] ?? null);
        $orderId = filter_var($raw, FILTER_VALIDATE_INT);
        if (!$orderId || $orderId < 1) {
            return null;
        }

        try {
            return (new OrderModel())->getForPayment((int) $orderId);
        } catch (PDOException | RuntimeException $exception) {
            error_log($exception->getMessage());
            return null;
        }
    }

    private function canAccess(array $order)
    {
        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId > 0 && !empty($_SESSION['payment_access'][$orderId])) {
            return true;
        }

        $userId = (int) ($_SESSION['user']['id'] ?? 0);

        return $userId > 0 && (int) ($order['user_id'] ?? 0) === $userId;
    }
}
