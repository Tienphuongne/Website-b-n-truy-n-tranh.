<?php

class CartModel extends BaseModel
{
    /**
     * Giỏ hàng lưu trong database cho khách đã đăng nhập.
     * Bảng carts/cart_details đã có trong schema; khách vãng lai vẫn dùng session.
     */
    public function quantities($userId)
    {
        $userId = (int) $userId;
        if ($userId < 1) {
            return [];
        }

        $rows = $this->execute(
            'SELECT cd.product_id, cd.quantity
             FROM cart_details cd
             INNER JOIN carts c ON c.id = cd.cart_id
             WHERE c.user_id = :user_id',
            ['user_id' => $userId]
        )->fetchAll();

        $items = [];
        foreach ($rows as $row) {
            $productId = (int) $row['product_id'];
            $quantity = (int) $row['quantity'];
            if ($productId > 0 && $quantity > 0) {
                $items[$productId] = $quantity;
            }
        }

        return $items;
    }

    public function add($userId, $productId, $quantity, $max = 99)
    {
        $cartId = $this->cartId($userId);
        $quantity = max(1, min(99, (int) $quantity));
        $max = max(1, min(99, (int) $max));

        $this->execute(
            'INSERT INTO cart_details (cart_id, product_id, quantity)
             VALUES (:cart_id, :product_id, :quantity)
             ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), :max_quantity)',
            [
                'cart_id' => $cartId,
                'product_id' => (int) $productId,
                'quantity' => $quantity,
                'max_quantity' => $max,
            ]
        );
    }

    public function setQuantity($userId, $productId, $quantity, $max = 99)
    {
        $cartId = $this->cartId($userId);
        $quantity = max(1, min(99, (int) $quantity));
        $max = max(1, min(99, (int) $max));

        $this->execute(
            'INSERT INTO cart_details (cart_id, product_id, quantity)
             VALUES (:cart_id, :product_id, :quantity)
             ON DUPLICATE KEY UPDATE quantity = :max_quantity',
            [
                'cart_id' => $cartId,
                'product_id' => (int) $productId,
                'quantity' => min($quantity, $max),
                'max_quantity' => min($quantity, $max),
            ]
        );
    }

    public function remove($userId, $productId)
    {
        $cartId = $this->cartId($userId, false);
        if (!$cartId) {
            return;
        }

        $this->execute(
            'DELETE FROM cart_details WHERE cart_id = :cart_id AND product_id = :product_id',
            ['cart_id' => $cartId, 'product_id' => (int) $productId]
        );
    }

    public function clear($userId)
    {
        $cartId = $this->cartId($userId, false);
        if (!$cartId) {
            return;
        }

        $this->execute('DELETE FROM cart_details WHERE cart_id = :cart_id', ['cart_id' => $cartId]);
    }

    public function merge($userId, array $guestCart)
    {
        $userId = (int) $userId;
        if ($userId < 1) {
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $cartId = $this->cartId($userId);
            foreach ($guestCart as $productId => $quantity) {
                $productId = (int) $productId;
                $quantity = max(1, min(99, (int) $quantity));
                if ($productId < 1) {
                    continue;
                }
                $this->execute(
                    'INSERT INTO cart_details (cart_id, product_id, quantity)
                     VALUES (:cart_id, :product_id, :quantity)
                     ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + VALUES(quantity), 99)',
                    [
                        'cart_id' => $cartId,
                        'product_id' => $productId,
                        'quantity' => $quantity,
                    ]
                );
            }
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function cartId($userId, $create = true)
    {
        $userId = (int) $userId;
        if ($create) {
            $this->execute('INSERT IGNORE INTO carts (user_id) VALUES (:user_id)', ['user_id' => $userId]);
        }

        $cartId = $this->execute(
            'SELECT id FROM carts WHERE user_id = :user_id LIMIT 1',
            ['user_id' => $userId]
        )->fetchColumn();

        return $cartId ? (int) $cartId : 0;
    }
}
