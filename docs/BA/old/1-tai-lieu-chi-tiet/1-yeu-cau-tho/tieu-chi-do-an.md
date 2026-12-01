# Backlog tiêu chí đồ án – Tiệm Ăn Vặt (bản 3)

Cập nhật: 01/12/2026 · Đối chiếu với nhánh **`main`** (commit `c8cb0c1`) · Bản trước: bản 2 (30/11/2026, đối chiếu nhánh `btl/php-thuan`)

Trạng thái: ✅ Đã xong · ⚠️ Làm một phần · ❌ Chưa làm · — Không áp dụng
Ưu tiên: P1 (phải làm) · P2 (nên làm) · P3 (tuỳ yêu cầu giảng viên)

> **Lưu ý quan trọng:** bản 2 ghi nhiều mục ✅, nhưng các mục đó được làm trong commit `c75f3ad` trên nhánh `btl/php-thuan` và **chưa được gộp vào `main`**. `main` đã làm lại giao diện khách nên gộp thẳng sẽ xung đột 24 file. Cột "Có sẵn ở `btl/php-thuan`" cho biết mục nào có thể chuyển (port) mã từ nhánh đó sang thay vì viết lại từ đầu.

## Quyết định đã chốt

| ID | Quyết định | Lựa chọn | Hiện trạng trên `main` |
|---|---|---|---|
| Q1 | Lưu giỏ hàng | CSDL (`carts` + `cart_items`) + cookie `tav_cart` cho khách vãng lai; CSDL chỉ lưu SHA-256 của mã | ❌ Chưa theo: khách vãng lai lưu giỏ trong **session**, thành viên lưu bảng `cart_items` (theo `user_id`). Chưa có bảng `carts`, chưa có cookie. |
| Q3 | Phạm vi vai trò | 4 vai trò: khách hàng, nhân viên quầy, nhân viên giao hàng, chủ tiệm | ❌ Mới có 3 vai trò (`users.role`: `customer`, `staff`, `owner`). Chưa có vai trò giao hàng. |
| Q4 | Thanh toán online | Giữ VietQR + SePay, thêm cổng VNPAY sandbox | ⚠️ Có VietQR + webhook SePay. VNPAY mới có giá trị `vnpay` trong ENUM, chưa có mã xử lý. |
| Q5 | Framework | Không dùng framework, giữ PHP thuần + MVC tự xây | ✅ Đúng như `main`. |

## Tổng quan

| Nhóm | ✅ | ⚠️ | ❌ | Ghi chú |
|---|---|---|---|---|
| A. Thanh toán | 1 | 0 | 2 | Thiếu VNPAY, thiếu mail biên nhận thanh toán |
| B. Bảo mật | 1 | 1 | 1 | Thiếu captcha |
| C. Kiến trúc | 3 | 0 | 2 | Thiếu Composer, thư viện qua Composer |
| D. Đặt hàng | 1 | 1 | 3 | Thiếu cookie giỏ, đặt một phần giỏ |
| E. Kỹ thuật lập trình | 6 | 2 | 1 | |
| F. Báo cáo – lý do kỹ thuật | 0 | 0 | 2 | |
| G. Đối chiếu môn học | 18 | 12 | 7 | |
| H. Ghi chú BTL / Jira | 1 | 1 | 9 | Chưa có luồng giao hàng + COD |

**Còn phải làm (đề xuất thứ tự):**
1. **Quyết định cách đưa phần đã làm ở `btl/php-thuan` sang `main`** (xem mục "Việc cần quyết").
2. Mã (P1): A1 VNPAY, A3 mail biên nhận, B1 captcha, C2/C6 Composer + PHPMailer, D3–D5 cookie + đặt một phần giỏ, E6 đóng kết nối, E7 bindValue, G5.13/G5.15 Web API + Bearer, G5.17 CSV, H2.x giao hàng + COD.
3. Tài liệu: H1 → F1/F2 → H3 báo cáo + bộ test KT → G7.1 hosting → G7.4 hướng dẫn sử dụng.

---

## A. Thanh toán

| ID | Tiêu chí | TT | Bằng chứng trên `main` / việc còn lại | Có sẵn ở `btl/php-thuan` |
|---|---|---|---|---|
| A1 | Thanh toán qua API cổng thanh toán | ❌ P1 | Có webhook SePay (`SepayWebhook`, `WebhookController`) báo tiền chuyển khoản về, nhưng đó không phải cổng thanh toán. VNPAY chỉ có trong ENUM `orders.payment_method`. | ✅ `VnpayGateway`, `VnpayController` |
| A2 | Tạo QR code thanh toán | ✅ | `app/Services/VietQrService.php`: VietQR theo từng đơn. | |
| A3 | Xác thực thanh toán thành công qua mail | ❌ P1 | `Mailer` mới có thư mã đặt lại mật khẩu và thư xác nhận đặt đơn (`sendOrderConfirmation`, gọi ở `CheckoutService`). Chưa có thư khi tiền về, chưa có đính kèm, chưa BCC. | ✅ `Mailer::sendPaymentReceipt()` |

## B. Bảo mật

| ID | Tiêu chí | TT | Bằng chứng trên `main` / việc còn lại | Có sẵn ở `btl/php-thuan` |
|---|---|---|---|---|
| B1 | Captcha | ❌ P1 | Chưa có. Hiện chống dò mật khẩu bằng `RateLimiter` + bảng `login_attempts`. | ✅ `app/Services/Captcha.php` (GD) |
| B2 | .htaccess kiểm soát đường dẫn | ⚠️ P1 | `public/.htaccess`: rewrite về `index.php`, `Options -Indexes`, header bảo mật (CSP, HSTS, X-Frame-Options), cache, nén. Còn thiếu: `.htaccess` ở gốc dự án chặn `.env`/`app/`/`database/`..., `ErrorDocument`, chuyển HTTP → HTTPS. | ✅ |
| B3 | CSRF token | ✅ | `app/Core/Csrf.php`. | |

## C. Kiến trúc

| ID | Tiêu chí | TT | Bằng chứng trên `main` / việc còn lại | Có sẵn ở `btl/php-thuan` |
|---|---|---|---|---|
| C1 | MVC | ✅ | Controller / Service / Repository / Model / View, Front Controller, Router, Middleware (`Auth`, `Admin`, `Role`). | |
| C2 | Composer | ❌ P1 | Không có `composer.json`. Thư mục `vendor/` chỉ có trên máy (bị `.gitignore`) và không được nạp. | ✅ |
| C3 | Namespace | ✅ | `App\...` | |
| C4 | Autoload | ✅ | `spl_autoload_register` trong `app/bootstrap.php`, theo quy ước PSR-4. Khi có C2 thì chuyển sang PSR-4 của Composer. | |
| C5 | Framework | — | Không áp dụng (Q5). Báo cáo trình bày Mini MVC tự xây và bảng so sánh với Laravel. | |
| C6 | Thư viện qua Composer | ❌ P1 | `Mailer` tự viết SMTP bằng `stream_socket_client`, chưa dùng PHPMailer. | ✅ `phpmailer/phpmailer` |

## D. Đặt hàng

| ID | Tiêu chí | TT | Bằng chứng trên `main` / việc còn lại | Có sẵn ở `btl/php-thuan` |
|---|---|---|---|---|
| D1 | TH1: tạo đơn + chi tiết đơn | ✅ | `CheckoutService` trong một giao dịch, khoá dòng `FOR UPDATE`. | |
| D2 | TH1: xoá giỏ + chi tiết giỏ | ⚠️ | Xoá `cart_items` của thành viên / xoá giỏ trong session. Chưa có cặp bảng giỏ + chi tiết giỏ (Q1). | ✅ |
| D3 | TH1: xoá cookie id giỏ | ❌ P1 | Chưa có cookie giỏ. | ✅ |
| D4 | TH2: đặt một phần giỏ | ❌ P1 | Chưa có ô chọn món ở trang giỏ. | ✅ |
| D5 | TH2: chỉ xoá chi tiết giỏ đã đặt | ❌ P1 | Phụ thuộc D4. | ✅ |

## E. Kỹ thuật lập trình

| ID | Tiêu chí | TT | Bằng chứng trên `main` / việc còn lại |
|---|---|---|---|
| E1 | Include: Content + Layout | ✅ | `View::render` + `layouts/` + `partials/`. |
| E2 | Upload file | ✅ | `ImageStorage`, `ImageVariants` (tạo WebP nhiều cỡ). |
| E3 | try/catch + log | ✅ | `error_log` vào `storage/logs/app.log`, `set_exception_handler` (`app/bootstrap.php`). |
| E4 | OOP | ✅ | Xem G3.x. |
| E5 | Kỹ thuật lập trình | ✅ | Transaction, `FOR UPDATE` (7 file), `RateLimiter`, nhật ký thao tác (`ActivityLog`). |
| E6 | Đóng kết nối | ❌ P2 | `Database` chưa có hàm đóng kết nối. |
| E7 | Chống SQL injection bằng bindParam | ⚠️ P2 | Có prepared statement (`$stmt->execute($params)`), chưa dùng `bindValue`/`bindParam` kèm kiểu như tiêu chí yêu cầu. |
| E8 | PDO | ✅ | `app/Core/Database.php` |
| E9 | Cookie và Session | ⚠️ P2 | Session: đăng nhập, CSRF, giỏ khách. Chưa tự đặt cookie nào (`setcookie`). |

## F. Báo cáo: lý do chọn kỹ thuật

| ID | Tiêu chí | TT | Việc cần làm |
|---|---|---|---|
| F1 | Mỗi quyết định có bối cảnh + lý do | ❌ P1 | Bảng "Quyết định – Bối cảnh – Lý do – Nguồn khảo sát" cho Q1, Q3, Q4, Q5 và các lựa chọn kỹ thuật chính. |
| F2 | Lý do lấy từ khảo sát thật | ❌ P1 | Mỗi lý do dẫn câu hỏi khảo sát; câu nào chưa có thì bổ sung vào phiếu. |

## G. Đối chiếu với nội dung môn học (slide Chương 3–7)

### Chương 3 – OOP
| ID | Kỹ thuật | TT | Bằng chứng |
|---|---|---|---|
| G3.1 | Lớp, constructor, static, phạm vi truy cập | ✅ | Toàn bộ code. |
| G3.2 | Kế thừa, ghi đè, abstract | ✅ | `Core\Controller` → `Admin\AdminController` → các controller; `AdminRepository`. |
| G3.3 | Đa hình, interface | ⚠️ P2 | `BankWebhookProvider` (interface) ← `SepayWebhook`. Mới một lớp cài đặt nên chưa thể hiện rõ đa hình. Bản `btl/php-thuan` có `PaymentMethod` với 3 lớp. |

### Chương 4 – CSDL
| ID | Kỹ thuật | TT | Bằng chứng |
|---|---|---|---|
| G4.1 | PDO | ✅ | |
| G4.2 | Prepared statement, bindValue | ⚠️ | E7 |
| G4.3 | CRUD, Repository, validate | ✅ | `AdminInput`, các Repository. |
| G4.4 | Tìm kiếm, phân trang | ✅ | |
| G4.5 | Transaction | ✅ | |
| G4.6 | Đóng kết nối | ❌ | E6 |

### Chương 5 – Kỹ thuật xử lý web
| ID | Kỹ thuật | TT | Bằng chứng / việc còn lại |
|---|---|---|---|
| G5.1 | Session | ✅ | |
| G5.2 | Cookie | ⚠️ | E9 |
| G5.3 | Giỏ hàng: Session / Cookie / CSDL / localStorage | ⚠️ | Đang dùng session (khách) + CSDL (thành viên). Báo cáo so sánh đủ 4 cách; cần thống nhất với Q1. |
| G5.4 | PHPMailer | ❌ P1 | C6 |
| G5.5 | Email template HTML | ✅ | Thư xác nhận đơn, thư mã đặt lại mật khẩu. |
| G5.6 | Email đính kèm, CC/BCC | ❌ P1 | A3 |
| G5.7 | Email queue | ⚠️ P3 | Gửi bằng `defer()` sau khi trả trang. Chưa có bảng hàng đợi. |
| G5.8 | Không ghi cứng tài khoản mail | ✅ | `.env` |
| G5.9 | Captcha (Session, GD) | ❌ P1 | B1 |
| G5.10 | .htaccess rewrite, front controller | ✅ | |
| G5.11 | .htaccess chặn file nhạy cảm, ErrorDocument, redirect | ⚠️ P1 | B2 |
| G5.12 | CSRF | ✅ | |
| G5.13 | Auth token / Bearer token | ❌ P2 | Có bảng token đăng nhập (`AuthTokenRepository`) nhưng chưa có API dùng Bearer. |
| G5.14 | Cấu hình php.ini | ⚠️ P2 | `ini_set` cho error_log. Báo cáo: bảng thông số khi triển khai. `bin/check-system.php` kiểm extension. |
| G5.15 | Web API JSON | ⚠️ P2 | Có các endpoint JSON nội bộ (`/api/tro-ly`, `/api/goi-y-mon`, `/api/thuc-don`, `/api/mon/{id}`, `/api/don-hang-gan-day`). Chưa có API có phiên bản + tài liệu `docs/api.md`. |
| G5.16 | JSON, AJAX | ✅ | |
| G5.17 | Đọc / ghi file | ⚠️ P2 | Có sao lưu `.sql.gz` (`gzopen`/`gzwrite`). Chưa có xuất/nhập CSV. |
| G5.18 | Upload | ✅ | |
| G5.19 | Ngoại lệ | ✅ | `ValidationException`. |

### Chương 6 – MVC, Framework
| ID | Kỹ thuật | TT | Bằng chứng |
|---|---|---|---|
| G6.1–G6.4 | Mini MVC, layout, Repository/Service, Middleware | ✅ | |
| G6.5 | Composer, Namespace, Autoload | ⚠️ | Có Namespace + Autoload, thiếu Composer (C2). |
| G6.6 | Framework | — | Q5 |

### Chương 7 – Quản trị website
| ID | Kỹ thuật | TT | Bằng chứng / việc còn lại |
|---|---|---|---|
| G7.1 | Domain, hosting, SSL, FTP | ❌ P1 | Đưa lên hosting có HTTPS. |
| G7.2 | Môi trường dev / production, checklist | ⚠️ P2 | Có `APP_DEBUG`, `bin/check-system.php`. Thiếu `APP_ENV` và checklist triển khai. |
| G7.3 | Sao lưu, phục hồi | ✅ | `DatabaseBackupService`, `php bin/db-backup.php`, `php bin/db-restore.php`, `bin/cleanup-storage.php`. |
| G7.4 | Hướng dẫn sử dụng | ❌ P2 | `docs/huong-dan-su-dung.md` cho từng vai trò. |
| G7.5 | Checklist bảo mật | ✅ | Đưa vào báo cáo dạng bảng. |
| G7.6 | CMS | ✅ | Có quản trị bài viết, bình luận, banner, giao diện (`ThemeController`). So sánh với CMS trong báo cáo. |
| G7.7 | Facebook: Page Plugin, Share, Open Graph | ⚠️ P3 | Có thẻ `og:*`. Chưa có Page Plugin và nút Chia sẻ. |

## H. Đối chiếu với ghi chú BTL và kế hoạch Jira

| ID | Hạng mục | TT | Bằng chứng / việc còn lại |
|---|---|---|---|
| H1 | Sửa phần "phạm vi đã chốt" trong ghi chú cho khớp với hệ thống | ❌ P1 | Cập nhật theo hệ thống thật trên `main` (xem bảng Quyết định). |
| H2.1 | Phân công giao hàng (T24) | ❌ P1 | Phụ thuộc Q3 (vai trò giao hàng). Có sẵn ở `btl/php-thuan`. |
| H2.2 | Màn hình người giao (T25) | ❌ P1 | Như trên. |
| H2.3 | Bàn giao COD (T26) | ❌ P1 | Như trên (bảng `cod_handovers`). |
| H2.4 | Quầy từ chối đơn, bắt buộc lý do (T23) | ✅ | `AdminOrderService::cancel()` bắt buộc lý do 3–200 ký tự, ghi "Tiệm huỷ: ...". Chưa có trạng thái "giao thất bại". |
| H2.5 | Thống kê tách COD chưa bàn giao (T27) | ❌ P2 | Phụ thuộc H2.3. |
| H3.1 | Định dạng báo cáo | ❌ | Soát `docs/BA/input/BaoCao-LapTrinhWeb.docx` theo hướng dẫn. |
| H3.2–H3.4 | Chương 1–3 | ❌ | Viết theo ghi chú; sơ đồ khớp bảng và vai trò trên `main`. |
| H3.5 | Bộ test KT01–KT15 | ❌ P1 | Ghi thành bảng có kết quả chạy thật. |
| H3.6 | Đánh giá hệ thống | ❌ | |
| H3.7 | Bộ bàn giao, tài khoản demo đủ vai trò | ⚠️ P2 | Có `database/create_owner.php` (chủ tiệm). Chưa có script tạo tài khoản demo cho các vai trò khác. |

---

## Chức năng có trên `main` nhưng bản 2 chưa ghi

Có thể dùng làm điểm cộng trong báo cáo:

- Bán tại quầy (`PosController`), tổng kết theo kênh bán / sàn (`ChannelSummaryController`), giá theo kênh (`product_channel_prices`).
- Quản lý kho: nguyên liệu, nhà cung cấp, phiếu nhập, kiểm kho, định mức món (`InventoryController`).
- Khuyến mãi, mã giảm giá, hạng thành viên, tích điểm đổi mã (`Promotion`, `Coupon`, `Tier`, `Loyalty`).
- Đánh giá món, bài viết + bình luận, liên hệ, banner, đổi giao diện trong quản trị (`ThemeController`).
- Trợ lý gợi ý món (`AssistantController`), đăng nhập Google (`GoogleOAuthService`), robots/sitemap (`SeoController`).
- Lệnh vận hành trong `bin/`: sao lưu/khôi phục CSDL, kiểm tra hệ thống, dọn storage, huỷ thanh toán quá hạn, đóng gói ảnh, đưa ảnh lên Cloudinary.

## Việc cần quyết

| # | Câu hỏi | Phương án |
|---|---|---|
| V1 | Đưa phần tiêu chí BTL đã làm ở `btl/php-thuan` (commit `c75f3ad`) sang `main` thế nào? | (a) Chuyển từng phần (cherry-pick / chép theo mục) lên `main`, sửa phần giao diện cho khớp thiết kế mới · (b) Làm lại trên `main` · (c) Nộp bằng nhánh `btl/php-thuan`, bỏ giao diện mới |
| V2 | Q1 giỏ hàng: giữ cách hiện tại (session + `cart_items`) hay theo Q1 (bảng `carts` + cookie)? | Tiêu chí D3 cần cookie id giỏ nên nghiêng về theo Q1. |
| V3 | Q3 vai trò giao hàng: còn làm không? | Nếu bỏ thì H2.1–H2.3, H2.5 chuyển sang "không áp dụng" và sửa ghi chú phạm vi (H1). |

---

## Nhật ký thay đổi

| Ngày | Thay đổi |
|---|---|
| 01/12/2026 | Bản 3: đối chiếu lại với nhánh `main` (`c8cb0c1`). Các mục chỉ làm ở `btl/php-thuan` chuyển về ❌/⚠️ kèm cột "Có sẵn ở `btl/php-thuan`". Thêm danh sách chức năng mới trên `main` và mục "Việc cần quyết" (V1–V3). |
| 30/11/2026 | Q5: không dùng framework, giữ PHP thuần + MVC tự xây. Bản Laravel thử nghiệm lưu ở nhánh `laravel`. |
| 27/11/2026 | Bản 2: chốt Q1, Q3, Q4; làm các tiêu chí trên nhánh `btl/php-thuan`. |
| 27/11/2026 | Bản 1: đối chiếu A–H (xem `docs/BA/old/`). |
