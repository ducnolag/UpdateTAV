# Tiệm Ăn Vặt Ngon Nhất Thế Giới

Website bán hàng và quản lý cửa hàng đồ ăn vặt, viết bằng PHP thuần theo mô hình MVC, CSDL MySQL/MariaDB.

## Chạy trên máy (XAMPP)

1. Bật **MySQL** trong XAMPP Control Panel.
2. Cài thư viện bằng Composer (PHPMailer, autoload PSR-4): `composer install`
   (chưa cài Composer: tải tại https://getcomposer.org; thiếu thư mục `vendor/` website vẫn chạy, dùng bộ nạp lớp và bộ gửi thư dự phòng).
3. Tạo CSDL: mở phpMyAdmin, chọn *Import* file `database/schema.sql`
   (hoặc `C:\xampp\mysql\bin\mysql -uroot < database/schema.sql`).
   CSDL đã tạo từ phiên bản cũ thì chỉ cần chạy `php database/migrate.php` để nâng cấp mà không mất dữ liệu.
4. Sao chép `.env.example` thành `.env`, sửa thông tin kết nối nếu cần.
5. Nạp dữ liệu mẫu: `php database/seed.php`, rồi nạp mã giảm giá và chương trình khuyến mãi: `php database/seed_promotions.php`
6. Tạo tài khoản demo cho cả 4 vai trò: `php database/seed_demo_accounts.php` (mật khẩu chung `Demo@12345`, chỉ dùng khi demo)
7. Chạy web: `composer serve` (hoặc `php -S localhost:8000 -t public public/index.php`) rồi mở http://localhost:8000
8. Tài khoản chủ tiệm thật: `php database/create_owner.php <email> "<Họ tên>"`
   (mật khẩu ngẫu nhiên chỉ in ra một lần; các tài khoản nhân viên khác tạo trong Quản trị > Nhân viên).

| Vai trò | Tài khoản demo | Vào đâu |
|---|---|---|
| Chủ tiệm | `chutiem@demo.local` | `/admin` (toàn quyền) |
| Nhân viên quầy | `quay@demo.local` | `/admin`: đơn hàng, phân công giao, tiền COD, bán tại quầy |
| Nhân viên giao hàng | `giaohang@demo.local` | `/giao-hang` (giao diện điện thoại) |
| Khách hàng | `khach@demo.local` | Trang chủ, giỏ hàng, đơn hàng |

Website dùng đường dẫn tuyệt đối (`/assets/...`), nên phải chạy ở gốc tên miền:
dùng lệnh ở bước 7, hoặc trỏ DocumentRoot của Apache vào thư mục `public/`.
Hosting không cho đổi DocumentRoot thì tải cả dự án lên: file `.htaccess` ở gốc tự chuyển mọi request vào `public/`
và chặn truy cập `.env`, `app/`, `database/`, `storage/`...

Không có Gmail để gửi thư khi demo: đặt `MAIL_DRIVER=log` trong `.env`, thư (kèm file đính kèm) được ghi vào `storage/logs/mail/*.eml`.

## Việc chạy định kỳ (cPanel > Cron Jobs)

| Lệnh | Tần suất | Việc |
|---|---|---|
| `php bin/expire-payments.php` | 5 phút | Huỷ đơn chờ chuyển khoản / VNPAY quá hạn |
| `php bin/backup.php` | mỗi ngày | Sao lưu CSDL vào `storage/backups` (giữ 10 bản; tải về ở Quản trị > Sao lưu) |
| `php bin/cleanup-carts.php` | mỗi ngày | Xoá giỏ hàng vãng lai bỏ quên quá 30 ngày |

## Cấu trúc thư mục

| Thư mục | Nội dung |
|---|---|
| `public/` | Thư mục duy nhất lộ ra web: `index.php`, css, js, ảnh |
| `app/Core/` | Lõi: Router, Controller, View, Database, Session, Csrf, Auth, Env |
| `app/Middleware/` | Chạy trước controller: kiểm tra đăng nhập, phân quyền |
| `app/Controllers/` | Nhận request, gọi Service, trả View; không chứa SQL hay luật nghiệp vụ |
| `app/Services/` | Luật nghiệp vụ (tính giá, khuyến mãi, đặt hàng...) |
| `app/Repositories/` | Toàn bộ câu lệnh SQL, dùng PDO prepared statement |
| `app/Models/` | Đối tượng dữ liệu (sản phẩm, đơn hàng...) |
| `app/Views/` | Giao diện: `layouts/`, `partials/` và view theo từng trang |
| `config/routes.php` | Bảng định tuyến URL |
| `database/` | `schema.sql` (lược đồ), `seed.php` (dữ liệu mẫu) |
| `storage/logs/` | Nhật ký lỗi |
| `docs/` | Sơ đồ và tài liệu cho báo cáo; `docs/api.md`: tài liệu Web API |
| `database/migrations/` | Các thay đổi cấu trúc CSDL, chạy bằng `php database/migrate.php` |
| `bin/` | Lệnh chạy định kỳ: hết hạn thanh toán, sao lưu, dọn giỏ |
| `vendor/` | Thư viện do Composer cài (không đưa lên Git) |

## Trạng thái chuyển đổi

Đã chạy bằng PHP và CSDL: trang chủ, tài khoản (đăng ký, đăng nhập mật khẩu / Google / mã OTP, quên mật khẩu),
danh sách và chi tiết sản phẩm, giỏ hàng, thanh toán (COD / chuyển khoản VietQR), đơn hàng của khách. Các trang còn lại trong `public/page/` vẫn là bản tĩnh cũ và sẽ được
chuyển dần; chúng đọc dữ liệu qua `/data/product.json` do `CompatController` sinh từ CSDL (sẽ xoá khi chuyển xong).

## Thanh toán chuyển khoản (VietQR)

- Bật bằng cách khai tài khoản nhận tiền trong cấu hình cửa hàng (`bank_bin`, `bank_account_no`, `bank_account_name`).
- Tự xác nhận tiền về qua webhook SePay: trỏ webhook tới `POST /webhook/ngan-hang/sepay`, kiểu chứng thực API Key,
  và đặt cùng khoá vào `SEPAY_WEBHOOK_KEY` trong `.env`.
- Đơn chờ chuyển khoản quá hạn sẽ tự huỷ khi được mở lại; để dọn cả đơn không ai mở, đặt lịch chạy `php bin/expire-payments.php`.

## Quản trị: vận hành đơn hàng

- `/admin/don-hang` (chủ tiệm + nhân viên): danh sách, chi tiết, chuyển trạng thái, huỷ, "Xác nhận đã nhận tiền" cho đơn chuyển khoản,
  ghi nhận hoàn tiền, in hoá đơn khổ 80mm (`/admin/don-hang/{id}/in`). `/admin/giao-dich`: gắn giao dịch ngân hàng chưa khớp vào đơn.
- `/admin/ban-hang`: bán tại quầy và ghi chi tiết đơn của sàn. `/admin/tong-ket-san`, `/admin/thong-ke` (chỉ chủ tiệm): tổng kết sàn theo ngày, thống kê.
- CSDL đã tạo trước khi có hai cột `order_items.choice_ids` và `order_items.note` cần chạy một lần:
  `ALTER TABLE order_items ADD COLUMN choice_ids VARCHAR(255) NOT NULL DEFAULT '' AFTER options_text, ADD COLUMN note VARCHAR(255) NULL AFTER choice_ids;`

## Thanh toán VNPAY (sandbox)

- Đăng ký tài khoản thử nghiệm tại https://sandbox.vnpayment.vn/devreg/, điền `VNPAY_TMN_CODE` và `VNPAY_HASH_SECRET` vào `.env`.
  Khi đã cấu hình, trang thanh toán hiện thêm lựa chọn "Thanh toán online qua VNPAY".
- Return URL: `/thanh-toan/vnpay/ket-qua`. IPN URL (khai ở trang quản trị của VNPAY khi đã lên hosting): `<APP_URL>/thanh-toan/vnpay/ipn`.
- Thẻ test của sandbox: xem trang hướng dẫn của VNPAY (ngân hàng NCB).

## Giao hàng và tiền COD

- Quầy phân công nhân viên giao cho đơn giao tận nơi (trang chi tiết đơn). Phải phân công thì mới chuyển được sang "Đang giao".
- Người giao (`/giao-hang`) chỉ thấy đơn của mình: nhận hàng đi giao, giao xong (đơn COD tự ghi nhận đã thu tiền) hoặc báo giao thất bại kèm lý do.
- Quầy nhận tiền người giao nộp về ở Quản trị > Tiền COD. Mỗi khoản chỉ xác nhận được một lần.

## Web API

Xem `docs/api.md`: thực đơn công khai, đơn hàng của tôi (xác thực bằng Bearer token).
