<?php

class MailService
{
    /**
     * Gửi email qua mail() nếu đã cấu hình MAIL_FROM. Mọi email đều được lưu
     * vào data/mail/YYYY-MM-DD/*.json để xem lại trong trang quản trị khi
     * môi trường local chưa có SMTP.
     */
    public static function send($to, $subject, $html, $context = 'general', $logWhenNoRecipient = false)
    {
        $to = trim((string) $to);
        $validRecipient = filter_var($to, FILTER_VALIDATE_EMAIL) !== false;
        if (!$validRecipient && !$logWhenNoRecipient) {
            return false;
        }

        $subject = trim(str_replace(["\r", "\n"], ' ', (string) $subject));
        $html = (string) $html;
        $sent = false;

        if ($validRecipient && MAIL_FROM !== '') {
            $headers = 'MIME-Version: 1.0' . "\r\n"
                . 'Content-Type: text/html; charset=UTF-8' . "\r\n"
                . 'From: ' . MAIL_FROM . "\r\n"
                . 'Reply-To: ' . MAIL_FROM . "\r\n";
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $sent = @mail($to, $encodedSubject, $html, $headers);
        }

        try {
            $directory = PATH_DATA . 'mail/' . date('Y-m-d') . '/';
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                return $sent;
            }
            $record = [
                'to' => $validRecipient
                    ? $to
                    : ($to === '' ? '(chưa cấu hình email nhận thông báo)' : $to . ' (không hợp lệ)'),
                'subject' => $subject,
                'context' => (string) $context,
                'sent' => $sent,
                'created_at' => date('Y-m-d H:i:s'),
                'body' => $html,
            ];
            $fileName = date('His') . '-' . bin2hex(random_bytes(4)) . '.json';
            file_put_contents(
                $directory . $fileName,
                json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)
            );
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }

        return $sent;
    }

    public static function passwordReset($to, $name, $link)
    {
        $safeName = e($name !== '' ? $name : 'bạn');
        $content = '<p>Xin chào <strong>' . $safeName . '</strong>,</p>'
            . '<p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản TruyenThuVi của bạn.</p>'
            . '<p>Link có hiệu lực trong <strong>60 phút</strong>:</p>'
            . self::button('Đặt lại mật khẩu', $link)
            . '<p style="font-size:13px;color:#666">Nếu bạn không yêu cầu, hãy bỏ qua email này. Mật khẩu hiện tại vẫn an toàn.</p>';

        return self::send(
            $to,
            'Đặt lại mật khẩu TruyenThuVi',
            self::layout('Đặt lại mật khẩu', 'Yêu cầu thay đổi mật khẩu', $content),
            'password_reset'
        );
    }

    public static function orderConfirmation($orderId)
    {
        $order = self::order($orderId);
        if (!$order || empty($order['email'])) {
            return false;
        }

        $content = '<p>Xin chào <strong>' . e($order['customer_name']) . '</strong>,</p>'
            . '<p>Cảm ơn bạn đã đặt hàng tại <strong>TruyenThuVi</strong>. Đơn hàng <strong>#' . (int) $order['id'] . '</strong> đã được ghi nhận.</p>'
            . self::orderTable($order)
            . '<p><strong>Địa chỉ nhận hàng:</strong> ' . e(self::address($order)) . '</p>'
            . '<p><strong>Phương thức thanh toán:</strong> ' . e(self::paymentLabel($order['payment_method'])) . '</p>'
            . '<p><strong>Trạng thái:</strong> ' . e(self::statusLabel($order['status'])) . '</p>'
            . self::button('Xem đơn hàng', absolute_url('account?tab=orders&order=' . (int) $order['id']))
            . '<p style="font-size:13px;color:#666">Chúng tôi sẽ liên hệ xác nhận đơn hàng sớm nhất.</p>';

        return self::send(
            $order['email'],
            'Xác nhận đơn hàng #' . (int) $order['id'] . ' - TruyenThuVi',
            self::layout('Đặt hàng thành công', 'Đơn hàng #' . (int) $order['id'], $content),
            'order_confirmation'
        );
    }

    public static function orderStatusChanged($orderId, $oldStatus)
    {
        $order = self::order($orderId);
        if (!$order || empty($order['email']) || $order['status'] === $oldStatus) {
            return false;
        }

        $content = '<p>Xin chào <strong>' . e($order['customer_name']) . '</strong>,</p>'
            . '<p>Đơn hàng <strong>#' . (int) $order['id'] . '</strong> vừa được cập nhật trạng thái.</p>'
            . '<p style="font-size:16px"><strong>' . e(self::statusLabel($oldStatus)) . '</strong> → <strong style="color:#f05a35">' . e(self::statusLabel($order['status'])) . '</strong></p>'
            . self::orderTable($order)
            . self::button('Theo dõi đơn hàng', absolute_url('account?tab=orders&order=' . (int) $order['id']));

        return self::send(
            $order['email'],
            'Cập nhật đơn hàng #' . (int) $order['id'] . ': ' . self::statusLabel($order['status']),
            self::layout('Đơn hàng được cập nhật', 'Trạng thái mới: ' . self::statusLabel($order['status']), $content),
            'order_status'
        );
    }

    public static function paymentSuccess($orderId, $reference = '')
    {
        $order = self::order($orderId);
        if (!$order || empty($order['email'])) {
            return false;
        }

        $content = '<p>Xin chào <strong>' . e($order['customer_name']) . '</strong>,</p>'
            . '<p>Thanh toán cho đơn hàng <strong>#' . (int) $order['id'] . '</strong> đã thành công.</p>'
            . '<p><strong>Số tiền:</strong> ' . number_format((float) $order['total_amount'], 0, ',', '.') . '₫</p>'
            . ($reference !== '' ? '<p><strong>Mã giao dịch:</strong> ' . e($reference) . '</p>' : '')
            . self::orderTable($order)
            . self::button('Xem đơn hàng', absolute_url('account?tab=orders&order=' . (int) $order['id']));

        return self::send(
            $order['email'],
            'Thanh toán thành công đơn hàng #' . (int) $order['id'] . ' - TruyenThuVi',
            self::layout('Thanh toán thành công', 'Đơn hàng #' . (int) $order['id'] . ' đã được thanh toán', $content),
            'payment_success'
        );
    }

    /**
     * Thông báo cho cửa hàng ngay khi khách thanh toán thành công.
     * Luôn lưu vào Hộp thư demo kể cả khi chưa cấu hình email nhận thông báo.
     */
    public static function paymentReceived($orderId, $reference = '')
    {
        $order = self::order($orderId);
        if (!$order) {
            return false;
        }

        $shopEmail = defined('SHOP_NOTIFY_EMAIL') ? trim((string) SHOP_NOTIFY_EMAIL) : '';
        if ($shopEmail === '') {
            $shopEmail = trim((string) MAIL_FROM);
        }
        $recipients = array_values(array_filter(array_map('trim', explode(',', $shopEmail))));
        if (!$recipients) {
            $recipients = [''];
        }

        $reference = $reference !== '' ? $reference : (string) ($order['transaction_reference'] ?? '');
        $content = '<p>Hệ thống vừa ghi nhận thanh toán thành công cho đơn hàng <strong>#' . (int) $order['id'] . '</strong>.</p>'
            . '<p><strong>Khách hàng:</strong> ' . e($order['customer_name']) . '</p>'
            . '<p><strong>Điện thoại:</strong> ' . e($order['phone'] ?: '—') . '</p>'
            . '<p><strong>Email:</strong> ' . e($order['email'] ?: '—') . '</p>'
            . '<p><strong>Số tiền:</strong> <strong style="color:#f05a35">' . number_format((float) $order['total_amount'], 0, ',', '.') . '₫</strong></p>'
            . '<p><strong>Phương thức:</strong> ' . e(self::paymentLabel($order['payment_method'])) . '</p>'
            . ($reference !== '' ? '<p><strong>Mã giao dịch:</strong> ' . e($reference) . '</p>' : '')
            . '<p><strong>Thời gian:</strong> ' . date('d/m/Y H:i') . '</p>'
            . self::orderTable($order)
            . self::button('Mở đơn hàng trong quản trị', absolute_url('admin/orders/detail?id=' . (int) $order['id']));

        $subject = 'Khách đã thanh toán đơn hàng #' . (int) $order['id'] . ' - TruyenThuVi';
        $body = self::layout('Khách đã thanh toán', 'Đơn hàng #' . (int) $order['id'] . ' vừa được thanh toán', $content);
        $sent = false;
        foreach ($recipients as $recipient) {
            $sent = self::send($recipient, $subject, $body, 'payment_received', true) || $sent;
        }

        return $sent;
    }

    public static function recent($limit = 100)
    {
        $files = glob(PATH_DATA . 'mail/*/*.json') ?: [];
        rsort($files);
        $files = array_slice($files, 0, max(1, min(300, (int) $limit)));
        $records = [];
        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            $data = $raw ? json_decode($raw, true) : null;
            if (!is_array($data)) {
                continue;
            }
            $data['file'] = basename($file);
            $records[] = $data;
        }

        return $records;
    }

    public static function statusLabel($status)
    {
        $labels = [
            'pending' => 'Chờ xác nhận',
            'confirmed' => 'Chờ lấy hàng',
            'picked_up' => 'Lấy hàng thành công',
            'shipping' => 'Đang giao',
            'completed' => 'Hoàn tất',
            'cancelled' => 'Đã hủy',
        ];

        return $labels[$status] ?? (string) $status;
    }

    public static function paymentLabel($method)
    {
        $labels = [
            'cod' => 'Thanh toán khi nhận hàng (COD)',
            'bank_transfer' => 'Chuyển khoản ngân hàng',
            'vnpay' => 'VNPAY',
            'momo' => 'MoMo',
            'card' => 'Thẻ Visa / Master / JCB / Napas',
            'online' => 'Thanh toán online',
        ];

        return $labels[$method] ?? (string) $method;
    }

    private static function order($orderId)
    {
        try {
            $model = new OrderModel();
            return $model->getForEmail((int) $orderId);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            return null;
        }
    }

    private static function orderTable(array $order)
    {
        $rows = '';
        foreach ($order['items'] ?? [] as $item) {
            $rows .= '<tr>'
                . '<td style="padding:8px 6px;border-bottom:1px solid #eee">' . e($item['product_name'])
                . ' <span style="color:#777">×' . (int) $item['quantity'] . '</span></td>'
                . '<td style="padding:8px 6px;border-bottom:1px solid #eee;text-align:right">'
                . number_format((float) $item['unit_price'] * (int) $item['quantity'], 0, ',', '.') . '₫</td>'
                . '</tr>';
        }

        return '<table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px">'
            . '<thead><tr><th style="text-align:left;padding:8px 6px;border-bottom:2px solid #f05a35">Sản phẩm</th>'
            . '<th style="text-align:right;padding:8px 6px;border-bottom:2px solid #f05a35">Thành tiền</th></tr></thead>'
            . '<tbody>' . $rows . '</tbody></table>'
            . '<p style="text-align:right;margin:6px 0">Tạm tính: <strong>' . number_format((float) ($order['subtotal'] ?? 0), 0, ',', '.') . '₫</strong></p>'
            . '<p style="text-align:right;margin:6px 0">Phí vận chuyển: <strong>' . number_format((float) $order['shipping_fee'], 0, ',', '.') . '₫</strong></p>'
            . '<p style="text-align:right;margin:6px 0">Giảm giá: <strong>-' . number_format((float) $order['discount_amount'], 0, ',', '.') . '₫</strong></p>'
            . '<p style="text-align:right;font-size:17px;margin:10px 0">Tổng cộng: <strong style="color:#f05a35">'
            . number_format((float) $order['total_amount'], 0, ',', '.') . '₫</strong></p>';
    }

    private static function address(array $order)
    {
        return trim(implode(', ', array_filter([
            $order['address'] ?? '',
            $order['district'] ?? '',
            $order['city'] ?? '',
        ])));
    }

    private static function button($label, $url)
    {
        return '<p style="margin:22px 0"><a href="' . e($url) . '" '
            . 'style="display:inline-block;background:#f05a35;color:#fff;text-decoration:none;'
            . 'padding:12px 22px;border-radius:999px;font-weight:700">' . e($label) . '</a></p>';
    }

    private static function layout($title, $subtitle, $content)
    {
        return '<!doctype html><html lang="vi"><body style="margin:0;background:#f6f3ee;font-family:Arial,Helvetica,sans-serif;color:#26221e">'
            . '<div style="max-width:620px;margin:0 auto;padding:24px 14px">'
            . '<div style="background:#fff;border-radius:18px;overflow:hidden;border:1px solid #eadfd3">'
            . '<div style="background:#26221e;color:#fff;padding:22px 24px">'
            . '<div style="font-size:20px;font-weight:800">Truyen<span style="color:#f05a35">ThuVi</span></div>'
            . '<div style="font-size:12px;letter-spacing:2px;color:#c9beb2;margin-top:4px">ĐỌC THẾ GIỚI QUA TỪNG TRANG TRUYỆN</div>'
            . '</div>'
            . '<div style="padding:26px 24px">'
            . '<h1 style="font-size:22px;margin:0 0 4px">' . e($title) . '</h1>'
            . '<p style="margin:0 0 18px;color:#7a6f65">' . e($subtitle) . '</p>'
            . $content
            . '</div>'
            . '<div style="padding:16px 24px;background:#faf7f3;color:#8a7f74;font-size:12px">'
            . 'Email tự động từ TruyenThuVi. Vui lòng không trả lời trực tiếp email này.'
            . '</div></div></div></body></html>';
    }
}
