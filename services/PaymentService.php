<?php

class PaymentService
{
    private const ONLINE_METHODS = ['vnpay', 'momo', 'card', 'online'];

    public static function isOnline($method)
    {
        return in_array((string) $method, self::ONLINE_METHODS, true);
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
            'vnp_TxnRef' => (int) $orderId . '-' . time(),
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
