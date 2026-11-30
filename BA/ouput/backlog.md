# Backlog tiêu chí đồ án – Tiệm Ăn Vặt (bản 2)

Cập nhật: 30/11/2026 · Bản trước: `BA/old/backlog-v1-2026-11-27.md`

Trạng thái: ✅ Đã xong · ⚠️ Làm một phần · ❌ Chưa làm · — Không áp dụng
Ưu tiên: P1 (phải làm) · P2 (nên làm) · P3 (tuỳ yêu cầu giảng viên)

## Quyết định đã chốt (27/11/2026)

| ID | Quyết định | Lựa chọn |
|---|---|---|
| Q1 | Lưu giỏ hàng | **CSDL (`carts` + `cart_items`) + cookie `tav_cart`** chứa mã ngẫu nhiên cho khách vãng lai; CSDL chỉ lưu SHA-256 của mã |
| Q3 | Phạm vi vai trò | **4 vai trò**: khách hàng, nhân viên quầy, nhân viên giao hàng, chủ tiệm |
| Q4 | Thanh toán online | **Giữ VietQR + SePay, thêm cổng VNPAY sandbox** |
| Q5 | Framework (30/11/2026) | **Không dùng framework.** Nhóm giữ **PHP thuần theo mô hình MVC tự xây** (Front Controller, Router, Controller, Service, Repository, Model, View, Middleware trong `app/Core`). Bản thử chuyển sang Laravel 12 (28/11) được lưu ở nhánh git `laravel`, không dùng để nộp. |

## Tổng quan

| Nhóm | ✅ | ⚠️ | ❌ | Ghi chú |
|---|---|---|---|---|
| A. Thanh toán | 3 | 0 | 0 | |
| B. Bảo mật | 3 | 0 | 0 | |
| C. Kiến trúc | 5 | 0 | 0 | C5 không áp dụng (Q5: không dùng framework) |
| D. Đặt hàng | 5 | 0 | 0 | |
| E. Kỹ thuật lập trình | 9 | 0 | 0 | |
| F. Báo cáo – lý do kỹ thuật | 0 | 0 | 2 | Việc viết báo cáo |
| G. Đối chiếu môn học | 33 | 2 | 5 | Còn lại chủ yếu là triển khai và tài liệu |
| H. Ghi chú BTL / Jira | 6 | 1 | 6 | Phần còn lại là sản phẩm báo cáo |

**Còn phải làm (theo thứ tự):** H1 sửa ghi chú phạm vi (công nghệ: PHP 8.2 thuần, Mini MVC tự xây, PDO, MariaDB, Composer, PHPMailer) → F1/F2 bảng lý do kỹ thuật từ khảo sát (thêm lý do không dùng framework, Q5) → H3 viết báo cáo, chạy bộ test KT → G7.1 đưa lên hosting → G7.4 hướng dẫn sử dụng.

---

## A. Thanh toán

| ID | Tiêu chí | Trạng thái | Bằng chứng |
|---|---|---|---|
| A1 | Thanh toán qua API cổng thanh toán | ✅ | **VNPAY v2.1.0** (`app/Services/Payment/VnpayGateway.php`, `app/Controllers/VnpayController.php`): tạo URL ký HMAC-SHA512, Return URL, IPN, kiểm chữ ký, khớp số tiền, chống xử lý lặp. Kèm webhook SePay báo tiền chuyển khoản. *Cần tài khoản sandbox thật để demo*: điền `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET` trong `.env`. |
| A2 | Tạo QR code thanh toán | ✅ | `app/Services/VietQrService.php`: VietQR theo từng đơn. |
| A3 | Xác thực thanh toán thành công qua mail | ✅ | `Mailer::sendPaymentReceipt()`: gửi khi webhook SePay báo tiền về, khi VNPAY báo thành công, khi nhân viên xác nhận tay. Thư có **hoá đơn đính kèm** (`hoa-don-<mã>.html`) và **BCC chủ tiệm**. Gửi đúng một lần (sau khi giao dịch CSDL đã ghi xong). |

## B. Bảo mật

| ID | Tiêu chí | Trạng thái | Bằng chứng |
|---|---|---|---|
| B1 | Captcha | ✅ | Captcha ảnh tự vẽ bằng **PHP GD** (`app/Services/Captcha.php`, route `/captcha/{form}`): lưu trong session, dùng một lần, hết hạn sau 5 phút, so sánh bằng `hash_equals`. Áp dụng cho đăng ký, quên mật khẩu, và đăng nhập sau 3 lần nhập sai. |
| B2 | .htaccess kiểm soát đường dẫn | ✅ | `public/.htaccess` + `.htaccess` ở gốc dự án (xem G5.11). **Đã chạy thử trên Apache của XAMPP**. |
| B3 | CSRF token | ✅ | `app/Core/Csrf.php`, Router kiểm tra mọi POST; API và webhook được miễn và có lý do. |

## C. Kiến trúc

| ID | Tiêu chí | Trạng thái | Bằng chứng / việc còn lại |
|---|---|---|---|
| C1 | MVC | ✅ | Controller / Service / Repository / Model / View, Front Controller, Router, Middleware. |
| C2 | Composer | ✅ | `composer.json`, `composer.lock`; `composer install`, `composer serve`. |
| C3 | Namespace | ✅ | `App\...` |
| C4 | Autoload | ✅ | **PSR-4 của Composer** (`"App\\": "app/"`, `files: app/helpers.php`). Thiếu `vendor/` thì tự dùng bộ nạp dự phòng theo đúng quy ước PSR-4. |
| C5 | Framework | — Không áp dụng | **Nhóm quyết định không dùng framework (Q5).** Trong báo cáo: trình bày "Mini MVC tự xây" (slide 6.6: Front Controller `public/index.php`, `app/Core/Router.php`, Middleware, Controller → Service → Repository, View + layout) và bảng so sánh PHP thuần / Mini MVC / Laravel (slide 6.16). Có thể dẫn ví dụ code từ nhánh `laravel` để so sánh. Lý do chọn phải lấy từ khảo sát / năng lực nhóm (F1). |
| C6 | Thư viện qua Composer | ✅ | `phpmailer/phpmailer` ^6.9. |

## D. Đặt hàng

| ID | Tiêu chí | Trạng thái | Bằng chứng |
|---|---|---|---|
| D1 | TH1: tạo đơn + chi tiết đơn | ✅ | `CheckoutService::createOrder()` trong một giao dịch. |
| D2 | TH1: xoá giỏ + chi tiết giỏ | ✅ | Bảng `carts` + `cart_items` (migration 001). Đặt hết thì `CartService::clear()` xoá dòng `carts`, `cart_items` xoá theo (ON DELETE CASCADE). |
| D3 | TH1: xoá cookie id giỏ | ✅ | `Cookie::forget('tav_cart')` khi đặt hết, khi xoá giỏ, và khi đăng nhập (sau khi gộp giỏ). |
| D4 | TH2: đặt một phần giỏ | ✅ | Ô chọn từng món và "Chọn tất cả" ở trang giỏ, gửi `POST /gio-hang/chon` → trang thanh toán chỉ tính các món đã chọn (báo giá, mã giảm giá, phí giao). |
| D5 | TH2: chỉ xoá chi tiết giỏ đã đặt | ✅ | `CartService::removeOrderedLines()`: chỉ xoá các dòng đã thành chi tiết đơn, món chưa chọn vẫn ở lại. **Đã chạy thử:** đặt 1/3 món → giỏ còn 2; đặt nốt → giỏ bị xoá. |

## E. Kỹ thuật lập trình

| ID | Tiêu chí | Trạng thái | Bằng chứng |
|---|---|---|---|
| E1 | Include: Content + Layout | ✅ | `View::render` + `layouts/` + `partials/` (thêm `layouts/delivery`). |
| E2 | Upload file | ✅ | `ImageStorage` (finfo, getimagesize, giới hạn dung lượng); nhập CSV (`CsvService::importPrices`). |
| E3 | try/catch + log | ✅ | `error_log` vào `storage/logs/app.log`, `set_exception_handler`. |
| E4 | OOP: class, kế thừa, trừu tượng, đa hình | ✅ | Xem G3.x. |
| E5 | Kỹ thuật lập trình | ✅ | Transaction, khoá dòng `FOR UPDATE`, INSERT IGNORE + khoá duy nhất chống ghi trùng, migration. |
| E6 | Đóng kết nối | ✅ | `Database::close()` (rollback giao dịch dở dang, `$pdo = null`), đăng ký chạy **sau cùng** của mỗi request (`app/bootstrap.php`) và cuối mỗi script CLI. |
| E7 | Chống SQL injection bằng bindParam | ✅ | `Database::run()` gắn từng tham số bằng **`bindValue()` kèm kiểu** (`PARAM_INT` / `PARAM_STR` / `PARAM_NULL`), áp dụng cho toàn bộ 224 câu SQL. |
| E8 | PDO | ✅ | `app/Core/Database.php` |
| E9 | Cookie và Session | ✅ | Session: đăng nhập, CSRF, captcha, chọn món. Cookie: `tav_cart` (mã giỏ vãng lai), `tav_email` (ghi nhớ email); lớp `app/Core/Cookie.php` đặt sẵn HttpOnly, SameSite=Lax, Secure khi chạy HTTPS. |

## F. Báo cáo: lý do chọn kỹ thuật

| ID | Tiêu chí | Trạng thái | Việc cần làm |
|---|---|---|---|
| F1 | Mỗi quyết định có bối cảnh + lý do | ❌ P1 | Lập bảng "Quyết định – Bối cảnh – Lý do – Nguồn khảo sát" cho: không dùng framework mà tự xây Mini MVC (Q5), lưu giỏ CSDL + cookie (Q1), 4 vai trò (Q3), VNPAY + VietQR (Q4), mã đơn 11 ký tự bỏ chữ dễ nhầm, token băm SHA-256, captcha chỉ sau 3 lần sai, COD bàn giao qua quầy. |
| F2 | Lý do lấy từ khảo sát thật | ❌ P1 | Mỗi lý do dẫn câu hỏi khảo sát; câu nào chưa có thì bổ sung vào phiếu. |

## G. Đối chiếu với nội dung môn học (slide Chương 3–7)

### Chương 3 – OOP
| ID | Kỹ thuật | TT | Bằng chứng |
|---|---|---|---|
| G3.1 | Lớp, constructor, static, phạm vi truy cập | ✅ | Toàn bộ code. |
| G3.2 | Kế thừa, ghi đè, abstract | ✅ | `Core\Controller` → `Admin\AdminController` / `Api\ApiController` → các controller. |
| G3.3 | **Đa hình, interface** | ✅ | `Payment\PaymentMethod` (interface) với 3 lớp `CodPayment`, `BankQrPayment`, `VnpayPayment`. `CheckoutService` gọi `->onOrderCreated()`, `CheckoutController` gọi `->nextUrl()` mà không cần biết đang là phương thức nào. Thêm `BankWebhookProvider` (SePay). |

### Chương 4 – CSDL
| ID | Kỹ thuật | TT | Bằng chứng |
|---|---|---|---|
| G4.1 | PDO | ✅ | |
| G4.2 | Prepared statement, bindValue | ✅ | E7 |
| G4.3 | CRUD, Repository, validate | ✅ | |
| G4.4 | Tìm kiếm, phân trang | ✅ | |
| G4.5 | Transaction | ✅ | |
| G4.6 | Đóng kết nối | ✅ | E6 |

### Chương 5 – Kỹ thuật xử lý web
| ID | Kỹ thuật | TT | Bằng chứng |
|---|---|---|---|
| G5.1 | Session | ✅ | |
| G5.2 | Cookie | ✅ | E9 |
| G5.3 | Giỏ hàng: Session / Cookie / CSDL / localStorage | ✅ | Đang dùng CSDL + cookie (Q1). Báo cáo so sánh đủ 4 cách. |
| G5.4 | PHPMailer | ✅ | `Mailer` dùng PHPMailer; còn bộ SMTP tự viết làm dự phòng. |
| G5.5 | Email template HTML | ✅ | |
| G5.6 | Email đính kèm, CC/BCC | ✅ | A3. Thêm `MAIL_DRIVER=log`: ghi thư hoàn chỉnh (`.eml`, có file đính kèm) vào `storage/logs/mail/` để demo khi không có Gmail. |
| G5.7 | Email queue | ❌ P3 | Hiện gửi bằng `defer()` sau khi đã trả trang cho khách. Có thể thêm bảng hàng đợi + cron nếu còn thời gian. |
| G5.8 | Không ghi cứng tài khoản mail | ✅ | `.env` |
| G5.9 | Captcha (Session, GD) | ✅ | B1 |
| G5.10 | .htaccess rewrite, front controller | ✅ | |
| G5.11 | .htaccess chặn file nhạy cảm, ErrorDocument, redirect | ✅ | Gốc dự án: chặn `.env`, `.git`, `app/`, `database/`, `storage/`, `vendor/`, `BA/`, `*.sql`, `*.md`, `composer.*`. `public/`: ErrorDocument 403/404/500 (`public/errors/`), HTTP → HTTPS, bỏ `/index.php`, chuyển tiếp header Authorization. **Đã chạy thử trên Apache.** |
| G5.12 | CSRF | ✅ | |
| G5.13 | **Auth token / Bearer token** | ✅ | `ApiTokenService`, `ApiAuthMiddleware`, bảng `api_tokens` (lưu SHA-256, hạn 30 ngày, thu hồi được). |
| G5.14 | Cấu hình php.ini | ⚠️ P2 | Code: `ini_set` cho display_errors, error_log, session.use_strict_mode. Báo cáo: lập bảng các thông số cần chỉnh khi triển khai (upload_max_filesize, post_max_size, extension=gd, date.timezone...). |
| G5.15 | **Web API JSON** | ✅ | `/api/v1/...` (7 endpoint), tài liệu `docs/api.md`. |
| G5.16 | JSON, AJAX | ✅ | |
| G5.17 | **Đọc / ghi file** | ✅ | Xuất CSV đơn hàng và sản phẩm (`fputcsv`); nhập giá từ CSV (`fopen`/`fgetcsv`, kiểm từng dòng, ghi trong giao dịch); sao lưu `.sql.gz` (`gzopen`/`gzwrite`); tải file (`readfile`); ghi thư `.eml` (`fopen`/`fwrite`). |
| G5.18 | Upload | ✅ | |
| G5.19 | Ngoại lệ | ✅ | |

### Chương 6 – MVC, Framework
| ID | Kỹ thuật | TT | Bằng chứng |
|---|---|---|---|
| G6.1–G6.4 | Mini MVC, layout, Repository/Service, Middleware | ✅ | |
| G6.5 | Composer, Namespace, Autoload | ✅ | C2–C4 |
| G6.6 | Framework | — Không áp dụng | C5, Q5 |

### Chương 7 – Quản trị website
| ID | Kỹ thuật | TT | Bằng chứng / việc còn lại |
|---|---|---|---|
| G7.1 | Domain, hosting, SSL, FTP | ❌ P1 | Đưa lên hosting có HTTPS. Code đã sẵn sàng: `.htaccess` ở gốc dự án, chuyển hướng sang HTTPS, lệnh cron. |
| G7.2 | Môi trường dev / production, checklist | ⚠️ P2 | Có `APP_ENV` (chặn tạo tài khoản demo trên production), `APP_DEBUG`. Còn thiếu checklist triển khai trong `docs/`. |
| G7.3 | Sao lưu, phục hồi | ✅ | `BackupService` (PHP thuần, không cần mysqldump), `php bin/backup.php`, Quản trị > Sao lưu (tạo, tải về; giữ 10 bản). **Đã thử phục hồi**: số dòng khớp ở mọi bảng. |
| G7.4 | Hướng dẫn sử dụng | ❌ P2 | `docs/huong-dan-su-dung.md` cho 4 vai trò. |
| G7.5 | Checklist bảo mật | ✅ | Đưa vào báo cáo dạng bảng. |
| G7.6 | CMS | — | So sánh trong báo cáo. |
| G7.7 | Facebook: Page Plugin, Share, Open Graph | ✅ | Page Plugin ở footer, nút Chia sẻ (Facebook, Messenger nếu có `FACEBOOK_APP_ID`, chép link) ở trang món, thẻ `og:*` trên mọi trang. |

## H. Đối chiếu với ghi chú BTL và kế hoạch Jira

| ID | Hạng mục | TT | Bằng chứng / việc còn lại |
|---|---|---|---|
| H1 | Sửa phần "phạm vi đã chốt" trong ghi chú cho khớp với hệ thống | ❌ P1 | Cập nhật file ghi chú: 4 vai trò; thanh toán COD + VietQR + VNPAY; có nhận tại quầy và bán tại quầy; phí giao theo khu vực; công nghệ đã chốt (PHP 8.2, Mini MVC, PDO, MariaDB, Composer, PHPMailer). |
| H2.1 | Phân công giao hàng (T24) | ✅ | Trang chi tiết đơn > "Phân công người giao" (đổi người được trước khi giao). Đơn giao tận nơi phải có người giao mới chuyển được sang "Đang giao". |
| H2.2 | Màn hình người giao (T25) | ✅ | `/giao-hang` (cho điện thoại): nhận hàng đi giao, đã giao và thu tiền, giao thất bại (bắt buộc lý do). Chỉ thấy và chỉ thao tác được đơn của mình (KT02). |
| H2.3 | Bàn giao COD (T26) | ✅ | Bảng `cod_handovers` (mỗi đơn một dòng), Quản trị > Tiền COD: tổng tiền mỗi người giao đang giữ, "Đã nhận tiền" (bấm lần hai bị chặn). |
| H2.4 | Quầy từ chối đơn, bắt buộc lý do (T23) | ✅ | Đơn "Chờ xác nhận": nút "Từ chối đơn", lý do ghi "Tiệm từ chối: ...". Đơn "Giao thất bại": nút "Kết thúc đơn giao thất bại". |
| H2.5 | Thống kê tách COD chưa bàn giao (T27) | ⚠️ P2 | Trang Tiền COD hiện số tiền người giao đang giữ. Có thể thêm ô số liệu này vào trang Thống kê. |
| H3.1 | Định dạng báo cáo | ❌ | Soát `BaoCao-LapTrinhWeb.docx` theo hướng dẫn. |
| H3.2–H3.4 | Chương 1–3 | ❌ | Viết theo ghi chú. Cập nhật sơ đồ: vai trò shipper, bảng `carts`, `cod_handovers`, `api_tokens`, trạng thái `failed`. |
| H3.5 | Bộ test KT01–KT15 | ❌ P1 | Nhiều ca đã chạy thử khi làm (KT02, KT04, KT07–KT12); cần ghi lại thành bảng có kết quả thật. |
| H3.6 | Đánh giá hệ thống | ❌ | |
| H3.7 | Bộ bàn giao, tài khoản demo đủ vai trò | ✅ | `php database/seed_demo_accounts.php` (4 vai trò, mật khẩu `Demo@12345`); README đã cập nhật. |

---

## Nhật ký thay đổi

| Ngày | Thay đổi |
|---|---|
| 30/11/2026 | Q5: nhóm quyết định không dùng framework, giữ PHP thuần + MVC tự xây. C5, G6.6 chuyển sang "không áp dụng". Bản Laravel thử nghiệm lưu ở nhánh `laravel` (kế hoạch chuyển đổi: `BA/old/ke-hoach-laravel.md`). |
| 27/11/2026 | Bản 1: đối chiếu A–H (xem `BA/old/`). |
| 27/11/2026 | Bản 2: chốt Q1, Q3, Q4. Làm xong A1, A3, B1, C2, C4, C6, D2–D5, E6, E7, E9, G3.3, G5.2–G5.6, G5.9, G5.11, G5.13, G5.15, G5.17, G7.3, G7.7, H2.1–H2.4, H3.7. Thêm 3 migration (001 giỏ hàng, 002 người giao + COD, 003 token API). |
