<?php

class AdminController extends BaseController
{
    public function dashboard()
    {
        $this->requireAdmin();
        $metrics = null;
        $databaseError = null;

        try {
            $metrics = (new AdminModel())->dashboard();
        } catch (PDOException | RuntimeException $exception) {
            error_log($exception->getMessage());
            $databaseError = 'Chưa thể tải dữ liệu quản trị. Hãy kiểm tra cấu hình cơ sở dữ liệu.';
        }

        $title = 'Tổng quan quản trị';
        $view = 'admin/dashboard';
        require PATH_VIEW . 'admin.php';
    }

    public function resource()
    {
        $this->requireAdmin();
        $key = request_string($_GET, 'resource');
        $task = request_string($_GET, 'task');
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $resource = null;
        $record = [];
        $definition = null;
        $formOptions = [];
        $databaseError = null;
        $detail = null;
        $report = null;
        $orderOverdueMap = [];
        $orderOverdueCount = 0;

        try {
            $model = new AdminModel();
            $definition = $model->getDefinition($key);
            if ($key === 'notifications') {
                (new NotificationModel())->ensureTable();
                $definition = $model->getDefinition($key);
            }
            if ($key === 'cancellations') {
                (new OrderModel())->ensureCancellationWorkflow();
                $definition = $model->getDefinition($key);
            }
            if ($key === 'returns') {
                (new OrderModel())->ensureReturnWorkflow();
                $definition = $model->getDefinition($key);
            }
            if ($key === 'orders') {
                // Database cũ có thể thiếu trạng thái "picked_up"; tự bổ sung trước khi thao tác.
                (new OrderModel())->ensureStatusEnum();
            }

            if (
                !$definition
                || ($task === 'create' && empty($definition['create']))
                || ($task === 'edit' && empty($definition['edit']))
                || ($task === 'detail' && empty($definition['detail']))
            ) {
                http_response_code(404);
                $databaseError = 'Tác vụ quản trị này không tồn tại.';
                $title = 'Không tìm thấy thao tác';
                $view = 'admin/resource';
                require PATH_VIEW . 'admin.php';
                return;
            }

            if ($task === 'detail') {
                $detail = $id
                    ? ($key === 'returns'
                        ? (new OrderModel())->getReturnRequestDetail($id)
                        : ($key === 'cancellations'
                            ? (new OrderModel())->getCancellationRequestDetail($id)
                            : $model->getOrderDetail($id)))
                    : null;
                if (!$detail) {
                    http_response_code(404);
                    $databaseError = $key === 'returns'
                        ? 'Không tìm thấy yêu cầu trả hàng cần xem.'
                        : ($key === 'cancellations'
                            ? 'Không tìm thấy yêu cầu hủy đơn cần xem.'
                            : 'Không tìm thấy đơn hàng cần xem.');
                    $title = $key === 'returns'
                        ? 'Không tìm thấy yêu cầu'
                        : ($key === 'cancellations' ? 'Không tìm thấy yêu cầu hủy' : 'Không tìm thấy đơn hàng');
                    $view = 'admin/resource';
                    $resource = ['title' => $key === 'returns' ? 'Yêu cầu trả hàng' : ($key === 'cancellations' ? 'Yêu cầu hủy đơn' : 'Đơn hàng'), 'rows' => []];
                    require PATH_VIEW . 'admin.php';
                    return;
                }

                $title = $key === 'returns'
                    ? 'Yêu cầu trả hàng #' . (int) $id
                    : ($key === 'cancellations'
                        ? 'Yêu cầu hủy đơn #' . (int) $id
                        : 'Chi tiết đơn hàng #' . (int) $id);
                $view = $key === 'returns'
                    ? 'admin/return-detail'
                    : ($key === 'cancellations' ? 'admin/cancellation-detail' : 'admin/order-detail');
                require PATH_VIEW . 'admin.php';
                return;
            }

            if ($task === 'delete') {
                $this->requirePost();
                $model->deleteRecord($key, filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT));
                flash('success', 'Đã xóa bản ghi.');
                redirect('admin/' . $key);
            }

            if ($task === 'create' || $task === 'edit') {
                if ($key === 'products') {
                    $formOptions = $model->getForeignOptions();
                }
                if ($task === 'edit') {
                    $record = $id ? $model->getRecord($key, $id) : null;
                    if (!$record) {
                        http_response_code(404);
                        $databaseError = 'Không tìm thấy bản ghi cần chỉnh sửa.';
                    } elseif ($key === 'products') {
                        $record['_genre_ids'] = $model->getProductGenreIds((int) $id);
                        $record['_images'] = $model->getProductImages((int) $id);
                    }
                }

                if ($databaseError === null && $_SERVER['REQUEST_METHOD'] === 'POST') {
                    $this->requirePost();
                    if ($key === 'orders' && $task === 'edit') {
                        $orderModel = new OrderModel();
                        $status = trim(request_string($_POST, 'quick_status'));
                        if ($status === '') {
                            $status = request_string($_POST, 'status');
                        }

                        $hasTrackingFields = array_key_exists('shipping_carrier', $_POST)
                            || array_key_exists('tracking_code', $_POST)
                            || array_key_exists('admin_note', $_POST);
                        $carrier = limit_text(trim(request_string($_POST, 'shipping_carrier')), 100);
                        $trackingCode = limit_text(trim(request_string($_POST, 'tracking_code')), 120);
                        $adminNote = request_string($_POST, 'admin_note');

                        if ($hasTrackingFields && $status !== '') {
                            $current = $orderModel->getForPayment((int) $id);
                            $currentStatus = (string) ($current['status'] ?? '');
                            // Chỉ bắt buộc mã vận đơn/đơn vị vận chuyển khi bắt đầu giao.
                            // "Đã lấy hàng" có thể là khách nhận tại quầy nên không bắt buộc.
                            $needsShippingInfo = ($status === 'shipping' && $currentStatus !== $status);
                            if ($needsShippingInfo && $carrier === '' && $trackingCode === '') {
                                throw new DomainException('Vui lòng nhập đơn vị vận chuyển hoặc mã vận đơn trước khi chuyển sang trạng thái giao hàng.');
                            }
                            if ($status === 'completed' && $currentStatus !== $status) {
                                $paymentStatus = (string) ($current['payment_status'] ?? 'pending');
                                $paymentMethod = (string) ($current['payment_method'] ?? '');
                                if ($paymentMethod === 'cod' && $paymentStatus !== 'paid') {
                                    // Cho phép hoàn tất COD nhưng nhắc rõ qua ghi chú tự động; thanh toán sẽ được đánh dấu ở updateStatus/luồng xác nhận.
                                }
                            }
                        }

                        $actor = (string) ($_SESSION['user']['name'] ?? 'Admin');
                        $previousStatus = $orderModel->updateStatus($id, $status, $actor);

                        if ($hasTrackingFields) {
                            $orderModel->updateTracking($id, $carrier, $trackingCode, $adminNote);
                        }

                        $statusChanged = ((string) $previousStatus !== (string) $status);
                        if ($statusChanged) {
                            $orderModel->logStatusChange((int) $id, (string) $previousStatus, $status, $actor);

                            try {
                                MailService::orderStatusChanged((int) $id, $previousStatus);
                            } catch (Throwable $mailException) {
                                error_log($mailException->getMessage());
                            }
                        }
                    } else {
                        $model->saveRecord(
                            $key,
                            $task === 'edit' ? $id : null,
                            $_POST
                        );
                    }

                    if ($key === 'products' && $task === 'edit' && $id) {
                        try {
                            $newStock = (int) ($_POST['stock_quantity'] ?? 0);
                            if ($newStock > 0) {
                                (new StockNotificationModel())->notifyForProduct((int) $id);
                            }
                        } catch (Throwable $notifyError) {
                            error_log($notifyError->getMessage());
                        }
                    }
                    flash('success', $task === 'edit' ? 'Đã cập nhật dữ liệu.' : 'Đã thêm dữ liệu.');
                    if ($key === 'orders' && $id) {
                        redirect('admin/orders/detail?id=' . (int) $id);
                    }
                    redirect('admin/' . $key);
                }

                $title = ($task === 'edit' ? 'Chỉnh sửa: ' : 'Thêm: ') . ($definition['title'] ?? 'dữ liệu');
                $view = 'admin/form';
                require PATH_VIEW . 'admin.php';
                return;
            }

            if ($key === 'reports') {
                $reportFrom = $this->reportDate($_GET['from'] ?? '', date('Y-m-01'));
                $reportTo = $this->reportDate($_GET['to'] ?? '', date('Y-m-d'));
                if ($reportFrom > $reportTo) {
                    [$reportFrom, $reportTo] = [$reportTo, $reportFrom];
                }
                $oldestAllowed = date('Y-m-d', strtotime($reportTo . ' -5 years +1 day'));
                if ($reportFrom < $oldestAllowed) {
                    $reportFrom = $oldestAllowed;
                    flash('warning', 'Báo cáo chỉ tổng hợp tối đa 5 năm gần nhất để đảm bảo hiệu năng.');
                }
                $report = $model->getReport($reportFrom, $reportTo);
                $title = 'Thống kê và báo cáo';
                $view = 'admin/reports';
                require PATH_VIEW . 'admin.php';
                return;
            }

            $resource = $model->getResource($key);
        $orderPaymentFilter = trim((string) ($_GET['payment_filter'] ?? ''));
        if ($key === 'orders' && $resource && !empty($resource['rows'])) {
            $counts = ['all' => count($resource['rows']), 'pending_transfer' => 0, 'paid' => 0, 'unpaid' => 0];
            foreach ($resource['rows'] as $r) {
                $ps = (string) ($r['payment_status'] ?? 'pending');
                $pm = (string) ($r['payment_method'] ?? '');
                if ($ps === 'paid') $counts['paid']++;
                if ($ps !== 'paid') $counts['unpaid']++;
                if ($pm === 'bank_transfer' && $ps !== 'paid' && ($r['status'] ?? '') !== 'cancelled') $counts['pending_transfer']++;
            }
            $resource['payment_counts'] = $counts;
            if ($orderPaymentFilter === 'pending_transfer') {
                $resource['rows'] = array_values(array_filter($resource['rows'], static function ($r) {
                    return ($r['payment_method'] ?? '') === 'bank_transfer'
                        && ($r['payment_status'] ?? 'pending') !== 'paid'
                        && ($r['status'] ?? '') !== 'cancelled';
                }));
            } elseif ($orderPaymentFilter === 'paid') {
                $resource['rows'] = array_values(array_filter($resource['rows'], static function ($r) {
                    return ($r['payment_status'] ?? 'pending') === 'paid';
                }));
            } elseif ($orderPaymentFilter === 'unpaid') {
                $resource['rows'] = array_values(array_filter($resource['rows'], static function ($r) {
                    return ($r['payment_status'] ?? 'pending') !== 'paid';
                }));
            }

            $orderModel = new OrderModel();
            try {
                foreach ($orderModel->getOverdueOrders(500) as $overdueRow) {
                    $overdueRow['threshold'] = (int) OrderModel::overdueThresholdHours($overdueRow['status']);
                    $orderOverdueMap[(int) $overdueRow['id']] = $overdueRow;
                }
                $orderOverdueCount = $orderModel->countOverdueOrders();
            } catch (PDOException | RuntimeException $overdueException) {
                // Cảnh báo quá hạn là tính năng phụ: lỗi bảng lịch sử không được làm hỏng danh sách đơn.
                error_log($overdueException->getMessage());
                $orderOverdueMap = [];
                $orderOverdueCount = 0;
            }
            $resource['overdue_count'] = $orderOverdueCount;

            if (request_string($_GET, 'overdue') === '1') {
                $resource['rows'] = array_values(array_map(static function ($row) {
                    return [
                        'id' => $row['id'],
                        'customer_name' => $row['customer_name'],
                        'total_amount' => $row['total_amount'],
                        'payment_method' => $row['payment_method'],
                        'payment_status' => $row['payment_status'],
                        'status' => $row['status'],
                        'created_at' => $row['created_at'],
                    ];
                }, $orderOverdueMap));
            }
        }
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
            if ($key === 'orders' && $id) {
                redirect('admin/orders/detail?id=' . (int) $id);
            }
            redirect($this->formTarget($key, $task, $id));
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
            $isFormSubmission = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
                && in_array($task, ['create', 'edit'], true);
            if ($isFormSubmission && in_array($sqlState, ['23000', '22001'], true)) {
                flash(
                    'danger',
                    'Không thể lưu dữ liệu: thông tin bị trùng hoặc vượt quá độ dài cho phép.'
                );
                redirect($this->formTarget($key, $task, $id));
            }
            if ($isFormSubmission) {
                // Không hiển thị trang danh sách rỗng khi lưu thất bại; quay lại đúng form/chi tiết đơn.
                flash('danger', 'Không thể lưu dữ liệu lúc này. Vui lòng kiểm tra lại và thử lại.');
                if ($key === 'orders' && $id) {
                    redirect('admin/orders/detail?id=' . (int) $id);
                }
                redirect($this->formTarget($key, $task, $id));
            }
            $databaseError = 'Chưa thể tải dữ liệu quản trị.';
        } catch (RuntimeException $exception) {
            error_log($exception->getMessage());
            $databaseError = 'Chưa thể tải dữ liệu quản trị.';
        }

        if (!$resource && !$databaseError) {
            http_response_code(404);
        }

        $title = $resource['title'] ?? ($definition['title'] ?? 'Quản lý dữ liệu');
        $view = 'admin/resource';
        require PATH_VIEW . 'admin.php';
    }

    public function confirmPayment()
    {
        $this->requireAdmin();
        $this->requirePost();

        $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
        if (!$orderId) {
            flash('danger', 'Khong tim thay don hang can xac nhan thanh toan.');
            redirect('admin/orders');
        }

        try {
            $order = (new OrderModel())->getForPayment((int) $orderId);
            if (!$order) {
                flash('danger', 'Khong tim thay don hang.');
                redirect('admin/orders');
            }
            if (($order['status'] ?? '') === 'cancelled') {
                flash('warning', 'Don hang da huy, khong the xac nhan thanh toan.');
                redirect('admin/orders/detail?id=' . (int) $orderId);
            }
            if (($order['payment_status'] ?? '') === 'paid') {
                flash('success', 'Don hang nay da duoc ghi nhan thanh toan.');
                redirect('admin/orders/detail?id=' . (int) $orderId);
            }

            $method = (string) ($order['payment_method'] ?? '');
            if (!in_array($method, ['bank_transfer', 'cod'], true)) {
                flash('warning', 'Chi xac nhan thu cong cho don chuyen khoan/COD.');
                redirect('admin/orders/detail?id=' . (int) $orderId);
            }

            $reference = 'BANK-' . date('YmdHis') . '-' . (int) $orderId;
            $orderModel = new OrderModel();
            $adminName = (string) ($_SESSION['user']['name'] ?? 'Admin');
            $newlyPaid = $orderModel->markPaymentResult((int) $orderId, true, $reference, $adminName);
            $orderModel->appendAdminNote((int) $orderId, '[' . date('d/m/Y H:i') . '] ' . $adminName . ' xac nhan da nhan thanh toan (' . $method . ', ref: ' . $reference . ').');
            if ($newlyPaid) {
                try {
                    MailService::paymentSuccess((int) $orderId, $reference);
                    MailService::paymentReceived((int) $orderId, $reference);
                } catch (Throwable $mailException) {
                    error_log($mailException->getMessage());
                }
            }

            flash('success', 'Da xac nhan nhan thanh toan cho don hang #' . (int) $orderId . '.');
        } catch (DomainException | PDOException | RuntimeException $exception) {
            flash(
                'danger',
                $exception instanceof DomainException
                    ? $exception->getMessage()
                    : $this->reportDatabaseFailure($exception)
            );
        }

        redirect('admin/orders/detail?id=' . (int) $orderId);
    }

    public function mailLog()
    {
        $this->requireAdmin();
        $records = [];
        try {
            $records = MailService::recent(150);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
            $databaseError = 'Chưa thể đọc hộp thư demo.';
        }

        $title = 'Hộp thư demo';
        $view = 'admin/mail-log';
        require PATH_VIEW . 'admin.php';
    }

    public function reviewCancellationRequest()
    {
        $this->requireAdmin();
        $this->requirePost();
        $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$requestId || $requestId <= 0) {
            flash('danger', 'Mã yêu cầu hủy đơn không hợp lệ.');
            redirect('admin/cancellations');
        }

        try {
            (new OrderModel())->reviewCancellationRequest(
                $requestId,
                request_string($_POST, 'status')
            );
            flash('success', 'Đã cập nhật quyết định hủy đơn hàng.');
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
        } catch (PDOException | RuntimeException $exception) {
            flash('danger', $this->reportDatabaseFailure($exception));
        }
        redirect('admin/cancellations/detail?id=' . (int) $requestId);
    }

    public function reviewReturnRequest()
    {
        $this->requireAdmin();
        $this->requirePost();
        $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$requestId || $requestId <= 0) {
            flash('danger', 'Mã yêu cầu trả hàng không hợp lệ.');
            redirect('admin/returns');
        }

        try {
            (new OrderModel())->reviewReturnRequest($requestId, request_string($_POST, 'status'));
            flash('success', 'Đã cập nhật quyết định cho yêu cầu trả hàng.');
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
        } catch (PDOException | RuntimeException $exception) {
            flash('danger', $this->reportDatabaseFailure($exception));
        }
        redirect('admin/returns/detail?id=' . (int) $requestId);
    }

    public function reviews()
    {
        $this->requireAdmin();

        $status = request_string($_GET, 'status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }
        $rating = (int) ($_GET['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            $rating = 0;
        }
        $keyword = limit_text(trim(request_string($_GET, 'q')), 100);

        $reviews = [];
        $stats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'average' => 0.0,
            'stars' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
        ];
        $databaseError = null;

        try {
            $model = new ReviewModel();
            $reviews = $model->getAdminReviews([
                'status' => $status === 'all' ? '' : $status,
                'rating' => $rating,
                'q' => $keyword,
            ]);
            $stats = $model->getAdminStats();
        } catch (PDOException | RuntimeException $exception) {
            error_log($exception->getMessage());
            $databaseError = 'Chưa thể tải danh sách đánh giá. Vui lòng thử lại.';
        }

        $filters = ['status' => $status, 'rating' => $rating, 'q' => $keyword];
        $_GET['resource'] = 'reviews';
        $title = 'Duyệt đánh giá sản phẩm';
        $view = 'admin/reviews';
        require PATH_VIEW . 'admin.php';
    }

    public function moderateReview()
    {
        $this->requireAdmin();
        $this->requirePost();

        $reviewId = filter_input(INPUT_POST, 'review_id', FILTER_VALIDATE_INT) ?: 0;
        $action = request_string($_POST, 'review_action');
        $status = request_string($_POST, 'return_status', 'pending');
        if (!in_array($status, ['pending', 'approved', 'rejected', 'all'], true)) {
            $status = 'pending';
        }
        $redirect = 'admin/reviews' . ($status !== 'pending' ? '?status=' . rawurlencode($status) : '');

        if ($reviewId <= 0) {
            flash('danger', 'Mã đánh giá không hợp lệ.');
            redirect($redirect);
        }

        try {
            $model = new ReviewModel();
            if ($action === 'approve') {
                $model->setStatus($reviewId, 'approved');
                flash('success', 'Đã duyệt đánh giá.');
            } elseif ($action === 'reject') {
                $model->setStatus($reviewId, 'rejected');
                flash('success', 'Đã từ chối đánh giá.');
            } elseif ($action === 'delete') {
                $model->deleteById($reviewId);
                flash('success', 'Đã xóa đánh giá.');
            } else {
                throw new DomainException('Thao tác đánh giá không hợp lệ.');
            }
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
        } catch (PDOException | RuntimeException $exception) {
            flash('danger', $this->reportDatabaseFailure($exception));
        }

        redirect($redirect);
    }

    private function reportDate($value, $fallback)
    {
        $value = is_string($value) ? trim($value) : '';
        $date = DateTime::createFromFormat('Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : $fallback;
    }

    private function formTarget($key, $task, $id)
    {
        $target = 'admin/' . $key;
        if ($task === 'edit') {
            $target .= '/edit?id=' . (int) $id;
        } elseif ($task === 'create') {
            $target .= '/create';
        }

        return $target;
    }
}
