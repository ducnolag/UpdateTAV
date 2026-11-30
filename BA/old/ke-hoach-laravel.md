> **ĐÃ HUỶ (30/11/2026):** nhóm quyết định không dùng framework, giữ PHP thuần + MVC tự xây (xem quyết định Q5 trong `BA/ouput/backlog.md`).
> Bản Laravel đã làm xong được lưu ở nhánh git `laravel` để tham khảo / so sánh trong báo cáo, không dùng để nộp.

# Kế hoạch chuyển dự án sang Laravel 12

Bắt đầu: 28/11/2026 · Hạn nộp: khoảng 3 tuần · Nhánh git: `laravel` (bản PHP thuần giữ ở nhánh `btl/php-thuan`, commit `c75f3ad`)

## Nguyên tắc

- **Giữ nguyên CSDL** (44 bảng, dữ liệu thật): không đổi tên bảng hay cột. Migration Laravel được sinh lại từ CSDL hiện có, nên cài mới hay nâng cấp đều ra cùng một cấu trúc.
- **Giữ nguyên giao diện**: chỉ chuyển cú pháp view sang Blade, không đổi HTML/CSS.
- **Dùng đúng công cụ của framework**: Route, Controller, Middleware, Blade, Eloquent / Query Builder, FormRequest (validate), Auth, Mail (Mailable), Sanctum (API token), Artisan command + Scheduler, Migration + Seeder.
- Logic nghiệp vụ trong Service (tính giá, khuyến mãi, đặt hàng, thanh toán...) giữ lại và chỉ đổi phần gọi CSDL.
- Mô-đun nào xong cũng chạy thử thật (đăng nhập, bấm nút, kiểm tra CSDL) rồi mới sang mô-đun sau.

## Bảng đối chiếu cấu trúc

| PHP thuần (cũ) | Laravel (mới) |
|---|---|
| `public/index.php` + `app/Core/Router.php` | `public/index.php` của Laravel + `routes/web.php`, `routes/api.php` |
| `config/routes.php` | `routes/web.php` (tách theo nhóm: `routes/web/*.php`), `routes/api.php` |
| `app/Controllers/*` | `app/Http/Controllers/*` |
| `app/Middleware/*` | `app/Http/Middleware/*` (đăng ký alias `role:`) |
| `app/Core/Session`, `Csrf`, `Auth`, `Cookie` | Có sẵn: `session()`, `@csrf` + `VerifyCsrfToken`, `Auth`, `Cookie` |
| `app/Core/Database.php` (PDO) | `DB` facade / Eloquent (vẫn là PDO + prepared statement bên dưới) |
| `app/Repositories/*` | Eloquent Model (`app/Models`) + Query Builder |
| `app/Views/*.php` | `resources/views/*.blade.php` (`@extends`, `@section`, `@include`, `{{ }}`) |
| `app/Services/*` | `app/Services/*` (giữ) |
| `app/Services/Mailer.php` (PHPMailer) | `app/Mail/*` (Mailable: đính kèm, BCC) |
| `ApiTokenService` + `api_tokens` | Laravel Sanctum (`personal_access_tokens`) |
| `bin/*.php` (cron) | `app/Console/Commands/*` + `routes/console.php` (Scheduler) |
| `database/schema.sql`, `migrations/*.sql`, `seed*.php` | `database/migrations/*.php`, `database/seeders/*.php` |
| `.env` tự đọc | `.env` + `config/*.php` của Laravel |

## Các mô-đun và thứ tự làm

| # | Mô-đun | Nội dung | Trạng thái |
|---|---|---|---|
| M0 | Nền | Khung Laravel, `.env`, kết nối CSDL, migration sinh từ CSDL, Model `User` + đăng nhập với cột `password_hash`, layout Blade (main, auth, admin, delivery), chép tài nguyên `public/` | ✅ |
| M1 | Cửa hàng | Trang chủ, danh sách và chi tiết món, danh mục, tìm kiếm, Open Graph, chia sẻ Facebook | ✅ |
| M2 | Tài khoản | Đăng ký, đăng nhập (captcha GD, ghi nhớ email), Google, quên mật khẩu bằng mã, hồ sơ, đổi mật khẩu | ✅ |
| M3 | Giỏ hàng | Bảng carts + cookie, đặt cả giỏ hoặc một phần, gộp giỏ khi đăng nhập | ✅ |
| M4 | Đặt hàng, thanh toán | Checkout, mã giảm giá, khuyến mãi, COD / VietQR / VNPAY (đa hình), webhook SePay, mail xác nhận và biên nhận | ✅ |
| M5 | Đơn của khách | Danh sách, chi tiết, huỷ, đặt lại, theo dõi thanh toán | ✅ |
| M6 | Quản trị: vận hành | Đơn hàng, phân công giao, tiền COD, giao dịch chưa khớp, bán tại quầy, trang người giao hàng | ✅ |
| M7 | Quản trị: danh mục | Danh mục, sản phẩm (ảnh, lựa chọn, giá kênh), giá hàng loạt, CSV | ✅ |
| M8 | Quản trị: còn lại | Mã giảm giá, khuyến mãi, hạng thành viên, khách hàng, nhân viên, cấu hình, thống kê, tổng kết sàn, nhật ký, sao lưu | ✅ |
| M9 | API và tác vụ định kỳ | Sanctum API v1, Artisan command + Scheduler (hết hạn thanh toán, sao lưu, dọn giỏ) | ✅ |
| M10 | Hoàn thiện | Kiểm thử hồi quy toàn bộ, `.htaccess`, README, cập nhật backlog, xoá mã cũ | ✅ |

## Ghi chép trong quá trình làm

| Ngày | Việc |
|---|---|
| 28/11/2026 | Tạo nhánh `laravel`, dựng khung Laravel 12. |
| 28/11/2026 | Xong M0, M1 (commit `fb56d5e`, `ea31961`): 78 migration sinh từ CSDL (đã kiểm chứng khớp cấu trúc), 20 model Eloquent, layout Blade, trang chủ / danh sách / chi tiết món, JSON cho trang tĩnh cũ. Viết `docs/laravel-porting.md` và `tools/php2blade.py`. |
| 28/11/2026 | Xong đợt A: M2 (tài khoản: Laravel Auth, captcha, Google, quên mật khẩu bằng Mailable, 3 FormRequest), M3 (giỏ hàng CSDL + cookie, TH1/TH2, 3 FormRequest), M7 (khung quản trị, danh mục, sản phẩm + ảnh, giá hàng loạt, CSV). Đã kiểm tra chéo bằng server thật. |
| 28/11/2026 | Xong đợt B: M4 + M5 (checkout + FormRequest, COD / VietQR / VNPAY đa hình, webhook SePay, Mailable xác nhận đơn và biên nhận kèm hoá đơn + BCC, đơn của khách), M8 (mã giảm giá, khuyến mãi, hạng, khách hàng, nhân viên, cấu hình, thống kê, tổng kết sàn, nhật ký, sao lưu, lệnh `shop:create-owner`, `shop:backup`, `DemoAccountsSeeder`). Đã kiểm tra chéo. |
| 28/11/2026 | Xong đợt C: M6 (quản trị đơn, in hoá đơn, xuất CSV, phân công giao, trang người giao, COD, bán tại quầy, giao dịch chưa khớp, tổng quan), M9 (Web API Sanctum + API Resource, Scheduler: `shop:expire-payments`, `shop:cleanup-carts`, `shop:backup`). |
| 28/11/2026 | Xong M10: gộp lại `.htaccess` (bảo mật, CSP, trang lỗi, HTTPS) và chạy thử trên Apache; kiểm thử hồi quy 51 đường dẫn × 5 vai trò không lỗi 500, phân quyền đúng; thử hoàn tiền; README mới. **Toàn bộ dự án đã chạy trên Laravel 12.** |
