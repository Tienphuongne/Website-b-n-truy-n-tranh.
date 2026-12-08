<?php

class ProductQuestionModel extends BaseModel
{
    private static $ensured = false;

    public function ensureTable()
    {
        if (self::$ensured) {
            return;
        }
        $this->execute(
            "CREATE TABLE IF NOT EXISTS product_questions (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                product_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NULL,
                asker_name VARCHAR(150) NOT NULL,
                asker_email VARCHAR(190) NULL,
                question TEXT NOT NULL,
                answer TEXT NULL,
                status ENUM('pending', 'answered', 'hidden') NOT NULL DEFAULT 'pending',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                answered_at DATETIME NULL,
                CONSTRAINT fk_product_questions_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
                CONSTRAINT fk_product_questions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_product_questions_product_status (product_id, status, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        self::$ensured = true;
    }

    public function create($productId, $userId, $name, $email, $question)
    {
        $this->ensureTable();
        $productId = (int) $productId;
        $name = limit_text(trim((string) $name), 150);
        $email = strtolower(trim((string) $email));
        $question = trim((string) $question);

        if ($productId <= 0) throw new DomainException('Sản phẩm không hợp lệ.');
        if ($name === '') throw new DomainException('Vui lòng nhập tên của bạn.');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Email không hợp lệ.');
        }
        if (mb_strlen($question) < 5) throw new DomainException('Câu hỏi quá ngắn (tối thiểu 5 ký tự).');
        if (mb_strlen($question) > 2000) throw new DomainException('Câu hỏi quá dài (tối đa 2000 ký tự).');

        $exists = $this->execute(
            "SELECT 1 FROM products WHERE id = :id AND status = 'active' LIMIT 1",
            ['id' => $productId]
        )->fetchColumn();
        if (!$exists) throw new DomainException('Sản phẩm không tồn tại.');

        $this->execute(
            "INSERT INTO product_questions (product_id, user_id, asker_name, asker_email, question, status, created_at)
             VALUES (:pid, :uid, :name, :email, :question, 'pending', NOW())",
            [
                'pid' => $productId,
                'uid' => $userId ? (int) $userId : null,
                'name' => $name,
                'email' => $email !== '' ? $email : null,
                'question' => $question,
            ]
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function getForProduct($productId, $viewerUserId = null, $limit = 20)
    {
        $this->ensureTable();
        $productId = (int) $productId;
        $viewerUserId = $viewerUserId ? (int) $viewerUserId : 0;
        $limit = max(1, min(50, (int) $limit));

        return $this->execute(
            "SELECT id, product_id, user_id, asker_name, question, answer, status, created_at, answered_at
             FROM product_questions
             WHERE product_id = :pid
               AND (status = 'answered' OR (status = 'pending' AND user_id = :uid AND :uid2 > 0))
             ORDER BY (answer IS NOT NULL) DESC, created_at DESC, id DESC
             LIMIT $limit",
            ['pid' => $productId, 'uid' => $viewerUserId, 'uid2' => $viewerUserId]
        )->fetchAll();
    }

    public function countAnsweredForProduct($productId)
    {
        $this->ensureTable();
        return (int) $this->execute(
            "SELECT COUNT(*) FROM product_questions WHERE product_id = :pid AND status = 'answered'",
            ['pid' => (int) $productId]
        )->fetchColumn();
    }

    public function listForAdmin($status = '')
    {
        $this->ensureTable();
        $where = '1=1';
        $params = [];
        if (in_array($status, ['pending', 'answered', 'hidden'], true)) {
            $where = 'q.status = :status';
            $params['status'] = $status;
        }
        return $this->execute(
            "SELECT q.*, p.name AS product_name, p.slug AS product_slug
             FROM product_questions q
             INNER JOIN products p ON p.id = q.product_id
             WHERE $where
             ORDER BY (q.status = 'pending') DESC, q.created_at DESC, q.id DESC
             LIMIT 200",
            $params
        )->fetchAll();
    }

    public function find($id)
    {
        $this->ensureTable();
        return $this->execute(
            "SELECT q.*, p.name AS product_name, p.slug AS product_slug
             FROM product_questions q
             INNER JOIN products p ON p.id = q.product_id
             WHERE q.id = :id LIMIT 1",
            ['id' => (int) $id]
        )->fetch();
    }

    public function answer($id, $answer, $status = 'answered')
    {
        $this->ensureTable();
        $answer = trim((string) $answer);
        $status = in_array($status, ['answered', 'hidden'], true) ? $status : 'answered';
        if ($status === 'answered' && $answer === '') {
            throw new DomainException('Vui lòng nhập câu trả lời.');
        }
        $this->execute(
            "UPDATE product_questions
             SET answer = :answer, status = :status, answered_at = NOW()
             WHERE id = :id",
            [
                'answer' => $answer !== '' ? $answer : null,
                'status' => $status,
                'id' => (int) $id,
            ]
        );
    }

    public function hide($id)
    {
        $this->ensureTable();
        $this->execute("UPDATE product_questions SET status = 'hidden' WHERE id = :id", ['id' => (int) $id]);
    }
}
