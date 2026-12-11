# TruyenThuVi — PHP MVC

Website bán truyện tranh dùng PHP 8+, MySQL, PDO và Bootstrap 5. Cấu trúc MVC hiện có được mở rộng trực tiếp; dữ liệu sản phẩm, người dùng, đơn hàng và danh mục được đọc/ghi qua Model, không khai báo sản phẩm mẫu trong View.

## Chạy dự án

1. Cấu hình Apache để thư mục dự án là document root và bật `mod_rewrite`/AllowOverride để dùng `.htaccess`.
2. Tạo database và các bảng bằng cách import `database/schema.sql` vào MySQL. Với database đã có từ phiên bản cũ, chỉ chạy các migration chưa áp dụng theo thứ tự: `20261121_create_return_requests.sql`, `20261128_add_notifications.sql`, `20261128_add_order_cancellation_workflow.sql`, `20261128_allow_return_request_cancellation.sql`, `20261128_create_review_media.sql`, `20261203_online_payment_cart_search.sql`, `20261206_add_user_notifications.sql`, `20261207_add_order_status_history.sql`, `20261208_customer_experience.sql` và `20261211_add_sepay_payment.sql`. Sau migration cuối, chạy `php database/backfill_search.php` để điền cột tìm kiếm không dấu cho dữ liệu đang có. Không import lại schema lên database đang có dữ liệu.
3. Mỗi máy tạo file `.env` riêng bằng cách sao chép `.env.example` (PowerShell: `Copy-Item .env.example .env`), rồi cấu hình biến môi trường cho tiến trình PHP:

   ```text
   DB_HOST=localhost
   DB_PORT=3306
   DB_USERNAME=root
   DB_PASSWORD=
   DB_NAME=manga_house
   APP_BASE_URL=http://localhost/website-ban-truyen-tranh/
   AI_API_KEY=
   AI_MODEL=gemini-3.5-flash-lite
   AI_MODEL_FALLBACKS=gemini-3.1-flash-lite,gemini-flash-latest
   APP_ENV=local
   # MAIL_FROM=support@example.com
   # SEPAY_MERCHANT_ID=
   # SEPAY_SECRET_KEY=
   # SEPAY_ENVIRONMENT=sandbox
   # SEPAY_PAYMENT_METHOD=BANK_TRANSFER
   ```

   Cổng thanh toán SePay dùng SDK chính thức `sepay/sepay-pg`. Sau khi clone, chạy `composer install` (cần PHP có `ext-curl`/`ext-json`) để tạo thư mục `vendor/`. Nếu chưa cài SDK hoặc chưa cấu hình `SEPAY_MERCHANT_ID`/`SEPAY_SECRET_KEY`, phương thức SePay tự chuyển sang chế độ demo local và không gọi cổng thật.

   Các biến môi trường do Apache/hệ điều hành cung cấp được ưu tiên hơn `.env`. `.htaccess` không đặt sẵn thông tin MySQL; do đó `.env` được dùng nếu Apache không khai báo các biến này. Không đẩy `.env` hoặc API key thật lên Git.

   Nếu cả nhóm thực sự dùng chung một MySQL server, mọi máy phải cấu hình cùng địa chỉ server có thể truy cập được, cổng và database. `localhost`/`127.0.0.1` luôn trỏ về chính máy đang chạy ứng dụng, không phải máy thành viên khác. MySQL server cần cho phép kết nối từ mạng nội bộ; không mở cổng database trực tiếp ra Internet. Nếu mỗi người dùng MySQL cài kèm XAMPP/Laragon thì đó là các database độc lập, dù cùng đặt tên `manga_house`.

   Khi triển khai tại domain root, đặt `APP_BASE_URL` thành URL root có dấu `/` cuối. Không lưu thông tin mật khẩu thật trong Git.

4. Mở `APP_BASE_URL`, đăng ký tài khoản khách hàng và thêm sản phẩm/danh mục/tác giả từ trang quản trị sau khi cấp quyền admin cho tài khoản đó:

   ```sql
   UPDATE users SET role = 'admin' WHERE email = 'admin@example.com';
   ```

5. Ảnh bìa có thể đặt trong `assets/uploads/`; lưu đường dẫn tương đối trong `products.cover_image`. Ngoài ra trang quản trị hỗ trợ tải ảnh trực tiếp (JPG/PNG/WEBP/GIF, tối đa 5MB) vào `assets/uploads/products/`, nên thư mục `assets/uploads/` cần quyền ghi của tiến trình PHP. Để nhận video trả hàng tối đa 50MB cùng 4 ảnh, cấu hình PHP `upload_max_filesize=50M`, `post_max_size=75M` và `max_file_uploads=5` trở lên.

   Database chỉ lưu đường dẫn ảnh/video, không lưu nội dung file. File tải lên trong `assets/uploads/` không được đồng bộ qua Git (ngoại trừ ảnh mẫu được theo dõi), nên bản clone khác có thể thiếu file dù cùng database. Không commit ảnh/video người dùng; với môi trường nhóm hoặc production, dùng kho file dùng chung riêng và giữ nguyên đường dẫn tương đối trong database.

Nếu chưa cấu hình `DB_NAME` hoặc database chưa khả dụng, trang cửa hàng vẫn hiển thị layout và empty state. Không có dữ liệu giả được tự tạo.

## Làm việc nhóm và môi trường dùng chung

Khi thành viên làm ở nhiều nơi, hãy triển khai **một bản ứng dụng staging duy nhất** trên máy chủ web có HTTPS và URL truy cập được từ Internet. Cả nhóm mở URL đó bằng trình duyệt; không cần cài XAMPP/Laragon để xem dữ liệu dùng chung. Ứng dụng, MySQL và `assets/uploads/` nên cùng nằm trên máy chủ staging. Không mở cổng MySQL trực tiếp ra Internet.

### Dùng GitHub Codespaces cho demo nhóm

Repository có cấu hình `.devcontainer/` để chạy PHP 8.3/Apache và MySQL trong một Codespace. Mở repository trên GitHub, chọn **Code → Codespaces → Create codespace on main**. Codespace sẽ tạo schema và nạp catalog demo lần đầu; database này tách biệt với MySQL XAMPP và không sửa dữ liệu local.

Port 80 được cấu hình **Public**, vì vậy người có URL có thể xem website mà không cần PIN hay đăng nhập GitHub. URL có dạng `https://<codespace-name>-80.app.github.dev`; dùng lại chính Codespace đó để giữ hostname ổn định. Codespace phải đang chạy để website truy cập được; nếu tự dừng do idle, khởi động lại Codespace đã tạo, đừng xóa rồi tạo Codespace mới. Ảnh tải lên nằm trong Codespace và không đồng bộ ngược về XAMPP.

Quota được tính cho tài khoản sở hữu Codespace. GitHub Free cá nhân hiện gồm 120 giờ compute và 15 GB-month storage mỗi kỳ thanh toán; tài khoản tổ chức không có quota miễn phí Codespaces. Khi hết quota, mức sử dụng có thể bị chặn nếu tài khoản chưa bật thanh toán. Kiểm tra **Settings → Billing → Codespaces** trước khi dùng. Chỉ dùng dữ liệu demo trên port Public; không nạp thông tin khách hàng thật. Nếu cần giữ dữ liệu Codespaces lâu dài, sao lưu database riêng.

Trên host staging, tạo `.env` riêng (không commit) với cấu hình tương tự dưới đây; thay domain, database, username và password theo host:

```text
APP_BASE_URL=https://staging.example.com/
APP_ENV=production
DB_HOST=localhost
DB_PORT=3306
DB_USERNAME=manga_app
DB_PASSWORD=<mat-khau-dat-rieng-tren-host>
DB_NAME=manga_house
```

- Dùng nhánh `main` làm nguồn code chuẩn. Mỗi thành viên làm trên nhánh riêng, push lên GitHub, merge thay đổi đã kiểm tra vào `main`, rồi deploy phiên bản `main` lên staging. Việc merge/pull code không tự đồng bộ database; staging phải chạy đúng phiên bản code đã deploy.
- MySQL chỉ cho phép kết nối từ ứng dụng trên host hoặc mạng private; tài khoản ứng dụng không dùng `root` và chỉ có quyền cần thiết. Không commit `.env`, mật khẩu hoặc bản dump chứa dữ liệu cá nhân lên GitHub.
- Nếu muốn giữ database hiện tại, sao lưu/xuất database `manga_house` hiện có, chuyển bản dump an toàn lên host, rồi import vào database staging. Trước khi cập nhật schema, tạo thêm bản sao lưu; chạy từng migration còn thiếu **một lần trên staging**, không chạy đồng thời từ nhiều máy. Không chạy `database/seed.php` trên database đang dùng: script này xóa và nạp lại các bảng danh mục/sản phẩm.
- Khi mọi người truy cập cùng bản staging, file tải lên được lưu trên cùng `assets/uploads/`. Bảo đảm thư mục này có quyền ghi và nằm trên storage bền vững có backup. Nếu triển khai nhiều web server, cần chuyển uploads sang object storage hoặc storage dùng chung.
- Mỗi máy XAMPP/Laragon local vẫn là môi trường riêng. Dùng chúng để phát triển; để xem dữ liệu và chức năng chung, mở URL staging. Không trỏ các máy cá nhân vào database Internet công khai.

## Các route

Các URL thân thiện như `/products`, `/truyen/{slug}`, `/order-lookup`, `/my-orders`, `/cart`, `/checkout`, `/account`, `/admin` được rewrite về `index.php`. URL cũ `/product/detail/{id}` vẫn hoạt động để không làm hỏng link đã chia sẻ. Có thể truy cập qua query `?action=products` nếu môi trường không bật rewrite. `sitemap.xml` và `robots.txt` được tạo động từ dữ liệu sản phẩm.

Trang admin được bảo vệ bằng role `admin`. Các form POST dùng CSRF token; mật khẩu được lưu bằng `password_hash()`.

### Thanh toán online

- Checkout hỗ trợ COD, chuyển khoản và SePay.
- Đơn **chuyển khoản** hiển thị mã QR demo (VietQR) kèm số tài khoản, số tiền và nội dung `TT DH{id}` ngay sau khi đặt hàng và trong trang tài khoản. Cấu hình tài khoản thật bằng `BANK_TRANSFER_*`; dán `BANK_TRANSFER_QR_IMAGE` để dùng ảnh QR thật và đặt `BANK_TRANSFER_DEMO=0` để ẩn nhãn **MÃ DEMO**.
- Phương thức **SePay** dùng SDK chính thức `sepay/sepay-pg` (`SePayClient` + `CheckoutBuilder`) để tạo form checkout có chữ ký. Cấu hình `SEPAY_MERCHANT_ID`, `SEPAY_SECRET_KEY`, `SEPAY_ENVIRONMENT` (`sandbox`/`production`); `SEPAY_PAYMENT_METHOD=BANK_TRANSFER` để mở thẳng trang QR VietQR, hoặc `CARD`/`NAPAS_BANK_TRANSFER`. Trang `payment/sepay` tự động gửi form sang SePay ngay khi mở nên khách thấy mã QR luôn, không phải bấm thêm. Khi khách quay về, hệ thống xác minh lại đơn qua API SePay tại `payment/sepay-return`; IPN `payment/sepay-ipn` nhận thông báo server-to-server, kiểm tra header `X-Secret-Key`, đối chiếu số tiền và mã hóa đơn trước khi ghi nhận thanh toán.
- Khi thử SePay Sandbox, đặt **IPN URL** trong SePay Dashboard thành `https://<domain-cong-khai>/payment/sepay-ipn` (local có thể dùng cloudflared/ngrok/serveo) và nhập đúng `SEPAY_IPN_SECRET`. Trên trang Sandbox có nút **Giả lập thanh toán** để thử toàn bộ luồng mà không cần chuyển tiền thật.
- Bảo mật thanh toán: không tin số tiền/trạng thái từ client; xác thực lại giao dịch SePay server-side; đối chiếu số tiền; idempotency theo mã giao dịch; chặn cổng demo ngoài môi trường debug (đặt `PAYMENT_DEMO_MODE=0` ở production); ghi log đối soát vào bảng `payment_logs`.
- Đơn online sau khi thanh toán thành công chuyển sang **Chờ lấy hàng**, ghi nhận `payments.status = paid`, lưu mã giao dịch và gửi email xác nhận thanh toán.
- Ngay khi khách thanh toán thành công, hệ thống gửi thông báo cho cửa hàng qua `SHOP_NOTIFY_EMAIL` (nhiều địa chỉ cách nhau bằng dấu phẩy; để trống sẽ dùng `MAIL_FROM`). Thông báo luôn được lưu ở **Hộp thư demo** kể cả khi chưa cấu hình email nhận.
- Khách đã đăng nhập có nút **Thanh toán ngay** cho đơn online chưa thanh toán trong trang tài khoản.

### Email giao dịch

- Gửi xác nhận đặt hàng, cập nhật trạng thái đơn và thanh toán thành công.
- Email thật được gửi qua `mail()` khi có `MAIL_FROM`. Mọi email luôn được lưu thành JSON trong `data/mail/YYYY-MM-DD/` để xem tại **Quản trị → Hộp thư demo** khi local chưa có SMTP.
- Thư mục `data/` bị chặn truy cập trực tiếp bởi `.htaccess`.

### Giỏ hàng và tìm kiếm

- Khách đã đăng nhập lưu giỏ trong bảng `carts`/`cart_details`; khách vãng lai dùng session. Giỏ session được gộp vào database khi đăng nhập/đăng ký/remember-me.
- Tìm kiếm không dấu dùng các cột `*_search` đã chuẩn hóa, ví dụ gõ `tham tu lung danh conan` vẫn tìm được **Thám Tử Lừng Danh Conan**. Gợi ý tìm kiếm và chatbot dùng cùng dữ liệu chuẩn hóa.
- Trang chi tiết dùng URL `/truyen/{slug}` với canonical, Open Graph và JSON-LD `Product`; ảnh chia sẻ lấy từ bìa truyện.

Các chức năng cửa hàng chính:

- Tìm kiếm theo tên truyện, tác giả, nhà xuất bản hoặc mô tả; lọc theo danh mục, thể loại, tác giả, khoảng giá và tình trạng còn hàng.
- Sắp xếp theo mới nhất, bán chạy, đánh giá cao hoặc giá; phân trang và hiển thị chip bộ lọc đang áp dụng.
- Trang chi tiết liên kết tới danh mục/tác giả/thể loại, hiển thị điểm đánh giá và gợi ý truyện liên quan theo danh mục, tác giả hoặc thể loại.
- Tra cứu đơn hàng công khai tại `/order-lookup`: chỉ cần email hoặc số điện thoại đã dùng khi đặt hàng là xem được tất cả đơn (mã đơn là tuỳ chọn, nhập vào để xem riêng một đơn), kèm tiến trình giao hàng, lịch sử trạng thái, sản phẩm, phí và trạng thái thanh toán mà không cần đăng nhập.
- Trang **Đơn hàng của tôi** tại `/my-orders` (chỉ khách đã đăng nhập): danh sách đơn gọn theo thẻ, lọc theo trạng thái, tìm theo mã đơn/mã vận đơn/tên truyện, phân trang và mở chi tiết từng đơn kèm timeline trạng thái và nút quản lý (hủy/trả/đánh giá) ở trang tài khoản.
- Thông báo cá nhân trong trang tài khoản (tab **Thông báo đơn hàng**): tự động ghi nhận khi đơn đổi trạng thái, khi thanh toán thành công, khi yêu cầu trả hàng được duyệt/từ chối hoặc khi shop trả lời câu hỏi; số chưa đọc hiển thị trên chuông ở header và có nút đánh dấu đã đọc.
- Hết hàng có thể đăng ký **"Nhận thông báo khi có hàng"** bằng email tại trang chi tiết; khi admin cập nhật lại tồn kho, hệ thống gửi email và thông báo trong tài khoản cho khách đã đăng ký.
- **Hỏi đáp sản phẩm (Q&A)** ngay trên trang chi tiết: khách đặt câu hỏi, admin trả lời tại `Quản trị → Hỏi đáp sản phẩm`; câu trả lời hiển thị công khai để khách khác tham khảo.
- **In / lưu hóa đơn** (PDF qua trình duyệt) từ chi tiết đơn ở trang tài khoản hoặc trang tra cứu đơn.

Các chức năng quản trị chính:

- Sản phẩm: thêm/sửa/xóa, tải ảnh bìa, chọn nhiều thể loại và quản lý thư viện ảnh.
- Đơn hàng: xem chi tiết khách hàng, sản phẩm, phí vận chuyển/giảm giá, cập nhật trạng thái và xem lịch sử trạng thái. Dashboard và danh sách đơn cảnh báo các đơn quá hạn xử lý theo ngưỡng từng trạng thái (chờ xác nhận 24h, chờ lấy hàng 48h, đã lấy hàng 24h, đang giao 72h).
- Trả hàng/hoàn tiền: khách có thể gửi yêu cầu từ đơn đã hoàn tất, kèm lý do, mô tả bắt buộc, đúng 4 ảnh và 1 video. Đơn có yêu cầu hiển thị trong trạng thái **Trả hàng**; khách có thể hủy khi yêu cầu vẫn đang chờ duyệt. Trạng thái duyệt/từ chối được thông báo tại chi tiết đơn. Quản trị viên xem minh chứng và xử lý tại mục **Yêu cầu trả hàng**; khi duyệt, hệ thống ghi nhận trạng thái thanh toán là đã hoàn tiền. Thanh toán thực tế qua ngân hàng/cổng thanh toán vẫn cần được xử lý thủ công.
- Đánh giá đơn hàng: từ chi tiết đơn đã hoàn tất, khách hàng có thể đánh giá từng sản phẩm bằng số sao, nhận xét, tối đa 4 ảnh và 1 video. Đánh giá cần được quản trị viên duyệt trước khi hiển thị công khai.
- Liên hệ: theo dõi và đổi trạng thái tin nhắn từ trang liên hệ.
- Hỏi đáp sản phẩm: xem và trả lời/ẩn câu hỏi khách hàng tại `Quản trị → Hỏi đáp sản phẩm`.
- Thống kê: doanh thu 7 ngày gần nhất trên dashboard và báo cáo theo khoảng ngày tại `/admin/reports` (tối đa 5 năm gần nhất).

## Trợ lý hỗ trợ (chatbot AI)

Widget chat xuất hiện ở góc phải màn hình trên mọi trang. Trợ lý dùng Gemini (`AI_MODEL`) để trả lời bằng tiếng Việt, với dữ liệu thật lấy từ cơ sở dữ liệu:

- Tư vấn sản phẩm: tìm truyện theo tên/tác giả, giá, tồn kho, gợi ý bán chạy/mới/giảm giá và đính kèm link chi tiết.
- Tra cứu đơn hàng: khách đã đăng nhập xem được các đơn của mình; khách vãng lai cần mã đơn **và** email hoặc số điện thoại trùng khớp. Bot không bao giờ được bịa trạng thái đơn.
- Câu hỏi chung: thanh toán COD/chuyển khoản, phí vận chuyển mặc định 30.000₫, đổi trả, thông tin liên hệ.
- Chuyển nhân viên: nút "Gặp nhân viên" gửi kèm lịch sử hội thoại vào mục Liên hệ trong trang quản trị.

API key chỉ nằm ở server (`AI_API_KEY`), không gửi xuống trình duyệt. Nếu model chính báo quá tải (429/5xx), client tự thử các model trong `AI_MODEL_FALLBACKS`. Các endpoint JSON `chatbot/message` và `chatbot/escalate` dùng CSRF qua header `X-CSRF-Token`, có giới hạn tần suất và lịch sử tối đa 10 lượt trong session. Nếu chưa có key, key sai hoặc Gemini lỗi, bot tự chuyển sang chế độ dự phòng theo kịch bản mà không làm gián đoạn cửa hàng.

## Kiểm tra

Chạy kiểm tra cú pháp PHP từ thư mục dự án:

```powershell
Get-ChildItem -Recurse -Filter *.php -File | ForEach-Object { php -l $_.FullName }
```
