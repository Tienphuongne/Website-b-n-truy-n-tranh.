<?php

class PaymentService
{
    private const ONLINE_METHODS = ['vnpay', 'online'];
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

        return $method === 'vnpay' ? !self::vnpayConfigured() : true;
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
        if ($method === 'vnpay' && self::vnpayConfigured()) {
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
        if ($method === 'vnpay' && self::vnpayConfigured()) {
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

    public static function vnpayConfigured()
    {
        return VNPAY_TMN_CODE !== '' && VNPAY_HASH_SECRET !== '';
    }

    /**
     * URL bắt đầu thanh toán. Chỉ VNPay có tích hợp thật; phương thức online khác
     * (nếu bật) dùng cổng demo local cho đến khi cấu hình thêm cổng tương ứng.
     */
    public static function startUrl(array $order)
    {
        $orderId = (int) ($order['id'] ?? 0);
        $method = (string) ($order['payment_method'] ?? '');

        if ($method === 'vnpay' && self::vnpayConfigured()) {
            return self::vnpayUrl(
                $orderId,
                (float) ($order['total_amount'] ?? 0),
                'Thanh toan don hang #' . $orderId
            );
        }

        return url('payment/gateway?order=' . $orderId);
    }

    public static function vnpayUrl($orderId, $amount, $orderInfo)
    {
        $returnUrl = VNPAY_RETURN_URL !== '' ? VNPAY_RETURN_URL : absolute_url('payment/vnpay-return');
        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_Command' => 'pay',
            'vnp_TmnCode' => VNPAY_TMN_CODE,
            'vnp_Amount' => (string) max(0, (int) round((float) $amount * 100)),
            'vnp_CurrCode' => 'VND',
            'vnp_TxnRef' => (int) $orderId . '-' . time() . '-' . bin2hex(random_bytes(3)),
            'vnp_OrderInfo' => self::asciiText($orderInfo),
            'vnp_OrderType' => 'other',
            'vnp_Locale' => 'vn',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_IpAddr' => self::clientIp(),
            'vnp_CreateDate' => date('YmdHis'),
        ];
        ksort($params);

        $hashData = self::buildQuery($params);
        $secureHash = hash_hmac('sha512', $hashData, VNPAY_HASH_SECRET);
        $base = rtrim(VNPAY_URL, '?&');

        return $base . '?' . $hashData . '&vnp_SecureHash=' . $secureHash;
    }

    /**
     * Kiểm tra chữ ký VNPay trả về. Trả về mảng tham số nếu hợp lệ, null nếu sai.
     */
    public static function verifyVnpay(array $params)
    {
        if (!self::vnpayConfigured()) {
            return null;
        }
        $secureHash = (string) ($params['vnp_SecureHash'] ?? '');
        if ($secureHash === '') {
            return null;
        }
        if ((string) ($params['vnp_TmnCode'] ?? '') !== VNPAY_TMN_CODE) {
            return null;
        }

        unset($params['vnp_SecureHash'], $params['vnp_SecureHashType']);
        ksort($params);
        $expected = hash_hmac('sha512', self::buildQuery($params), VNPAY_HASH_SECRET);

        return hash_equals($expected, $secureHash) ? $params : null;
    }

    public static function orderIdFromTxnRef($txnRef)
    {
        $txnRef = (string) $txnRef;
        if (preg_match('/^(\d+)/', $txnRef, $matches)) {
            return (int) $matches[1];
        }

        return 0;
    }

    private static function buildQuery(array $params)
    {
        $pairs = [];
        foreach ($params as $key => $value) {
            if ($value === '' || $value === null) {
                continue;
            }
            $pairs[] = urlencode((string) $key) . '=' . urlencode((string) $value);
        }

        return implode('&', $pairs);
    }

    private static function asciiText($text)
    {
        $normalized = normalize_search((string) $text);

        return $normalized !== '' ? $normalized : 'Thanh toan don hang';
    }

    private static function clientIp()
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return '127.0.0.1';
        }

        return $ip;
    }
}
