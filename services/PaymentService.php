<?php

class PaymentService
{
    private const ONLINE_METHODS = ['sepay', 'online'];
    private const ACCESS_TTL = 3600;

    public static function isOnline($method)
    {
        return in_array((string) $method, self::ONLINE_METHODS, true);
    }

        /**
     * Cong demo chi duoc bat khi duoc cho phep ro rang.
     * - PAYMENT_DEMO_MODE=0: tat (khuyen nghi production).
     * - PAYMENT_DEMO_MODE=1: bat (chi dung local/demo).
     * - auto: chi bat cho local/debug va khi cong that chua cau hinh.
     */
    public static function demoEnabled($method)
    {
        if (!self::isOnline($method)) {
            return false;
        }

        $mode = defined('PAYMENT_DEMO_MODE') ? strtolower(trim((string) PAYMENT_DEMO_MODE)) : 'auto';
        if (in_array($mode, ['0', 'off', 'false', 'disabled', 'no'], true)) {
            return false;
        }
        if (in_array($mode, ['1', 'on', 'true', 'enabled', 'yes'], true)) {
            return true;
        }

        // auto: chi cho phep demo tren moi truong debug/local.
        if (!defined('APP_DEBUG') || !APP_DEBUG) {
            return false;
        }

        if ($method === 'sepay') {
            return !self::sepayConfigured();
        }

        return true;
    }

    public static function isAvailable($method)
    {
        $method = (string) $method;
        if (in_array($method, ['cod', 'bank_transfer'], true)) {
            return true;
        }
        if (!self::isOnline($method)) {
            return false;
        }
        if ($method === 'sepay' && self::sepayConfigured()) {
            return true;
        }
        return self::demoEnabled($method);
    }

    public static function isDemoMethod($method)
    {
        $method = (string) $method;
        if (!self::isOnline($method)) {
            return false;
        }
        if ($method === 'sepay' && self::sepayConfigured()) {
            return false;
        }
        return self::demoEnabled($method);
    }

    /**
     * Thong tin chuyen khoan + QR. Mac dinh la tai khoan demo.
     */
    public static function bankTransferInfo(array $order)
    {
        $orderId = (int) ($order['id'] ?? 0);
        $amount = max(0, (int) round((float) ($order['total_amount'] ?? 0)));
        $content = 'TT DH' . $orderId;
        $bankCode = defined('BANK_TRANSFER_BANK_CODE') ? trim((string) BANK_TRANSFER_BANK_CODE) : '';
        $bankName = defined('BANK_TRANSFER_BANK_NAME') ? trim((string) BANK_TRANSFER_BANK_NAME) : '';
        $account = defined('BANK_TRANSFER_ACCOUNT') ? trim((string) BANK_TRANSFER_ACCOUNT) : '';
        $accountName = defined('BANK_TRANSFER_ACCOUNT_NAME') ? trim((string) BANK_TRANSFER_ACCOUNT_NAME) : '';
        $customQr = defined('BANK_TRANSFER_QR_IMAGE') ? trim((string) BANK_TRANSFER_QR_IMAGE) : '';

        $qrUrl = $customQr;
        if ($qrUrl === '' && $bankCode !== '' && $account !== '') {
            $qrUrl = 'https://img.vietqr.io/image/'
                . rawurlencode($bankCode . '-' . $account) . '-compact2.png'
                . '?amount=' . $amount
                . '&addInfo=' . rawurlencode($content)
                . '&accountName=' . rawurlencode($accountName);
        }

        $demo = true;
        if (defined('BANK_TRANSFER_DEMO')) {
            $demo = !in_array(strtolower((string) BANK_TRANSFER_DEMO), ['0', 'off', 'false', 'no'], true);
        }

        return [
            'bank_code' => $bankCode,
            'bank_name' => $bankName !== '' ? $bankName : $bankCode,
            'account' => $account,
            'account_name' => $accountName,
            'amount' => $amount,
            'content' => $content,
            'qr_url' => $qrUrl,
            'is_demo' => $demo,
        ];
    }

    /**
     * Token ngắn hạn gắn với phiên hiện tại để mở trang xác nhận / cổng thanh toán.
     * Token không chứa thông tin nhạy cảm và không dùng lại được ở phiên khác.
     */
    public static function accessToken($orderId, $userId = null, $ttl = self::ACCESS_TTL)
    {
        $orderId = (int) $orderId;
        $userId = (int) ($userId ?? ($_SESSION['user']['id'] ?? 0));
        $expiresAt = time() + max(60, (int) $ttl);
        $payload = $orderId . ':' . $userId . ':' . $expiresAt;
        $encoded = self::base64UrlEncode($payload);
        $signature = self::base64UrlEncode(hash_hmac('sha256', $encoded, self::accessSecret(), true));

        return $encoded . '.' . $signature;
    }

    public static function verifyAccessToken($token, $orderId, $userId = null)
    {
        if (!is_string($token) || $token === '' || strpos($token, '.') === false) {
            return false;
        }

        [$encoded, $signature] = explode('.', $token, 2);
        $expected = self::base64UrlEncode(hash_hmac('sha256', $encoded, self::accessSecret(), true));
        if (!hash_equals($expected, (string) $signature)) {
            return false;
        }

        $payload = self::base64UrlDecode($encoded);
        if ($payload === false) {
            return false;
        }
        $parts = explode(':', $payload);
        if (count($parts) !== 3) {
            return false;
        }

        [$tokenOrderId, $tokenUserId, $expiresAt] = array_map('intval', $parts);
        if ($tokenOrderId !== (int) $orderId || $expiresAt < time()) {
            return false;
        }

        $sessionUserId = (int) ($userId ?? ($_SESSION['user']['id'] ?? 0));
        // Token khách (userId = 0) vẫn hợp lệ trong đúng phiên đã tạo token.
        if ($tokenUserId !== 0 && $sessionUserId !== 0 && $tokenUserId !== $sessionUserId) {
            return false;
        }

        return true;
    }

    public static function canAccessOrder(array $order, $token = '')
    {
        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId < 1) {
            return false;
        }
        if (self::verifyAccessToken($token, $orderId)) {
            return true;
        }

        $sessionUserId = (int) ($_SESSION['user']['id'] ?? 0);
        if ($sessionUserId > 0 && (int) ($order['user_id'] ?? 0) === $sessionUserId) {
            return true;
        }

        $expiresAt = $_SESSION['payment_access'][$orderId] ?? 0;

        return is_int($expiresAt) && $expiresAt >= time();
    }

    private static function accessSecret()
    {
        if (empty($_SESSION['_payment_access_secret']) || !is_string($_SESSION['_payment_access_secret'])) {
            $_SESSION['_payment_access_secret'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_payment_access_secret'];
    }

    private static function base64UrlEncode($value)
    {
        return rtrim(strtr(base64_encode((string) $value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode($value)
    {
        $padded = strtr((string) $value, '-_', '+/');
        $padded .= str_repeat('=', (4 - strlen($padded) % 4) % 4);

        return base64_decode($padded, true);
    }

    public static function label($method)
    {
        return MailService::paymentLabel($method);
    }

    /**
     * SePay chi kha dung khi da cau hinh merchant/secret va da cai SDK qua Composer.
     */
    public static function sepayConfigured()
    {
        return defined('SEPAY_MERCHANT_ID')
            && defined('SEPAY_SECRET_KEY')
            && SEPAY_MERCHANT_ID !== ''
            && SEPAY_SECRET_KEY !== ''
            && class_exists('\\SePay\\SePayClient')
            && class_exists('\\SePay\\Builders\\CheckoutBuilder');
    }

    public static function sepayEnvironment()
    {
        $environment = defined('SEPAY_ENVIRONMENT') ? strtolower((string) SEPAY_ENVIRONMENT) : 'sandbox';

        if ($environment === 'production' && class_exists('\\SePay\\SePayClient')) {
            return \SePay\SePayClient::ENVIRONMENT_PRODUCTION;
        }

        return 'sandbox';
    }

    /**
     * Ma hoa don gui sang SePay. On dinh theo don hang de doi soat IPN.
     */
    public static function sepayInvoiceNumber($orderId)
    {
        return 'DH' . (int) $orderId;
    }

    public static function orderIdFromSepayInvoice($invoice)
    {
        if (preg_match('/^DH(\d+)$/i', trim((string) $invoice), $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }

    public static function sepayIpnSecret()
    {
        $secret = defined('SEPAY_IPN_SECRET') ? trim((string) SEPAY_IPN_SECRET) : '';
        if ($secret === '' && defined('SEPAY_SECRET_KEY')) {
            $secret = trim((string) SEPAY_SECRET_KEY);
        }

        return $secret;
    }

    private static function sepayClient()
    {
        return new \SePay\SePayClient(
            SEPAY_MERCHANT_ID,
            SEPAY_SECRET_KEY,
            self::sepayEnvironment(),
            ['timeout' => 20, 'retry_attempts' => 1]
        );
    }

    /**
     * Tao form checkout SePay bang SDK chinh thuc. Tra ve HTML de view hien thi.
     */
    public static function sepayCheckoutFormHtml(array $order, $token = '', array $formAttributes = [])
    {
        if (!self::sepayConfigured()) {
            throw new RuntimeException('Cong thanh toan SePay chua duoc cau hinh.');
        }

        $orderId = (int) ($order['id'] ?? 0);
        $amount = max(0, (int) round((float) ($order['total_amount'] ?? 0)));
        if ($orderId < 1 || $amount < 1) {
            throw new RuntimeException('Don hang khong hop le de thanh toan SePay.');
        }

        if ($token === '' || !self::verifyAccessToken((string) $token, $orderId)) {
            $token = self::accessToken($orderId, $order['user_id'] ?? null, 86400);
        }
        $returnQuery = 'order=' . $orderId . '&token=' . rawurlencode((string) $token);

        $builder = \SePay\Builders\CheckoutBuilder::make()
            ->currency('VND')
            ->orderAmount($amount)
            ->operation('PURCHASE')
            ->orderInvoiceNumber(self::sepayInvoiceNumber($orderId))
            ->orderDescription(self::asciiText('Thanh toan don hang #' . $orderId))
            ->successUrl(absolute_url('payment/sepay-return?' . $returnQuery . '&result=success'))
            ->errorUrl(absolute_url('payment/sepay-return?' . $returnQuery . '&result=error'))
            ->cancelUrl(absolute_url('payment/sepay-return?' . $returnQuery . '&result=cancel'));

        $paymentMethod = defined('SEPAY_PAYMENT_METHOD') ? strtoupper(trim((string) SEPAY_PAYMENT_METHOD)) : '';
        if (in_array($paymentMethod, ['CARD', 'BANK_TRANSFER', 'NAPAS_BANK_TRANSFER'], true)) {
            $builder->paymentMethod($paymentMethod);
        }

        $checkoutData = $builder->build();

        return self::sepayClient()->checkout()->generateFormHtml(
            $checkoutData,
            self::sepayEnvironment(),
            array_merge([
                'id' => 'sepay-checkout-form',
                'class' => 'sepay-checkout-form',
            ], $formAttributes)
        );
    }

    /**
     * Lay chi tiet don hang tu SePay de xac minh server-side (khong tin tham so tren URL).
     */
    public static function retrieveSepayOrder($invoiceNumber)
    {
        if (!self::sepayConfigured()) {
            return null;
        }

        try {
            return self::sepayClient()->orders()->retrieve((string) $invoiceNumber);
        } catch (Throwable $exception) {
            error_log('SePay order lookup failed: ' . $exception->getMessage());

            return null;
        }
    }

    /**
     * Chuan hoa response chi tiet don hang cua SePay (co the nam trong khoa data).
     */
    public static function sepayOrderData($response)
    {
        if (!is_array($response)) {
            return [];
        }

        return isset($response['data']) && is_array($response['data']) ? $response['data'] : $response;
    }

    public static function sepayTransactionReference(array $orderData)
    {
        $transactions = $orderData['transactions'] ?? [];
        if (is_array($transactions) && !empty($transactions)) {
            $first = reset($transactions);
            if (is_array($first)) {
                foreach (['transaction_id', 'id'] as $key) {
                    if (!empty($first[$key])) {
                        return (string) $first[$key];
                    }
                }
            }
        }

        return (string) ($orderData['order_id'] ?? ($orderData['order_invoice_number'] ?? ''));
    }

    /**
     * URL bat dau thanh toan. SePay co tich hop that; phuong thuc online khac
     * (neu bat) dung cong demo local cho den khi cau hinh them cong tuong ung.
     */
    public static function startUrl(array $order)
    {
        $orderId = (int) ($order['id'] ?? 0);
        $method = (string) ($order['payment_method'] ?? '');

        if ($method === 'sepay' && self::sepayConfigured()) {
            $token = self::accessToken($orderId, $order['user_id'] ?? null, 86400);

            return url('payment/sepay?order=' . $orderId . '&token=' . rawurlencode($token));
        }

        return url('payment/gateway?order=' . $orderId);
    }

    private static function asciiText($text)
    {
        $normalized = normalize_search((string) $text);

        return $normalized !== '' ? $normalized : 'Thanh toan don hang';
    }
}
