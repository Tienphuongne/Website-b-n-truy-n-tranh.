<?php

class CheckoutController extends BaseController
{
    private $shippingFees = ['standard' => 30000, 'express' => 60000];

    public function index()
    {
        $items = [];
        $databaseError = null;
        $coupon = null;
        $discount = 0;
        $userId = !empty($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : 0;
        $userEmail = (string) ($_SESSION['user']['email'] ?? '');
        $orderComplete = filter_input(INPUT_GET, 'success', FILTER_VALIDATE_INT) ?: 0;
        $orderCompletePayment = null;
        if ($orderComplete > 0) {
            try {
                $confirmation = (new OrderModel())->getForConfirmation($orderComplete);
                if ($confirmation && PaymentService::canAccessOrder($confirmation, request_string($_GET, 'token'))) {
                    $orderCompletePayment = $confirmation;
                } else {
                    flash('warning', 'Liên kết xác nhận đơn hàng không hợp lệ hoặc đã hết hạn.');
                    redirect('');
                }
            } catch (PDOException | RuntimeException $exception) {
                error_log($exception->getMessage());
                flash('danger', $this->reportDatabaseFailure($exception));
                redirect('');
            }
        }
        $voucherSummary = ['available' => 0, 'used' => 0, 'total' => 0, 'codes' => []];

        $savedAddresses = [];
        $shippingMethod = 'standard';
        $shippingFee = $this->shippingFees['standard'];
        if ($userId > 0) {
            try {
                $addressRows = (new AddressModel())->listForUser($userId);
                $orderRows = (new OrderModel())->getSavedAddresses($userId);
                $seenAddresses = [];
                foreach (array_merge($addressRows, $orderRows) as $row) {
                    $key = mb_strtolower(trim(
                        ($row['phone'] ?? '') . '|' . ($row['city'] ?? '') . '|'
                        . ($row['district'] ?? '') . '|' . ($row['address'] ?? '')
                    ));
                    if (isset($seenAddresses[$key])) {
                        continue;
                    }
                    $seenAddresses[$key] = true;
                    $savedAddresses[] = [
                        'id' => isset($row['id']) ? (int) $row['id'] : 0,
                        'label' => $row['label'] ?? '',
                        'customer_name' => $row['full_name'] ?? $row['customer_name'] ?? '',
                        'phone' => $row['phone'] ?? '',
                        'email' => $row['email'] ?? '',
                        'city' => $row['city'] ?? '',
                        'district' => $row['district'] ?? '',
                        'ward' => $row['ward'] ?? '',
                        'address' => $row['address'] ?? '',
                    ];
                }
                $voucherSummary = (new CouponModel())->getAvailabilityForUser($userId, $userEmail);
            } catch (PDOException | RuntimeException $exception) {
                // Không làm gián đoạn thanh toán nếu không tải được địa chỉ / voucher.
            }
        }
        $customer = [
            'full_name' => $_SESSION['user']['name'] ?? '',
            'phone' => $_SESSION['user']['phone'] ?? '',
            'email' => $_SESSION['user']['email'] ?? '',
            'city' => '',
            'district' => '',
            'address' => '',
            'note' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requirePost();
            if (isset($_POST['apply_coupon'])) {
                $isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
                try {
                    $cartItems = $this->loadCart();
                    if (!$cartItems) {
                        if ($isAjax) {
                            $this->respondJson(['success' => false, 'message' => 'Giỏ hàng đang trống, chưa thể áp dụng mã giảm giá.'], 422);
                        }
                        flash('warning', 'Giỏ hàng đang trống, chưa thể áp dụng mã giảm giá.');
                        redirect('cart');
                    }
                    $subtotal = $this->subtotal($cartItems);
                    $shippingMethod = (string) ($_POST['shipping_method'] ?? 'standard');
                    $shippingFee = $this->shippingFees[$shippingMethod] ?? $this->shippingFees['standard'];
                    $coupon = (new CouponModel())->findValidByCode(
                        request_string($_POST, 'coupon'),
                        $subtotal,
                        $userId,
                        $userEmail
                    );
                    if (!$coupon) {
                        unset($_SESSION['coupon']);
                        if ($isAjax) {
                            $this->respondJson([
                                'success' => false,
                                'message' => 'Mã giảm giá không hợp lệ hoặc đơn hàng chưa đạt giá trị tối thiểu.',
                                'discount' => 0,
                                'total' => $subtotal + $shippingFee,
                            ], 422);
                        }
                        flash('warning', 'Mã giảm giá không hợp lệ hoặc đơn hàng chưa đạt giá trị tối thiểu.');
                    } else {
                        $_SESSION['coupon'] = $coupon['code'];
                        if ($isAjax) {
                            $discount = (new CouponModel())->discount($coupon, $subtotal);
                            $this->respondJson([
                                'success' => true,
                                'message' => 'Đã áp dụng mã giảm giá.',
                                'coupon_code' => $coupon['code'],
                                'discount' => $discount,
                                'total' => $subtotal + $shippingFee - $discount,
                            ]);
                        }
                        flash('success', 'Đã áp dụng mã giảm giá.');
                    }
                    redirect('checkout');
                } catch (DomainException $exception) {
                    if ($isAjax) {
                        $this->respondJson(['success' => false, 'message' => $exception->getMessage()], 422);
                    }
                    flash('warning', $exception->getMessage());
                    redirect('cart');
                } catch (PDOException | RuntimeException $exception) {
                    if ($isAjax) {
                        $this->respondJson([
                            'success' => false,
                            'message' => $this->reportDatabaseFailure($exception),
                        ], 500);
                    }
                    flash('danger', $this->reportDatabaseFailure($exception));
                    redirect('checkout');
                }
            }

            // Token dùng một lần: chặn gửi lặp form và tạo trùng đơn hàng.
            $submittedCheckoutToken = request_string($_POST, 'checkout_token');
            $sessionCheckoutToken = (string) ($_SESSION['checkout_token'] ?? '');
            if (
                $submittedCheckoutToken === ''
                || $sessionCheckoutToken === ''
                || !hash_equals($sessionCheckoutToken, $submittedCheckoutToken)
            ) {
                flash('danger', 'Phiên xác nhận đơn hàng đã hết hạn. Vui lòng kiểm tra lại giỏ hàng và thử lại.');
                redirect('checkout');
            }
            unset($_SESSION['checkout_token']);

            $customer = [
                'full_name' => trim(request_string($_POST, 'full_name')),
                'phone' => trim(request_string($_POST, 'phone')),
                'email' => trim(request_string($_POST, 'email')),
                'city' => trim(request_string($_POST, 'city')),
                'district' => trim(request_string($_POST, 'district')),
                'address' => trim(request_string($_POST, 'address')),
                'note' => trim(request_string($_POST, 'note')),
            ];
            $paymentMethod = strtolower(trim(request_string($_POST, 'payment_method', 'cod')));
            $shippingMethod = strtolower(trim(request_string($_POST, 'shipping_method', 'standard')));
            if (!array_key_exists($shippingMethod, $this->shippingFees)) {
                $shippingMethod = 'standard';
            }
            $shippingFee = $this->shippingFees[$shippingMethod];
            $errors = $this->validate($customer, $paymentMethod, $shippingMethod);

            if ($errors) {
                flash('danger', implode(' ', $errors));
            } else {
                try {
                    $cartItems = $this->loadCart();
                    if (!$cartItems) {
                        flash('warning', 'Giỏ hàng đang trống.');
                        redirect('cart');
                    }
                    $coupon = null;
                    if (!empty($_SESSION['coupon'])) {
                        $coupon = (new CouponModel())->findValidByCode(
                            $_SESSION['coupon'],
                            $this->subtotal($cartItems),
                            $userId,
                            $userEmail
                        );
                        if (!$coupon) {
                            unset($_SESSION['coupon']);
                            throw new DomainException('Mã giảm giá đã hết hiệu lực. Vui lòng kiểm tra lại đơn hàng.');
                        }
                    }
                    $orderId = (new OrderModel())->createOrder(
                        $customer,
                        $cartItems,
                        $paymentMethod,
                        $shippingFee,
                        $_SESSION['user']['id'] ?? null,
                        $coupon ? (int) $coupon['id'] : null,
                        $shippingMethod
                    );
                    cart_clear();
                    unset($_SESSION['coupon']);
                    try {
                        MailService::orderConfirmation($orderId);
                    } catch (Throwable $mailException) {
                        error_log($mailException->getMessage());
                    }
                    $accessToken = PaymentService::accessToken(
                        (int) $orderId,
                        $userId > 0 ? $userId : null
                    );
                    $_SESSION['payment_access'][(int) $orderId] = time() + 3600;
                    if (PaymentService::isOnline($paymentMethod)) {
                        redirect('payment/start?order=' . (int) $orderId . '&token=' . rawurlencode($accessToken));
                    }
                    redirect('checkout?success=' . (int) $orderId . '&token=' . rawurlencode($accessToken));
                } catch (DomainException $exception) {
                    flash('warning', $exception->getMessage());
                } catch (PDOException | RuntimeException $exception) {
                    $databaseError = $this->reportDatabaseFailure($exception);
                }
            }
        }

        try {
            $items = $this->loadCart();
            if (!empty($_SESSION['coupon']) && $items) {
                $coupon = (new CouponModel())->findValidByCode(
                    $_SESSION['coupon'],
                    $this->subtotal($items),
                    $userId,
                    $userEmail
                );
                if (!$coupon) {
                    unset($_SESSION['coupon']);
                } else {
                    $discount = (new CouponModel())->discount($coupon, $this->subtotal($items));
                }
            }
        } catch (DomainException $exception) {
            flash('warning', $exception->getMessage());
            redirect('cart');
        } catch (PDOException | RuntimeException $exception) {
            error_log($exception->getMessage());
            $databaseError = 'Chưa thể tải thông tin thanh toán.';
        }

        $subtotal = $this->subtotal($items);
        $accountFill = json_encode([
            'full_name' => (string) ($_SESSION['user']['name'] ?? ''),
            'phone' => (string) ($_SESSION['user']['phone'] ?? ''),
            'email' => (string) ($_SESSION['user']['email'] ?? ''),
            'city' => '',
            'district' => '',
            'address' => '',
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $checkoutToken = '';
        if (empty($orderComplete) && !empty($items)) {
            if (empty($_SESSION['checkout_token']) || !is_string($_SESSION['checkout_token'])) {
                $_SESSION['checkout_token'] = bin2hex(random_bytes(32));
            }
            $checkoutToken = $_SESSION['checkout_token'];
        }

        $title = 'Thanh toán';
        $view = 'checkout/index';
        require PATH_VIEW . 'main.php';
    }

    private function respondJson(array $data, $status = 200)
    {
        http_response_code((int) $status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function loadCart()
    {
        $cart = cart_quantities();
        if (!$cart) {
            return [];
        }

        $products = (new ProductModel())->getByIds(array_keys($cart));
        $items = [];
        foreach ($products as $product) {
            $quantity = max(1, (int) ($cart[$product['id']] ?? 1));
            if ((int) $product['stock_quantity'] < $quantity) {
                throw new DomainException('Số lượng truyện "' . $product['name'] . '" trong kho không đủ.');
            }
            $product['quantity'] = $quantity;
            $items[] = $product;
        }

        return $items;
    }

    private function validate(array $customer, $paymentMethod, $shippingMethod = 'standard')
    {
        $errors = [];
        foreach (['full_name', 'phone', 'city', 'district', 'address'] as $field) {
            if ($customer[$field] === '') {
                $errors[] = 'Vui lòng nhập đầy đủ thông tin nhận hàng.';
                break;
            }
        }
        $limits = [
            'full_name' => 120,
            'phone' => 20,
            'email' => 190,
            'city' => 120,
            'district' => 120,
            'address' => 255,
            'note' => 1000,
        ];
        foreach ($limits as $field => $maxLength) {
            if (mb_strlen($customer[$field]) > $maxLength) {
                $errors[] = 'Thông tin đặt hàng quá dài. Vui lòng rút gọn lại.';
                break;
            }
        }
        if ($customer['phone'] !== '') {
            $phoneDigits = preg_replace('/[\s.\-()]/', '', $customer['phone']);
            if (!is_string($phoneDigits) || !preg_match('/^(0|\+84)[0-9]{9}$/', $phoneDigits)) {
                $errors[] = 'Số điện thoại không hợp lệ (10 số, bắt đầu bằng 0).';
            }
        }
        if ($customer['email'] !== '' && !filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email không hợp lệ.';
        }
        $allowedMethods = ['cod', 'bank_transfer', 'vnpay', 'momo', 'card'];
        if (!in_array($paymentMethod, $allowedMethods, true) || !PaymentService::isAvailable($paymentMethod)) {
            $errors[] = 'Phương thức thanh toán không hợp lệ.';
        }
        if (!array_key_exists($shippingMethod, $this->shippingFees)) {
            $errors[] = 'Phương thức vận chuyển không hợp lệ.';
        }

        return $errors;
    }

    private function subtotal(array $items)
    {
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += (float) $item['sale_price'] * (int) $item['quantity'];
        }

        return $subtotal;
    }
}
