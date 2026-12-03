<?php

class PaymentService
{
    private const ONLINE_METHODS = ['vnpay', 'momo', 'card', 'online'];
    private const ACCESS_TTL = 3600;

    public static function isOnline($method)
    {
        return in_array((string) $method, self::ONLINE_METHODS, true);
    }

    /**
     * Cổng demo chỉ được phép khi cổng thật tương ứng chưa cấu hình.
     * Có thể tắt hoàn toàn bằng PAYMENT_DEMO_MODE=0 trong .env.
     */
    public static function demoEnabled($method)
    {
        if (!self::isOnline($method)) {
            return false;
        }

        $mode = defined('PAYMENT_DEMO_MODE') ? strtolower((string) PAYMENT_DEMO_MODE) : 'auto';
        if (in_array($mode, ['0', 'off', 'false', 'disabled', 'no'], true)) {
            return false;
        }
        if (in_array($mode, ['1', 'on', 'true', 'enabled', 'yes'], true)) {
            return true;
        }

        // auto: không bao giờ mô phỏng một cổng đang được cấu hình thật.
        return $method === 'vnpay' ? !self::vnpayConfigured() : true;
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
     * URL bắt đầu thanh toán. Chỉ VNPay có tích hợp thật; MoMo/thẻ dùng
     * cổng demo local cho đến khi cấu hình thêm cổng tương ứng.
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
