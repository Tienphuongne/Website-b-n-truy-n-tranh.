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
                'Phuong thuc thanh toan nay chua duoc cau hinh. Vui long chon COD hoac chuyen khoan.'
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
        $isDemo = true;
        $paymentToken = $token !== '' ? $token : PaymentService::accessToken($order['id'], $order['user_id'] ?? null);
        require PATH_VIEW . 'payment/gateway.php';
    }

    public function completeDemo()
    {
        $this->requirePost();
        $order = $this->orderFromRequest(true);
        $token = request_string($_POST, 'token', request_string($_POST, 'payment_token'));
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

        $outcome = request_string($_POST, 'outcome', request_string($_POST, 'result'));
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

    public function sepayCheckout()
    {
        $order = $this->orderFromRequest();
        if (!$order || ($order['payment_method'] ?? '') !== 'sepay') {
            flash('danger', 'Khong tim thay don hang SePay can thanh toan.');
            redirect('checkout');
        }

        $token = request_string($_GET, 'token');
        if (!$this->canAccess($order, $token)) {
            http_response_code(403);
            flash('warning', 'Vui long dang nhap dung tai khoan da dat don de thanh toan.');
            redirect('login');
        }
        // Neu vao bang phien dang nhap (khong co token hop le), tao token moi de
        // URL quay ve tu SePay van xac thuc duoc.
        if (!PaymentService::verifyAccessToken($token, (int) $order['id'])) {
            $token = PaymentService::accessToken((int) $order['id'], $order['user_id'] ?? null, 86400);
        }

        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Don hang da huy nen khong the thanh toan.');
            redirect($this->ordersUrl());
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            flash('success', 'Don hang nay da duoc thanh toan.');
            redirect($this->successUrl($order));
        }
        if (!PaymentService::sepayConfigured()) {
            $this->logPayment((int) $order['id'], 'sepay', 'sepay_form_unavailable', $order, [
                'result_status' => 'unavailable',
                'message' => 'SePay is not configured',
            ]);
            flash('warning', 'Cong SePay chua duoc cau hinh. Vui long chon COD/chuyen khoan hoac lien he shop.');
            redirect($this->successUrl($order));
        }

        try {
            $sepayFormHtml = PaymentService::sepayCheckoutFormHtml($order, $token);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $this->logPayment((int) $order['id'], 'sepay', 'sepay_form_error', $order, [
                'result_status' => 'error',
                'message' => $exception->getMessage(),
            ]);
            flash('danger', 'Khong the tao cong thanh toan SePay. Vui long thu lai hoac chon phuong thuc khac.');
            redirect($this->successUrl($order));
        }

        $this->logPayment((int) $order['id'], 'sepay', 'sepay_form', $order, [
            'result_status' => 'redirect',
            'message' => 'Showing SePay checkout form',
        ]);

        $paymentToken = $token !== '' ? $token : PaymentService::accessToken($order['id'], $order['user_id'] ?? null);
        $title = 'Thanh toan SePay don hang #' . (int) $order['id'];
        require PATH_VIEW . 'payment/sepay.php';
    }

    /**
     * Trinh duyet quay ve tu SePay. Khong tin tham so URL: luon xac minh lai
     * bang API chi tiet don hang cua SePay truoc khi ghi nhan thanh toan.
     */
    public function sepayReturn()
    {
        $orderId = filter_var($_GET['order'] ?? 0, FILTER_VALIDATE_INT) ?: 0;
        $token = request_string($_GET, 'token');
        $result = strtolower(request_string($_GET, 'result', 'success'));

        $order = $orderId > 0 ? (new OrderModel())->getForPayment((int) $orderId) : null;
        if (!$order || ($order['payment_method'] ?? '') !== 'sepay') {
            flash('danger', 'Khong tim thay don hang SePay tuong ung.');
            redirect('checkout');
        }
        if (!$this->canAccess($order, $token)) {
            http_response_code(403);
            flash('warning', 'Phien thanh toan khong hop le. Vui long dang nhap lai.');
            redirect('login');
        }
        if (($order['status'] ?? '') === 'cancelled') {
            flash('danger', 'Don hang da huy nen khong the ghi nhan thanh toan.');
            redirect($this->ordersUrl());
        }
        if (($order['payment_status'] ?? '') === 'paid') {
            flash('success', 'Don hang nay da duoc thanh toan.');
            redirect($this->successUrl($order));
        }

        if ($result !== 'success') {
            $this->logPayment($orderId, 'sepay', 'sepay_return_cancelled', $order, [
                'result_status' => $result === 'cancel' ? 'cancelled' : 'failed',
                'message' => 'Customer returned from SePay without success',
            ]);
            flash(
                'warning',
                $result === 'cancel'
                    ? 'Ban da huy thanh toan SePay. Don hang van duoc giu lai de ban thu lai.'
                    : 'Thanh toan SePay chua hoan tat. Ban co the thu lai hoac chon phuong thuc khac.'
            );
            redirect($this->successUrl($order));
        }

        $response = PaymentService::retrieveSepayOrder(PaymentService::sepayInvoiceNumber($orderId));
        if ($response === null) {
            $this->logPayment($orderId, 'sepay', 'sepay_return_unverified', $order, [
                'result_status' => 'unverified',
                'message' => 'Could not verify order with SePay API; waiting for IPN',
            ]);
            flash('warning', 'Chua xac minh duoc giao dich SePay. He thong se cap nhat khi nhan duoc thong bao tu SePay.');
            redirect($this->successUrl($order));
        }

        $payload = PaymentService::sepayOrderData($response);
        $status = strtoupper((string) ($payload['order_status'] ?? ''));
        $amount = (float) ($payload['order_amount'] ?? 0);
        $transactionRef = PaymentService::sepayTransactionReference($payload);

        if ($status !== 'CAPTURED') {
            $this->logPayment($orderId, 'sepay', 'sepay_return_not_captured', $order, [
                'result_status' => $status !== '' ? strtolower($status) : 'unknown',
                'transaction_reference' => $transactionRef,
                'message' => 'SePay order is not captured',
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            flash('warning', 'Giao dich SePay chua hoan tat. Vui long thu lai hoac chon phuong thuc khac.');
            redirect($this->successUrl($order));
        }

        if (abs($amount - (float) $order['total_amount']) > 0.01) {
            $this->logPayment($orderId, 'sepay', 'sepay_return_amount_mismatch', $order, [
                'result_status' => 'amount_mismatch',
                'amount' => (float) $order['total_amount'],
                'transaction_reference' => $transactionRef,
                'message' => 'Amount mismatch',
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            flash('danger', 'So tien thanh toan khong khop voi don hang. Vui long lien he ho tro.');
            redirect($this->successUrl($order));
        }

        try {
            $newlyPaid = (new OrderModel())->markPaymentResult(
                $orderId,
                true,
                $transactionRef,
                'SePay return',
                'sepay',
                (float) $order['total_amount']
            );
            $this->logPayment($orderId, 'sepay', 'sepay_return', $order, [
                'result_status' => $newlyPaid ? 'paid' : 'already_paid',
                'transaction_reference' => $transactionRef,
                'message' => 'SePay return verified with API',
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            if ($newlyPaid) {
                MailService::paymentSuccess($orderId, $transactionRef);
                MailService::paymentReceived($orderId, $transactionRef);
            }
            unset($_SESSION['payment_access'][$orderId]);
            flash('success', 'Thanh toan SePay thanh cong. Don hang da duoc xac nhan.');
            redirect($this->successUrl($order));
        } catch (DomainException | PDOException | RuntimeException $exception) {
            $this->logPayment($orderId, 'sepay', 'sepay_return_error', $order, [
                'result_status' => 'error',
                'transaction_reference' => $transactionRef,
                'message' => $exception->getMessage(),
            ]);
            flash(
                'danger',
                $exception instanceof DomainException
                    ? $exception->getMessage()
                    : $this->reportDatabaseFailure($exception)
            );
            redirect($this->successUrl($order));
        }
    }

    /**
     * IPN server-to-server cua SePay Payment Gateway.
     * Xac thuc header X-Secret-Key, doi chieu so tien va cap nhat don idempotent.
     */
    public function sepayIpn()
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!PaymentService::sepayConfigured()) {
            http_response_code(503);
            echo json_encode(['success' => false, 'message' => 'SePay is not configured']);
            exit;
        }

        $secret = PaymentService::sepayIpnSecret();
        $provided = (string) ($_SERVER['HTTP_X_SECRET_KEY'] ?? '');
        if ($secret === '' || $provided === '' || !hash_equals($secret, $provided)) {
            $this->logPayment(0, 'sepay', 'sepay_ipn_unauthorized', null, [
                'result_status' => 'invalid_secret',
                'message' => 'Invalid X-Secret-Key',
            ]);
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $rawBody = file_get_contents('php://input');
        $payload = json_decode((string) $rawBody, true);
        if (!is_array($payload)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
            exit;
        }

        $notificationType = strtoupper((string) ($payload['notification_type'] ?? ''));
        $orderData = is_array($payload['order'] ?? null) ? $payload['order'] : [];
        $transaction = is_array($payload['transaction'] ?? null) ? $payload['transaction'] : [];
        $invoice = (string) ($orderData['order_invoice_number'] ?? '');
        $orderId = PaymentService::orderIdFromSepayInvoice($invoice);
        $order = $orderId > 0 ? (new OrderModel())->getForPayment($orderId) : null;

        if (!$order || ($order['payment_method'] ?? '') !== 'sepay') {
            $this->logPayment($orderId, 'sepay', 'sepay_ipn_order_not_found', null, [
                'result_status' => 'order_not_found',
                'message' => 'Order not found for invoice ' . limit_text($invoice, 100),
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            // Tra 200 de SePay khong gui lai mot thong bao khong the xu ly.
            echo json_encode(['success' => true, 'message' => 'Order not found']);
            exit;
        }

        if ($notificationType === 'TRANSACTION_VOID') {
            $this->logPayment($orderId, 'sepay', 'sepay_ipn_void', $order, [
                'result_status' => 'void',
                'transaction_reference' => (string) ($transaction['transaction_id'] ?? ($transaction['id'] ?? '')),
                'message' => 'SePay transaction voided',
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            echo json_encode(['success' => true]);
            exit;
        }

        if ($notificationType !== 'ORDER_PAID') {
            $this->logPayment($orderId, 'sepay', 'sepay_ipn_ignored', $order, [
                'result_status' => strtolower($notificationType) ?: 'unknown',
                'message' => 'Notification type ignored',
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            echo json_encode(['success' => true]);
            exit;
        }

        $status = strtoupper((string) ($orderData['order_status'] ?? ''));
        $transactionStatus = strtoupper((string) ($transaction['transaction_status'] ?? ''));
        $amount = (float) ($orderData['order_amount'] ?? ($transaction['transaction_amount'] ?? 0));
        $transactionRef = (string) ($transaction['transaction_id'] ?? ($transaction['id'] ?? $invoice));

        if (($status !== '' && $status !== 'CAPTURED') || ($transactionStatus !== '' && $transactionStatus !== 'APPROVED')) {
            $this->logPayment($orderId, 'sepay', 'sepay_ipn_not_approved', $order, [
                'result_status' => strtolower($status ?: $transactionStatus),
                'transaction_reference' => $transactionRef,
                'message' => 'SePay notification is not an approved payment',
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            echo json_encode(['success' => true, 'message' => 'Not an approved payment']);
            exit;
        }

        if (abs($amount - (float) $order['total_amount']) > 0.01) {
            $this->logPayment($orderId, 'sepay', 'sepay_ipn_amount_mismatch', $order, [
                'result_status' => 'amount_mismatch',
                'amount' => (float) $order['total_amount'],
                'transaction_reference' => $transactionRef,
                'message' => 'Amount mismatch',
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            echo json_encode(['success' => true, 'message' => 'Amount mismatch recorded']);
            exit;
        }

        try {
            $newlyPaid = (new OrderModel())->markPaymentResult(
                $orderId,
                true,
                $transactionRef,
                'SePay IPN',
                'sepay',
                (float) $order['total_amount']
            );
            $this->logPayment($orderId, 'sepay', 'sepay_ipn', $order, [
                'result_status' => $newlyPaid ? 'paid' : 'already_paid',
                'transaction_reference' => $transactionRef,
                'message' => 'SePay IPN processed',
                'payload_excerpt' => $this->safePayloadExcerpt($payload),
            ]);
            if ($newlyPaid) {
                MailService::paymentSuccess($orderId, $transactionRef);
                MailService::paymentReceived($orderId, $transactionRef);
            }
            echo json_encode(['success' => true]);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $this->logPayment($orderId, 'sepay', 'sepay_ipn_error', $order, [
                'result_status' => 'error',
                'transaction_reference' => $transactionRef,
                'message' => $exception->getMessage(),
            ]);
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Could not process payment']);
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