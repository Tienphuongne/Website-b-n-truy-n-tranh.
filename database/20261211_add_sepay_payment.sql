-- TruyenThuVi: thêm phương thức thanh toán SePay.
-- Giữ lại momo/card để không làm hỏng dữ liệu đơn hàng cũ đang dùng các giá trị này.
-- Chạy một lần trên database đang có dữ liệu:
--   mysql -u root manga_house < database/20261211_add_sepay_payment.sql

ALTER TABLE orders
    MODIFY COLUMN payment_method
    ENUM('cod', 'bank_transfer', 'vnpay', 'momo', 'card', 'sepay', 'online')
    NOT NULL DEFAULT 'cod';

ALTER TABLE payments
    MODIFY COLUMN method
    ENUM('cod', 'bank_transfer', 'vnpay', 'momo', 'card', 'sepay', 'online')
    NOT NULL;
