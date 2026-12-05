<?php

class ReviewController extends BaseController
{
    public function create()
    {
        $this->requirePost();
        if (empty($_SESSION['user'])) {
            flash('warning', 'Vui lòng đăng nhập để gửi đánh giá.');
            redirect('login');
        }

        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if (($_SESSION['user']['role'] ?? '') !== 'customer') {
            flash('warning', 'Chỉ khách hàng đã hoàn tất đơn hàng mới có thể đánh giá.');
            redirect($productId ? 'product/detail/' . $productId : 'products');
        }

        $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
        $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
        $content = trim(request_string($_POST, 'content'));
        $contentLength = function_exists('mb_strlen')
            ? mb_strlen($content, 'UTF-8')
            : strlen($content);
        if (!$productId || !$orderId || !$rating || $rating < 1 || $rating > 5 || $contentLength > 3000) {
            flash('danger', 'Đánh giá không hợp lệ.');
            redirect($productId ? 'product/detail/' . $productId : 'products');
        }

        try {
            if (!(new ProductModel())->find($productId)) {
                flash('warning', 'Không tìm thấy sản phẩm cần đánh giá.');
                redirect('products');
            }
            (new ReviewModel())->createForCompletedOrder(
                $orderId,
                $productId,
                (int) $_SESSION['user']['id'],
                (string) ($_SESSION['user']['email'] ?? ''),
                $rating,
                $content,
                []
            );
            flash('success', 'Cảm ơn bạn! Đánh giá sẽ hiển thị sau khi được duyệt.');
        } catch (DomainException $exception) {
            flash('danger', $exception->getMessage());
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            flash('danger', 'Không thể gửi đánh giá. Bạn có thể đã đánh giá truyện này trước đó.');
        } catch (RuntimeException $exception) {
            flash('danger', $this->reportDatabaseFailure($exception));
        }

        redirect('product/detail/' . $productId);
    }
}
