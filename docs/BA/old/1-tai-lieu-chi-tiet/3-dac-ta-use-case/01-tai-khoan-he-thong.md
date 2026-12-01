# Đặc tả use case — Gói 1 Tài khoản và Gói 8 Hệ thống & phân quyền

Cập nhật: 01/12/2026 · Đối chiếu code nhánh main

Phạm vi: đặc tả chi tiết UC 1.1–1.7 và UC 8.1–8.7 trong danh sách use case (`docs/BA/output/1-tai-lieu/2-quy-trinh-use-case/danh-sach-use-case.md`), khớp với code trên `main` (commit `c8cb0c1`).

**Quy ước chung**

- Mức ưu tiên lấy theo luồng tương ứng trong `docs/BA/02-luong-nghiep-vu.md` (note.md chỉ xếp P1/P2 cho việc còn thiếu). Hiện trạng lấy theo note.md: ✅ đã có · ⚠️ một phần · ❌ chưa làm · ❓ cần nhóm làm rõ.
- Mọi form `POST` đều phải có mã CSRF (`app/Core/Router.php:21`). Thiếu hoặc sai mã: HTTP 419, "Phiên làm việc đã hết hạn, vui lòng tải lại trang." (`app/Core/Csrf.php:19-20`). Ngoại lệ này áp dụng cho mọi UC nên không nhắc lại ở từng UC.
- Phiên đăng nhập chỉ lưu `user_id` và `user_role` (`app/Core/Auth.php`). Cookie phiên `tav_session`: `httponly`, `SameSite=Lax`, hết khi đóng trình duyệt (`app/Core/Session.php`).
- Middleware:
  - `AuthMiddleware`: chưa đăng nhập thì lưu `intended_url` rồi chuyển tới `/dang-nhap`. Mỗi request đọc lại tài khoản từ CSDL. Tài khoản bị khoá hoặc đã xoá thì đăng xuất ngay, báo "Tài khoản đã bị khoá hoặc không còn tồn tại." (`app/Middleware/AuthMiddleware.php:21-37`).
  - `$adminAll` = `AdminMiddleware('owner','staff')`, `$adminOwner` = `AdminMiddleware('owner')` (`config/routes.php:64-65`). Middleware này đọc lại vai trò từ CSDL ở mỗi request. Sai vai trò thì trả HTTP 403, trang "Bạn không có quyền xem trang này" (`app/Middleware/RoleMiddleware.php:21-24`).
- Luật mật khẩu dùng chung: 8–72 ký tự (đếm byte), có cả chữ và số. Thông báo lỗi: "Mật khẩu phải từ 8 đến 72 ký tự." / "Mật khẩu phải có cả chữ và số." (`app/Services/AuthService.php:233-241`, `app/Services/AdminInput.php:175-185`). Mật khẩu lưu bằng `password_hash(PASSWORD_DEFAULT)`.
- Luật số điện thoại di động: `^0\d{9}$` (10 chữ số, bắt đầu bằng 0).

---

## Gói 1 — Tài khoản

### UC-1.1 Đăng ký tài khoản

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách vãng lai / — |
| Mục tiêu | Tạo tài khoản thành viên để đặt hàng, tích điểm. |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Chưa đăng nhập (đã đăng nhập mà mở `/dang-ky` thì bị chuyển về `/`). |
| Kích hoạt | Khách bấm "Đăng ký" hoặc mở `/dang-ky`. |
| Hậu điều kiện (thành công) | Có dòng mới trong `users` (vai trò `customer`, trạng thái `active`, hạng thấp nhất). Khách được đăng nhập luôn, giỏ hàng khách vãng lai được gộp vào giỏ thành viên. |
| Quan hệ | «include» Gộp giỏ hàng (thuộc UC-2.2). «extend» bởi UC-1.3 (khách có thể chọn "Đăng ký với Google"). |
| Luồng BA liên quan | F-01, R-14, R-15 |

**Luồng chính:**
1. Khách mở `/dang-ky`.
2. Hệ thống hiện trang đăng nhập/đăng ký chung, mở sẵn bảng "Tạo tài khoản" (`AuthController::showAuthPage`).
3. Khách nhập họ tên, email, số điện thoại, mật khẩu rồi bấm đăng ký.
4. Hệ thống chuẩn hoá dữ liệu: cắt khoảng trắng, đổi email sang chữ thường.
5. Hệ thống kiểm tra email hợp lệ, họ tên dài 2–100 ký tự, số điện thoại đúng dạng, mật khẩu đủ mạnh (`AuthService.php:37-49`).
6. Hệ thống kiểm tra email chưa có tài khoản (`AuthService.php:51`).
7. Hệ thống tạo tài khoản: băm mật khẩu, gán hạng có `min_spent` nhỏ nhất, để `email_verified_at` = NULL (`UserRepository.php:33-41`).
8. Hệ thống đăng nhập: đổi mã phiên, lưu `user_id` và `user_role`, gộp giỏ trong session vào `cart_items` (`AuthService.php:218-222`).
9. Hệ thống chuyển khách về trang định vào trước đó (`intended_url`), mặc định là `/`.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 1: khách bấm "Đăng ký với Google" thì chuyển sang UC-1.3.
- A2 — tại bước 9: `intended_url` không phải đường dẫn nội bộ (không bắt đầu bằng `/`, hoặc bắt đầu bằng `//`) thì về `/` (`AuthController.php:162-170`).
- E1 — tại bước 5: email sai dạng hoặc dài quá 150 ký tự: "Email không hợp lệ."
- E2 — tại bước 5: họ tên sai độ dài: "Họ tên phải từ 2 đến 100 ký tự."
- E3 — tại bước 5: số điện thoại sai: "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0."
- E4 — tại bước 5: mật khẩu yếu: "Mật khẩu phải từ 8 đến 72 ký tự." hoặc "Mật khẩu phải có cả chữ và số."
- E5 — tại bước 6: email đã có: "Email này đã được đăng ký. Bạn hãy đăng nhập hoặc dùng "Quên mật khẩu"."
- Với E1–E5: quay lại `/dang-ky`, giữ họ tên, email, số điện thoại đã nhập (không giữ mật khẩu), hiện lỗi.

**Quy tắc nghiệp vụ:**
- Số điện thoại bắt buộc khi đăng ký (khác với hồ sơ ở UC-1.6, nơi được để trống).
- Không có bước xác minh email. Không có ô nhập lại mật khẩu, không có captcha.
- Kiểm tra theo thứ tự: email → họ tên → số điện thoại → mật khẩu → trùng email. Gặp lỗi đầu tiên là dừng.
- Email là khoá duy nhất (`users.email UNIQUE`, tối đa 150 ký tự).

**Dữ liệu:**
- `users`: đọc (kiểm tra trùng email); thêm (`full_name`, `email`, `phone`, `password_hash`, `tier_id`, `email_verified_at` = NULL; `role` và `status` lấy giá trị mặc định).
- `membership_tiers`: đọc (hạng thấp nhất).
- `cart_items`: thêm/sửa (gộp giỏ).

**Giao diện & route:**
- Màn hình `auth/login` (bảng "Tạo tài khoản"), layout `layouts/auth`.
- `GET /dang-ky`, `POST /dang-ky` (`config/routes.php:14-15`). Công khai, không có middleware.

**Việc còn thiếu so với yêu cầu nhóm:** Không có. Câu hỏi mở của BA: có xác minh email không (Q-11). Nhánh `btl/php-thuan` có thêm captcha cho form đăng ký (`app/Controllers/AuthController.php`, route `/captcha/{form}`).

---

### UC-1.2 Đăng nhập bằng mật khẩu

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng, Nhân viên quầy, Chủ tiệm / — |
| Mục tiêu | Vào hệ thống bằng email và mật khẩu. |
| Mức ưu tiên / Hiện trạng | P1 / ✅ (có khoá tạm khi nhập sai nhiều lần) |
| Tiền điều kiện | Tài khoản đã có mật khẩu (`password_hash` khác NULL). |
| Kích hoạt | Người dùng mở `/dang-nhap`, hoặc bị `AuthMiddleware` chuyển tới khi vào trang cần đăng nhập. |
| Hậu điều kiện (thành công) | Phiên mới chứa `user_id`, `user_role`. Các lần sai của email này bị xoá. Giỏ hàng được gộp. |
| Quan hệ | «include» Kiểm tra giới hạn thử. «include» Gộp giỏ hàng (UC-2.2). «extend» bởi UC-1.4 (link "Quên mật khẩu"). |
| Luồng BA liên quan | F-02, R-16 |

**Luồng chính:**
1. Người dùng mở `/dang-nhap`. Hệ thống hiện bảng "Chào bạn quay lại".
2. Người dùng nhập email, mật khẩu rồi bấm đăng nhập.
3. Hệ thống chuẩn hoá email và kiểm tra dạng email.
4. Hệ thống đếm số lần sai trong 15 phút gần nhất, theo email và theo IP (`AuthService.php:68-71`).
5. Hệ thống tìm tài khoản theo email và so mật khẩu bằng `password_verify`.
6. Hệ thống kiểm tra tài khoản không bị khoá.
7. Hệ thống xoá các lần sai của email này. Nếu bản băm cần nâng cấp thì băm lại mật khẩu.
8. Hệ thống đăng nhập (đổi mã phiên) và gộp giỏ.
9. Hệ thống chuyển người dùng về `intended_url`, mặc định là `/`.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 1: đã đăng nhập thì `GET /dang-nhap` chuyển về `/`.
- A2 — tại bước 9: nhân viên và chủ tiệm cũng về `/` (không tự vào `/admin`), trừ khi trước đó bị chuyển từ một trang `/admin/...`.
- E1 — tại bước 3: "Email không hợp lệ."
- E2 — tại bước 4: đã có từ 5 lần sai theo email, hoặc từ 20 lần sai theo IP: "Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau 15 phút." Lần thử này không được so mật khẩu, kể cả khi mật khẩu đúng.
- E3 — tại bước 5: không có email, tài khoản chỉ dùng Google (chưa có mật khẩu), hoặc sai mật khẩu. Hệ thống ghi một dòng vào `login_attempts` và báo chung "Email hoặc mật khẩu không đúng." Khi email không tồn tại, hệ thống vẫn băm mật khẩu một lần để thời gian phản hồi như nhau (`AuthService.php:76-83`).
- E4 — tại bước 6: tài khoản `locked`: "Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng." (Chỉ hiện khi mật khẩu đúng, và không ghi lần sai.)
- Mọi lỗi: quay lại `/dang-nhap`, giữ email đã nhập.

**Quy tắc nghiệp vụ:**
- Giới hạn thử: tối đa 5 lần sai mỗi email, 20 lần sai mỗi IP, trong cửa sổ trượt 15 phút (`AuthService.php:13-15`). "Khoá tạm" tự hết khi lần sai cũ nhất ra khỏi cửa sổ 15 phút. Không có cột trạng thái khoá riêng.
- Đăng nhập đúng chỉ xoá lần sai theo email, không xoá theo IP.
- IP lấy từ `REMOTE_ADDR` (`app/helpers.php:68-71`).
- Đổi mã phiên khi đăng nhập để chống chiếm phiên (`Auth.php:23-28`).

**Dữ liệu:**
- `login_attempts`: đọc (đếm theo `email` hoặc `ip` với `created_at`), thêm (lần sai), xoá (khi đúng).
- `users`: đọc; sửa `password_hash` khi cần băm lại.
- `cart_items`: thêm/sửa (gộp giỏ).

**Giao diện & route:**
- Màn hình `auth/login` (bảng "Chào bạn quay lại"), có link "Quên mật khẩu" và nút "Đăng nhập với Google".
- `GET /dang-nhap`, `POST /dang-nhap` (`config/routes.php:12-13`). Công khai.

**Việc còn thiếu so với yêu cầu nhóm:** Không có. Ghi thêm: nhánh `btl/php-thuan` bật captcha sau vài lần sai trong cùng phiên và có ô "ghi nhớ email" bằng cookie 30 ngày (`app/Controllers/AuthController.php`).

---

### UC-1.3 Đăng nhập và đăng ký bằng Google

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách vãng lai, Khách hàng / Google (hệ thống ngoài) |
| Mục tiêu | Vào hệ thống bằng tài khoản Google, không cần mật khẩu. Chưa có tài khoản thì tạo mới. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | `.env` có `GOOGLE_CLIENT_ID` và `GOOGLE_CLIENT_SECRET`. Tài khoản Google đã xác minh email. |
| Kích hoạt | Người dùng bấm "Đăng nhập với Google" hoặc "Đăng ký với Google". |
| Hậu điều kiện (thành công) | Tài khoản được liên kết với Google (`user_identities`), email coi như đã xác minh, người dùng đã đăng nhập. |
| Quan hệ | «extend» UC-1.1 và UC-1.2 (cách khác để đăng ký/đăng nhập). «include» Gộp giỏ hàng (UC-2.2). |
| Luồng BA liên quan | F-03 |

**Luồng chính:**
1. Người dùng bấm nút Google, trình duyệt gọi `GET /dang-nhap/google`.
2. Hệ thống tạo `state` ngẫu nhiên 32 ký tự hex, lưu vào session `google_oauth_state` (`GoogleOAuthService.php:23-36`).
3. Hệ thống chuyển người dùng sang Google với `scope=openid email profile` và `prompt=select_account`.
4. Người dùng chọn tài khoản và đồng ý trên Google.
5. Google chuyển về `GET /dang-nhap/google/callback?code=…&state=…`.
6. Hệ thống so `state` với giá trị trong session rồi xoá giá trị đó.
7. Hệ thống đổi `code` lấy `id_token` qua HTTPS (thời gian chờ 15 giây).
8. Hệ thống đọc `id_token`, kiểm tra `iss`, `aud` = client id, `exp`, và `email_verified` (`GoogleOAuthService.php:70-82`).
9. Hệ thống tìm tài khoản đã liên kết theo (`google`, `sub`) (`AuthService.php:100-102`).
10. Tìm thấy: hệ thống kiểm tra tài khoản không bị khoá, gán ảnh đại diện nếu đang trống, rồi đăng nhập.
11. Hệ thống chuyển người dùng về `intended_url` hoặc `/`.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 9: chưa liên kết nhưng đã có tài khoản cùng email và email đó đã xác minh: hệ thống liên kết `sub` vào tài khoản đó rồi tiếp bước 10.
- A2 — tại bước 9: chưa liên kết, có tài khoản cùng email nhưng email **chưa xác minh** (đăng ký thủ công ở UC-1.1). Hệ thống **xoá mật khẩu cũ** (`password_hash` = NULL), đánh dấu đã xác minh email, rồi liên kết. Mục đích: người đăng ký trước bằng email của người khác không vào được tài khoản này nữa (`AuthService.php:106-110`).
- A3 — tại bước 9: chưa có tài khoản nào cùng email: hệ thống tạo tài khoản mới. Họ tên lấy từ Google (hoặc phần trước `@` của email), cắt còn 100 ký tự. `phone` và `password_hash` = NULL, email đã xác minh, ảnh đại diện lấy từ Google. Sau đó liên kết và tiếp bước 10.
- E1 — tại bước 1: thiếu cấu hình: "Chưa cấu hình đăng nhập Google."
- E2 — tại bước 5: người dùng huỷ trên Google, hoặc không có `code`: "Bạn đã huỷ đăng nhập bằng Google."
- E3 — tại bước 6: `state` sai hoặc trống: "Phiên đăng nhập Google không hợp lệ, vui lòng thử lại."
- E4 — tại bước 7: không lấy được `id_token`: "Không lấy được thông tin từ Google, vui lòng thử lại." (Chi tiết lỗi chỉ ghi vào log máy chủ.)
- E5 — tại bước 8: `iss`/`aud`/`exp` sai: "Thông tin đăng nhập Google không hợp lệ."
- E6 — tại bước 8: email Google chưa xác minh: "Tài khoản Google chưa xác minh email."
- E7 — tại bước 10: tài khoản bị khoá: "Tài khoản đã bị khoá. Vui lòng liên hệ cửa hàng." (Việc liên kết ở A1–A3 đã ghi trước khi kiểm tra khoá.)
- Mọi lỗi: quay lại `/dang-nhap` kèm thông báo.

**Quy tắc nghiệp vụ:**
- Mỗi cặp (`provider`, `provider_uid`) chỉ gắn một tài khoản (`UNIQUE uq_identity`). Liên kết dùng `INSERT IGNORE`.
- Tài khoản tạo từ Google chưa có mật khẩu. Người dùng tạo mật khẩu sau ở UC-1.6 (mục "Tạo mật khẩu").
- Đăng nhập Google không qua bộ đếm lần sai của UC-1.2.
- Không kiểm tra chữ ký `id_token`, vì token nhận trực tiếp từ Google qua HTTPS (`GoogleOAuthService.php:70`).

**Dữ liệu:**
- `user_identities`: đọc, thêm (`user_id`, `provider`='google', `provider_uid`).
- `users`: đọc; thêm (A3); sửa `password_hash`=NULL và `email_verified_at` (A2); sửa `avatar_url` khi đang NULL.
- Session: `google_oauth_state`.

**Giao diện & route:**
- Nút trên màn hình `auth/login` (cả hai bảng).
- `GET /dang-nhap/google`, `GET /dang-nhap/google/callback` (`config/routes.php:18-19`). Công khai.

---

### UC-1.4 Quên mật khẩu

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng (mọi tài khoản có email) / Gmail SMTP (hệ thống ngoài) |
| Mục tiêu | Đặt lại mật khẩu bằng mã 6 số gửi qua email. |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Người dùng nhớ email. `.env` có `MAIL_USERNAME`, `MAIL_PASSWORD`. |
| Kích hoạt | Người dùng bấm "Quên mật khẩu" ở trang đăng nhập. |
| Hậu điều kiện (thành công) | `users.password_hash` là mật khẩu mới. Mã đã dùng bị vô hiệu. Email được đánh dấu đã xác minh. Bộ đếm sai theo email bị xoá. Người dùng chưa đăng nhập. |
| Quan hệ | «extend» UC-1.2. Sau khi xong, người dùng thực hiện UC-1.2. |
| Luồng BA liên quan | F-04, R-16 |

**Luồng chính:**
1. Người dùng mở `/quen-mat-khau`, nhập email rồi gửi.
2. Hệ thống kiểm tra dạng email.
3. Hệ thống tìm tài khoản. Có tài khoản, không bị khoá, và chưa vượt giới hạn gửi thì làm bước 4–5 (`AuthService.php:135-145`).
4. Hệ thống sinh mã 6 số ngẫu nhiên, vô hiệu mọi mã cũ còn hiệu lực, lưu bản băm HMAC-SHA256 (khoá `APP_KEY`) với hạn 10 phút (`AuthTokenRepository.php:37-45`).
5. Hệ thống gửi thư "Đặt lại mật khẩu tài khoản của bạn" sau khi đã trả trang về cho người dùng (`defer`).
6. Hệ thống lưu email vào session `reset_email` rồi chuyển tới `/quen-mat-khau/xac-nhan`. Hệ thống luôn báo cùng một câu: "Nếu email này đã đăng ký, mã đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư (kể cả mục Thư rác)."
7. Người dùng nhập mã 6 số, mật khẩu mới, nhập lại mật khẩu.
8. Hệ thống kiểm tra hai mật khẩu khớp nhau, rồi kiểm tra độ mạnh mật khẩu.
9. Hệ thống lấy mã mới nhất chưa dùng, chưa hết hạn. Kiểm tra số lần nhập sai < 5 và mã khớp (`AuthService.php:159-173`).
10. Hệ thống cập nhật mật khẩu, đánh dấu email đã xác minh, đánh dấu mã đã dùng, xoá các lần đăng nhập sai của email.
11. Hệ thống xoá `reset_email`, báo "Đã đổi mật khẩu. Bạn hãy đăng nhập bằng mật khẩu mới." và chuyển tới `/dang-nhap`.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 3: email không có tài khoản, tài khoản bị khoá, mới gửi mã chưa đủ 60 giây, hoặc đã gửi 5 mã trong 60 phút. Hệ thống **không gửi thư** nhưng vẫn làm bước 6 như thành công, để không lộ email nào có tài khoản.
- A2 — tại bước 7: người dùng bấm "Gửi lại". Form gửi `POST /quen-mat-khau` không kèm email, hệ thống dùng `reset_email` trong session và quay lại bước 2.
- A3 — tại bước 7: mở thẳng `/quen-mat-khau/xac-nhan` khi session chưa có `reset_email` thì bị chuyển về `/quen-mat-khau`.
- E1 — tại bước 2: "Email không hợp lệ." Quay lại `/quen-mat-khau`.
- E2 — tại bước 8: "Hai mật khẩu nhập không khớp."
- E3 — tại bước 8: mật khẩu yếu (thông báo như UC-1.1 E4). Lỗi này không làm mất lượt thử mã.
- E4 — tại bước 9: không có mã còn hạn, mã đã sai đủ 5 lần, hoặc nhập sai mã (khi sai thì tăng `attempts`). Hệ thống báo cùng một câu: "Mã không đúng hoặc đã hết hạn. Vui lòng kiểm tra lại hoặc yêu cầu mã mới."
- E5 — tại bước 5: gửi thư lỗi (thiếu cấu hình SMTP, mất kết nối). Lỗi chỉ ghi vào log, người dùng vẫn thấy thông báo ở bước 6.
- Với E2–E4: quay lại `/quen-mat-khau/xac-nhan`.

**Quy tắc nghiệp vụ:**
- Mã 6 chữ số (`000000`–`999999`), hạn 10 phút, dùng một lần, sai tối đa 5 lần (`AuthService.php:16-19`).
- Hai lần gửi mã cách nhau ít nhất 60 giây. Tối đa 5 mã mỗi giờ cho một tài khoản.
- Có mã mới thì mọi mã cũ hết hiệu lực.
- CSDL chỉ lưu bản băm của mã (`code_hash CHAR(64)`).
- Đặt lại xong không tự đăng nhập. Các phiên đang mở ở thiết bị khác **không** bị đăng xuất (code không theo dõi phiên).

**Dữ liệu:**
- `users`: đọc; sửa `password_hash`, `email_verified_at`.
- `password_reset_codes`: thêm; sửa `used_at`, `attempts`; đọc (đếm mã trong 60 phút, thời điểm gửi gần nhất).
- `login_attempts`: xoá theo email.
- Session: `reset_email`.

**Giao diện & route:**
- Màn hình `auth/forgot`, `auth/reset` (ô mã `pattern="[0-9]{6}"`, nút "Gửi lại", link "Quay lại đăng nhập").
- `GET|POST /quen-mat-khau`, `GET|POST /quen-mat-khau/xac-nhan` (`config/routes.php:21-24`). Công khai.

---

### UC-1.5 Quản lý sổ địa chỉ

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / — |
| Mục tiêu | Lưu sẵn địa chỉ nhận hàng để chọn nhanh khi đặt hàng. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | Đã đăng nhập. Tiệm có ít nhất một khu vực giao đang bật (nếu không, form thêm bị ẩn). |
| Kích hoạt | Khách vào "Sổ địa chỉ" trong trang tài khoản. |
| Hậu điều kiện (thành công) | `addresses` của khách được thêm, sửa hoặc xoá. Nếu sổ không rỗng thì có đúng một địa chỉ mặc định. |
| Quan hệ | Được UC-2.3 Đặt hàng dùng: trang thanh toán chọn sẵn địa chỉ mặc định. UC-2.3 có ô "lưu địa chỉ" để thêm vào sổ. |
| Luồng BA liên quan | F-06, R-15, R-21 |

**Luồng chính (thêm địa chỉ):**
1. Khách mở `/tai-khoan/dia-chi`.
2. Hệ thống hiện danh sách địa chỉ (mặc định đứng đầu, rồi địa chỉ mới nhất), số đếm "n/10" và form "Thêm địa chỉ" với danh sách khu vực đang giao.
3. Khách nhập người nhận, số điện thoại, chọn khu vực, nhập địa chỉ, có thể đánh dấu "mặc định", rồi lưu.
4. Hệ thống kiểm tra dữ liệu (`AddressService.php:111-124`).
5. Hệ thống mở giao dịch và khoá dòng `users` của khách (`SELECT … FOR UPDATE`) để các thao tác của cùng khách chạy lần lượt.
6. Hệ thống đếm số địa chỉ, phải dưới 10.
7. Hệ thống thêm địa chỉ. Nếu đây là địa chỉ đầu tiên hoặc khách đánh dấu mặc định, hệ thống đặt nó làm mặc định và bỏ mặc định ở các địa chỉ khác.
8. Hệ thống báo "Đã thêm địa chỉ." và hiện lại danh sách.

**Luồng thay thế / ngoại lệ:**
- A1 — Sửa: khách bấm "Sửa", hệ thống mở `/tai-khoan/dia-chi/{id}/sua` với form điền sẵn. Khách lưu, hệ thống kiểm tra như bước 4, khoá, cập nhật, đặt mặc định nếu có đánh dấu. Báo "Đã lưu địa chỉ." Bỏ đánh dấu mặc định khi sửa **không** gỡ mặc định của địa chỉ đó.
- A2 — Đặt mặc định: khách bấm "Đặt mặc định" (nút chỉ hiện ở địa chỉ chưa mặc định). Báo "Đã đặt địa chỉ mặc định. Trang thanh toán sẽ chọn sẵn địa chỉ này."
- A3 — Xoá: khách bấm "Xoá" và xác nhận "Xoá địa chỉ này khỏi sổ?". Hệ thống xoá. Nếu địa chỉ bị xoá đang là mặc định, địa chỉ mới nhất còn lại thành mặc định. Báo "Đã xoá địa chỉ."
- A4 — tại bước 2: khu vực của một địa chỉ đã ngừng giao thì địa chỉ đó hiện dòng "Tiệm đã ngừng giao tới khu vực này". Trang thanh toán bỏ qua địa chỉ này khi chọn sẵn (`CheckoutService.php:184-195`).
- A5 — tại bước 2: sổ đủ 10 địa chỉ thì ẩn form, hiện "Sổ đã đủ 10 địa chỉ. Xoá bớt địa chỉ cũ để thêm địa chỉ mới." Không có khu vực nào đang giao: "Tiệm đang tạm ngừng giao hàng nên chưa thêm được địa chỉ."
- E1 — tại bước 4: tên người nhận trống hoặc sai độ dài: "Vui lòng nhập tên người nhận." / "Tên người nhận phải từ 2 đến 100 ký tự."
- E2 — tại bước 4: "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0."
- E3 — tại bước 4: địa chỉ dài 5–255 ký tự: "Địa chỉ (số nhà, ngõ, tên đường...) phải từ 5 đến 255 ký tự."
- E4 — tại bước 4: khu vực không chọn hoặc đã ngừng giao: "Vui lòng chọn khu vực giao hàng. Tiệm chỉ giao trong các khu vực có trong danh sách."
- E5 — tại bước 6: "Sổ địa chỉ chỉ lưu tối đa 10 địa chỉ. Hãy xoá bớt địa chỉ cũ."
- E6 — ở A1/A2/A3: `id` không thuộc khách này: "Không tìm thấy địa chỉ trong sổ địa chỉ của bạn."
- Lỗi khi thêm/sửa: quay lại form, giữ dữ liệu đã nhập.

**Quy tắc nghiệp vụ:**
- Tối đa 10 địa chỉ mỗi khách (`AddressService::MAX_ADDRESSES`, `AddressService.php:17`).
- Mỗi địa chỉ gắn đúng một khu vực giao (`delivery_zones`), và khu vực phải đang bật khi lưu.
- Khách chỉ thấy và sửa được địa chỉ của chính mình (mọi câu SQL có `AND user_id = ?`).
- Đặt mặc định bằng một câu `UPDATE addresses SET is_default = (id = ?) WHERE user_id = ?` (`AddressRepository.php:65-68`).
- Lưu địa chỉ từ trang thanh toán: bỏ qua nếu sổ đã đủ 10 hoặc trùng hệt một địa chỉ đã có. Địa chỉ đầu tiên thành mặc định (`CheckoutService.php:361-369`).

**Dữ liệu:**
- `addresses`: đọc, thêm, sửa (`receiver_name`, `phone`, `address_line`, `zone_id`, `is_default`), xoá.
- `delivery_zones`: đọc (`name`, `is_active`).
- `users`: khoá dòng (`FOR UPDATE`).

**Giao diện & route** (đều qua `AuthMiddleware`, `config/routes.php:236-241`):
- Màn hình `account/addresses`.
- `GET /tai-khoan/dia-chi`; `POST /tai-khoan/dia-chi` (thêm).
- `GET|POST /tai-khoan/dia-chi/{id}/sua`.
- `POST /tai-khoan/dia-chi/{id}/xoa`; `POST /tai-khoan/dia-chi/{id}/mac-dinh`.

**Việc còn thiếu so với yêu cầu nhóm:** Phần "kiểm tra khách đã có sổ địa chỉ chưa, chọn địa chỉ như Shopee" thuộc UC-2.3, không đặc tả ở đây. Nhánh `btl/php-thuan` **không có** sổ địa chỉ (đã gỡ `AddressController`, `AddressService`).

---

### UC-1.6 Quản lý hồ sơ, đổi mật khẩu (bổ sung)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng (cả nhân viên, chủ tiệm dùng cùng trang) / — |
| Mục tiêu | Sửa họ tên, số điện thoại. Đổi mật khẩu, hoặc tạo mật khẩu lần đầu cho tài khoản Google. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | Đã đăng nhập. |
| Kích hoạt | Người dùng mở `/tai-khoan`. |
| Hậu điều kiện (thành công) | `users.full_name`, `users.phone` hoặc `users.password_hash` được cập nhật. |
| Quan hệ | «extend» bởi UC-1.3: tài khoản không có mật khẩu thấy mục "Tạo mật khẩu". |
| Luồng BA liên quan | F-05, R-14, R-15 |

**Luồng chính (sửa hồ sơ):**
1. Người dùng mở `/tai-khoan`. Hệ thống hiện thẻ "Hồ sơ" (email chỉ xem, không sửa), thẻ "Đổi mật khẩu" hoặc "Tạo mật khẩu", và thẻ "Thành viên".
2. Người dùng sửa họ tên, số điện thoại rồi lưu.
3. Hệ thống kiểm tra họ tên 2–100 ký tự. Số điện thoại được để trống; nếu nhập thì phải đúng dạng (`AuthService.php:191-202`).
4. Hệ thống cập nhật. Số điện thoại trống thì lưu NULL.
5. Hệ thống báo "Đã cập nhật hồ sơ." và hiện lại `/tai-khoan`.

**Luồng thay thế / ngoại lệ:**
- A1 — Đổi mật khẩu: người dùng nhập mật khẩu hiện tại, mật khẩu mới, nhập lại mật khẩu mới. Hệ thống lần lượt kiểm tra: hai mật khẩu mới khớp nhau → mật khẩu hiện tại đúng → mật khẩu mới đủ mạnh. Sau đó cập nhật và báo "Đã đổi mật khẩu." (`AccountController.php:37-49`, `AuthService.php:205-213`).
- A2 — Tạo mật khẩu: tài khoản chưa có mật khẩu (`password_hash` NULL, thường tạo qua Google) thì form không có ô "mật khẩu hiện tại" và không kiểm tra mật khẩu cũ.
- E1 — tại bước 3: "Họ tên phải từ 2 đến 100 ký tự."
- E2 — tại bước 3: "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0."
- E3 — ở A1: "Hai mật khẩu mới nhập không khớp."
- E4 — ở A1: "Mật khẩu hiện tại không đúng."
- E5 — ở A1/A2: mật khẩu mới yếu (thông báo như UC-1.1 E4).
- Mọi lỗi: quay lại `/tai-khoan` kèm thông báo.

**Quy tắc nghiệp vụ:**
- Không đổi được email.
- Đổi mật khẩu không đăng xuất các phiên khác và không ghi nhật ký.
- Nhập sai "mật khẩu hiện tại" không tính vào bộ đếm sai của UC-1.2.

**Dữ liệu:**
- `users`: đọc; sửa `full_name`, `phone`, `password_hash`.

**Giao diện & route** (qua `AuthMiddleware`, `config/routes.php:26-28`):
- Màn hình `account/index`.
- `GET /tai-khoan`, `POST /tai-khoan/ho-so`, `POST /tai-khoan/mat-khau`.

---

### UC-1.7 Đăng xuất (bổ sung)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng, Nhân viên quầy, Chủ tiệm / — |
| Mục tiêu | Kết thúc phiên trên thiết bị đang dùng. |
| Mức ưu tiên / Hiện trạng | P1 (thuộc F-02) / ✅ |
| Tiền điều kiện | Đang có phiên (route không bắt buộc đăng nhập). |
| Kích hoạt | Bấm "Đăng xuất" ở menu trang khách (`partials/header.php`) hoặc trang quản trị (`layouts/admin.php`). |
| Hậu điều kiện (thành công) | Phiên rỗng, mã phiên mới. Người dùng ở trang chủ với tư cách khách vãng lai. |
| Quan hệ | — |
| Luồng BA liên quan | F-02 |

**Luồng chính:**
1. Người dùng bấm "Đăng xuất". Trình duyệt gửi `POST /dang-xuat` kèm mã CSRF.
2. Hệ thống xoá toàn bộ `$_SESSION` và đổi mã phiên (`Auth.php:30-34`).
3. Hệ thống chuyển về `/`.

**Luồng thay thế / ngoại lệ:**
- E1 — tại bước 1: mã CSRF sai (ví dụ mở trang quá lâu): HTTP 419 như quy ước chung.

**Quy tắc nghiệp vụ:**
- Chỉ nhận `POST` có CSRF, để trang khác không đăng xuất hộ người dùng.
- Đăng xuất xoá cả dữ liệu khác trong session (giỏ khách vãng lai, mã giảm giá đang áp). Giỏ của thành viên nằm trong `cart_items` nên vẫn còn.
- Không có thông báo "đã đăng xuất". Không đăng xuất các thiết bị khác.

**Dữ liệu:** Chỉ session, không ghi CSDL.

**Giao diện & route:** `POST /dang-xuat` (`config/routes.php:16`), không có middleware.

---

## Gói 8 — Hệ thống và phân quyền

### UC-8.1 Quản lý nhân viên

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chủ tiệm / Người vận hành máy chủ (tạo chủ tiệm đầu tiên bằng dòng lệnh) |
| Mục tiêu | Tạo, sửa, khoá/mở khoá, đặt lại mật khẩu, xoá và gán vai trò cho tài khoản nhân viên và chủ tiệm. |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Đăng nhập với vai trò `owner`. Chủ tiệm đầu tiên được tạo bằng `php database/create_owner.php <email> "<Họ tên>"`. |
| Kích hoạt | Chủ tiệm vào menu "Nhân viên". |
| Hậu điều kiện (thành công) | `users` + `staff_profiles` thay đổi. Có một dòng `activity_logs` tương ứng. Thay đổi về khoá hoặc vai trò có hiệu lực từ request kế tiếp của người bị đổi. |
| Quan hệ | «include» Ghi nhật ký (UC-8.6). Liên quan UC-8.2 (danh sách vai trò). |
| Luồng BA liên quan | F-22, R-14, R-24 |

**Luồng chính (thêm nhân viên):**
1. Chủ tiệm mở `/admin/nhan-vien`. Hệ thống liệt kê tài khoản `staff`/`owner`: chủ tiệm trước, rồi theo tên. Dòng của chính mình có nhãn "Bạn".
2. Chủ tiệm bấm thêm, hệ thống mở `/admin/nhan-vien/them`.
3. Chủ tiệm nhập họ tên, email, số điện thoại (tuỳ chọn), vai trò (Nhân viên / Chủ tiệm), chức vụ, lương theo giờ, ngày vào làm, mật khẩu ban đầu.
4. Hệ thống kiểm tra dữ liệu (`AdminStaffService.php:182-194`) và kiểm tra email chưa có tài khoản nào dùng.
5. Hệ thống kiểm tra mật khẩu đủ mạnh.
6. Hệ thống tạo `users` (email coi như đã xác minh, hạng thấp nhất) và `staff_profiles` trong cùng một giao dịch.
7. Hệ thống ghi nhật ký `staff.create`.
8. Hệ thống báo "Đã tạo tài khoản. Hãy gửi email và mật khẩu ban đầu cho nhân viên." và về danh sách.

**Luồng thay thế / ngoại lệ:**
- A1 — Sửa (`/admin/nhan-vien/{id}/sua`): kiểm tra như bước 4 (email không trùng với tài khoản khác), cập nhật `users` và `staff_profiles`, ghi `staff.update`. Nếu đổi vai trò thì nhật ký ghi thêm "cũ -> mới". Báo "Đã lưu thông tin nhân viên."
- A2 — Khoá / mở khoá (`POST …/khoa`, `locked=1` là khoá): đổi `status`, ghi `staff.lock` / `staff.unlock`, báo "Đã khoá tài khoản X." / "Đã mở khoá tài khoản X." Trạng thái không đổi thì không ghi nhật ký. Ở request kế tiếp, người bị khoá bị `AuthMiddleware` đăng xuất.
- A3 — Đặt lại mật khẩu (`POST …/mat-khau`, có hộp xác nhận): kiểm tra hai ô khớp nhau và mật khẩu đủ mạnh, cập nhật, ghi `staff.reset_password`. Báo "Đã đặt mật khẩu mới. Hãy báo mật khẩu này cho nhân viên."
- A4 — Xoá (`POST …/xoa`, có hộp xác nhận): chỉ xoá được tài khoản **chưa có dấu vết công việc**. Ghi `staff.delete`, báo "Đã xoá tài khoản nhân viên."
- A5 — Chủ tiệm mất mật khẩu: chạy lại `create_owner.php` với cùng email. Lệnh đặt mật khẩu ngẫu nhiên 14 ký tự (in ra một lần) và ghi `owner.cli`.
- E1 — tại bước 4: "Họ tên phải từ 2 đến 100 ký tự.", "Email không hợp lệ.", "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.", "Vai trò không hợp lệ.", "Chức vụ tối đa 100 ký tự.", lỗi lương theo giờ (0–10.000.000) hoặc lỗi ngày vào làm.
- E2 — tại bước 4: "Email này đã có tài khoản. Hãy dùng email khác." (khi sửa: "Email này đã có tài khoản khác sử dụng.")
- E3 — tại bước 5 hoặc ở A3: mật khẩu yếu; ở A3 còn có "Hai mật khẩu nhập không khớp."
- E4 — ở A1: tự hạ quyền của mình: "Bạn không thể tự hạ quyền của chính mình."
- E5 — ở A2: "Bạn không thể tự khoá tài khoản của chính mình."
- E6 — ở A4: "Bạn không thể tự xoá tài khoản của chính mình."
- E7 — ở A1/A2/A4: hạ quyền, khoá hoặc xoá chủ tiệm đang hoạt động cuối cùng: "Đây là chủ tiệm đang hoạt động duy nhất. Hãy tạo thêm một chủ tiệm khác trước." (`AdminStaffService.php:174-179`). Đây là lớp bảo vệ dự phòng. Người thao tác luôn là một chủ tiệm đang hoạt động, và tự thao tác lên mình đã bị E4–E6 chặn trước, nên qua giao diện thường khó gặp lỗi này (chưa kiểm chứng bằng chạy thử).
- E8 — ở A4: tài khoản đã có lịch sử: "Tài khoản "X" đã có lịch sử thao tác hoặc đơn hàng nên không thể xoá. Hãy khoá tài khoản thay vì xoá."
- E9 — `id` không phải nhân viên/chủ tiệm: trang 404 khi mở form sửa; với thao tác POST thì báo "Tài khoản nhân viên không tồn tại."

**Quy tắc nghiệp vụ:**
- Vai trò gán được trong màn hình này chỉ có `staff` và `owner` (`StaffMember::ROLES`).
- Hai luật tự bảo vệ: (1) không tự khoá, tự hạ quyền, tự xoá chính mình; (2) luôn còn ít nhất 1 chủ tiệm `active`.
- "Dấu vết công việc" = tổng số dòng trong `activity_logs`, `orders` (`staff_id` hoặc `user_id`), `order_status_history`, `payments.confirmed_by`, `purchase_orders`, `stock_counts`, `stock_movements`, `channel_daily_summaries.created_by`, `posts.author_id` (`AdminUserRepository.php:207-221`). Lớn hơn 0 thì không xoá được.
- Quyền được đọc lại từ CSDL ở mỗi request quản trị, nên khoá hoặc hạ quyền có hiệu lực ngay (`AdminMiddleware.php`).
- Đặt lại mật khẩu không gửi email. Chủ tiệm tự báo mật khẩu cho nhân viên.

**Dữ liệu:**
- `users`: đọc; thêm; sửa `full_name`, `email`, `phone`, `role`, `status`, `password_hash`; xoá.
- `staff_profiles`: thêm/sửa (`position`, `hourly_wage`, `hired_at`). Xoá theo `ON DELETE CASCADE`.
- `activity_logs`: thêm. Các bảng dấu vết công việc nêu trên: đọc (đếm).

**Giao diện & route** (đều `$adminOwner`, `config/routes.php:119-126`):
- Màn hình `admin/staff/index`, `admin/staff/form`.
- `GET /admin/nhan-vien`; `GET|POST /admin/nhan-vien/them`; `GET|POST /admin/nhan-vien/{id}/sua`.
- `POST /admin/nhan-vien/{id}/khoa`, `/mat-khau`, `/xoa`.

**Việc còn thiếu so với yêu cầu nhóm:**
- Không nâng được một tài khoản khách đã đăng ký thành nhân viên: email đã có tài khoản thì bị E2 chặn. Chỉ lệnh `create_owner.php` nâng được, và chỉ nâng thành chủ tiệm.
- Đặt lại mật khẩu không đăng xuất phiên đang mở của nhân viên.

---

### UC-8.2 Thêm role ❓

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chủ tiệm / — |
| Mục tiêu | Có thêm vai trò ngoài 3 vai trò cố định (ví dụ Người giao hàng ở UC-4.6). |
| Mức ưu tiên / Hiện trạng | P3 (tuỳ quyết định 4.6, theo F-13) / ❓ |
| Tiền điều kiện | Nhóm chốt câu hỏi IV.4 trong note.md. |
| Kích hoạt | — |
| Hậu điều kiện (thành công) | Tuỳ phương án. |
| Quan hệ | Liên quan UC-8.1, UC-4.6. |
| Luồng BA liên quan | F-13, F-22, R-24 |

**Hiện trạng code:** `users.role ENUM('customer','staff','owner')` (`database/schema.sql:28`). Quyền gắn cứng theo vai trò trong `config/routes.php` (`$adminAll`, `$adminOwner`) và menu `layouts/admin.php`. Không có bảng vai trò hay bảng quyền.

**Các phương án (chưa chốt):**

| Phương án | Nội dung | Ảnh hưởng | Nguồn |
|---|---|---|---|
| PA1 — Gộp vào UC-8.1 | Giữ 3 vai trò. "Thêm role" chỉ là chọn vai trò khi tạo hoặc sửa nhân viên (đã có). | Không phải code thêm. Sơ đồ bỏ UC-8.2, hoặc vẽ thành bước của UC-8.1. | `main` |
| PA2 — Thêm một vai trò cố định `shipper` | Đổi ENUM thành 4 giá trị, thêm "Nhân viên giao hàng" vào `StaffMember::ROLES`, nhóm route `$shipperOnly` cho `/giao-hang`. Người giao chỉ thấy đơn được phân công. Đăng nhập xong thì vào thẳng `/giao-hang`. | Phải làm cùng UC-4.6 (phân công, giao thất bại, bàn giao COD). | Có sẵn ở `btl/php-thuan`: `database/migrations/002_shipper_cod_handover.sql`, `app/Models/StaffMember.php`, `config/routes.php` (khối "Nhân viên giao hàng"), `app/Controllers/AuthController.php` |
| PA3 — Vai trò động | Thêm bảng `roles`, `permissions`, `role_permissions`. Chủ tiệm tự tạo vai trò và tick quyền. Middleware kiểm tra theo mã quyền thay vì tên vai trò. | Viết lại toàn bộ phân quyền. Không cần cho quy mô một tiệm. | Đề xuất, chưa có code |

**Luồng chính (Đề xuất, nếu chọn PA2):**
1. Chủ tiệm mở form thêm hoặc sửa nhân viên (UC-8.1).
2. Hệ thống hiện thêm lựa chọn "Nhân viên giao hàng".
3. Chủ tiệm chọn rồi lưu. Hệ thống lưu `role='shipper'` và ghi `staff.create` hoặc `staff.update`.
4. Người giao đăng nhập (UC-1.2). Hệ thống chuyển tới `/giao-hang`. Vào các trang `/admin/...` thì bị 403.

**Quy tắc nghiệp vụ (Đề xuất):** Áp dụng nguyên hai luật tự bảo vệ của UC-8.1. `shipper` không được vào `$adminAll`.

**Dữ liệu (Đề xuất PA2):** `users.role` (sửa ENUM). `orders.shipper_id`, `orders.failed_reason`, bảng `cod_handovers` (thuộc UC-4.6).

**Giao diện & route (Đề xuất PA2):** `GET /giao-hang`, `POST /giao-hang/{id}/bat-dau|da-giao|that-bai` với `AdminMiddleware('shipper')`.

**Việc còn thiếu so với yêu cầu nhóm:** Cần nhóm chọn PA1, PA2 hoặc PA3.

---

### UC-8.3 Quản lý khách hàng (bổ sung)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chủ tiệm / — |
| Mục tiêu | Tìm, xem thông tin, khoá hoặc mở khoá tài khoản khách. |
| Mức ưu tiên / Hiện trạng | P2 (theo R-24) / ✅ |
| Tiền điều kiện | Đăng nhập với vai trò `owner`. |
| Kích hoạt | Chủ tiệm vào menu "Khách hàng". |
| Hậu điều kiện (thành công) | `users.status` của khách đổi. Có nhật ký `customer.lock` / `customer.unlock`. |
| Quan hệ | «include» Ghi nhật ký (UC-8.6). Khoá ở đây làm UC-1.2, UC-1.3, UC-1.4 từ chối tài khoản. |
| Luồng BA liên quan | R-24 (BA không có luồng F riêng) |

**Luồng chính:**
1. Chủ tiệm mở `/admin/khach-hang`.
2. Hệ thống liệt kê tài khoản `customer`, mới đăng ký trước, 20 dòng mỗi trang.
3. Chủ tiệm nhập từ khoá (`q`, tối đa 100 ký tự; tìm theo họ tên, email, số điện thoại) và/hoặc lọc trạng thái (`trang-thai` = `active` | `locked`).
4. Hệ thống lọc và phân trang (`trang`).
5. Chủ tiệm mở `/admin/khach-hang/{id}`. Hệ thống hiện thông tin tài khoản, hạng, điểm, tổng chi tiêu, số đơn, có liên kết Google không, và danh sách địa chỉ nhận hàng.
6. Chủ tiệm bấm "Khoá" và xác nhận ("Khách sẽ không đăng nhập được cho tới khi bạn mở khoá.").
7. Hệ thống đặt `status='locked'` và ghi `customer.lock`.
8. Hệ thống báo "Đã khoá tài khoản X." và quay lại trang trước (danh sách hoặc chi tiết).

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 6: mở khoá (`locked=0`): đặt `active`, ghi `customer.unlock`, báo "Đã mở khoá tài khoản X."
- A2 — tại bước 7: trạng thái không đổi thì không ghi CSDL và không ghi nhật ký, vẫn báo thành công.
- A3 — tại bước 4: số trang vượt phạm vi thì kẹp về trang 1 hoặc trang cuối. Trạng thái lọc lạ thì bỏ qua.
- E1 — tại bước 5: `id` không phải khách: trang 404 "Không tìm thấy".
- E2 — tại bước 7: "Khách hàng không tồn tại."

**Quy tắc nghiệp vụ:**
- Khoá không xoá dữ liệu: đơn hàng, điểm, địa chỉ vẫn giữ nguyên.
- Khách bị khoá: không đăng nhập được (UC-1.2 E4, UC-1.3 E7), không nhận mã quên mật khẩu (UC-1.4 A1). Phiên đang mở bị đăng xuất khi khách vào trang cần đăng nhập.
- Màn hình này chỉ đụng tới vai trò `customer`. Không sửa được thông tin khách, không xoá được tài khoản khách.

**Dữ liệu:**
- `users`: đọc; sửa `status`.
- `membership_tiers`, `orders` (đếm), `addresses`, `delivery_zones`, `user_identities`: đọc.
- `activity_logs`: thêm.

**Giao diện & route** (`$adminOwner`, `config/routes.php:107-109`):
- Màn hình `admin/customers/index`, `admin/customers/show`.
- `GET /admin/khach-hang`, `GET /admin/khach-hang/{id}`, `POST /admin/khach-hang/{id}/khoa`.

**Việc còn thiếu so với yêu cầu nhóm:** Không có. UC-7.3 (tặng mã riêng cho khách) có thể bắt đầu từ màn hình chi tiết khách này (đề xuất).

---

### UC-8.4 Cấu hình tiệm (bổ sung)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chủ tiệm / — |
| Mục tiêu | Chỉnh thông tin tiệm, giờ nhận đơn, thanh toán, tích điểm, mã QR, liên hệ, hoá đơn in, khu vực giao và kênh bán, không cần sửa code. |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Đăng nhập với vai trò `owner`. |
| Kích hoạt | Chủ tiệm vào menu "Cấu hình". |
| Hậu điều kiện (thành công) | Bảng `settings`, `delivery_zones` hoặc `sales_channels` được cập nhật. Có nhật ký ghi rõ khoá nào đã đổi. |
| Quan hệ | «include» Ghi nhật ký (UC-8.6). Dữ liệu được dùng ở UC-1.5, UC-2.3, UC-2.5, UC-4.3, UC-4.5. |
| Luồng BA liên quan | F-25, F-10, F-17, F-20, R-12, R-18, R-22 |

**Luồng chính (thông tin cửa hàng):**
1. Chủ tiệm mở `/admin/cau-hinh`. Hệ thống hiện các mục: Thông tin cửa hàng; "Chuyển khoản ngân hàng (VietQR)"; Tích điểm; "Quét mã QR của tiệm (MoMo)"; Liên hệ và mạng xã hội; Hoá đơn in; Khu vực giao hàng; Kênh bán.
2. Chủ tiệm sửa form chung (tên, điện thoại, email, địa chỉ tiệm, giờ mở/đóng, tài khoản ngân hàng, thời gian chờ chuyển khoản, số tiền cho mỗi điểm) rồi lưu.
3. Hệ thống kiểm tra toàn bộ (`AdminSettingsService.php:63-131`).
4. Hệ thống so với giá trị hiện tại. Không có gì đổi thì dừng (vẫn báo thành công).
5. Hệ thống ghi các khoá đã đổi trong một giao dịch, rồi ghi nhật ký `settings.update` "Đã đổi: <danh sách khoá>".
6. Hệ thống báo "Đã lưu cấu hình."

**Luồng thay thế / ngoại lệ:**
- A1 — Mã QR (`POST /admin/cau-hinh/ma-qr`): tiêu đề ≤ 60 ký tự, chú thích ≤ 120 ký tự. Có thể tải ảnh mới hoặc đánh dấu gỡ ảnh. Đổi ảnh thì xoá ảnh cũ. Báo "Đã lưu mã QR nhận tiền."
- A2 — Liên hệ (`POST /admin/cau-hinh/lien-he`): số thứ hai, link nhúng Google Maps, Facebook/Instagram/TikTok. Báo "Đã lưu thông tin liên hệ."
- A3 — Hoá đơn (`POST /admin/cau-hinh/hoa-don`): tên tiệm trên hoá đơn 2–60 ký tự, số điện thoại ≤ 60, lời chào ≤ 150. Báo "Đã lưu thông tin hoá đơn."
- A4 — Thêm hoặc sửa khu vực: tên 2–100 ký tự, không trùng tên; phí 0–1.000.000đ; bật/tắt. Ghi `zone.create` / `zone.update`. Báo "Đã thêm khu vực giao hàng." / "Đã lưu khu vực giao hàng."
- A5 — Xoá khu vực: khu vực đang có đơn hàng hoặc địa chỉ khách dùng thì chỉ chuyển sang ngừng giao (`zone.deactivate`), báo "Khu vực đang có đơn hàng hoặc địa chỉ của khách sử dụng nên không xoá được. Đã chuyển sang ngừng giao." Không có ai dùng thì xoá (`zone.delete`), báo "Đã xoá khu vực giao hàng."
- A6 — Sửa kênh bán: chỉ sửa tên (2–100 ký tự), % phí sàn (0–100, tối đa 2 chữ số thập phân) và bật/tắt. Mã kênh và loại kênh cố định. Ghi `channel.update`. Báo "Đã lưu kênh bán."
- E1 — tại bước 3: "Tên cửa hàng phải từ 2 đến 100 ký tự."; "Số điện thoại cửa hàng phải gồm 10-11 chữ số và bắt đầu bằng số 0."; "Email không hợp lệ."
- E2 — tại bước 3: "Vui lòng nhập đủ giờ mở cửa và giờ đóng cửa."; "Giờ mở cửa và giờ đóng cửa không được trùng nhau."
- E3 — tại bước 3: ngân hàng nhập thiếu: "Thông tin tài khoản ngân hàng phải nhập đủ cả 4 ô, hoặc để trống cả 4 ô để tắt thanh toán QR."; BIN sai: "Mã BIN ngân hàng phải gồm đúng 6 chữ số (ví dụ MB Bank: 970422)."; số tài khoản sai: "Số tài khoản chỉ gồm chữ số (6-19 số)."; tên chủ tài khoản có dấu: "Tên chủ tài khoản phải viết HOA KHÔNG DẤU, …"
- E4 — tại bước 3: thời gian chờ chuyển khoản ngoài 5–60 phút: "Thời gian chờ chuyển khoản (phút) phải từ 5 đến 60."
- E5 — tại bước 3: "Số tiền cho mỗi điểm phải là 0 (tắt tích điểm) hoặc từ 1.000đ trở lên."
- E6 — ở A2: số thứ hai, link bản đồ hoặc link mạng xã hội sai dạng (ví dụ "Địa chỉ Facebook phải bắt đầu bằng https:// và thuộc facebook.com.").
- E7 — ở A4/A5/A6: "Đã có khu vực tên "X"."; "Khu vực giao hàng không tồn tại hoặc đã bị xoá."; "Kênh bán không tồn tại."; "Phí sàn phải là số từ 0 đến 100 (%), tối đa 2 chữ số thập phân."
- Mọi lỗi: quay lại `/admin/cau-hinh` (đúng mục, ví dụ `#khu-vuc`).

**Quy tắc nghiệp vụ:**
- Mọi khoá cấu hình và giá trị mặc định nằm ở `Settings::DEFAULTS` (`app/Services/Settings.php:12-44`). Khoá chưa lưu trong CSDL thì dùng giá trị mặc định.
- Giờ đóng nhỏ hơn giờ mở nghĩa là mở qua nửa đêm (mặc định 10:30–04:00).
- Để trống cả 4 ô ngân hàng thì tắt thanh toán VietQR.
- `loyalty_spend_per_point` = 0 thì tắt tích điểm. Mặc định 10.000đ/điểm.
- Chỉ ghi khoá thật sự thay đổi. Mỗi lần lưu ghi một dòng nhật ký.

**Dữ liệu:**
- `settings` (`key`, `value`): đọc, thêm/sửa.
- `delivery_zones`: đọc, thêm, sửa (`name`, `shipping_fee`, `is_active`), xoá.
- `sales_channels`: đọc, sửa (`name`, `commission_rate`, `is_active`).
- `orders`, `addresses`: đọc (đếm số chỗ dùng khu vực).
- File ảnh QR (`ImageStorage`, thư mục `payment`). `activity_logs`: thêm.

**Giao diện & route** (`$adminOwner`, `config/routes.php:129-136, 216`):
- Màn hình `admin/settings/index` (một trang, nhiều mục).
- `GET|POST /admin/cau-hinh`.
- `POST /admin/cau-hinh/ma-qr`, `/hoa-don`, `/lien-he`.
- `POST /admin/cau-hinh/khu-vuc/them`, `/khu-vuc/{id}/sua`, `/khu-vuc/{id}/xoa`.
- `POST /admin/cau-hinh/kenh-ban/{id}/sua`.

---

### UC-8.5 Thống kê doanh thu (bổ sung)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chủ tiệm / — |
| Mục tiêu | Xem doanh thu, số đơn, phí sàn, món bán chạy, tỉ lệ huỷ và lãi gộp ước tính trong một khoảng ngày. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | Đăng nhập với vai trò `owner`. |
| Kích hoạt | Chủ tiệm vào menu "Thống kê". |
| Hậu điều kiện (thành công) | Chỉ đọc, không đổi dữ liệu. |
| Quan hệ | Dùng dữ liệu của UC-4.1 (đơn hoàn tất), UC-4.5 (tổng kết sàn), UC-5.4 (định mức để tính giá vốn). |
| Luồng BA liên quan | F-26, F-20, R-22 |

**Luồng chính:**
1. Chủ tiệm mở `/admin/thong-ke`.
2. Hệ thống lấy mặc định 30 ngày gần nhất, tính đến hôm nay.
3. Hệ thống lập bảng ngày × kênh. Kênh của tiệm (web, tại quầy) lấy từ đơn `completed`. Kênh sàn lấy từ tổng kết ngày nếu có; ngày chưa có tổng kết thì cộng các đơn sàn hoàn tất được ghi chi tiết (`AdminStatsRepository::dailyByChannel`).
4. Hệ thống tính: tổng đơn, doanh thu, phí sàn, thực thu (doanh thu − phí), giá trị đơn trung bình; theo kênh; theo phương thức thanh toán (toàn bộ doanh thu sàn gộp thành "Thanh toán qua sàn"); 10 món bán chạy theo số lượng và 10 món theo doanh thu; số đơn huỷ và tỉ lệ huỷ; giá vốn và lãi gộp ước tính.
5. Hệ thống hiện màn hình "Thống kê" với các khối: doanh thu theo ngày chia theo kênh, theo kênh bán, theo phương thức thanh toán, món bán chạy, giá vốn và lãi gộp.
6. Chủ tiệm chọn "từ ngày" (`tu`) và "đến ngày" (`den`) rồi xem lại. Hệ thống quay lại bước 3.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 6: ngày sai dạng, hoặc năm ngoài 2020–2100, thì dùng mặc định. "Từ" lớn hơn "đến" thì tự đổi chỗ. Khoảng dài hơn 366 ngày thì cắt bớt từ phía đầu (`AdminStatsService.php:150-160`).
- A2 — tại bước 5: không có dữ liệu (`hasData` = false) thì hiện trạng thái trống.
- E1 — nhân viên (`staff`) mở trang: HTTP 403.

**Quy tắc nghiệp vụ:**
- Chỉ tính đơn `status='completed'`. Ngày tính theo lúc đặt đơn (`orders.created_at`).
- Chống đếm trùng: mỗi (sàn, ngày) chỉ lấy một nguồn, ưu tiên tổng kết ngày.
- Tỉ lệ huỷ = số đơn `cancelled` / số đơn được ghi trong hệ thống (mọi trạng thái), làm tròn 1 chữ số thập phân.
- Món bán chạy chỉ tính từ đơn ghi chi tiết (tổng kết sàn không có danh sách món).
- Hằng số: `DEFAULT_DAYS = 30`, `MAX_DAYS = 366`, `TOP_LIMIT = 10` (`AdminStatsService.php:13-15`).

**Dữ liệu (chỉ đọc):** `orders`, `order_items`, `sales_channels`, `channel_daily_summaries`. Giá vốn đọc qua `InventoryService::costSummary` (`product_ingredients`, `ingredients`).

**Giao diện & route:**
- Màn hình `admin/stats/index`.
- `GET /admin/thong-ke?tu=YYYY-MM-DD&den=YYYY-MM-DD`, `$adminOwner` (`config/routes.php:160`).

**Việc còn thiếu so với yêu cầu nhóm:** BA F-26 có nêu chỉ số "khách mới" và "số đơn theo trạng thái". Code chưa có chỉ số khách mới. Số đơn theo trạng thái chỉ được dùng để tính tỉ lệ huỷ. Không có xuất file (Excel/CSV).

---

### UC-8.6 Xem nhật ký thao tác (bổ sung)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chủ tiệm / — |
| Mục tiêu | Biết ai đã làm gì, với đối tượng nào, lúc nào, từ IP nào trong trang quản trị. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | Đăng nhập với vai trò `owner`. |
| Kích hoạt | Chủ tiệm vào menu "Nhật ký". |
| Hậu điều kiện (thành công) | Chỉ đọc. |
| Quan hệ | Được «include» bởi mọi thao tác ghi trong quản trị (UC-8.1, 8.3, 8.4, 8.7, 4.x, 5.x, 6.x, 7.x). |
| Luồng BA liên quan | F-28 |

**Luồng chính:**
1. Chủ tiệm mở `/admin/nhat-ky`.
2. Hệ thống lấy 30 dòng mới nhất (sắp theo `id` giảm dần) kèm tên người làm.
3. Hệ thống hiện mỗi dòng: thời điểm, người làm, nhãn thao tác tiếng Việt (ví dụ `staff.lock` → "Khoá nhân viên"), đối tượng, chi tiết, IP.
4. Chủ tiệm chọn bộ lọc: người làm (`nguoi`), từ ngày (`tu`), đến ngày (`den`).
5. Hệ thống lọc, đếm tổng và phân trang (`trang`).

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 4: `nguoi` không có trong danh sách người làm, hoặc ngày sai dạng, thì bỏ qua bộ lọc đó.
- A2 — tại bước 3: mã thao tác chưa có nhãn thì hiện nguyên mã. Dòng không có người làm (`user_id` NULL, ví dụ chạy lệnh) hiện trống tên.
- E1 — nhân viên mở trang: HTTP 403.

**Quy tắc nghiệp vụ (ghi nhật ký):**
- `ActivityLog::record()` chỉ được gọi sau khi thao tác chính đã thành công. Ghi nhật ký lỗi thì chỉ ghi `error_log`, không làm hỏng thao tác (`ActivityLog.php:97-111`).
- Cắt độ dài: `action` ≤ 50, `entity` ≤ 50, `detail` ≤ 500 ký tự. IP = `REMOTE_ADDR`, hoặc `cli` khi chạy bằng dòng lệnh.
- Danh sách người làm để lọc = mọi tài khoản `staff`/`owner` và mọi người đã có dòng nhật ký (`ActivityLogRepository.php:45-52`).
- Có 70 mã thao tác có nhãn (`ActivityLog::ACTIONS`). Thao tác phía khách (đăng nhập, đổi mật khẩu, sổ địa chỉ) không được ghi.
- Không có chức năng sửa hay xoá nhật ký trên giao diện. Xoá người dùng thì `user_id` thành NULL (`ON DELETE SET NULL`).

**Dữ liệu:** `activity_logs`: thêm (từ các UC khác), đọc. `users`: đọc (`full_name`).

**Giao diện & route:**
- Màn hình `admin/logs/index`.
- `GET /admin/nhat-ky?nguoi=&tu=&den=&trang=`, `$adminOwner` (`config/routes.php:163`).

---

### UC-8.7 Sao lưu, khôi phục CSDL (bổ sung)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Người vận hành máy chủ (chủ tiệm hoặc người quản trị hosting, chạy lệnh) / Bộ lập lịch của hệ điều hành (cron), nếu có |
| Mục tiêu | Tạo bản sao toàn bộ CSDL và khôi phục khi có sự cố. |
| Mức ưu tiên / Hiện trạng | P1 (sao lưu), P2 (khôi phục) / ✅ |
| Tiền điều kiện | Có quyền chạy `php` trên máy chủ. Thư mục `storage/backups/` ghi được. |
| Kích hoạt | Chạy `php bin/db-backup.php` (bằng tay hoặc theo lịch) hoặc `php bin/db-restore.php`. |
| Hậu điều kiện (thành công) | Sao lưu: có file `<csdl>-YYYYMMDD-HHMMSS.sql.gz` mới, chỉ giữ 10 bản mới nhất. Khôi phục: các bảng trong file được tạo lại đúng như lúc sao lưu, và có một bản sao lưu an toàn của hiện trạng trước đó. |
| Quan hệ | «include» Ghi nhật ký (`backup.create`, `backup.restore`, UC-8.6). Khôi phục «include» Sao lưu (tự sao lưu hiện trạng trước). |
| Luồng BA liên quan | F-29 |

**Luồng chính (sao lưu):**
1. Người vận hành chạy `php bin/db-backup.php`.
2. Hệ thống từ chối nếu không chạy bằng dòng lệnh (gọi qua web thì trả 404).
3. Hệ thống tạo tên file theo tên CSDL và thời điểm, rồi ghi vào file tạm `.part` (nén gzip mức 6).
4. Hệ thống mở giao dịch `WITH CONSISTENT SNAPSHOT`. Với mỗi bảng thật, hệ thống ghi `DROP TABLE IF EXISTS`, `CREATE TABLE` và các lệnh `INSERT` (mỗi lệnh tối đa 200 dòng hoặc 256 KB), đọc dữ liệu từng dòng.
5. Hệ thống đổi tên `.part` thành file chính thức.
6. Hệ thống xoá các bản cũ hơn bản thứ 10 (sắp theo ngày giờ trong tên file).
7. Hệ thống ghi nhật ký `backup.create` (tên file, dung lượng) và in "Đã sao lưu: storage/backups/<tên>".

**Luồng chính (khôi phục):**
1. Người vận hành chạy `php bin/db-restore.php`. Hệ thống liệt kê các bản sao lưu: tên, dung lượng, thời điểm, mới nhất trước.
2. Người vận hành chạy `php bin/db-restore.php <tên file>` (chạy thử).
3. Hệ thống kiểm tra tên file đúng mẫu `^[A-Za-z0-9_]+-\d{8}-\d{6}\.sql\.gz$` và file có trong `storage/backups/`.
4. Hệ thống đọc file, kiểm tra dòng đầu có chữ ký `-- tav-db-backup v1`, rồi in số bảng, số lệnh nạp dữ liệu và danh sách bảng sẽ bị xoá rồi tạo lại. Chưa sửa CSDL.
5. Người vận hành chạy lại với `--apply`.
6. Hệ thống chép file nguồn ra thư mục tạm (để không bị xoá ở bước 7).
7. Hệ thống tự sao lưu hiện trạng (như luồng sao lưu) và in tên bản an toàn.
8. Hệ thống chạy lần lượt từng câu lệnh trong file, cuối cùng luôn bật lại `FOREIGN_KEY_CHECKS`.
9. Hệ thống ghi nhật ký `backup.restore`, in số câu lệnh đã chạy và lệnh để quay lại bản an toàn.

**Luồng thay thế / ngoại lệ:**
- A1 — khôi phục bước 1: chưa có bản nào: "Chưa có bản sao lưu nào trong storage/backups/. Tạo bằng: php bin/db-backup.php"
- E1 — sao lưu bước 3–5: không tạo được thư mục hoặc file, hay lỗi giữa chừng. Hệ thống xoá file `.part`, in "Sao lưu thất bại: <lỗi>" và thoát với mã 1.
- E2 — khôi phục bước 3: "Không tìm thấy bản sao lưu "<tên>" trong storage/backups/."
- E3 — khôi phục bước 4: "Lỗi: File không phải bản sao lưu do bin/db-backup.php tạo ra." hoặc "Lỗi: File sao lưu bị cắt cụt: câu lệnh cuối không kết thúc bằng dấu ;"
- E4 — khôi phục bước 8: lỗi giữa chừng: "Khôi phục thất bại giữa chừng: …" kèm hướng dẫn chạy lại với bản an toàn. CSDL có thể đang dở dang, vì `DROP`/`CREATE` của MySQL tự commit.

**Quy tắc nghiệp vụ:**
- Giữ 10 bản (`DatabaseBackupService::KEEP`).
- File nằm ngoài `public/`, không đưa lên Git.
- Viết bằng PDO, không gọi `mysqldump`. File là SQL thường, nhập được bằng phpMyAdmin.
- Khôi phục mặc định là chạy thử. Phải có `--apply` mới ghi đè.
- Chỉ sao lưu CSDL, **không** sao lưu ảnh tải lên.

**Dữ liệu:** Đọc mọi bảng thật (`SHOW FULL TABLES`). Khi khôi phục: xoá và tạo lại các bảng có trong file. `activity_logs`: thêm.

**Giao diện & route:** Không có giao diện web. Chỉ có lệnh `bin/db-backup.php`, `bin/db-restore.php`. Lịch chạy do người vận hành tự đặt (cron).

**Việc còn thiếu so với yêu cầu nhóm:**
- BA F-29 đề xuất sao lưu cả ảnh tải lên: chưa có.
- Chưa có giao diện cho chủ tiệm. Nhánh `btl/php-thuan` có trang `/admin/sao-luu` (tạo bản sao, tải về; `app/Controllers/Admin/BackupController.php`, `app/Services/BackupService.php`, `bin/backup.php`), nhưng nhánh đó đã bỏ `DatabaseBackupService` và lệnh khôi phục.

---

---

User story và tiêu chí chấp nhận của các use case trong file này: xem `../../2-trien-khai/1-user-story/01-tai-khoan-he-thong.md`.
