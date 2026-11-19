# Tiệm Ăn Vặt Ngon Nhất Thế Giới

Website bán hàng và quản lý cửa hàng đồ ăn vặt, viết bằng PHP thuần theo mô hình MVC, CSDL MySQL/MariaDB.

## Chạy trên máy (XAMPP)

1. Bật **MySQL** trong XAMPP Control Panel.
2. Tạo CSDL: mở phpMyAdmin, chọn *Import* file `database/schema.sql`
   (hoặc `C:\xampp\mysql\bin\mysql -uroot < database/schema.sql`).
3. Sao chép `.env.example` thành `.env`, sửa thông tin kết nối nếu cần.
4. Nạp dữ liệu mẫu: `php database/seed.php`
5. Chạy web: `php -S localhost:8000 -t public public/index.php` rồi mở http://localhost:8000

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
danh sách và chi tiết sản phẩm, giỏ hàng. Các trang còn lại trong `public/page/` vẫn là bản tĩnh cũ và sẽ được
chuyển dần; chúng đọc dữ liệu qua `/data/product.json` do `CompatController` sinh từ CSDL (sẽ xoá khi chuyển xong).
