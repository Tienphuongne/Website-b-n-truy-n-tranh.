<section class="container section-space">
    <?php if (!empty($orderComplete)): ?>
        <?php
        $isOnlinePayment = $orderCompletePayment && PaymentService::isOnline($orderCompletePayment['payment_method'] ?? '');
        $isPaid = $orderCompletePayment && ($orderCompletePayment['payment_status'] ?? '') === 'paid';
        $isCancelled = $orderCompletePayment && ($orderCompletePayment['status'] ?? '') === 'cancelled';
        $confirmationToken = $orderCompletePayment
            ? PaymentService::accessToken((int) $orderCompletePayment['id'], $orderCompletePayment['user_id'] ?? null)
            : '';
        ?>
        <div class="order-success">
            <span class="success-mark">✓</span><span class="eyebrow">ĐẶT HÀNG THÀNH CÔNG</span>
            <h1>Đơn hàng đã được ghi nhận!</h1>
            <p>Mã đơn hàng của bạn là <strong>#<?= (int) $orderComplete ?></strong>. Chúng tôi sẽ liên hệ xác nhận sớm nhất.</p>

            <?php if ($orderCompletePayment): ?>
                <?php
                $isBankTransfer = ($orderCompletePayment['payment_method'] ?? '') === 'bank_transfer';
                $needsPayment = $isOnlinePayment || $isBankTransfer;
                $paymentLabel = $isCancelled
                    ? 'Đơn đã hủy'
                    : ($isPaid
                        ? 'Đã thanh toán'
                        : ($isBankTransfer
                            ? 'Chờ chuyển khoản'
                            : ($isOnlinePayment ? 'Chưa thanh toán' : 'Thanh toán khi nhận hàng')));
                $paymentClass = $isCancelled ? 'is-cancelled' : (($isPaid || !$needsPayment) ? 'is-paid' : 'is-pending');
                $bankInfo = ($isBankTransfer && !$isPaid && !$isCancelled)
                    ? PaymentService::bankTransferInfo($orderCompletePayment)
                    : null;
                ?>
                <div class="order-success-status <?= $paymentClass ?>">
                    <span aria-hidden="true"><?= $isCancelled ? '✕' : (($isPaid || !$needsPayment) ? '✓' : '◷') ?></span>
                    <?= e($paymentLabel) ?>
                </div>
                <div class="order-success-meta">
                    <div><small>Phương thức</small><strong><?= e(PaymentService::label($orderCompletePayment['payment_method'] ?? '')) ?></strong></div>
                    <div><small>Tổng thanh toán</small><strong><?= number_format((float) $orderCompletePayment['total_amount'], 0, ',', '.') ?>₫</strong></div>
                    <div><small>Ngày đặt</small><strong><?= e(date('d/m/Y H:i', strtotime((string) $orderCompletePayment['created_at']))) ?></strong></div>
                </div>

                <?php if ($bankInfo): ?>
                    <div class="bank-transfer-card">
                        <div class="bank-transfer-head">
                            <h2>Quét mã để chuyển khoản</h2>
                            <?php if (!empty($bankInfo['is_demo'])): ?>
                                <span class="bank-transfer-badge">MÃ DEMO</span>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($bankInfo['qr_url'])): ?>
                            <div class="bank-transfer-qr">
                                <img src="<?= e($bankInfo['qr_url']) ?>" alt="Mã QR chuyển khoản cho đơn hàng #<?= (int) $orderComplete ?>" loading="lazy">
                            </div>
                        <?php endif; ?>
                        <dl class="bank-transfer-details">
                            <div><dt>Ngân hàng</dt><dd><?= e($bankInfo['bank_name']) ?></dd></div>
                            <div>
                                <dt>Số tài khoản</dt>
                                <dd>
                                    <strong><?= e($bankInfo['account']) ?></strong>
                                    <button type="button" class="btn btn-sm btn-outline-secondary ms-2" data-copy-text="<?= e($bankInfo['account']) ?>">Sao chép</button>
                                </dd>
                            </div>
                            <div><dt>Chủ tài khoản</dt><dd><?= e($bankInfo['account_name']) ?></dd></div>
                            <div>
                                <dt>Số tiền</dt>
                                <dd>
                                    <strong class="bank-transfer-amount"><?= number_format((float) $bankInfo['amount'], 0, ',', '.') ?>₫</strong>
                                    <button type="button" class="btn btn-sm btn-outline-secondary ms-2" data-copy-text="<?= e((string) (int) $bankInfo['amount']) ?>">Sao chép</button>
                                </dd>
                            </div>
                            <div>
                                <dt>Nội dung</dt>
                                <dd>
                                    <code><?= e($bankInfo['content']) ?></code>
                                    <button type="button" class="btn btn-sm btn-outline-secondary ms-2" data-copy-text="<?= e($bankInfo['content']) ?>">Sao chép</button>
                                </dd>
                            </div>
                        </dl>
                        <p class="small text-muted" data-copy-feedback aria-live="polite" style="margin-top:8px;min-height:1.2em;"></p>
                        <?php if (!empty($bankInfo['is_demo'])): ?>
                            <p class="bank-transfer-note">Đây là mã QR demo để thử luồng thanh toán. Vui lòng không chuyển tiền thật vào tài khoản này.</p>
                        <?php else: ?>
                            <p class="bank-transfer-note">Vui lòng ghi đúng nội dung chuyển khoản để cửa hàng đối chiếu đơn hàng nhanh nhất.</p>
                        <?php endif; ?>
                        <p class="order-success-notice is-pending">Sau khi chuyển khoản, cửa hàng sẽ kiểm tra và xác nhận thanh toán cho bạn.</p>
                    </div>
                <?php elseif ($isOnlinePayment && !$isPaid && !$isCancelled): ?>
                    <p class="order-success-notice is-pending">Sau khi thanh toán thành công, cửa hàng sẽ nhận được thông báo tự động.</p>
                    <a class="btn btn-primary" href="<?= e(url('payment/start?order=' . (int) $orderComplete . '&token=' . rawurlencode($confirmationToken))) ?>">Thanh toán ngay</a>
                <?php elseif ($isPaid && !$isCancelled): ?>
                    <p class="order-success-notice">Cửa hàng đã nhận được thông báo thanh toán và sẽ xử lý đơn hàng của bạn.</p>
                <?php endif; ?>
            <?php endif; ?>

            <div class="order-success-actions">
                <a class="btn btn-primary" href="<?= e(url('products')) ?>">Tiếp tục mua sắm</a>
                <?php if (!empty($_SESSION['user']['id'])): ?>
                    <a class="btn btn-outline-primary" href="<?= e(url('account?tab=orders&order=' . (int) $orderComplete)) ?>">Xem đơn hàng</a>
                <?php else: ?>
                    <a class="btn btn-outline-primary" href="<?= e(url('about#order-support')) ?>">Tra cứu đơn hàng</a>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif (!empty($items)): ?>
        <?php $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT; ?>
        <div class="page-heading">
            <div><span class="eyebrow">THANH TOÁN</span><h1>Hoàn tất đơn hàng</h1><p>Điền thông tin nhận hàng để chúng tôi chuẩn bị truyện cho bạn.</p></div>
        </div>
        <form method="post" class="checkout-layout" data-payment-ready="<?= $databaseError ? '0' : '1' ?>" data-submit-message="Đang xử lý đơn hàng... Vui lòng không đóng hoặc tải lại trang.">
            <?= csrf_field() ?>
            <input type="hidden" name="checkout_token" value="<?= e($checkoutToken) ?>">
            <section class="checkout-card">
                <h2>Thông tin nhận hàng</h2>
                <div class="quick-address">
                    <span class="quick-address-label">Chọn nhanh:</span>
                    <div class="quick-address-list" data-quick-address-list>
                        <?php if (!empty($_SESSION['user'])): ?>
                            <button type="button" class="quick-address-chip" data-fill="<?= e($accountFill) ?>">👤 Thông tin tài khoản</button>
                        <?php endif; ?>
                        <?php foreach ($savedAddresses as $address): ?>
                            <?php
                            $addressFill = json_encode([
                                'full_name' => $address['customer_name'],
                                'phone' => $address['phone'],
                                'email' => $address['email'],
                                'city' => $address['city'],
                                'district' => $address['district'],
                                'address' => $address['address'],
                            ], $jsonFlags);
                            ?>
                            <button type="button" class="quick-address-chip" data-fill="<?= e($addressFill) ?>">
                                📍 <?= e($address['district'] . ' - ' . $address['city']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="quick-address-save" data-save-address>💾 Lưu địa chỉ này</button>
                </div>
                <p class="quick-address-message" data-address-message hidden></p>
                <div class="row g-3">
                    <div class="col-12"><label class="form-label" for="full-name">Họ và tên *</label><input class="form-control" id="full-name" name="full_name" required autocomplete="name" value="<?= e($customer['full_name']) ?>"></div>
                    <div class="col-md-6"><label class="form-label" for="phone">Số điện thoại *</label><input class="form-control" id="phone" name="phone" required autocomplete="tel" inputmode="tel" value="<?= e($customer['phone']) ?>"><span class="field-error" data-phone-error hidden>Vui lòng nhập số điện thoại hợp lệ (10 số, bắt đầu bằng 0).</span></div>
                    <div class="col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" autocomplete="email" value="<?= e($customer['email']) ?>"></div>
                    <div class="col-md-6"><label class="form-label" for="city">Tỉnh / thành phố *</label><div class="address-select-wrap"><span class="address-select-icon" aria-hidden="true">📍</span><select class="form-select address-select" id="city" name="city" required autocomplete="address-level1"><option value="">-- Chọn tỉnh / thành phố --</option></select></div></div>
                    <div class="col-md-6"><label class="form-label" for="district">Quận / huyện *</label><div class="address-select-wrap"><span class="address-select-icon" aria-hidden="true">📍</span><select class="form-select address-select" id="district" name="district" required autocomplete="address-level2"><option value="">-- Chọn quận / huyện --</option></select></div></div>
                    <div class="col-12"><label class="form-label" for="address">Địa chỉ nhận hàng *</label><input class="form-control" id="address" name="address" required autocomplete="street-address" placeholder="Số nhà, tên đường..." value="<?= e($customer['address']) ?>"><small class="field-hint" data-address-hint>Chọn tỉnh / quận để thấy gợi ý địa chỉ.</small></div>
                    <div class="col-12"><label class="form-label" for="note">Ghi chú đơn hàng</label><textarea class="form-control" id="note" name="note" rows="3"><?= e($customer['note']) ?></textarea></div>
                </div>

                <h2 class="checkout-subheading">Phương thức thanh toán</h2>
                <div class="payment-methods">
                    <?php
                    $paymentMethods = [
                        ['value' => 'cod', 'icon' => '💵', 'icon_class' => '', 'name' => 'Thanh toán khi nhận hàng (COD)', 'desc' => 'Thanh toán trực tiếp khi nhận được truyện.'],
                        ['value' => 'bank_transfer', 'icon' => '🏦', 'icon_class' => '', 'name' => 'Chuyển khoản ngân hàng qua mã QR', 'desc' => 'Mã QR và thông tin chuyển khoản hiển thị ngay sau khi đặt hàng.'],
                        ['value' => 'vnpay', 'icon' => 'VNPAY', 'icon_class' => 'payment-icon-vnpay', 'name' => 'VNPAY', 'desc' => PaymentService::vnpayConfigured() ? 'Thanh toán nhanh qua cổng VNPAY.' : 'Cổng VNPAY (demo khi chưa cấu hình).'],
                        ['value' => 'momo', 'icon' => 'MoMo', 'icon_class' => 'payment-icon-momo', 'name' => 'MoMo', 'desc' => 'Thanh toán qua ví MoMo (demo).'],
                        ['value' => 'card', 'icon' => '💳', 'icon_class' => '', 'name' => 'Thẻ Visa / Master / JCB / Napas', 'desc' => 'Thanh toán bằng thẻ nội địa hoặc quốc tế (demo).'],
                    ];
                    $postedPayment = strtolower(trim((string) ($_POST['payment_method'] ?? 'cod')));
                    $selectedPayment = in_array($postedPayment, array_column($paymentMethods, 'value'), true) ? $postedPayment : 'cod';
                    ?>
                    <?php foreach ($paymentMethods as $pm): ?>
                        <?php
                        $available = PaymentService::isAvailable($pm['value']);
                        $demo = PaymentService::isDemoMethod($pm['value']);
                        ?>
                        <label class="payment-option <?= $available ? '' : 'is-disabled' ?>">
                            <input type="radio" name="payment_method" value="<?= e($pm['value']) ?>" <?= $pm['value'] === $selectedPayment ? 'checked' : '' ?> <?= $available ? '' : 'disabled' ?>>
                            <span class="payment-option-content">
                                <span class="payment-icon <?= e($pm['icon_class']) ?>"><?= e($pm['icon']) ?></span>
                                <span>
                                    <strong>
                                        <?= e($pm['name']) ?>
                                        <?php if ($demo): ?><small class="payment-demo-tag">Demo</small><?php endif; ?>
                                        <?php if (!$available): ?><small class="payment-demo-tag">Chưa cấu hình</small><?php endif; ?>
                                    </strong>
                                    <small><?= e($pm['desc']) ?><?php if (!$available): ?> Hiện chưa khả dụng.<?php endif; ?></small>
                                </span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>

            <aside class="summary-card checkout-summary">
                <h2>Đơn hàng của bạn</h2>
                <?php foreach ($items as $item): ?>
                    <div class="checkout-product"><span><?= e($item['name']) ?> <small>x <?= (int) $item['quantity'] ?></small></span><strong><?= number_format((float) $item['sale_price'] * (int) $item['quantity'], 0, ',', '.') ?>₫</strong></div>
                <?php endforeach; ?>
                <div class="coupon-entry">
                    <div class="coupon-entry-head">
                        <label class="form-label" for="coupon">Mã giảm giá</label>
                        <?php if ($userId > 0): ?>
                            <span class="voucher-count" title="Voucher còn dùng được, đã trừ các voucher bạn đã dùng">
                                <span aria-hidden="true">🎫</span><strong><?= (int) ($voucherSummary['available'] ?? 0) ?></strong> voucher khả dụng
                            </span>
                        <?php else: ?>
                            <span class="voucher-count voucher-count-muted">Đăng nhập để xem voucher</span>
                        <?php endif; ?>
                    </div>
                    <div class="coupon-input-row"><input class="form-control" id="coupon" name="coupon" placeholder="Nhập mã giảm giá" aria-describedby="coupon-error" value="<?= e($_SESSION['coupon'] ?? '') ?>"><button class="btn btn-outline-primary" type="submit" name="apply_coupon" value="1" formnovalidate data-apply-coupon>Áp dụng</button></div>
                    <small class="coupon-error" id="coupon-error" data-coupon-error role="alert" hidden></small>
                    <small class="coupon-applied" data-coupon-applied <?= $coupon ? '' : 'hidden' ?>><?= $coupon ? 'Đã áp dụng ' . e($coupon['code']) : '' ?></small>
                    <?php if ($userId > 0): ?>
                        <small class="voucher-meta">Đang có <?= (int) ($voucherSummary['total'] ?? 0) ?> voucher hoạt động · Bạn đã dùng <?= (int) ($voucherSummary['used'] ?? 0) ?></small>
                        <?php if (!empty($voucherSummary['codes'])): ?>
                            <div class="voucher-code-list">
                                <?php foreach ($voucherSummary['codes'] as $voucherCode): ?>
                                    <?php
                                    $voucherLabel = $voucherCode['discount_type'] === 'percent'
                                        ? rtrim(rtrim(number_format((float) $voucherCode['discount_value'], 1, '.', ''), '0'), '.') . '%'
                                        : number_format((float) $voucherCode['discount_value'], 0, ',', '.') . '₫';
                                    ?>
                                    <button type="button" class="voucher-code-chip" data-voucher-code="<?= e($voucherCode['code']) ?>" title="Điền mã <?= e($voucherCode['code']) ?>">
                                        <strong><?= e($voucherCode['code']) ?></strong><small><?= e($voucherLabel) ?></small>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <small class="voucher-meta">Chưa có voucher phù hợp cho bạn. Hãy quay lại sau nhé.</small>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="summary-row"><span>Tạm tính</span><strong><?= number_format($subtotal, 0, ',', '.') ?>₫</strong></div>
                <div class="summary-row"><span>Phí vận chuyển</span><strong><?= number_format((float) $shippingFee, 0, ',', '.') ?>₫</strong></div>
                <div class="summary-row" data-checkout-discount-row <?= $discount > 0 ? '' : 'hidden' ?>><span>Giảm giá</span><strong data-checkout-discount>-<?= number_format($discount, 0, ',', '.') ?>₫</strong></div>
                <div class="summary-row summary-total"><span>Tổng thanh toán</span><strong data-checkout-total><?= number_format($subtotal + (float) $shippingFee - $discount, 0, ',', '.') ?>₫</strong></div>
                <button class="btn btn-primary w-100" type="submit">Xác nhận đặt hàng</button>
                <p class="secure-note">Mỗi đơn hàng chỉ được xác nhận một lần. Bằng việc đặt hàng, bạn đồng ý với chính sách mua hàng.</p>
            </aside>
        </form>
    <?php else: ?>
        <?php
        $emptyTitle = 'Chưa có sản phẩm để thanh toán';
        $emptyMessage = $databaseError ?: 'Hãy thêm truyện vào giỏ hàng trước khi đặt hàng.';
        $emptyLink = 'products';
        $emptyAction = 'Tìm truyện';
        require PATH_VIEW . 'components/empty-state.php';
        ?>
    <?php endif; ?>

    <?php if (!empty($items) && empty($orderComplete)): ?>
        <?php $jsFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT; ?>
        <script src="<?= e(PATH_JS) ?>vietnam-addresses.js?v=<?= e($addressJsVersion ?? '1') ?>"></script>
        <script>
            (function () {
                var addressData = window.VIETNAM_ADDRESSES || {};
                var storageKey = 'ttv_saved_addresses';
                var citySelect = document.getElementById('city');
                var districtSelect = document.getElementById('district');
                if (!citySelect || !districtSelect) {
                    return;
                }

                var form = citySelect.closest('form');
                var fields = {
                    full_name: document.getElementById('full-name'),
                    phone: document.getElementById('phone'),
                    email: document.getElementById('email'),
                    city: citySelect,
                    district: districtSelect,
                    address: document.getElementById('address')
                };
                var chipList = document.querySelector('[data-quick-address-list]');
                var saveButton = document.querySelector('[data-save-address]');
                var message = document.querySelector('[data-address-message]');
                var phoneError = document.querySelector('[data-phone-error]');
                var addressHint = document.querySelector('[data-address-hint]');

                var cleanName = function (name) {
                    return String(name || '').replace(/^(Thành phố|Thị xã|Quận|Huyện|Tỉnh)\s+/, '').trim();
                };

                function matchCity(value) {
                    var name = cleanName(value);
                    var keys = Object.keys(addressData);
                    for (var i = 0; i < keys.length; i++) {
                        if (keys[i].localeCompare(name, 'vi') === 0) {
                            return keys[i];
                        }
                    }
                    return '';
                }

                function updateAddressHint() {
                    if (!fields.address) {
                        return;
                    }
                    var parts = [districtSelect.value, citySelect.value].filter(Boolean);
                    if (!parts.length) {
                        return;
                    }
                    fields.address.placeholder = 'Số nhà, tên đường, ' + parts.join(', ');
                    if (addressHint) {
                        addressHint.textContent = 'Gợi ý: chỉ cần ghi số nhà, tên đường - quận/tỉnh đã được chọn sẵn.';
                    }
                }

                function renderDistricts(preselect) {
                    var districts = addressData[citySelect.value] || [];
                    districtSelect.innerHTML = '<option value="">-- Chọn quận / huyện --</option>';
                    districts.forEach(function (name) {
                        var option = document.createElement('option');
                        option.value = name;
                        option.textContent = name;
                        districtSelect.appendChild(option);
                    });
                    var wanted = cleanName(preselect);
                    if (wanted && districts.indexOf(wanted) === -1) {
                        var extra = document.createElement('option');
                        extra.value = wanted;
                        extra.textContent = wanted;
                        districtSelect.appendChild(extra);
                    }
                    districtSelect.value = wanted || '';
                    updateAddressHint();
                }

                function applyCity(city, district) {
                    var matched = matchCity(city);
                    if (!matched && city) {
                        var option = document.createElement('option');
                        option.value = city;
                        option.textContent = city;
                        citySelect.appendChild(option);
                        matched = city;
                    }
                    citySelect.value = matched || '';
                    renderDistricts(district);
                }

                function showMessage(text) {
                    if (!message) {
                        return;
                    }
                    message.textContent = text;
                    message.hidden = false;
                    if (showMessage.timer) {
                        clearTimeout(showMessage.timer);
                    }
                    showMessage.timer = setTimeout(function () { message.hidden = true; }, 3500);
                }

                function loadLocalAddresses() {
                    try {
                        var parsed = JSON.parse(localStorage.getItem(storageKey) || '[]');
                        return Array.isArray(parsed) ? parsed : [];
                    } catch (error) {
                        return [];
                    }
                }

                function persistLocalAddresses(list) {
                    try {
                        localStorage.setItem(storageKey, JSON.stringify(list));
                        return true;
                    } catch (error) {
                        return false;
                    }
                }

                function fillFromData(data, chip) {
                    Object.keys(data).forEach(function (key) {
                        if (fields[key]) {
                            fields[key].value = data[key] || '';
                        }
                    });
                    if (data.city) {
                        applyCity(data.city, data.district || '');
                    }
                    updateAddressHint();
                    document.querySelectorAll('.quick-address-chip').forEach(function (item) {
                        item.classList.remove('active');
                    });
                    if (chip) {
                        chip.classList.add('active');
                    }
                }

                function bindChips() {
                    if (!chipList) {
                        return;
                    }
                    chipList.querySelectorAll('.quick-address-chip').forEach(function (chip) {
                        chip.onclick = function () {
                            var data;
                            try {
                                data = JSON.parse(chip.getAttribute('data-fill') || '{}');
                            } catch (error) {
                                return;
                            }
                            fillFromData(data, chip);
                        };
                    });
                    chipList.querySelectorAll('[data-remove-address]').forEach(function (button) {
                        button.onclick = function () {
                            var list = loadLocalAddresses();
                            var index = parseInt(button.getAttribute('data-remove-address'), 10);
                            if (index >= 0 && index < list.length) {
                                list.splice(index, 1);
                                persistLocalAddresses(list);
                                renderLocalChips();
                                showMessage('Đã xóa địa chỉ đã lưu.');
                            }
                        };
                    });
                }

                function renderLocalChips() {
                    if (!chipList) {
                        return;
                    }
                    chipList.querySelectorAll('[data-local-address]').forEach(function (node) { node.remove(); });
                    loadLocalAddresses().forEach(function (item, index) {
                        var wrapper = document.createElement('span');
                        wrapper.className = 'quick-address-item';
                        wrapper.setAttribute('data-local-address', '');

                        var chip = document.createElement('button');
                        chip.type = 'button';
                        chip.className = 'quick-address-chip';
                        chip.setAttribute('data-fill', JSON.stringify(item));
                        chip.textContent = '📍 ' + ([item.full_name, item.district, item.city].filter(Boolean).join(' - ') || 'Địa chỉ đã lưu');
                        wrapper.appendChild(chip);

                        var remove = document.createElement('button');
                        remove.type = 'button';
                        remove.className = 'quick-address-remove';
                        remove.setAttribute('data-remove-address', String(index));
                        remove.setAttribute('aria-label', 'Xóa địa chỉ đã lưu');
                        remove.textContent = 'x';
                        wrapper.appendChild(remove);

                        chipList.appendChild(wrapper);
                    });
                    bindChips();
                }

                if (saveButton) {
                    saveButton.addEventListener('click', function () {
                        var item = {};
                        Object.keys(fields).forEach(function (key) {
                            item[key] = fields[key] ? String(fields[key].value || '').trim() : '';
                        });
                        if (!item.city || !item.district || !item.address) {
                            showMessage('Chọn tỉnh, quận và nhập địa chỉ trước khi lưu.');
                            return;
                        }
                        var identity = function (row) {
                            return [row.phone, row.city, row.district, row.address].join('|');
                        };
                        var list = loadLocalAddresses().filter(function (saved) {
                            return identity(saved) !== identity(item);
                        });
                        list.unshift(item);
                        if (!persistLocalAddresses(list.slice(0, 8))) {
                            showMessage('Không thể lưu địa chỉ trên trình duyệt này.');
                            return;
                        }
                        renderLocalChips();
                        showMessage('Đã lưu địa chỉ. Bấm chip để điền lại lần sau.');
                    });
                }

                function validPhone(value) {
                    var digits = String(value || '').replace(/[\s.\-()]/g, '');
                    return /^(0|\+84)[0-9]{9}$/.test(digits);
                }

                if (fields.phone) {
                    fields.phone.addEventListener('input', function () {
                        if (phoneError) {
                            phoneError.hidden = fields.phone.value === '' || validPhone(fields.phone.value);
                        }
                    });
                }
                if (form) {
                    form.addEventListener('submit', function (event) {
                        var submitter = event.submitter || document.activeElement;
                        if (submitter && submitter.name === 'apply_coupon') {
                            return;
                        }
                        if (fields.phone && !validPhone(fields.phone.value)) {
                            event.preventDefault();
                            if (phoneError) {
                                phoneError.hidden = false;
                            }
                            fields.phone.focus();
                        }
                    });
                }

                Object.keys(addressData).sort(function (a, b) {
                    return a.localeCompare(b, 'vi');
                }).forEach(function (name) {
                    var option = document.createElement('option');
                    option.value = name;
                    option.textContent = name;
                    citySelect.appendChild(option);
                });

                applyCity(<?= json_encode($customer['city'] ?? '', $jsFlags) ?>, <?= json_encode($customer['district'] ?? '', $jsFlags) ?>);

                citySelect.addEventListener('change', function () {
                    renderDistricts('');
                });
                districtSelect.addEventListener('change', updateAddressHint);

                renderLocalChips();
                updateAddressHint();

                var couponInput = document.getElementById('coupon');
                var couponError = document.querySelector('[data-coupon-error]');
                var couponApplied = document.querySelector('[data-coupon-applied]');
                var discountRow = document.querySelector('[data-checkout-discount-row]');
                var discountAmount = document.querySelector('[data-checkout-discount]');
                var checkoutTotal = document.querySelector('[data-checkout-total]');

                function formatMoney(amount) {
                    return new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(Number(amount) || 0) + '₫';
                }

                function updateCouponSummary(result) {
                    if (result.discount === undefined || result.total === undefined) {
                        return;
                    }
                    var discountValue = Number(result.discount) || 0;
                    if (discountRow) {
                        discountRow.hidden = discountValue <= 0;
                    }
                    if (discountAmount) {
                        discountAmount.textContent = '-' + formatMoney(discountValue);
                    }
                    if (checkoutTotal) {
                        checkoutTotal.textContent = formatMoney(result.total);
                    }
                }

                if (couponInput && couponError) {
                    couponInput.addEventListener('input', function () {
                        couponError.hidden = true;
                        couponError.textContent = '';
                    });
                }

                if (form) {
                    form.addEventListener('submit', async function (event) {
                        var submitter = event.submitter || document.activeElement;
                        if (!submitter || submitter.name !== 'apply_coupon') {
                            return;
                        }
                        event.preventDefault();
                        if (submitter.disabled) {
                            return;
                        }

                        var originalText = submitter.textContent;
                        submitter.disabled = true;
                        submitter.textContent = 'Đang kiểm tra...';
                        if (couponError) {
                            couponError.hidden = true;
                            couponError.textContent = '';
                        }

                        try {
                            var payload = new FormData(form);
                            payload.set('apply_coupon', '1');
                            var response = await fetch(form.action, {
                                method: 'POST',
                                body: payload,
                                credentials: 'same-origin',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            });
                            var result = null;
                            try {
                                result = await response.json();
                            } catch (parseError) {
                                result = null;
                            }
                            if (!result) {
                                throw new Error('Chưa thể kiểm tra mã giảm giá. Vui lòng thử lại.');
                            }

                            updateCouponSummary(result);
                            if (!response.ok || !result.success) {
                                if (couponApplied && result.discount !== undefined) {
                                    couponApplied.hidden = true;
                                    couponApplied.textContent = '';
                                }
                                if (couponError) {
                                    couponError.textContent = result.message || 'Mã giảm giá không hợp lệ.';
                                    couponError.hidden = false;
                                }
                                return;
                            }

                            if (couponInput && result.coupon_code) {
                                couponInput.value = result.coupon_code;
                            }
                            if (couponApplied) {
                                couponApplied.textContent = 'Đã áp dụng ' + result.coupon_code;
                                couponApplied.hidden = false;
                            }
                        } catch (error) {
                            if (couponError) {
                                couponError.textContent = error.message || 'Chưa thể kiểm tra mã giảm giá. Vui lòng thử lại.';
                                couponError.hidden = false;
                            }
                        } finally {
                            submitter.disabled = false;
                            submitter.textContent = originalText;
                        }
                    });
                }

                document.querySelectorAll('[data-voucher-code]').forEach(function (chip) {
                    chip.addEventListener('click', function () {
                        if (!couponInput) {
                            return;
                        }
                        couponInput.value = chip.getAttribute('data-voucher-code') || '';
                        couponInput.focus();
                        document.querySelectorAll('[data-voucher-code]').forEach(function (item) {
                            item.classList.remove('active');
                        });
                        chip.classList.add('active');
                    });
                });
            })();
        </script>
    <?php endif; ?>
</section>
