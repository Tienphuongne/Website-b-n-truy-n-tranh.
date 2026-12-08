<?php

class ProductQuestionController extends BaseController
{
    public function store()
    {
        $this->requirePost();
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT) ?: 0;
        $question = trim(request_string($_POST, 'question'));
        $name = trim(request_string($_POST, 'asker_name'));
        $email = trim(request_string($_POST, 'asker_email'));
        $returnUrl = trim(request_string($_POST, 'return_url'));

        $user = $_SESSION['user'] ?? null;
        if ($user) {
            if ($name === '') $name = (string) ($user['name'] ?? '');
            if ($email === '') $email = (string) ($user['email'] ?? '');
        }

        try {
            $model = new ProductQuestionModel();
            $model->create($productId, $user['id'] ?? null, $name, $email, $question);
            flash('success', 'Đã gửi câu hỏi của bạn. Câu trả lời sẽ hiển thị sau khi shop phản hồi.');
        } catch (DomainException $e) {
            flash('warning', $e->getMessage());
        } catch (PDOException | RuntimeException $e) {
            error_log($e->getMessage());
            flash('danger', 'Không thể gửi câu hỏi lúc này. Vui lòng thử lại.');
        }

        if ($returnUrl !== '' && strpos($returnUrl, '://') === false) {
            header('Location: ' . $returnUrl);
            exit;
        }
        redirect($productId > 0 ? ('product/detail/' . $productId) : 'products');
    }

    public function adminIndex()
    {
        $this->requireAdmin();
        $status = trim(request_string($_GET, 'status'));
        $questions = [];
        $databaseError = null;
        try {
            $questions = (new ProductQuestionModel())->listForAdmin($status);
        } catch (PDOException | RuntimeException $e) {
            error_log($e->getMessage());
            $databaseError = 'Không thể tải danh sách hỏi đáp.';
        }

        $title = 'Hỏi đáp sản phẩm';
        $view = 'admin/questions';
        require PATH_VIEW . 'admin.php';
    }

    public function adminAnswer()
    {
        $this->requireAdmin();
        $this->requirePost();
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
        $answer = trim(request_string($_POST, 'answer'));
        $action = trim(request_string($_POST, 'action_type', 'answer'));

        try {
            $model = new ProductQuestionModel();
            $question = $model->find($id);
            if (!$question) {
                throw new DomainException('Không tìm thấy câu hỏi.');
            }

            if ($action === 'hide') {
                $model->hide($id);
                flash('success', 'Đã ẩn câu hỏi.');
            } else {
                $model->answer($id, $answer, 'answered');
                flash('success', 'Đã trả lời câu hỏi.');

                // Notify the asker if they have an account
                if (!empty($question['user_id'])) {
                    try {
                        $link = product_url(['slug' => $question['product_slug'] ?? '', 'id' => $question['product_id']]) . '#qa';
                        (new UserNotificationModel())->create(
                            (int) $question['user_id'],
                            null,
                            'Shop đã trả lời câu hỏi của bạn',
                            'Sản phẩm "' . ($question['product_name'] ?? '') . '": ' . mb_substr($answer, 0, 160),
                            'qa',
                            $link
                        );
                    } catch (Throwable $e) {
                        error_log($e->getMessage());
                    }
                }
            }
        } catch (DomainException $e) {
            flash('warning', $e->getMessage());
        } catch (PDOException | RuntimeException $e) {
            error_log($e->getMessage());
            flash('danger', 'Không thể cập nhật câu hỏi.');
        }

        redirect('admin/questions');
    }
}
