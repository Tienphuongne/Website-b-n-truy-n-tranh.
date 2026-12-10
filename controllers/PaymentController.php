<?php

class PaymentController extends BaseController
{
    public function start()
    {
        $order = $this->orderFromRequest();
        if (!$order) {
            flash('danger', 'Khong tim thay don hang can thanh toan.');
            redirect('checkout');
        }

        $token = request_string($_GET, 'token');
        if (!$this->canAccess($order, $token)) {
            http_response_code(403);
            flash('warning', 'Vui long dang nhap dung tai khoan da dat don de thanh toan.');
            redirect('login');
        }

        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Don hang da huy nen khong the thanh toan.');
            redirect($this->ordersUrl());
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            flash('success', 'Don hang nay da duoc thanh toan.');
            redirect($this->successUrl($order));
        }
        if (!PaymentService::isOnline($order['payment_method'])) {
            redirect($this->successUrl($order));
        }

        $paymentUrl = PaymentService::startUrl($order);
        if ($paymentUrl === null) {
            $this->logPayment((int) $order['id'], (string) $order['payment_method'], 'start_unavailable', $order, [
                'result_status' => 'unavailable',
                'message' => 'Payment method unavailable or not configured',
            ]);
            flash(
                'warning',
                ($order['payment_method'] ?? '') === 'vnpay' && !PaymentService::vnpayConfigured()
                    ? 'Cong VNPAY chua duoc cau hinh. Vui long chon COD/chuyen khoan hoac lien he shop.'
                    : 'Phuong thuc thanh toan nay chua duoc cau hinh. Vui long chon COD hoac chuyen khoan.'
            );
            redirect($this->successUrl($order));
        }

        $this->logPayment((int) $order['id'], (string) $order['payment_method'], 'start', $order, [
            'result_status' => 'redirect',
            'message' => 'Redirecting to payment gateway',
        ]);
        redirect($paymentUrl);
    }

    public function gateway()
    {
        $order = $this->orderFromRequest();
        if (!$order || !PaymentService::isOnline($order['payment_method'])) {
            flash('danger', 'Don hang khong hop le cho cong thanh toan.');
            redirect('checkout');
        }

        $token = request_string($_GET, 'token');
        if (!$this->canAccess($order, $token)) {
            http_response_code(403);
            flash('warning', 'Vui long dang nhap dung tai khoan da dat don de thanh toan.');
            redirect('login');
        }

        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Don hang da huy nen khong the thanh toan.');
            redirect($this->ordersUrl());
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            flash('success', 'Don hang nay da duoc thanh toan.');
            redirect($this->successUrl($order));
        }
        if (!PaymentService::demoEnabled($order['payment_method'])) {
            $this->logPayment((int) $order['id'], (string) $order['payment_method'], 'demo_blocked', $order, [
                'result_status' => 'blocked',
                'message' => 'Demo gateway disabled',
            ]);
            flash('warning', 'Cong thanh toan demo da duoc tat. Vui long dung phuong thuc thanh toan that hoac lien he shop.');
            redirect($this->successUrl($order));
        }

        $title = 'Thanh toan don hang #' . (int) $order['id'];
        $paymentToken = $token !== '' ? $token : PaymentService::accessToken($order['id'], $order['user_id'] ?? null);
        require PATH_VIEW . 'payment/gateway.php';
    }

    public function completeDemo()
    {
        $this->requirePost();
        $order = $this->orderFromRequest(true);
        $token = request_string($_POST, 'token');
        if (!$order || !PaymentService::isOnline($order['payment_method'])) {
            flash('danger', 'Khong tim thay don hang can thanh toan.');
            redirect('checkout');
        }
        if (!$this->canAccess($order, $token)) {
            http_response_code(403);
            flash('warning', 'Phien thanh toan khong hop le. Vui long dang nhap lai.');
            redirect('login');
        }
        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Don hang da huy nen khong the thanh toan.');
            redirect($this->ordersUrl());
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            flash('success', 'Don hang nay da duoc thanh toan.');
            redirect($this->successUrl($order));
        }
        if (!PaymentService::demoEnabled($order['payment_method'])) {
            flash('warning', 'Cong thanh toan demo da duoc tat.');
            redirect($this->successUrl($order));
        }

        $outcome = request_string($_POST, 'outcome');
        $paid = $outcome === 'success';
        $reference = strtoupper((string) $order['payment_method']) . '-DEMO-' . (int) $order['id'] . '-' . date('YmdHis');

        try {
            $newlyPaid = (new OrderModel())->markPaymentResult(
                (int) $order['id'],
                $paid,
                $reference,
                'Cong thanh toan demo',
                (string) $order['payment_method'],
                (float) $order['total_amount']
            );
            if ($paid) {
                if ($newlyPaid) {
                    MailService::paymentSuccess($order['id'], $reference);
                    MailService::paymentReceived($order['id'], $reference);
                }
                unset($_SESSION['payment_access'][$order['id']]);
                flash('success', 'Thanh toan demo thanh cong. Don hang da duoc xac nhan.');
                redirect($this->successUrl($order));
            }

            flash('warning', 'Thanh toan chua thanh cong. Ban co the thu lai.');
            redirect('payment/gateway?order=' . (int) $order['id'] . '&token=' . rawurlencode($token));
        } catch (DomainException | PDOException | RuntimeException $exception) {
            flash(
                'danger',
                $exception instanceof DomainException
                    ? $exception->getMessage()
                    : $this->reportDatabaseFailure($exception)
            );
            redirect($this->successUrl($order));
        }
    }

    public function vnpayReturn()
    {
        $raw = $_GET;
        $params = PaymentService::verifyVnpay($raw);
        $orderId = PaymentService::orderIdFromTxnRef((string) ($raw['vnp_TxnRef'] ?? ''));
        if ($params === null) {
            $this->logPayment($orderId, 'vnpay', 'vnpay_return_invalid_signature', null, [
                'result_status' => 'invalid_signature',
                'signature_valid' => 0,
                'message' => 'Invalid VNPay signature',
                'payload_excerpt' => $this->safePayloadExcerpt($raw),
            ]);
            flash('danger', 'Chu ky VNPay khong hop le. Giao dich bi tu choi.');
            redirect('checkout');
        }

        $order = $orderId > 0 ? (new OrderModel())->getForPayment($orderId) : null;
        if (!$order || ($order['payment_method'] ?? '') !== 'vnpay') {
            $this->logPayment($orderId, 'vnpay', 'vnpay_return_order_not_found', $order, [
                'result_status' => 'order_not_found',
                'signature_valid' => 1,
                'message' => 'Order not found or payment method mismatch',
                'payload_excerpt' => $this->safePayloadExcerpt($params),
            ]);
            flash('danger', 'Khong tim thay don hang VNPay tuong ung.');
            redirect('checkout');
        }
        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Don hang da huy nen khong the ghi nhan thanh toan.');
            redirect('checkout');
        }

        $amount = (int) round((float) $order['total_amount'] * 100);
        if ((int) ($params['vnp_Amount'] ?? 0) !== $amount) {
            $this->logPayment($orderId, 'vnpay', 'vnpay_return_amount_mismatch', $order, [
                'result_status' => 'amount_mismatch',
                'signature_valid' => 1,
                'amount' => (float) $order['total_amount'],
                'transaction_reference' => (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? '')),
                'message' => 'Amount mismatch',
                'payload_excerpt' => $this->safePayloadExcerpt($params),
            ]);
            flash('danger', 'So tien thanh toan khong khop voi don hang. Vui long lien he ho tro.');
            redirect('checkout');
        }

        $paid = (string) ($params['vnp_ResponseCode'] ?? '') === '00'
            && (string) ($params['vnp_TransactionStatus'] ?? '00') === '00';
        $transactionRef = (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? ''));

        try {
            $newlyPaid = (new OrderModel())->markPaymentResult(
                $orderId,
                $paid,
                $transactionRef,
                'VNPay return',
                'vnpay',
                (float) $order['total_amount']
            );
            $this->logPayment($orderId, 'vnpay', 'vnpay_return', $order, [
                'result_status' => $paid ? ($newlyPaid ? 'paid' : 'already_paid') : 'failed',
                'signature_valid' => 1,
                'transaction_reference' => $transactionRef,
                'message' => 'VNPay return processed',
                'payload_excerpt' => $this->safePayloadExcerpt($params),
            ]);

            if ($paid) {
                if ($newlyPaid) {
                    MailService::paymentSuccess($orderId, $transactionRef);
                    MailService::paymentReceived($orderId, $transactionRef);
                }
                unset($_SESSION['payment_access'][$orderId]);
                flash('success', 'Thanh toan VNPay thanh cong. Don hang da duoc xac nhan.');
                redirect($this->successUrl($order));
            }

            flash('warning', 'Giao dich VNPay chua thanh cong. Vui long thu lai hoac chon phuong thuc khac.');
            redirect($this->successUrl($order));
        } catch (DomainException | PDOException | RuntimeException $exception) {
            $this->logPayment($orderId, 'vnpay', 'vnpay_return_error', $order, [
                'result_status' => 'error',
                'signature_valid' => 1,
                'transaction_reference' => $transactionRef,
                'message' => $exception->getMessage(),
                'payload_excerpt' => $this->safePayloadExcerpt($params),
            ]);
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
     * IPN cho VNPay server-to-server. Luon tra JSON theo ma VNPay.
     */
    public function vnpayIpn()
    {
        header('Content-Type: application/json; charset=utf-8');
        $raw = $_GET;
        if (empty($raw['vnp_SecureHash']) && !empty($_POST)) {
            $raw = $_POST;
        }
        $params = PaymentService::verifyVnpay($raw);
        $orderId = PaymentService::orderIdFromTxnRef((string) ($raw['vnp_TxnRef'] ?? ''));

        if ($params === null) {
            $this->logPayment($orderId, 'vnpay', 'vnpay_ipn_invalid_signature', null, [
                'result_status' => 'invalid_signature',
                'signature_valid' => 0,
                'message' => 'Invalid VNPay signature',
                'payload_excerpt' => $this->safePayloadExcerpt($raw),
            ]);
            echo json_encode(['RspCode' => '97', 'Message' => 'Invalid signature']);
            exit;
        }

        $order = $orderId > 0 ? (new OrderModel())->getForPayment($orderId) : null;
        if (!$order || ($order['payment_method'] ?? '') !== 'vnpay') {
            $this->logPayment($orderId, 'vnpay', 'vnpay_ipn_order_not_found', $order, [
                'result_status' => 'order_not_found',
                'signature_valid' => 1,
                'message' => 'Order not found or payment method mismatch',
                'payload_excerpt' => $this->safePayloadExcerpt($params),
            ]);
            echo json_encode(['RspCode' => '01', 'Message' => 'Order not found']);
            exit;
        }

        $amount = (int) round((float) $order['total_amount'] * 100);
        if ((int) ($params['vnp_Amount'] ?? 0) !== $amount) {
            $this->logPayment($orderId, 'vnpay', 'vnpay_ipn_amount_mismatch', $order, [
                'result_status' => 'amount_mismatch',
                'signature_valid' => 1,
                'transaction_reference' => (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? '')),
                'message' => 'Amount mismatch',
                'payload_excerpt' => $this->safePayloadExcerpt($params),
            ]);
            echo json_encode(['RspCode' => '04', 'Message' => 'Invalid amount']);
            exit;
        }

        if (($order['payment_status'] ?? '') === 'paid') {
            $this->logPayment($orderId, 'vnpay', 'vnpay_ipn_already_paid', $order, [
                'result_status' => 'already_paid',
                'signature_valid' => 1,
                'transaction_reference' => (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? '')),
                'message' => 'Already confirmed',
            ]);
            echo json_encode(['RspCode' => '02', 'Message' => 'Order already confirmed']);
            exit;
        }
        if (($order['status'] ?? '') === 'cancelled') {
            echo json_encode(['RspCode' => '02', 'Message' => 'Order cancelled']);
            exit;
        }

        $paid = (string) ($params['vnp_ResponseCode'] ?? '') === '00'
            && (string) ($params['vnp_TransactionStatus'] ?? '00') === '00';
        $transactionRef = (string) ($params['vnp_TransactionNo'] ?? ($params['vnp_TxnRef'] ?? ''));

        try {
            $newlyPaid = (new OrderModel())->markPaymentResult(
                $orderId,
                $paid,
                $transactionRef,
                'VNPay IPN',
                'vnpay',
                (float) $order['total_amount']
            );
            $this->logPayment($orderId, 'vnpay', 'vnpay_ipn', $order, [
                'result_status' => $paid ? ($newlyPaid ? 'paid' : 'already_paid') : 'failed',
                'signature_valid' => 1,
                'transaction_reference' => $transactionRef,
                'message' => 'VNPay IPN processed',
                'payload_excerpt' => $this->safePayloadExcerpt($params),
            ]);
            if ($paid && $newlyPaid) {
                MailService::paymentSuccess($orderId, $transactionRef);
                MailService::paymentReceived($orderId, $transactionRef);
            }
            echo json_encode(['RspCode' => '00', 'Message' => 'Confirm Success']);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $this->logPayment($orderId, 'vnpay', 'vnpay_ipn_error', $order, [
                'result_status' => 'error',
                'signature_valid' => 1,
                'transaction_reference' => $transactionRef,
                'message' => $exception->getMessage(),
                'payload_excerpt' => $this->safePayloadExcerpt($params),
            ]);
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

    private function logPayment($orderId, $gateway, $action, $order, array $context = [])
    {
        try {
            $model = new OrderModel();
            $model->logPaymentEvent((int) $orderId, (string) $gateway, (string) $action, $context + [
                'amount' => isset($order['total_amount']) ? (float) $order['total_amount'] : ($context['amount'] ?? null),
            ]);
        } catch (Throwable $e) {
            error_log('payment log failed: ' . $e->getMessage());
        }
    }

    private function safePayloadExcerpt(array $params)
    {
        $safe = [];
        foreach ($params as $key => $value) {
            $k = (string) $key;
            if (stripos($k, 'securehash') !== false || stripos($k, 'secret') !== false) {
                continue;
            }
            $safe[$k] = is_scalar($value) ? (string) $value : '';
        }
        return json_encode($safe, JSON_UNESCAPED_UNICODE);
    }
}