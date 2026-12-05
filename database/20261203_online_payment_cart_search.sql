-- TruyenThuVi: thanh toán online, giỏ hàng DB và tìm kiếm không dấu.
-- Chạy một lần trên database đang có dữ liệu:
--   mysql -u root manga_house < database/20261203_online_payment_cart_search.sql
-- Sau đó chạy: php database/backfill_search.php

-- 1) Cho phép các phương thức thanh toán online đã có trên giao diện checkout.
ALTER TABLE orders
    MODIFY COLUMN payment_method
    ENUM('cod', 'bank_transfer', 'vnpay', 'momo', 'card', 'online')
    NOT NULL DEFAULT 'cod';

ALTER TABLE payments
    MODIFY COLUMN method
    ENUM('cod', 'bank_transfer', 'vnpay', 'momo', 'card', 'online')
    NOT NULL;

-- 2) Cột tìm kiếm đã chuẩn hóa (bỏ dấu tiếng Việt) cho sản phẩm/tác giả/NXB.
ALTER TABLE products
    ADD COLUMN name_search VARCHAR(255) NULL AFTER name,
    ADD COLUMN short_description_search VARCHAR(500) NULL AFTER short_description,
    ADD COLUMN description_search TEXT NULL AFTER description;

ALTER TABLE authors
    ADD COLUMN name_search VARCHAR(255) NULL AFTER name;

ALTER TABLE publishers
    ADD COLUMN name_search VARCHAR(255) NULL AFTER name;
