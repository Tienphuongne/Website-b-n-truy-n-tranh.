<?php

class StockNotificationController extends BaseController
{
    public function subscribe()
    {
        $this->requirePost();
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
        $email = trim(request_string($_POST, 'email'));
        $returnUrl = trim(request_string($_POST, 'return_url'));

        if ($email === '' && !empty($_SESSION['user']['email'])) {
            $email = (string) $_SESSION['user']['email'];
        }

        try {
            $model = new StockNotificationModel();
            $created = $model->subscribe($productId, $email, $_SESSION['user']['id'] ?? null);
            if ($created) {
                flash('success', 'Đã đăng ký nhận thông báo. Chúng tôi sẽ email cho bạn khi sản phẩm có hàng trở lại.');
            } else {
                flash('success', 'Email này đã được đăng ký nhận thông báo cho sản phẩm này.');
            }
        } catch (DomainException $e) {
            flash('warning', $e->getMessage());
        } catch (PDOException | RuntimeException $e) {
            error_log($e->getMessage());
            flash('danger', 'Không thể đăng ký lúc này. Vui lòng thử lại sau.');
        }

        if ($returnUrl !== '' && strpos($returnUrl, '://') === false) {
            header('Location: ' . $returnUrl);
            exit;
        }
        redirect($productId > 0 ? ('product/detail/' . $productId) : 'products');
    }
}
