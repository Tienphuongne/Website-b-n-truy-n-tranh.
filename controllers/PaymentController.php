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

        $token = request_string($_GET, 'token');
        if (!$this->canAccess($order, $token)) {
            http_response_code(403);
            flash('warning', 'Vui lòng đăng nhập đúng tài khoản đã đặt đơn để thanh toán.');
            redirect('login');
        }

        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Đơn hàng đã hủy nên không thể thanh toán.');
            redirect($this->ordersUrl());
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            flash('success', 'Đơn hàng này đã được thanh toán.');
            redirect($this->successUrl($order));
        }
        if (!PaymentService::isOnline($order['payment_method'])) {
            redirect($this->successUrl($order));
        }

        if ($order['payment_method'] === 'vnpay' && PaymentService::vnpayConfigured()) {
            header('Location: ' . PaymentService::startUrl($order));
            exit;
        }

        if (!PaymentService::demoEnabled($order['payment_method'])) {
            flash('danger', 'Cổng thanh toán chưa được cấu hình cho phương thức này.');
            redirect($this->ordersUrl());
        }

        $title = 'Thanh toán đơn hàng #' . (int) $order['id'];
        $view = 'payment/gateway';
        $method = (string) $order['payment_method'];
        $paymentToken = PaymentService::accessToken((int) $order['id'], $order['user_id'] ?? null);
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
        $token = request_string($_POST, 'payment_token');
        if (!$order || !$this->canAccess($order, $token) || !PaymentService::isOnline($order['payment_method'])) {
            flash('danger', 'Không thể xử lý thanh toán cho đơn hàng này.');
            redirect('checkout');
        }

        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Đơn hàng đã hủy nên không thể thanh toán.');
            redirect($this->ordersUrl());
        }
        if (!PaymentService::demoEnabled($order['payment_method'])) {
            http_response_code(403);
            flash('danger', 'Thanh toán demo đã bị tắt cho phương thức này.');
            redirect($this->ordersUrl());
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            flash('success', 'Đơn hàng này đã được thanh toán.');
            redirect($this->successUrl($order));
        }

        $result = request_string($_POST, 'result');
        if ($result === 'success') {
            try {
                $reference = 'DEMO-' . strtoupper(bin2hex(random_bytes(4)));
                $newlyPaid = (new OrderModel())->markPaymentResult(
                    (int) $order['id'],
                    true,
                    $reference
                );
                if ($newlyPaid) {
                    MailService::paymentSuccess((int) $order['id'], $reference);
                    MailService::paymentReceived((int) $order['id'], $reference);
                }
                unset($_SESSION['payment_access'][(int) $order['id']]);
                flash('success', 'Thanh toán demo thành công. Đơn hàng đã được xác nhận.');
                redirect($this->successUrl($order));
            } catch (DomainException | PDOException | RuntimeException $exception) {
                flash(
                    'danger',
                    $exception instanceof DomainException
                        ? $exception->getMessage()
                        : $this->reportDatabaseFailure($exception)
                );
                redirect('payment/gateway?order=' . (int) $order['id'] . '&token=' . rawurlencode($token));
            }
        }

        try {
            (new OrderModel())->markPaymentResult((int) $order['id'], false);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }
        flash('warning', 'Thanh toán chưa hoàn tất. Bạn có thể thử lại hoặc chọn COD ở bước đặt hàng.');
        redirect('payment/gateway?order=' . (int) $order['id'] . '&token=' . rawurlencode($token));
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
        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Đơn hàng đã hủy nên không thể ghi nhận thanh toán.');
            redirect('checkout');
        }

        $amount = (int) round((float) $order['total_amount'] * 100);
        if ((int) ($params['vnp_Amount'] ?? 0) !== $amount) {
            flash('danger', 'Số tiền thanh toán không khớp với đơn hàng. Vui lòng liên hệ hỗ trợ.');
            redirect('checkout');
        }

        $paid = (string) ($params['vnp_ResponseCode'] ?? '') === '00'
            && (string) ($params['vnp_TransactionStatus'] ?? '') === '00';

        try {
            $transactionRef = (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? ''));
            $newlyPaid = (new OrderModel())->markPaymentResult(
                $orderId,
                $paid,
                $transactionRef
            );
            if ($paid) {
                if ($newlyPaid) {
                    MailService::paymentSuccess($orderId, $transactionRef);
                    MailService::paymentReceived($orderId, $transactionRef);
                }
                unset($_SESSION['payment_access'][$orderId]);
                flash('success', 'Thanh toán VNPay thành công. Đơn hàng đã được xác nhận.');
                redirect($this->successUrl($order));
            }
            flash('warning', 'Giao dịch VNPay chưa thành công. Vui lòng thử lại.');
            redirect(
                'payment/gateway?order=' . $orderId
                . '&token=' . rawurlencode(PaymentService::accessToken($orderId, $order['user_id'] ?? null))
            );
        } catch (DomainException | PDOException | RuntimeException $exception) {
            flash(
                'danger',
                $exception instanceof DomainException
                    ? $exception->getMessage()
                    : $this->reportDatabaseFailure($exception)
            );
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
        if (!$order || $order['payment_method'] !== 'vnpay') {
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
        if (($order['status'] ?? '') === 'cancelled') {
            echo json_encode(['RspCode' => '02', 'Message' => 'Order cancelled']);
            exit;
        }

        $paid = (string) ($params['vnp_ResponseCode'] ?? '') === '00'
            && (string) ($params['vnp_TransactionStatus'] ?? '') === '00';
        try {
            $transactionRef = (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? ''));
            $newlyPaid = (new OrderModel())->markPaymentResult(
                $orderId,
                $paid,
                $transactionRef
            );
            if ($paid && $newlyPaid) {
                MailService::paymentSuccess($orderId, $transactionRef);
                MailService::paymentReceived($orderId, $transactionRef);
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

    private function canAccess(array $order, $token = '')
    {
        return PaymentService::canAccessOrder($order, $token);
    }

    private function successUrl(array $order)
    {
        $orderId = (int) ($order['id'] ?? 0);
        $token = PaymentService::accessToken($orderId, $order['user_id'] ?? null);

        return 'checkout?success=' . $orderId . '&token=' . rawurlencode($token);
    }

    private function ordersUrl()
    {
        return !empty($_SESSION['user']['id']) ? 'account?tab=orders' : '';
    }
}
