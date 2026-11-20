# Tiệm Ăn Vặt Ngon Nhất Thế Giới

Website bán hàng và quản lý cửa hàng đồ ăn vặt, viết bằng PHP thuần theo mô hình MVC, CSDL MySQL/MariaDB.

## Chạy trên máy (XAMPP)

1. Bật **MySQL** trong XAMPP Control Panel.
2. Tạo CSDL: mở phpMyAdmin, chọn *Import* file `database/schema.sql`
   (hoặc `C:\xampp\mysql\bin\mysql -uroot < database/schema.sql`).
3. Sao chép `.env.example` thành `.env`, sửa thông tin kết nối nếu cần.
4. Nạp dữ liệu mẫu: `php database/seed.php`, rồi nạp mã giảm giá và chương trình khuyến mãi: `php database/seed_promotions.php`
   và nội dung có sẵn (banner trang chủ, popup, tin tức): `php database/seed_content.php` (chạy lại không tạo trùng)
5. Chạy web: `php -S localhost:8000 -t public public/index.php` rồi mở http://localhost:8000
6. Tạo tài khoản chủ tiệm đầu tiên để vào trang quản trị (`/admin`): `php database/create_owner.php <email> "<Họ tên>"`
   (mật khẩu ngẫu nhiên chỉ in ra một lần; các tài khoản nhân viên khác tạo trong Quản trị > Nhân viên).

Website dùng đường dẫn tuyệt đối (`/assets/...`), nên phải chạy ở gốc tên miền:
dùng lệnh ở bước 5, hoặc trỏ DocumentRoot của Apache vào thư mục `public/`.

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
| `docs/` | Sơ đồ và tài liệu cho báo cáo |

## Trạng thái chuyển đổi

Đã chạy bằng PHP và CSDL: trang chủ, tài khoản (đăng ký, đăng nhập mật khẩu / Google / mã OTP, quên mật khẩu),
danh sách và chi tiết sản phẩm, giỏ hàng, thanh toán (COD / chuyển khoản VietQR), đơn hàng của khách, 
giới thiệu, khuyến mãi (đọc ưu đãi từ CSDL), tin tức + bình luận, liên hệ, chính sách, hướng dẫn, trợ lý trả lời tự động (`/api/tro-ly`).
Địa chỉ `/page/...html` và `/index.htm` của bản HTML tĩnh cũ chuyển hẳn (301) sang địa chỉ mới; mã HTML/CSS/JS cũ đã được gỡ.

## Giao diện phía khách

- Một bộ giao diện chung: `public/css/base.css` (token màu, chữ, nút, ô nhập, thẻ món, header, footer, giỏ trượt, bảng chọn món,
  khung chat, thông báo) và CSS riêng từng trang (`home.css`, `menu.css`, `product.css`, `cart.css`, `checkout.css`, `order.css`,
  `account.css`, `auth.css`, `content.css`). Phông Be Vietnam Pro + Baloo 2 và bộ icon SVG (`public/assets/icons.svg`) tự lưu trên máy chủ.
- JS: `public/js/site.js` (phần chung: menu, giỏ trượt, thêm nhanh qua `GET /api/mon/{id}`, chat, "Hôm nay ăn gì?", popup,
  thông báo đơn gần đây) và JS riêng từng trang. Không có bước build.
- Ảnh: `php bin/images.php` sinh bản WebP 320/480/800... cạnh ảnh gốc trong `public/uploads/` (chạy lại sau khi chép ảnh mới);
  ảnh tải lên qua trang quản trị tự có bản WebP. View in ảnh bằng hàm `img()` (srcset + width/height).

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

## Thanh toán: hai phương thức chuyển khoản

- **Chuyển khoản ngân hàng (VietQR)** – mã `bank_qr`: bật khi khai đủ `bank_bin`, `bank_account_no`, `bank_account_name`
  ở Quản trị > Cấu hình; mỗi đơn có mã VietQR riêng và được xác nhận tự động qua webhook SePay (xem mục trên).
- **Quét mã QR của tiệm (MoMo)** – mã `momo_qr`: bật khi có ảnh mã QR nhận tiền (`payment_qr_image`); khách bấm
  "Tôi đã chuyển khoản", nhân viên kiểm tra rồi bấm "Xác nhận đã nhận tiền".
- Cấu hình cả hai thì khách được chọn một trong hai. CSDL tạo trước khi có `momo_qr` cần chạy một lần:
  `ALTER TABLE orders MODIFY payment_method ENUM('cod','bank_qr','momo_qr','vnpay','cash','channel') NOT NULL DEFAULT 'cod';`
  `ALTER TABLE payments MODIFY method ENUM('bank_qr','momo_qr','vnpay') NOT NULL;`

## Đánh giá, điểm thưởng, sổ địa chỉ, kho

- Khách đánh giá món sau khi đơn **hoàn tất** (mỗi món của mỗi đơn một lần) ở trang món hoặc trang đơn hàng; quản trị ẩn/hiện ở `/admin/danh-gia`.
- `/tai-khoan/diem`: điểm, hạng, đổi điểm lấy mã (mã có "Số điểm để đổi" do chủ tiệm tạo ở Mã giảm giá), ví mã, lịch sử điểm.
  `/tai-khoan/dia-chi`: sổ địa chỉ (tối đa 10), địa chỉ mặc định được chọn sẵn khi thanh toán.
- `/admin/kho`: tồn kho, nhà cung cấp, nguyên liệu, định mức món, phiếu nhập (giá vốn bình quân), phiếu kiểm kho.
  Đơn hoàn tất (kể cả bán tại quầy) tự trừ nguyên liệu theo định mức; tồn được phép âm và được đánh dấu "Âm kho".
- `GET /api/don-hang-gan-day`: tối đa 5 đơn thật đã xác nhận trong 24 giờ (không có dữ liệu cá nhân), lưu đệm 60 giây trong `storage/cache/`.

## Ảnh và Cloudinary

- Ảnh nội dung (món, danh mục, banner, bài viết, mã QR nhận tiền) nằm trong `public/uploads/` và **không** đưa lên Git.
- Chia sẻ ảnh giữa các máy: `php bin/media.php pack` tạo `storage/media-<ngày>.zip`; máy khác chạy `php bin/media.php unpack <file.zip>`.
- Khi triển khai: khai `CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET` trong `.env` (ảnh tải lên mới sẽ tự lên Cloudinary),
  rồi chuyển ảnh cũ bằng `php bin/media-cloudinary.php` (chạy thử, chỉ in kế hoạch) và `php bin/media-cloudinary.php --apply`
  (tải lên, ghi `secure_url` vào CSDL; `products.image_public_id` được ghi kèm). Chưa khai Cloudinary thì script chỉ in kế hoạch.
