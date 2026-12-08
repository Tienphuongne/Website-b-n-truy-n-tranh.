# Sơ đồ logic web TruyenThuVi

Tài liệu tóm tắt logic hiện tại của website bán truyện tranh TruyenThuVi (PHP MVC + MySQL).

## 1. Kiến trúc tổng quan

```mermaid
flowchart LR
    U[Khách / Admin\nBrowser] -->|HTTP request| R[index.php + routes/index.php]
    R --> C[Controller]
    C --> M[Model\nPDO/MySQL]
    C --> S[Service\nMail / Payment / ...]
    M --> DB[(MySQL\nmanga_house)]
    S --> EXT[Mail log / Cổng thanh toán]
    C --> V[View PHP\nviews/main.php hoặc views/admin.php]
    V -->|HTML + CSS/JS| U
```

**Ghi chú**
- `index.php`: nạp `.env`, autoload class, khởi tạo session/CSRF helper.
- `routes/index.php`: map URL (`/products`, `/cart`, `/checkout`, `/admin/...`) sang `Controller::method`.
- `BaseModel`: kết nối PDO dùng chung cho model.
- Controller nhận input, gọi model/service, đặt flash message/redirect, rồi render view.

## 2. Luồng phía khách hàng

```mermaid
flowchart TD
    A[Trang chủ / Danh sách / Tìm kiếm] --> B[Chi tiết truyện /truyen/{slug}]
    B --> C[Thêm giỏ hàng]
    A --> C
    C --> D[Giỏ hàng /cart]
    D --> E[Checkout /checkout]
    E --> F{Phương thức thanh toán}
    F -->|COD| G[Tạo đơn pending\ntrừ kho + áp coupon]
    F -->|Chuyển khoản / Online| H[Tạo đơn pending\n+ bản ghi payment pending]
    H --> I[Trang cổng thanh toán /payment/gateway]
    I --> J{Kết quả}
    J -->|Thành công| K[payment paid\nđơn pending -> confirmed\n+ thông báo + lịch sử trạng thái]
    J -->|Thất bại / Hủy| L[payment failed/pending\nđơn giữ trạng thái]
    G --> M[Tra cứu đơn /order-lookup\nhoặc Đơn của tôi /my-orders]
    K --> M
    L --> M
    M --> N[Xem timeline trạng thái\n+ chi tiết sản phẩm/tiền]
    N --> O{Hành động khách}
    O -->|Đơn pending| P[Hủy đơn / gửi yêu cầu hủy]
    O -->|Đơn completed| Q[Gửi yêu cầu trả hàng\n+ đánh giá sản phẩm]
    O -->|Có tài khoản| R[Tài khoản /account\nđịa chỉ, wishlist, thông báo]
```

**Module khách hàng liên quan**
- Auth: đăng nhập/đăng ký/quên mật khẩu/đặt lại mật khẩu/remember-me.
- Sản phẩm: tìm kiếm không dấu, lọc/sắp xếp/phân trang, gợi ý, sản phẩm liên quan, đã xem gần đây.
- Giỏ hàng: khách vãng lai dùng session, khách đăng nhập lưu DB; gộp giỏ khi đăng nhập.
- Wishlist, review, contact, chatbot, sitemap/robots.

## 3. Luồng phía admin

```mermaid
flowchart TD
    AD[Admin đăng nhập] --> DBB[Dashboard]
    DBB --> ST[Thống kê: doanh thu 7 ngày,\nđơn mới, bán chạy, tồn thấp]
    DBB --> OV[Cảnh báo đơn quá hạn\n+ đơn chờ xác nhận chuyển khoản]

    AD --> OR[Quản lý đơn hàng /admin/orders]
    OR --> FL[Lọc: tất cả / chờ CK / chưa TT / đã TT / quá hạn]
    OR --> OD[Chi tiết đơn]
    OD --> UP[Cập nhật trạng thái hợp lệ\n+ ghi lịch sử + thông báo khách]
    OD --> CP[Xác nhận đã nhận thanh toán\nCOD / chuyển khoản]
    OD --> TL[Xem timeline lịch sử trạng thái]

    AD --> RS[Resource CRUD]
    RS --> P1[Sản phẩm / Danh mục / Tác giả / NXB]
    RS --> P2[Đánh giá / Liên hệ / Users]
    RS --> P3[Thông báo-banner / Coupon / Báo cáo]

    AD --> RR[Yêu cầu trả hàng / Hủy đơn\nDuyệt hoặc từ chối]
    AD --> ML[Hộp thư demo mail log]
```

## 4. Vòng đời đơn hàng

```mermaid
stateDiagram-v2
    [*] --> pending: Khách đặt hàng
    pending --> confirmed: Admin xác nhận\nhoặc thanh toán online thành công
    pending --> cancelled: Khách/Admin hủy
    confirmed --> picked_up: Đã lấy hàng
    confirmed --> shipping: Bàn giao vận chuyển
    confirmed --> cancelled: Admin hủy (theo rule)
    picked_up --> shipping: Đang giao
    shipping --> completed: Giao/hoàn tất
    completed --> [*]
    cancelled --> [*]

    note right of pending
      Quá hạn > 24h
    end note
    note right of confirmed
      Quá hạn > 48h
    end note
    note right of picked_up
      Quá hạn > 24h
    end note
    note right of shipping
      Quá hạn > 72h
    end note
```

**Quy tắc liên quan**
- Trạng thái chỉ chuyển theo bước hợp lệ (`OrderModel::allowedNextStatuses()`).
- Mỗi lần đổi trạng thái được lưu vào `order_status_history` (trạng thái cũ/mới, người thực hiện, ghi chú, thời gian).
- Khách xem lịch sử tại `/order-lookup` và `/my-orders`; admin xem tại chi tiết đơn.
- Đơn quá hạn tính từ mốc vào trạng thái hiện tại (lần đổi trạng thái gần nhất, fallback `created_at`).

## 5. Bảng/dữ liệu chính (tóm tắt)

```mermaid
flowchart TB
    users --> orders
    users --> carts --> cart_details --> products
    users --> wishlists --> products
    users --> user_notifications
    orders --> order_details --> products
    orders --> payments
    orders --> order_status_history
    orders --> return_requests
    orders --> cancellation_requests
    products --> categories
    products --> authors
    products --> publishers
    products --> product_genres --> genres
    products --> product_images
    products --> reviews --> review_media
    coupons --> orders
```