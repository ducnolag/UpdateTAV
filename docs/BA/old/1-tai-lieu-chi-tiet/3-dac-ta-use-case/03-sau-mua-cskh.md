# Đặc tả use case — Gói 3 Sau mua hàng và Gói 7 Chăm sóc khách hàng

Cập nhật: 01/12/2026 · Đối chiếu code nhánh main

Phạm vi: 13 use case UC-3.1 đến UC-3.8 (khách sau khi mua) và UC-7.1 đến UC-7.5 (quán chăm sóc khách) trong `docs/BA/output/1-tai-lieu/2-quy-trinh-use-case/danh-sach-use-case.md`, mô tả đúng code đang chạy và đề xuất thiết kế cho phần chưa làm.

## Quy ước

- **Hiện trạng** lấy theo `note.md`: ✅ đã có · ⚠️ có một phần · ❌ chưa làm · ❓ cần nhóm làm rõ. UC ❌ ghi **[Đề xuất]**. UC ❓ chỉ nêu phương án, chưa chốt.
- **Mức ưu tiên**: P1/P2/P3 lấy từ mục V của `note.md` và bảng F-xx trong `docs/BA/02-luong-nghiep-vu.md`.
- **Tác nhân**: Khách hàng (đã đăng nhập, role `customer`), Khách vãng lai, Nhân viên quầy (role `staff`), Chủ tiệm (role `owner`), Hệ thống, Hệ thống ngoài (Gmail SMTP, SePay).
- **Middleware**: `Auth` = `AuthMiddleware` (chưa đăng nhập thì chuyển tới `/dang-nhap` rồi quay lại; tài khoản bị khoá thì đăng xuất). `Admin(owner,staff)` và `Admin(owner)` = `AdminMiddleware` với vai trò được phép (`config/routes.php:64-65`, `:226-228`). Mọi route POST đều kiểm tra mã CSRF (`app/Core/Router.php:21-43`).
- Thông báo sau thao tác dùng `flash()` rồi chuyển trang (mẫu PRG). Chữ trong ngoặc kép là thông báo đúng như code.
- Dẫn code dạng `file:dòng`, đường dẫn tính từ gốc dự án.
- `docs/BA/02`, `docs/BA/03` là tài liệu **đề xuất**. Chỗ khác code ghi rõ "BA đề xuất X, code đang làm Y".

## Bảng tổng hợp

| UC | Tên | Tác nhân chính | Hiện trạng | Ưu tiên |
|---|---|---|---|---|
| UC-3.1 | Xem đơn hàng đã mua | Khách hàng | ✅ | P1 |
| UC-3.2 | Theo dõi trạng thái đơn | Khách hàng | ✅ | P1 |
| UC-3.3 | Huỷ đơn, đặt lại đơn cũ | Khách hàng | ✅ | P1 |
| UC-3.4 | Đánh giá món đã mua | Khách hàng | ⚠️ | P1 |
| UC-3.5 | Xoá đánh giá (khách tự xoá) | Khách hàng | ❌ | P1 |
| UC-3.6 | Đổi điểm lấy mã giảm giá | Khách hàng | ✅ | P2 |
| UC-3.7 | Gửi liên hệ | Khách vãng lai, Khách hàng | ✅ | P2 |
| UC-3.8 | Xem tin tức, bình luận | Khách vãng lai, Khách hàng | ✅ | P2 |
| UC-7.1 | Xử lý liên hệ | Nhân viên, Chủ tiệm | ✅ | P2 |
| UC-7.2 | Gửi email CSKH | Nhân viên, Chủ tiệm | ❌ | P2 |
| UC-7.3 | Xử lý khách không hài lòng (tặng mã) | Chủ tiệm | ❌ | P2 |
| UC-7.4 | Xử lý đánh giá | Nhân viên, Chủ tiệm | ⚠️ | P2 |
| UC-7.5 | Xử lý sự cố | Nhân viên, Chủ tiệm | ❓ | P3 (tuỳ nhóm chốt) |

Trạng thái đơn dùng chung (`app/Models/Order.php:7-14`): `pending` Chờ xác nhận · `confirmed` Đã xác nhận · `preparing` Đang chuẩn bị · `shipping` Đang giao · `completed` Hoàn tất · `cancelled` Đã huỷ. Trạng thái thanh toán (`Order.php:25-29`): `unpaid` · `paid` · `refunded`.

---

## Gói 3 — Sau mua hàng

### UC-3.1 Xem đơn hàng đã mua

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Hệ thống |
| Mục tiêu | Khách xem danh sách đơn của mình và chi tiết một đơn. |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Khách đã đăng nhập, tài khoản không bị khoá. |
| Kích hoạt | Khách bấm "Đơn hàng" trong menu tài khoản (`app/Views/account/_nav.php:11`) hoặc nút "Đơn hàng của tôi" ở trang tài khoản (`app/Views/account/index.php:64`). |
| Hậu điều kiện (thành công) | Khách thấy danh sách hoặc chi tiết đơn. Đơn chuyển khoản quá hạn đã được hệ thống huỷ trước khi hiển thị. Không có dữ liệu nào khác bị đổi. |
| Quan hệ | «include» UC-3.2 (chi tiết đơn hiển thị dòng thời gian). «extend»: UC-3.3 (nút Huỷ / Đặt lại), UC-3.4 (nút Đánh giá khi đơn hoàn tất). |
| Luồng BA liên quan | F-14; R-25 |

**Luồng chính:**
1. Khách mở `/tai-khoan/don-hang`.
2. Hệ thống huỷ các đơn chuyển khoản của khách đã quá hạn thanh toán (`OrderService::expireOverduePayments`, `app/Services/OrderService.php:122`).
3. Hệ thống đếm đơn của khách, chia trang 10 đơn/trang (`OrderService.php:20`, `:120-140`), lấy đơn mới nhất trước (`ORDER BY o.id DESC`, `app/Repositories/OrderRepository.php:203`).
4. Hệ thống hiển thị mỗi đơn: mã đơn, trạng thái đơn, trạng thái thanh toán, tên các món (gộp bằng dấu phẩy), tổng số lượng, thời điểm đặt, tổng tiền.
5. Khách bấm một đơn.
6. Hệ thống kiểm tra mã đơn hợp lệ (chỉ chữ hoa và số, 6–20 ký tự) và đơn thuộc khách (`OrderService.php:73-86`). Nếu đơn chuyển khoản đã quá hạn thì huỷ rồi đọc lại.
7. Hệ thống hiển thị trang chi tiết: danh sách món (ảnh, tên, lựa chọn, ghi chú, đơn giá × số lượng), bảng tiền, địa chỉ nhận, phương thức và trạng thái thanh toán, số điểm được cộng (nếu có), dòng thời gian (UC-3.2), các nút thao tác (UC-3.3, UC-3.4).

**Luồng thay thế / ngoại lệ:**
- A1 (tại bước 3): Khách chưa có đơn nào → trang hiện danh sách rỗng.
- A2 (tại bước 3): Tham số `page` vượt số trang → hệ thống kẹp về trang hợp lệ gần nhất (`OrderService.php:126`).
- A3 (tại bước 7): Đơn chuyển khoản còn chờ tiền → hiện thêm khối thanh toán (mã QR, đếm ngược, nút "Tôi đã chuyển khoản") thuộc UC-2.5.
- E1 (tại bước 6): Mã sai dạng, đơn không tồn tại hoặc là đơn của người khác → trả trang 404 giống nhau, không lộ mã đơn nào có thật (`app/Controllers/OrderController.php:147-152`).
- E2 (tại bước 1): Chưa đăng nhập → chuyển `/dang-nhap`, đăng nhập xong quay lại.

**Quy tắc nghiệp vụ:**
- Đơn của người khác coi như không tồn tại (R-25).
- 10 đơn mỗi trang (`OrderService::PER_PAGE`).
- Đơn tại quầy/đơn sàn có `user_id = NULL` nên không xuất hiện ở đây.
- Danh sách không có bộ lọc theo trạng thái.

**Dữ liệu:** Đọc `orders` (theo `user_id`), `order_items` (`product_name`, `options_text`, `note`, `unit_price`, `quantity`), `order_status_history`, `payments`. Có thể ghi `payments.status = 'expired'`, `orders.status = 'cancelled'` khi hết hạn thanh toán (UC-2.5).

**Giao diện & route:**
- Danh sách: `GET /tai-khoan/don-hang` → `OrderController::index`, view `app/Views/orders/index.php`, middleware `Auth` (`config/routes.php:50`).
- Chi tiết: `GET /don-hang/{code}` → `OrderController::show`, view `app/Views/orders/show.php`, middleware `Auth` (`config/routes.php:51`).

**Việc còn thiếu so với yêu cầu nhóm:**
- `note.md` ghi "Xem trong trang hồ sơ cá nhân". Code đặt danh sách đơn ở trang riêng `/tai-khoan/don-hang` thuộc khu tài khoản (có menu chung), trang hồ sơ `/tai-khoan` chỉ có nút dẫn sang. Nếu nhóm muốn hiện ngay trong trang hồ sơ thì cần thêm khối "Đơn gần đây" (chưa làm).

---

### UC-3.2 Theo dõi trạng thái đơn

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Hệ thống, SePay (báo tiền về) |
| Mục tiêu | Khách biết đơn đang ở bước nào, ai/lúc nào đổi, lý do huỷ (nếu có), và thấy thanh toán được xác nhận mà không phải tải lại trang. |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Khách đã đăng nhập, đang xem chi tiết một đơn của mình. |
| Kích hoạt | Khách mở trang chi tiết đơn; hoặc trình duyệt tự hỏi trạng thái khi đơn đang chờ chuyển khoản. |
| Hậu điều kiện (thành công) | Khách thấy trạng thái mới nhất. Khi đơn đang chờ tiền, trang tự đổi sang "Đã nhận thanh toán" hoặc "Hết thời gian thanh toán". |
| Quan hệ | Được «include» bởi UC-3.1. Liên quan UC-2.5 (thanh toán VietQR), UC-4.1 (nhân viên đổi trạng thái). |
| Luồng BA liên quan | F-14, F-12; R-06, R-12 |

**Luồng chính:**
1. Khách mở `GET /don-hang/{code}`.
2. Hệ thống đọc lịch sử đơn (`order_status_history`) và đổi mã trạng thái sang nhãn tiếng Việt (`OrderService::timelineOf`, `OrderService.php:95-107`).
3. Hệ thống hiển thị dòng thời gian: nhãn trạng thái, ghi chú (ví dụ "Khách huỷ: …", "Tiệm huỷ: …", "Đã nhận thanh toán", "Hết hạn thanh toán"), thời điểm.
4. Nếu đơn đang chờ chuyển khoản (có yêu cầu thanh toán `pending`, đơn chưa thanh toán, chưa huỷ — `OrderController.php:39`), trình duyệt gọi `GET /don-hang/{code}/trang-thai` mỗi 3 giây và đếm ngược mỗi giây (`public/js/order.js:104-105`).
5. Hệ thống trả JSON: `status`, `status_label`, `payment_status`, `payment_status_label`, `paid`, `payment.status`, `payment.seconds_left`, `payment.notified` (`OrderController.php:57-78`).
6. Khi `paid = true`, trang ẩn khối chờ và hiện "Đã nhận thanh toán".

**Luồng thay thế / ngoại lệ:**
- A1 (tại bước 4): Đơn COD hoặc đã thanh toán → không thăm dò. Khách tải lại trang để thấy trạng thái mới.
- A2 (tại bước 5): Hết hạn thanh toán mà khách chưa báo đã chuyển → hệ thống huỷ đơn với lý do "Hết hạn thanh toán" (`OrderService.php:21`, `:416-435`); trang hiện "Hết thời gian thanh toán. Đơn đã tự huỷ. Nếu bạn đã chuyển khoản, hãy gọi tiệm để được hỗ trợ."
- E1 (tại bước 5): Đơn không thuộc khách → JSON `{"ok": false, "message": "Không tìm thấy đơn hàng."}`, HTTP 404.

**Quy tắc nghiệp vụ:**
- Thứ tự trạng thái (`OrderService.php:25-32`): pending → confirmed → preparing → shipping → completed; mọi trạng thái trước hoàn tất đều chuyển được sang cancelled. Đơn đến lấy (`pickup`) được hoàn tất ngay từ preparing (`OrderService.php:157-164`).
- Hạn chờ chuyển khoản mặc định 15 phút (`app/Services/Settings.php:32`, khoá `payment_expire_minutes`).
- Mỗi lần đổi trạng thái ghi một dòng lịch sử (R-06).

**Dữ liệu:** Đọc `orders.status`, `orders.payment_status`, `orders.cancel_reason`, `order_status_history` (`status`, `note`, `created_at`), `payments` (`status`, `expires_at`, `customer_notified_at`).

**Giao diện & route:**
- `GET /don-hang/{code}` (khối "Tiến trình đơn" trong `orders/show.php`), middleware `Auth`.
- `GET /don-hang/{code}/trang-thai` → JSON, middleware `Auth` (`config/routes.php:52`).

**Việc còn thiếu so với yêu cầu nhóm:**
- Không có thông báo chủ động (email/thông báo đẩy) khi đơn đổi trạng thái. BA F-15 để ngỏ (Q-10). Ngoài lúc chờ tiền, trang không tự cập nhật.

---

### UC-3.3 Huỷ đơn, đặt lại đơn cũ

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Hệ thống |
| Mục tiêu | (a) Khách tự huỷ đơn khi tiệm chưa nhận; (b) khách đặt lại nhanh các món của một đơn cũ. |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Khách đã đăng nhập; đơn thuộc khách. (a) Đơn ở trạng thái `pending`. (b) Đơn ở bất kỳ trạng thái nào. |
| Kích hoạt | (a) Khách bấm "Huỷ đơn", nhập lý do, bấm "Xác nhận huỷ đơn". (b) Khách bấm "Đặt lại đơn này". |
| Hậu điều kiện (thành công) | (a) Đơn `cancelled`, `cancel_reason` = lý do, có dòng lịch sử "Khách huỷ: …", lượt mã giảm giá được trả, mã trong ví được trả lại, yêu cầu chuyển khoản còn chờ hết hiệu lực. (b) Các món hợp lệ đã vào giỏ theo giá hiện tại; khách ở trang `/gio-hang`. |
| Quan hệ | «extend» UC-3.1. (a) Đơn đã thanh toán sau khi huỷ dẫn tới UC-4.3 (nhân viên hoàn tiền). (b) «include» UC-2.2 (thêm vào giỏ). |
| Luồng BA liên quan | F-14, F-11; R-17, R-13 |

**Luồng chính (a) — Huỷ đơn:**
1. Khách mở chi tiết đơn đang "Chờ xác nhận". Hệ thống hiện nút "Huỷ đơn" (vì `canCustomerCancel` = `status === 'pending'`, `OrderService.php:142-145`).
2. Khách bấm "Huỷ đơn", nhập lý do (ô bắt buộc, tối đa 200 ký tự), bấm "Xác nhận huỷ đơn".
3. Hệ thống gửi `POST /don-hang/{code}/huy`; kiểm tra đơn thuộc khách.
4. Hệ thống làm sạch lý do (bỏ ký tự điều khiển, cắt khoảng trắng), kiểm tra không rỗng và ≤ 200 ký tự (`OrderService.php:328-334`).
5. Hệ thống mở giao dịch, khoá dòng đơn (`SELECT … FOR UPDATE`) và đọc lại trạng thái (`OrderService.php:336-339`).
6. Hệ thống chuyển đơn sang `cancelled` với ghi chú "Khách huỷ: <lý do>" (`OrderService.php:350`): cập nhật `orders.status`, `orders.cancel_reason`; thêm `order_status_history`; trả lượt mã (`coupons.used_count`, xoá `coupon_usages`, đặt `user_coupons.used_order_id = NULL`); cho hết hạn `payments` đang chờ (`OrderService.php:200-207`).
7. Hệ thống quay lại trang đơn với thông báo "Đã huỷ đơn <mã>." Nếu đơn đã thanh toán thì thêm " Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán." (`OrderController.php:109-112`).

**Luồng chính (b) — Đặt lại:**
1. Khách bấm "Đặt lại đơn này" (nút luôn hiện, mọi trạng thái).
2. Hệ thống gửi `POST /don-hang/{code}/dat-lai`, kiểm tra đơn thuộc khách.
3. Với từng dòng món của đơn (`OrderService.php:370-390`), hệ thống:
   1. bỏ qua nếu món đã bị xoá khỏi hệ thống (`product_id` NULL), lý do "món không còn bán";
   2. bỏ qua nếu món có lựa chọn nhưng đơn cũ không lưu id lựa chọn, lý do "món có lựa chọn, vui lòng chọn lại ở trang sản phẩm";
   3. còn lại gọi giỏ hàng thêm món với đúng lựa chọn, ghi chú, số lượng = min(số lượng cũ, 50) (`CartService::MAX_QUANTITY_PER_LINE`). Giỏ kiểm tra lại món còn bán, lựa chọn còn hợp lệ; lỗi thì ghi lý do.
4. Có ít nhất một món được thêm → hệ thống báo "Đã thêm N món của đơn <mã> vào giỏ hàng." và chuyển tới `/gio-hang`; nếu có món bị bỏ qua thì báo thêm "Chưa thêm lại được: <tên> (<lý do>); …".

**Luồng thay thế / ngoại lệ:**
- A1 (tại bước a1): Đơn đã `confirmed`/`preparing`/`shipping` → không có nút huỷ, hiện "Tiệm đã nhận đơn nên bạn không tự huỷ được nữa. Cần hỗ trợ, bạn gọi tiệm nhé."
- A2 (tại bước a2): Đơn đã thanh toán → form hiện gợi ý "Đơn đã thanh toán: sau khi huỷ, tiệm sẽ liên hệ để hoàn tiền cho bạn."
- E1 (tại bước a4): Lý do rỗng → "Vui lòng cho tiệm biết lý do huỷ đơn."; > 200 ký tự → "Lý do huỷ tối đa 200 ký tự."
- E2 (tại bước a5): Tiệm vừa xác nhận đơn trong lúc khách bấm → "Đơn đã được tiệm tiếp nhận nên không thể tự huỷ. Vui lòng gọi <store_phone> để được hỗ trợ." Đơn đã huỷ → "Đơn này đã được huỷ trước đó." Đơn hoàn tất → "Đơn đã hoàn tất nên không thể huỷ." (`OrderService.php:339-348`).
- E3 (tại bước a3, b2): Đơn không thuộc khách → 404.
- E4 (tại bước b4): Không món nào thêm được → ở lại trang đơn, báo "Chưa thêm lại được món nào vào giỏ: …" (`OrderController.php:134-136`).

**Quy tắc nghiệp vụ:**
- Khách chỉ tự huỷ khi đơn `pending` (R-17 khớp code). Từ `confirmed` trở đi chỉ tiệm huỷ được (UC-4.1).
- Lý do huỷ bắt buộc, tối đa 200 ký tự (`OrderService::MAX_REASON_LENGTH`).
- Huỷ đơn đã thanh toán không tự hoàn tiền: đơn giữ `payment_status = 'paid'` tới khi nhân viên bấm "Đã hoàn tiền" (R-13; `PaymentService.php:358-395`).
- Đặt lại dùng giá hiện tại, không dùng giá cũ trong `order_items`.
- Lưu ý: đơn VietQR được SePay báo tiền về chỉ đổi `payment_status` thành `paid`, **không** tự chuyển đơn sang `confirmed` (`PaymentService.php:218-270`); chỉ khi nhân viên xác nhận tay mới chuyển (`PaymentService.php:285-310`). Vì vậy khách vẫn tự huỷ được đơn VietQR đã trả tiền tự động nếu tiệm chưa xác nhận.

**Dữ liệu:**
- (a) Ghi `orders.status`, `orders.cancel_reason`, `order_status_history` (`status`, `changed_by` = id khách, `note`), `coupons.used_count`, `coupon_usages` (xoá), `user_coupons.used_order_id`, `payments.status`.
- (b) Đọc `order_items` (`product_id`, `choice_ids`, `note`, `quantity`); ghi `cart_items`.

**Giao diện & route:**
- `POST /don-hang/{code}/huy` → `OrderController::cancel`, middleware `Auth` (`config/routes.php:54`). Form "Huỷ đơn" dạng `<details>` trong `orders/show.php:287-302`.
- `POST /don-hang/{code}/dat-lai` → `OrderController::reorder`, middleware `Auth` (`config/routes.php:55`).

**Việc còn thiếu so với yêu cầu nhóm:**
- BA R-17 để ngỏ việc kéo dài mốc huỷ tới "Đã xác nhận"; code giữ mốc `pending`.

---

### UC-3.4 Đánh giá món đã mua

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Hệ thống |
| Mục tiêu | Khách đã nhận món chấm sao và nhận xét; điểm trung bình của món được cập nhật. |
| Mức ưu tiên / Hiện trạng | P1 / ⚠️ (chỉ người mua mới đánh giá: đã có; đánh giá một lần cho cả đơn: chưa có) |
| Tiền điều kiện | Khách đã đăng nhập; có đơn của chính mình ở trạng thái `completed` chứa món; món đó chưa được khách đánh giá cho đơn đó. |
| Kích hoạt | Hiện trạng: khách bấm "Đánh giá món" cạnh từng món trong trang đơn, hoặc dùng form "Viết đánh giá của bạn" ở trang món. Đề xuất: khách bấm "Đánh giá đơn hàng" một lần trong trang đơn. |
| Hậu điều kiện (thành công) | Có bản ghi đánh giá hiển thị ngay (`is_visible = 1`); `products.rating_avg` và `rating_count` được tính lại trong cùng giao dịch. Đề xuất: một đánh giá của đơn hiện ở trang của **mọi** món trong đơn. |
| Quan hệ | «extend» UC-3.1 (nút trong trang đơn). Được «extend» bởi UC-3.5 (khách xoá), UC-7.4 (quán ẩn/xoá). |
| Luồng BA liên quan | F-18; R-19 |

**Luồng chính — (a) Hiện trạng trên main (đánh giá từng món):**
1. Đơn chuyển sang `completed` (UC-4.1).
2. Khách mở chi tiết đơn. Hệ thống lấy danh sách id món còn đánh giá được của đơn: đơn hoàn tất, của khách, món chưa bị ẩn (`products.status <> 'hidden'`), chưa có đánh giá cho cặp (đơn, món) (`ReviewRepository.php:94-106`).
3. Với mỗi món đó, trang hiện nút "Đánh giá món" (mỗi món một form dù đơn có nhiều dòng cùng món, `orders/show.php:196-215`).
4. Khách chọn số sao (1–5, mặc định 5), nhập nhận xét (không bắt buộc, tối đa 1000 ký tự), bấm "Gửi đánh giá".
5. Form gửi `POST /san-pham/{slug}/danh-gia` kèm `order_id`, `back` = mã đơn.
6. Hệ thống tìm món theo slug (món phải đang hiện), kiểm tra số sao, làm sạch nhận xét (`ReviewService.php:74-89`, `:172-185`).
7. Hệ thống mở giao dịch: khoá đơn, kiểm tra đơn của khách và có món này, kiểm tra đơn `completed`, khoá dòng món, chèn `reviews`, tính lại điểm món (`ReviewService.php:91-106`).
8. Hệ thống quay lại `/don-hang/<mã>#mon-<id món>` với thông báo "Cảm ơn bạn đã đánh giá món <tên>!" (`app/Controllers/ReviewController.php:22-33`).

Lối thứ hai (trang món): trang `/san-pham/{slug}` gọi `ReviewService::eligibility` (`ReviewService.php:36-54`) để chọn một trong 5 trạng thái: `guest`, `not_bought`, `not_completed`, `reviewed`, `eligible`. Chỉ `eligible` mới hiện form, kèm danh sách các đơn còn đánh giá được (mới nhất trước). Nếu khách không chọn đơn, hệ thống lấy đơn hoàn tất gần nhất còn đánh giá được (`ReviewService.php:82-89`).

**Luồng chính — (b) [Đề xuất] Đánh giá một lần cho cả đơn:**
1. Đơn chuyển sang `completed`.
2. Khách mở chi tiết đơn. Hệ thống kiểm tra đơn chưa có đánh giá (bảng `order_reviews`, khoá duy nhất `order_id`).
3. Trang hiện một khối "Đánh giá đơn hàng" ở cuối danh sách món, liệt kê tên các món sẽ nhận đánh giá.
4. Khách chọn số sao 1–5 và nhập nhận xét (không bắt buộc, ≤ 1000 ký tự), bấm "Gửi đánh giá".
5. Hệ thống gửi `POST /don-hang/{code}/danh-gia`.
6. Hệ thống kiểm tra đơn thuộc khách, số sao, nhận xét.
7. Hệ thống mở giao dịch, khoá đơn, kiểm tra `completed` và chưa có `order_reviews`.
8. Hệ thống chèn một dòng `order_reviews`.
9. Hệ thống lấy danh sách **món khác nhau** của đơn (`DISTINCT order_items.product_id`, bỏ dòng `product_id` NULL), khoá các dòng `products` theo id tăng dần (R-09).
10. Với mỗi món, hệ thống chèn một dòng `reviews` trỏ về `order_review_id`, cùng số sao và nhận xét.
11. Hệ thống tính lại `rating_avg`, `rating_count` cho từng món (dùng lại `recomputeProductRating`, `ReviewRepository.php:164-173`).
12. Hệ thống quay lại trang đơn: "Cảm ơn bạn đã đánh giá đơn <mã>!". Khối đánh giá chuyển sang chế độ xem (số sao, nhận xét, nút "Xoá đánh giá" — UC-3.5).
13. Ví dụ: đơn có Mì trộn và Mì cay → trang Mì trộn và trang Mì cay đều hiện cùng một đánh giá, ghi chú nhỏ "Đánh giá cho đơn gồm: Mì trộn, Mì cay".

**Luồng thay thế / ngoại lệ:**
- A1 (hiện trạng, trang món): khách chưa đăng nhập → "Đăng nhập để đánh giá món bạn đã mua."; chưa mua → "Chỉ khách đã mua và nhận món này mới đánh giá được."; có đơn chưa hoàn tất → "Đánh giá sau khi nhận món."; đã đánh giá hết → "Bạn đã đánh giá món này. Cảm ơn bạn!" (`ReviewService.php:38-53`).
- A2 (đề xuất, bước 9): một món trong đơn đã bị ẩn (`hidden`) → vẫn ghi `reviews` cho món đó (để khi hiện lại món thì có đánh giá) — *nhóm chọn*; hoặc bỏ qua giống code hiện tại.
- A3 (đề xuất, bước 9): món đã bị xoá khỏi hệ thống (`product_id` NULL) → bỏ qua, chỉ lưu ở `order_reviews`.
- E1 (bước 6 cả hai luồng): số sao không phải 1–5 → "Vui lòng chọn số sao từ 1 đến 5."
- E2 (bước 6): nhận xét > 1000 ký tự → "Nội dung đánh giá tối đa 1000 ký tự."; sai mã hoá → "Nội dung đánh giá chứa ký tự không hợp lệ."
- E3 (bước 7): đơn không của khách hoặc không có món → "Bạn chỉ đánh giá được món có trong đơn hàng của mình."; đơn chưa hoàn tất → "Đánh giá sau khi nhận món: đơn <mã> chưa hoàn tất."
- E4 (bước 7 hiện trạng): đã đánh giá → bắt lỗi trùng khoá 1062, báo "Bạn đã đánh giá món này cho đơn <mã> rồi." (`ReviewRepository.php:146-161`, `ReviewService.php:102-104`). Đề xuất: "Bạn đã đánh giá đơn <mã> rồi."
- E5: món không tồn tại hoặc đang ẩn khi gửi qua route hiện tại → 404.

**Quy tắc nghiệp vụ:**
- Chỉ đánh giá đơn `completed` của chính mình (R-19 khớp code).
- Hiện trạng: mỗi (món, khách, đơn) một lần — khoá duy nhất `uq_review (product_id, user_id, order_id)` (`database/schema.sql:361-374`). Đề xuất: mỗi đơn một lần — `UNIQUE (order_id)` ở `order_reviews`; `UNIQUE (order_id, product_id)` ở `reviews`.
- Số sao nguyên 1–5; nhận xét ≤ 1000 ký tự (`ReviewService::MAX_COMMENT`), gộp quá 2 dòng trống liên tiếp, rỗng thì lưu NULL.
- Đánh giá hiện ngay; chỉ đánh giá đang hiện mới tính vào điểm trung bình, làm tròn 1 chữ số (`ReviewRepository.php:164-173`).
- Trang món hiện tối đa 20 đánh giá mới nhất (`CatalogService::reviewsOf`, `app/Services/CatalogService.php:248`).
- Đề xuất, nhóm chọn: có hạn đánh giá không (ví dụ 30 ngày sau hoàn tất); có cho chấm sao riêng từng món trong cùng một lần gửi không (mặc định: không, một số sao cho cả đơn theo yêu cầu nhóm).

**Dữ liệu:**
- Hiện trạng: ghi `reviews` (`product_id`, `user_id`, `order_id`, `rating`, `comment`, `is_visible`, `created_at`); cập nhật `products.rating_avg`, `products.rating_count`; đọc `orders`, `order_items`, `products.status`.
- [Đề xuất] thay đổi bảng:

```sql
-- Bảng cha: một đánh giá cho một đơn
CREATE TABLE order_reviews (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id    INT UNSIGNED NOT NULL UNIQUE,
  user_id     INT UNSIGNED NOT NULL,
  rating      TINYINT UNSIGNED NOT NULL,
  comment     VARCHAR(1000),
  status      ENUM('visible','hidden','deleted') NOT NULL DEFAULT 'visible',
  deleted_by  INT UNSIGNED NULL,            -- NULL + status deleted: khách tự xoá
  delete_note VARCHAR(255) NULL,            -- vd "Khách đồng ý xoá qua điện thoại 01/12"
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at  DATETIME NULL,
  FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)    REFERENCES users(id)  ON DELETE CASCADE,
  FOREIGN KEY (deleted_by) REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB;

-- Bảng con giữ nguyên tên reviews để trang món, trang quản trị và recomputeProductRating dùng lại
ALTER TABLE reviews
  ADD COLUMN order_review_id INT UNSIGNED NULL AFTER order_id,
  ADD FOREIGN KEY (order_review_id) REFERENCES order_reviews(id) ON DELETE CASCADE,
  DROP INDEX uq_review,
  ADD UNIQUE KEY uq_review_order_product (order_id, product_id);
```

  - Chuyển dữ liệu cũ: gom `reviews` theo `order_id`, tạo một `order_reviews` cho mỗi đơn (số sao = trung bình làm tròn, nhận xét = nhận xét đầu tiên khác rỗng) rồi gán `order_review_id` (chưa kiểm chứng với dữ liệu thật).
  - Phương án thay thế gọn hơn (không bảng mới): chỉ đổi luồng ghi, chèn n dòng `reviews` cùng nội dung cho n món. Nhược: xoá/ẩn phải đụng n dòng, khó biết các dòng thuộc cùng một lần đánh giá. Khuyến nghị phương án có bảng cha.

**Giao diện & route:**
- Hiện trạng: `POST /san-pham/{slug}/danh-gia` → `ReviewController::store`, middleware `Auth` (`config/routes.php:229`). Form ở `orders/show.php:196-215` và `app/Views/products/_reviews.php:49-…`.
- [Đề xuất]:
  - `POST /don-hang/{code}/danh-gia` → `OrderController::review` (hoặc `ReviewController::storeForOrder`), middleware `Auth`.
  - Trang đơn: một khối "Đánh giá đơn hàng" thay cho nút từng món.
  - Trang món: bỏ form viết đánh giá, thay bằng dòng "Đánh giá món trong trang Đơn hàng của tôi" kèm liên kết; route cũ `POST /san-pham/{slug}/danh-gia` chuyển hướng về đơn hoàn tất gần nhất còn đánh giá được (giữ tương thích) hoặc gỡ bỏ.

**Việc còn thiếu so với yêu cầu nhóm:**
- Đánh giá một lần cho cả đơn, tự gắn vào từng món: chưa có (cần bảng `order_reviews`, route mới).
- `note.md` ghi "Hiện khách đánh giá từng món ở trang sản phẩm". Thực tế code đã có nút "Đánh giá món" **trong trang đơn** cho từng món (`orders/show.php:196-215`); phần còn thiếu chỉ là gộp thành một lần cho cả đơn.

---

### UC-3.5 Xoá đánh giá (khách tự xoá)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Hệ thống |
| Mục tiêu | Khách gỡ đánh giá của mình; điểm món được tính lại. |
| Mức ưu tiên / Hiện trạng | P1 / ❌ **[Đề xuất]** |
| Tiền điều kiện | Khách đã đăng nhập; đơn của khách đã có đánh giá ở trạng thái `visible` hoặc `hidden`. |
| Kích hoạt | Khách bấm "Xoá đánh giá" trong trang đơn; hoặc khách được quán liên hệ (UC-7.4) và đồng ý tự xoá. |
| Hậu điều kiện (thành công) | `order_reviews.status = 'deleted'`, các dòng `reviews` con bị xoá (hoặc `is_visible = 0`); điểm các món được tính lại; ghi nhật ký. |
| Quan hệ | «extend» UC-3.4. Liên quan UC-7.4 (quán hỏi khách xoá). |
| Luồng BA liên quan | F-18; R-19 (BA để ngỏ "Cho sửa/xoá đánh giá không") |

**Luồng chính:**
1. Khách mở chi tiết đơn đã đánh giá. Khối đánh giá hiện số sao, nhận xét và nút "Xoá đánh giá".
2. Khách bấm "Xoá đánh giá". Trình duyệt hỏi xác nhận "Xoá đánh giá này? Bạn sẽ không đánh giá lại được đơn này." (*nhóm chọn có cho đánh giá lại không*).
3. Khách đồng ý. Hệ thống gửi `POST /don-hang/{code}/danh-gia/xoa`.
4. Hệ thống kiểm tra đơn thuộc khách và có đánh giá chưa xoá.
5. Hệ thống mở giao dịch: khoá đơn, khoá `order_reviews`, khoá các `products` liên quan theo id tăng dần.
6. Hệ thống đặt `order_reviews.status = 'deleted'`, `deleted_at = NOW()`, `deleted_by = NULL` (khách tự xoá); xoá các dòng `reviews` con.
7. Hệ thống tính lại điểm từng món.
8. Hệ thống ghi `activity_logs` (`review.delete_by_customer`) và quay lại trang đơn: "Đã xoá đánh giá của đơn <mã>."

**Luồng thay thế / ngoại lệ:**
- A1 (tại bước 2): Khách huỷ hộp xác nhận → không có gì thay đổi.
- A2 (tại bước 6): Nhóm chọn cho đánh giá lại → xoá hẳn dòng `order_reviews` thay vì đánh dấu `deleted`, khi đó đơn lại hiện khối "Đánh giá đơn hàng".
- E1 (tại bước 4): Đơn không thuộc khách → 404. Đánh giá đã bị xoá trước đó → "Đánh giá này đã được xoá."

**Quy tắc nghiệp vụ:**
- Chỉ chủ đánh giá được tự xoá. Đánh giá quán đã ẩn vẫn cho khách xoá.
- Xoá mềm ở bảng cha để giữ dấu vết (ai xoá, khi nào, lý do); dòng con xoá hẳn để trang món và công thức điểm không đổi.
- Mặc định đề xuất: không cho đánh giá lại sau khi xoá (tránh xoá – viết lại để đẩy điểm).

**Dữ liệu:** Ghi `order_reviews` (`status`, `deleted_at`, `deleted_by`), xoá `reviews` theo `order_review_id`, cập nhật `products.rating_avg`, `rating_count`, thêm `activity_logs`.

**Giao diện & route:** [Đề xuất] `POST /don-hang/{code}/danh-gia/xoa`, middleware `Auth`. Nút trong khối đánh giá của `orders/show.php`.

**Việc còn thiếu so với yêu cầu nhóm:** Toàn bộ UC chưa có. Code hiện không có route hay hàm xoá đánh giá nào, kể cả phía quản trị.

---

### UC-3.6 Đổi điểm lấy mã giảm giá

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Hệ thống |
| Mục tiêu | Khách dùng điểm tích luỹ đổi lấy mã giảm giá vào ví, dùng ở bước thanh toán. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | Khách đã đăng nhập; chủ tiệm đã tạo mã có `points_cost > 0` đang chạy (UC-6.2); khách có đủ điểm. |
| Kích hoạt | Khách bấm "Đổi" cạnh một mã ở trang "Điểm & ưu đãi". |
| Hậu điều kiện (thành công) | `users.points` giảm đúng `points_cost`; có dòng `point_transactions` số âm; có dòng `user_coupons` với `used_order_id = NULL`. |
| Quan hệ | Điểm được cộng ở UC-4.1 (đơn hoàn tất). Mã trong ví được dùng ở UC-2.3 (đặt hàng). Dùng chung bảng `user_coupons` với UC-7.3. |
| Luồng BA liên quan | F-17, F-16; R-18, R-05, R-09 |

**Luồng chính:**
1. Khách mở `/tai-khoan/diem`.
2. Hệ thống hiển thị (`LoyaltyService::page`, `app/Services/LoyaltyService.php:33-88`): số điểm, tổng chi tiêu, hạng hiện tại, hạng kế tiếp, % tiến độ và số tiền còn thiếu để lên hạng; sổ điểm 20 dòng/trang; danh sách mã đổi được; ví mã (mã chưa dùng trước, mã đã dùng kèm mã đơn).
3. Hệ thống chỉ liệt kê mã: `points_cost > 0`, đang bật, trong thời hạn, còn lượt (`app/Repositories/LoyaltyRepository.php:51-62`), sắp theo số điểm tăng dần.
4. Khách bấm "Đổi" một mã. Hệ thống gửi `POST /tai-khoan/doi-diem/{couponId}`.
5. Hệ thống mở giao dịch, khoá dòng `users` của khách trước mọi lần đọc (`LoyaltyService.php:99-101`).
6. Hệ thống kiểm tra mã đổi được bằng điểm, đang chạy, khách chưa giữ đủ `per_user_limit` mã này.
7. Hệ thống trừ điểm bằng câu `UPDATE users SET points = points - ? WHERE id = ? AND points >= ?` (`LoyaltyRepository.php:116-122`).
8. Hệ thống ghi `point_transactions` (`points` = −`points_cost`, `reason` = "Đổi điểm lấy mã <CODE>", `order_id` NULL) và thêm `user_coupons`.
9. Hệ thống quay lại `/tai-khoan/diem`: "Đã đổi điểm lấy mã <CODE>. Mã đã nằm trong ví, nhập mã ở trang thanh toán để dùng."

**Luồng thay thế / ngoại lệ:**
- E1 (tại bước 6): mã không tồn tại hoặc không đổi bằng điểm → "Mã này không đổi được bằng điểm."
- E2 (tại bước 6): mã tắt/chưa tới/hết hạn/hết lượt → "Mã <CODE> hiện không còn mở đổi điểm."
- E3 (tại bước 6): đủ số lần → "Bạn đã đổi mã <CODE> đủ N lần (mỗi khách dùng được tối đa N lần)."
- E4 (tại bước 7): thiếu điểm → "Bạn chưa đủ điểm: mã <CODE> cần X điểm."
- E5 (tại bước 5–8): kẹt khoá CSDL (lỗi 1213/1205) → "Hệ thống đang bận, vui lòng bấm đổi lại." (`LoyaltyService.php:126-129`).
- A1 (khi dùng mã, UC-2.3): mã có `points_cost` mà ví không còn mã chưa dùng → "Mã <CODE> là mã đổi bằng điểm; bạn chưa có mã này trong ví hoặc đã dùng rồi." (`app/Services/PricingService.php:273-275`). Mã đổi điểm không dùng được ở bán tại quầy (`PricingService.php:270-272`).
- A2 (đơn dùng mã bị huỷ): mã trong ví được trả lại (`user_coupons.used_order_id = NULL`, `app/Repositories/PricingRepository.php:178`). Điểm đã trừ **không** được hoàn vì mã vẫn còn trong ví.

**Quy tắc nghiệp vụ:**
- Tích điểm (UC-4.1, `OrderService.php:228-236`): khi đơn hoàn tất và có `user_id`, điểm = `intdiv(orders.total, loyalty_spend_per_point)`; mặc định 10.000 đ = 1 điểm (`Settings.php:43`); 0 là tắt tích điểm. `orders.total` là số khách trả **sau** giảm giá và **đã gồm** phí giao.
- BA R-18 để ngỏ "tính trên tổng trước hay sau giảm giá"; code đang tính trên `orders.total` (sau giảm, gồm phí giao).
- Không trừ quá số dư (điều kiện nằm trong câu UPDATE); hai lần bấm cùng lúc chạy tuần tự nhờ khoá dòng người dùng (R-09).
- Mỗi khách giữ tối đa `per_user_limit` mã cùng loại (đếm cả đã dùng và chưa dùng, `LoyaltyRepository.php:107-113`).
- Điểm không hết hạn; không có thu hồi điểm (đơn hoàn tất là trạng thái cuối, không huỷ được nữa).

**Dữ liệu:** Đọc `users` (`points`, `total_spent`, `tier_id`), `membership_tiers`, `point_transactions`, `coupons`, `user_coupons`. Ghi `users.points`, `point_transactions`, `user_coupons`.

**Giao diện & route:**
- `GET /tai-khoan/diem` → `LoyaltyController::index`, view `app/Views/account/points.php`, middleware `Auth` (`config/routes.php:232`).
- `POST /tai-khoan/doi-diem/{couponId}` → `LoyaltyController::redeem`, middleware `Auth` (`config/routes.php:233`).

---

### UC-3.7 Gửi liên hệ

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách vãng lai hoặc Khách hàng / Hệ thống |
| Mục tiêu | Người dùng gửi câu hỏi, góp ý, khiếu nại cho tiệm. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | Không cần đăng nhập. |
| Kích hoạt | Người dùng mở `/lien-he`, điền form, bấm gửi. |
| Hậu điều kiện (thành công) | Có dòng `contacts` với `status = 'new'`; số tin mới ở menu quản trị tăng 1. |
| Quan hệ | Dẫn tới UC-7.1 (quán xử lý), UC-7.2 (trả lời email, đề xuất). |
| Luồng BA liên quan | F-23 |

**Luồng chính:**
1. Người dùng mở `/lien-he`. Hệ thống hiện thông tin tiệm (điện thoại 1–2, địa chỉ, mạng xã hội), bản đồ Google Maps (chỉ nhận URL `https://www.google.com/maps…`, `app/Controllers/ContactController.php:46-49`) và form.
2. Người dùng nhập họ tên, email, số điện thoại (không bắt buộc), nội dung; bấm gửi.
3. Hệ thống gửi `POST /lien-he`.
4. Hệ thống kiểm tra giới hạn tần suất theo IP: tối đa 3 tin trong 600 giây (`app/Services/ContactService.php:14-15`, `:36-40`).
5. Hệ thống kiểm tra ô bẫy ẩn `website` (`ContactService.php:18`).
6. Hệ thống kiểm tra dữ liệu: họ tên 2–100 ký tự; email hợp lệ; số điện thoại (nếu có) 10 chữ số bắt đầu bằng 0; nội dung 10–2000 ký tự (`ContactService.php:47-53`).
7. Hệ thống lưu `contacts` và tính một lượt vào bộ giới hạn.
8. Hệ thống quay lại `/lien-he#lien-he-form`: "Đã gửi tin nhắn thành công. Tiệm sẽ phản hồi bạn sớm nhất có thể."

**Luồng thay thế / ngoại lệ:**
- A1 (tại bước 5): Ô bẫy có dữ liệu (máy spam) → không lưu, vẫn tính lượt, vẫn báo thành công để máy spam không biết bị chặn.
- E1 (tại bước 4): Quá 3 tin/10 phút → "Bạn đã gửi nhiều tin nhắn trong thời gian ngắn. Vui lòng thử lại sau ít phút hoặc gọi <store_phone>."
- E2 (tại bước 6): Thiếu họ tên → "Vui lòng nhập họ và tên."; email sai → "Email không hợp lệ."; điện thoại sai → "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0."; nội dung < 10 ký tự → "Nội dung liên hệ phải có ít nhất 10 ký tự." Form giữ lại dữ liệu đã nhập (`ContactController.php:32-39`).

**Quy tắc nghiệp vụ:** 3 tin/IP/10 phút; ô bẫy `website`; nội dung 10–2000 ký tự. Tin không gắn với tài khoản dù người gửi đã đăng nhập.

**Dữ liệu:** Ghi `contacts` (`name`, `email`, `phone`, `message`, `status = 'new'`, `created_at`). Đọc `settings` (`store_phone`, `store_phone_2`, `store_map_embed_url`, `social_*`).

**Giao diện & route:** `GET /lien-he` → `ContactController::show`, `POST /lien-he` → `ContactController::submit`, không middleware (`config/routes.php:181-182`). View `app/Views/contact/index.php`.

**Việc còn thiếu so với yêu cầu nhóm:**
- Không lưu `user_id` và không có ô "Mã đơn liên quan", nên quán khó nối tin nhắn với đơn khi xử lý khiếu nại (gợi ý thêm cột `user_id NULL`, `order_code NULL` — đề xuất).
- Không gửi email báo đã nhận cho người gửi, không báo chủ tiệm qua email.

---

### UC-3.8 Xem tin tức, bình luận

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách vãng lai (xem), Khách hàng (bình luận) / Hệ thống |
| Mục tiêu | Đọc bài viết của tiệm; khách đã đăng nhập bình luận dưới bài. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | Xem: không cần đăng nhập. Bình luận: đã đăng nhập. Bài phải "đã đăng": `is_published = 1` và `published_at` ≤ hiện tại. |
| Kích hoạt | Người dùng mở `/tin-tuc`; bấm một bài; gửi bình luận. |
| Hậu điều kiện (thành công) | Bình luận lưu với `is_visible = 1`, hiện ngay dưới bài. |
| Quan hệ | Bài do UC-6.5 tạo. Bình luận được kiểm duyệt ở UC-6.5 (chủ tiệm ẩn/hiện/xoá). |
| Luồng BA liên quan | F-23 |

**Luồng chính:**
1. Người dùng mở `/tin-tuc` (có thể kèm `?danh-muc=<slug>`, `?trang=n`).
2. Hệ thống liệt kê bài đã đăng, 6 bài/trang (`app/Services/PostService.php:13`), mới nhất trước; chuyên mục lấy từ các bài đang đăng; chuyên mục không tồn tại thì coi như xem tất cả; kèm 3 bài mới nhất.
3. Người dùng bấm một bài. Hệ thống hiện nội dung, bài liên quan cùng chuyên mục (3 bài), bình luận đang hiện.
4. Khách chưa đăng nhập thấy nút "Đăng nhập để bình luận" trỏ tới `GET /tin-tuc/{slug}/binh-luan`; middleware đưa tới đăng nhập rồi quay lại đúng ô bình luận (`app/Controllers/NewsController.php:61-68`).
5. Khách đã đăng nhập nhập nội dung, bấm gửi → `POST /tin-tuc/{slug}/binh-luan`.
6. Hệ thống kiểm tra bài còn đăng; nội dung 2–1000 ký tự, gộp dòng trống liên tiếp; khách không gửi bình luận nào trong 30 giây trước đó (`PostService.php:98-115`).
7. Hệ thống lưu `post_comments` và quay lại `#binh-luan`: "Đã gửi bình luận. Cảm ơn bạn!"

**Luồng thay thế / ngoại lệ:**
- E1 (tại bước 3): Slug rỗng, dài hơn 220 ký tự, không tồn tại hoặc chưa đăng → 404 "Không tìm thấy bài viết".
- E2 (tại bước 6): Bài đã gỡ → "Bài viết không tồn tại hoặc đã bị gỡ."; nội dung < 2 ký tự → "Bình luận phải có ít nhất 2 ký tự."; gửi liên tiếp → "Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp." Form giữ lại nội dung.

**Quy tắc nghiệp vụ:** Bình luận hiện ngay, chủ tiệm ẩn/xoá sau (BA F-23 đề xuất như vậy, khớp code). 2–1000 ký tự. 30 giây/bình luận/tài khoản (`PostService.php:15-18`).

**Dữ liệu:** Đọc `posts` (`is_published`, `published_at`, `category`, `slug`…), `post_comments` (`is_visible = 1`) + `users.full_name`. Ghi `post_comments` (`post_id`, `user_id`, `content`).

**Giao diện & route:** `GET /tin-tuc`, `GET /tin-tuc/{slug}` (công khai); `GET /tin-tuc/{slug}/binh-luan`, `POST /tin-tuc/{slug}/binh-luan` (middleware `Auth`) — `config/routes.php:175-178`. Quản trị bình luận: `GET /admin/binh-luan`, `POST /admin/binh-luan/{id}/an-hien`, `POST /admin/binh-luan/{id}/xoa`, middleware `Admin(owner)` (`config/routes.php:206-208`).

**Việc còn thiếu so với yêu cầu nhóm:** Khách không tự sửa/xoá được bình luận của mình. Nhân viên (`staff`) không kiểm duyệt được bình luận (chỉ chủ tiệm), trong khi nhân viên lại ẩn/hiện được đánh giá món.

---

## Gói 7 — Chăm sóc khách hàng

### UC-7.1 Xử lý liên hệ

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Nhân viên quầy, Chủ tiệm / Hệ thống |
| Mục tiêu | Đọc tin nhắn khách gửi, đánh dấu đã xử lý hoặc mở lại, xoá tin rác. |
| Mức ưu tiên / Hiện trạng | P2 / ✅ |
| Tiền điều kiện | Đăng nhập tài khoản `staff` hoặc `owner`. Xoá: chỉ `owner`. |
| Kích hoạt | Bấm mục "Liên hệ" ở menu quản trị (có huy hiệu số tin mới). |
| Hậu điều kiện (thành công) | `contacts.status` đổi giữa `new` và `handled`, hoặc dòng bị xoá; có `activity_logs`. |
| Quan hệ | Nhận đầu vào từ UC-3.7. «extend»: UC-7.2 (trả lời email, đề xuất), UC-7.3 (tặng mã, đề xuất), UC-7.5 (mở sự cố, đề xuất). |
| Luồng BA liên quan | F-23 |

**Luồng chính:**
1. Người xử lý mở `/admin/lien-he`. Hệ thống đếm tin `new` cho huy hiệu menu (`ContactService::countNew`, lỗi CSDL thì trả 0).
2. Hệ thống liệt kê 20 tin/trang, mới nhất trước; lọc `?trang-thai=moi|da-xu-ly`; tìm `?q=` (≤ 100 ký tự) theo họ tên, email, điện thoại, nội dung (`ContactService.php:68-86`, `app/Repositories/ContactRepository.php:36-50`).
3. Người xử lý mở một tin `/admin/lien-he/{id}`. Hệ thống hiện họ tên, email (liên kết `mailto:`), điện thoại (liên kết `tel:` hoặc "Không để lại"), nội dung, thời điểm.
4. Người xử lý liên hệ khách ngoài hệ thống (gọi điện / gửi thư bằng ứng dụng thư).
5. Người xử lý bấm "Đánh dấu đã xử lý" → `POST /admin/lien-he/{id}/xu-ly` với `handled=1`.
6. Hệ thống đổi `status = 'handled'` nếu khác, ghi `activity_logs` (`contact.handled`, "<tên> <email> -> đã xử lý") (`ContactService.php:105-116`).
7. Hệ thống quay lại trang trước: "Đã đánh dấu tin nhắn là đã xử lý."

**Luồng thay thế / ngoại lệ:**
- A1 (tại bước 5): Gửi `handled=0` → mở lại thành `new`, ghi log "-> mở lại", báo "Đã mở lại tin nhắn."
- A2: Chủ tiệm bấm xoá → `POST /admin/lien-he/{id}/xoa` → xoá hẳn dòng, ghi log `contact.delete`, báo "Đã xoá tin nhắn." (`ContactService.php:118-123`).
- E1 (tại bước 3, 5, A2): Tin không còn → trang 404 (xem) hoặc "Tin nhắn không tồn tại hoặc đã bị xoá." (thao tác).
- E2 (A2): Nhân viên gọi route xoá → `AdminMiddleware` chặn vì chỉ `owner`.

**Quy tắc nghiệp vụ:** Hai trạng thái `new`/`handled`. Nhân viên và chủ tiệm đều đánh dấu được; chỉ chủ tiệm xoá (`config/routes.php:210-213`). Mọi thay đổi ghi nhật ký.

**Dữ liệu:** Đọc/ghi `contacts` (`status`), xoá `contacts`; ghi `activity_logs`.

**Giao diện & route:** `GET /admin/lien-he`, `GET /admin/lien-he/{id}`, `POST /admin/lien-he/{id}/xu-ly` (`Admin(owner,staff)`); `POST /admin/lien-he/{id}/xoa` (`Admin(owner)`). Views `app/Views/admin/contacts/index.php`, `show.php`.

**Việc còn thiếu so với yêu cầu nhóm:** Không lưu ai xử lý, khi nào, đã trả lời gì (chỉ có trong `activity_logs`). Chưa trả lời được bằng email ngay trong hệ thống (UC-7.2).

---

### UC-7.2 Gửi email CSKH

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Nhân viên quầy, Chủ tiệm / Hệ thống, Gmail SMTP |
| Mục tiêu | Trả lời khách bằng email ngay trong trang quản trị và lưu lại nội dung đã trả lời. |
| Mức ưu tiên / Hiện trạng | P2 / ❌ **[Đề xuất]** |
| Tiền điều kiện | Đăng nhập `staff`/`owner`; `.env` có `MAIL_USERNAME`, `MAIL_PASSWORD` (Mailer báo lỗi nếu thiếu, `app/Services/Mailer.php:20-22`); có địa chỉ email của khách (từ `contacts.email` hoặc `users.email`). |
| Kích hoạt | Bấm "Trả lời qua email" ở trang chi tiết liên hệ; hoặc ở trang đánh giá, chi tiết đơn, chi tiết khách (đề xuất). |
| Hậu điều kiện (thành công) | Thư đã gửi; có dòng `customer_emails` lưu nội dung; tin liên hệ chuyển `handled` (nếu trả lời từ liên hệ); có `activity_logs`. |
| Quan hệ | «extend» UC-7.1, UC-7.4, UC-7.5. Được «include» bởi UC-7.3 (thư báo tặng mã). |
| Luồng BA liên quan | F-15 (thông báo), Q-10 (dịch vụ email) |

**Luồng chính:**
1. Người xử lý mở chi tiết tin liên hệ (hoặc màn hình khác có thông tin khách).
2. Hệ thống hiện form "Trả lời qua email": người nhận (điền sẵn, chỉ đọc), tiêu đề (điền sẵn "Re: Liên hệ từ <tên>" hoặc "Về đơn hàng <mã>"), nội dung, và có thể chọn mẫu thư (xin lỗi, cảm ơn, hướng dẫn).
3. Người xử lý soạn nội dung, bấm "Gửi".
4. Hệ thống gửi `POST /admin/lien-he/{id}/tra-loi` (hoặc `POST /admin/email-khach` với `to_type`/`to_id`).
5. Hệ thống kiểm tra tiêu đề 3–150 ký tự, nội dung 10–5000 ký tự; giới hạn tần suất (gợi ý 20 thư/người xử lý/giờ).
6. Hệ thống dựng thân thư HTML (thoát ký tự, xuống dòng thành `<br>`, chân thư có tên/điện thoại tiệm từ `settings`) và gọi `Mailer::send($to, $subject, $html)` (`Mailer.php:13`).
7. Gửi thành công → hệ thống lưu `customer_emails` (`status = 'sent'`), đổi liên hệ sang `handled`, ghi `activity_logs` (`email.send`).
8. Hệ thống báo "Đã gửi email cho <email>."

**Luồng thay thế / ngoại lệ:**
- E1 (tại bước 5): Dữ liệu sai → thông báo cụ thể, giữ nội dung đã soạn.
- E2 (tại bước 6): Mailer ném `RuntimeException` (chưa cấu hình, không kết nối, SMTP từ chối) → lưu `customer_emails` với `status = 'failed'` và `error`, không đổi trạng thái liên hệ, báo "Chưa gửi được email: <lỗi rút gọn>. Nội dung đã được lưu nháp." Ghi `error_log`.
- A1: Khách không có email (đơn tại quầy chỉ có số điện thoại) → ẩn form, hiện gợi ý gọi điện.

**Quy tắc nghiệp vụ:**
- Chỉ gửi tới địa chỉ có sẵn trong hệ thống, không cho gõ địa chỉ tự do (tránh dùng hệ thống để gửi thư rác).
- Gửi đồng bộ trong request (Mailer đang tự viết SMTP, timeout 15 giây, `Mailer.php:24-28`).
- Không gửi kèm dữ liệu nhạy cảm (mật khẩu, thông tin thanh toán đầy đủ).

**Dữ liệu (đề xuất):**

```sql
CREATE TABLE customer_emails (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  to_email    VARCHAR(150) NOT NULL,
  user_id     INT UNSIGNED NULL,
  contact_id  INT UNSIGNED NULL,
  order_id    INT UNSIGNED NULL,
  incident_id INT UNSIGNED NULL,        -- UC-7.5
  subject     VARCHAR(150) NOT NULL,
  body        TEXT NOT NULL,
  status      ENUM('sent','failed') NOT NULL,
  error       VARCHAR(255) NULL,
  sent_by     INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
  -- khoá ngoại tới users, contacts, orders: ON DELETE SET NULL
) ENGINE=InnoDB;
```

Đọc `contacts`, `users.email`, `orders`, `settings`. Ghi `customer_emails`, `contacts.status`, `activity_logs`.

**Giao diện & route (đề xuất):** `POST /admin/lien-he/{id}/tra-loi`; `POST /admin/khach-hang/{id}/email`; `POST /admin/don-hang/{id}/email`; middleware `Admin(owner,staff)` (khách hàng: `Admin(owner)` như `/admin/khach-hang` hiện tại). Lịch sử thư hiện ở trang chi tiết liên hệ/đơn/khách.

**Việc còn thiếu so với yêu cầu nhóm:** Toàn bộ UC. Hiện chỉ có `mailto:` trong trang chi tiết liên hệ (`app/Views/admin/contacts/show.php:28`) và `Mailer` mới dùng cho mã quên mật khẩu và xác nhận đơn (`Mailer.php:101`, `:117`).

---

### UC-7.3 Xử lý khách không hài lòng (tặng mã giảm giá)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chủ tiệm / Hệ thống, Khách hàng (nhận mã) |
| Mục tiêu | Tặng riêng một khách mã giảm giá để dùng lần sau, bù cho trải nghiệm không tốt. |
| Mức ưu tiên / Hiện trạng | P2 / ❌ **[Đề xuất]** |
| Tiền điều kiện | Đăng nhập `owner` (gợi ý; nhóm có thể mở cho `staff` với trần giá trị); khách có tài khoản (`users`). |
| Kích hoạt | Từ đánh giá thấp (UC-7.4), tin liên hệ (UC-7.1), sự cố (UC-7.5) hoặc trang chi tiết khách, bấm "Tặng mã". |
| Hậu điều kiện (thành công) | Ví khách (`user_coupons`) có thêm một mã chưa dùng; có ghi chú lý do và người tặng; khách thấy mã ở `/tai-khoan/diem`; (tuỳ chọn) khách nhận email. |
| Quan hệ | «include» UC-7.2 (thư báo, tuỳ chọn). Dùng chung ví với UC-3.6. Mã được dùng ở UC-2.3. |
| Luồng BA liên quan | F-16 (câu hỏi mở "mã công khai hay mã riêng"), F-17 |

**Luồng chính:**
1. Chủ tiệm bấm "Tặng mã" ở màn hình nguồn (đánh giá/liên hệ/sự cố/khách). Hệ thống điền sẵn khách và liên kết nguồn.
2. Hệ thống hiện form: chọn một **mẫu mã tặng** đang chạy (mã có cờ "chỉ phát vào ví", xem Dữ liệu) hoặc tạo nhanh mã mới (loại, giá trị, đơn tối thiểu, hạn dùng); lý do tặng (bắt buộc); có gửi email báo khách không.
3. Chủ tiệm bấm "Tặng".
4. Hệ thống gửi `POST /admin/khach-hang/{id}/tang-ma`.
5. Hệ thống mở giao dịch, khoá dòng `users`; kiểm tra mã là mã chỉ phát vào ví, đang chạy, khách chưa giữ đủ `per_user_limit` mã này.
6. Hệ thống thêm `user_coupons` (`source = 'gift'`, `granted_by`, `note`, `incident_id` nếu có).
7. Hệ thống ghi `activity_logs` (`coupon.gift`).
8. Nếu chọn gửi email → thực hiện UC-7.2 với mẫu "Tiệm gửi bạn mã <CODE> …". Lỗi gửi thư không huỷ việc tặng mã.
9. Hệ thống báo "Đã tặng mã <CODE> cho <tên khách>."

**Luồng thay thế / ngoại lệ:**
- A1 (tại bước 1): Người không hài lòng không có tài khoản (chỉ gửi liên hệ, hoặc đơn tại quầy) → không tặng vào ví được; gợi ý đọc mã công khai qua điện thoại/email.
- E1 (tại bước 5): Mã hết hạn/tắt → "Mã <CODE> hiện không còn hiệu lực."; khách đã có đủ số lần → "Khách đã có mã <CODE> đủ N lần."; lý do rỗng → "Vui lòng nhập lý do tặng mã."

**Quy tắc nghiệp vụ:**
- Mã tặng không xuất hiện ở danh sách đổi điểm và không ai nhập tay dùng được nếu không có trong ví.
- Mã tặng dùng một lần như mã đổi điểm; đơn dùng mã bị huỷ thì mã quay về ví (đã có sẵn ở `PricingRepository.php:167-179`).
- Gợi ý trần: mỗi khách tối đa 1 mã tặng/30 ngày; giá trị tối đa do chủ tiệm cấu hình (nhóm chọn).

**Dữ liệu (đề xuất):**
- Đánh dấu mã "chỉ phát vào ví". Hai cách, nhóm chọn:
  - Cách 1 (ít sửa code nhất): cho phép `coupons.points_cost = 0` nghĩa là "mã riêng, không đổi bằng điểm". Code hiện tại đã cư xử đúng ý: danh sách đổi điểm chỉ lấy `points_cost > 0` (`LoyaltyRepository.php:55`), đổi điểm từ chối `points_cost <= 0` (`LoyaltyService.php:105-107`), còn thanh toán bắt buộc phải có trong ví khi `points_cost IS NOT NULL` (`PricingService.php:273`). Chỉ cần sửa form quản trị đang chặn tối thiểu 1 (`app/Services/AdminCouponService.php:136`). Nhược: nghĩa của cột bị "ngầm".
  - Cách 2 (rõ ràng): thêm `coupons.wallet_only TINYINT(1) NOT NULL DEFAULT 0` và sửa `PricingService::couponError` kiểm tra ví khi `points_cost IS NOT NULL OR wallet_only = 1`.
- Mở rộng ví:

```sql
ALTER TABLE user_coupons
  ADD COLUMN source      ENUM('redeem','gift') NOT NULL DEFAULT 'redeem' AFTER coupon_id,
  ADD COLUMN granted_by  INT UNSIGNED NULL,
  ADD COLUMN note        VARCHAR(255) NULL,
  ADD COLUMN incident_id INT UNSIGNED NULL,   -- UC-7.5
  ADD FOREIGN KEY (granted_by) REFERENCES users(id) ON DELETE SET NULL;
```

- Lưu ý: `LoyaltyRepository::walletCount` đếm mọi dòng của mã trong ví; nếu một mã vừa đổi điểm vừa tặng được thì nên lọc theo `source` (chưa kiểm chứng tác động).

**Giao diện & route (đề xuất):** `GET /admin/khach-hang/{id}` thêm khối "Ví mã" và nút "Tặng mã"; `POST /admin/khach-hang/{id}/tang-ma`, middleware `Admin(owner)`. Trang `/tai-khoan/diem` hiện nhãn "Quà từ tiệm" cho dòng `source = 'gift'`.

**Việc còn thiếu so với yêu cầu nhóm:** Toàn bộ UC. Bảng `user_coupons` có sẵn nhưng chỉ dùng cho đổi điểm (`schema.sql:336-345`).

---

### UC-7.4 Xử lý đánh giá

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Nhân viên quầy, Chủ tiệm / Khách hàng (được liên hệ), Hệ thống |
| Mục tiêu | Quán theo dõi đánh giá; ẩn đánh giá vi phạm; với đánh giá xấu thì liên hệ khách, hỏi khách đồng ý xoá rồi mới xoá. |
| Mức ưu tiên / Hiện trạng | P2 / ⚠️ (xem, lọc, ẩn/hiện: đã có; liên hệ trước khi xoá và xoá: chưa có) |
| Tiền điều kiện | Đăng nhập `staff` hoặc `owner`. Có ít nhất một đánh giá. |
| Kích hoạt | Mở mục "Đánh giá" trong quản trị. |
| Hậu điều kiện (thành công) | Hiện trạng: `reviews.is_visible` đổi, điểm món tính lại, có `activity_logs`. Đề xuất: đánh giá có kết quả liên hệ được ghi lại; nếu khách đồng ý thì đánh giá ở trạng thái `deleted`. |
| Quan hệ | «extend» UC-3.4. «include» UC-7.2 (liên hệ qua email, tuỳ chọn). «extend» UC-7.3 (tặng mã bù). Kết quả có thể là UC-3.5 (khách tự xoá). |
| Luồng BA liên quan | F-18; R-19 |

**Luồng chính — (a) Hiện trạng: ẩn/hiện:**
1. Người xử lý mở `/admin/danh-gia`.
2. Hệ thống liệt kê 20 đánh giá/trang (`ReviewService.php:16`, `:114-137`) kèm tên + email khách, tên món, mã đơn (liên kết `/admin/don-hang/{id}`), số sao, nhận xét, trạng thái hiện/ẩn. Bộ lọc: `?sao=1..5`, `?hien-thi=1|0`, `?q=` (tên món/tên khách/mã đơn/nhận xét, ≤ 100 ký tự), `?sap-xep=newest|oldest|low|high`.
3. Người xử lý bấm "Ẩn" một đánh giá → `POST /admin/danh-gia/{id}/an-hien` với `visible=0`.
4. Hệ thống mở giao dịch, khoá dòng đánh giá; nếu trạng thái đã đúng thì không làm gì; ngược lại cập nhật `is_visible` và tính lại điểm món (`ReviewService.php:144-161`).
5. Hệ thống ghi `activity_logs` (`review.hide`/`review.show`, "Đánh giá món <tên>") và báo "Đã ẩn đánh giá. Điểm của món đã được tính lại." (hoặc "Đã hiện lại đánh giá.").

**Luồng chính — (b) [Đề xuất] Liên hệ khách trước khi xoá:**
1. Người xử lý lọc đánh giá thấp (`?sao=1`, `?sao=2`) hoặc thấy nội dung không phù hợp.
2. Người xử lý bấm "Xử lý" một đánh giá. Hệ thống mở trang chi tiết: đánh giá, đơn liên quan (món, tổng tiền, lịch sử), thông tin liên lạc của khách (`users.email`, `users.phone`, `orders.phone`).
3. Người xử lý bấm "Bắt đầu liên hệ". Hệ thống đặt `order_reviews.handling = 'contacting'`, ghi người và thời điểm.
4. Người xử lý liên hệ khách: gọi điện, hoặc gửi email ngay trong hệ thống (UC-7.2), hỏi nguyên nhân, xin lỗi, đề nghị bù (UC-7.3) và hỏi khách có đồng ý gỡ đánh giá không.
5. Người xử lý ghi kết quả vào form "Kết quả liên hệ": một trong `agreed_delete` (khách đồng ý xoá), `customer_will_delete` (khách tự xoá), `refused` (khách không đồng ý), `no_answer` (không liên lạc được), kèm ghi chú (bắt buộc).
6. Nếu `agreed_delete`: người xử lý bấm "Xoá đánh giá" → `POST /admin/danh-gia/{id}/xoa`.
7. Hệ thống kiểm tra đã có kết quả `agreed_delete` (hoặc người thao tác là chủ tiệm và chọn lý do "vi phạm"), mở giao dịch, đặt `order_reviews.status = 'deleted'`, `deleted_by`, `deleted_at`, `delete_note`, xoá `reviews` con, tính lại điểm các món.
8. Hệ thống ghi `activity_logs` (`review.delete`) và báo "Đã xoá đánh giá của đơn <mã>."

**Luồng thay thế / ngoại lệ:**
- A1 (tại bước b5): `customer_will_delete` → đánh giá giữ nguyên; khi khách xoá ở UC-3.5 thì trạng thái xử lý tự thành `done`.
- A2 (tại bước b5): `refused` → **không** được xoá. Nếu nội dung vi phạm (chửi bới, lộ thông tin cá nhân, quảng cáo) thì dùng luồng (a) để ẩn; còn chê thật thì giữ nguyên, có thể phản hồi công khai (tuỳ nhóm).
- A3 (tại bước b5): `no_answer` → ghi lần liên hệ, cho thử lại; sau N lần (gợi ý 3 lần trong 7 ngày) chủ tiệm quyết ẩn hoặc giữ.
- A4 (tại bước b7): Đánh giá vi phạm rõ ràng → chủ tiệm (`owner`) được xoá không cần khách đồng ý nhưng bắt buộc chọn lý do "vi phạm quy định" (nhóm chọn có cho phép không).
- E1 (tại bước a4, b7): Đánh giá không còn → "Không tìm thấy đánh giá."
- E2 (tại bước b7): Chưa có kết quả `agreed_delete` → "Cần ghi nhận khách đồng ý xoá trước khi xoá đánh giá."

**Quy tắc nghiệp vụ:**
- Ẩn ≠ xoá: ẩn giữ dữ liệu, có thể hiện lại; đánh giá ẩn không tính điểm (R-19).
- Xoá đánh giá của khách phải có sự đồng ý của khách được ghi lại (yêu cầu nhóm), trừ ngoại lệ A4 nếu nhóm cho phép.
- Nhân viên và chủ tiệm đều ẩn/hiện được (`config/routes.php:247-248` dùng `$commerceAll`). Đề xuất: xoá chỉ cho `owner`, hoặc cho cả `staff` khi đã có `agreed_delete`.
- Mọi thao tác ghi nhật ký.

**Dữ liệu:**
- Hiện trạng: đọc `reviews` + `users` (`full_name`, `email`, `avatar_url`) + `products` (`name`, `slug`) + `orders.code`; ghi `reviews.is_visible`, `products.rating_avg`, `rating_count`, `activity_logs`.
- Đề xuất: thêm vào `order_reviews` (UC-3.4) các cột `handling ENUM('none','contacting','done') DEFAULT 'none'`, `contact_result ENUM('agreed_delete','customer_will_delete','refused','no_answer') NULL`, `contact_note VARCHAR(500) NULL`, `handled_by INT UNSIGNED NULL`, `handled_at DATETIME NULL`. Nếu cần lưu nhiều lần liên hệ thì tách bảng `review_contacts (id, order_review_id, result, note, staff_id, created_at)`.

**Giao diện & route:**
- Hiện trạng: `GET /admin/danh-gia`, `POST /admin/danh-gia/{id}/an-hien`, middleware `Admin(owner,staff)` (`config/routes.php:247-248`); view `app/Views/admin/reviews/index.php`.
- Đề xuất: `GET /admin/danh-gia/{id}` (chi tiết xử lý), `POST /admin/danh-gia/{id}/lien-he` (ghi kết quả), `POST /admin/danh-gia/{id}/xoa`.

**Việc còn thiếu so với yêu cầu nhóm:** Không có xoá đánh giá; không có quy trình ghi nhận đã liên hệ/khách đồng ý; trang danh sách không hiện số điện thoại khách.

---

### UC-7.5 Xử lý sự cố

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Nhân viên quầy, Chủ tiệm / Khách hàng, Hệ thống, SePay |
| Mục tiêu | Ghi nhận và xử lý đến cùng các tình huống bất thường quanh một đơn, có dấu vết ai làm gì. |
| Mức ưu tiên / Hiện trạng | P3 (tuỳ nhóm chốt) / ❓ — nhóm chưa rõ "sự cố" là gì. Phần dưới liệt kê phương án, **chưa chốt**. |
| Tiền điều kiện | Đăng nhập `staff`/`owner`. Thường gắn với một đơn (`orders`), có thể với một giao dịch ngân hàng chưa khớp. |
| Kích hoạt | Nhân viên phát hiện (giao không được, khách từ chối), khách báo qua liên hệ/điện thoại, hoặc hệ thống phát hiện (tiền về cho đơn đã huỷ). |
| Hậu điều kiện (thành công) | Sự cố có kết luận và cách xử lý; tiền, điểm, mã liên quan đã được điều chỉnh; khách được thông báo. |
| Quan hệ | «include» UC-7.2 (thông báo khách). «extend»: UC-4.1 (huỷ đơn), UC-4.2 (gắn giao dịch), UC-4.3 (hoàn tiền), UC-7.3 (tặng mã bù). Liên quan UC-4.6 (giao hàng, ❓). |
| Luồng BA liên quan | F-11, F-12, F-13; R-06, R-11, R-12, R-13; Q-02 |

**Các loại sự cố hợp lý và cách code hiện tại xử lý:**

| Mã | Loại sự cố | Hiện trạng trên main | Khoảng trống |
|---|---|---|---|
| S1 | **Giao thất bại** (không liên lạc được khách, sai địa chỉ) | Nhân viên huỷ đơn từ `shipping` kèm lý do bắt buộc 3–200 ký tự (`app/Services/AdminOrderService.php:186-195`); lịch sử ghi "Tiệm huỷ: …". | Không có trạng thái "giao thất bại"/"giao lại" (BA F-12, R-06 để ngỏ). Không đếm số lần giao lại. |
| S2 | **Khách bom hàng** (đơn COD, khách từ chối nhận) | Giống S1: huỷ kèm lý do. Món đã làm không trừ kho vì chỉ trừ khi hoàn tất (`OrderService.php:223`). | Không đánh dấu khách, không đếm số lần bom, không chặn COD với khách có tiền sử. |
| S3 | **Sai món / thiếu món / món lỗi** (khiếu nại sau khi nhận) | Đơn đã `completed` là trạng thái cuối, không huỷ được (`OrderService.php:30`); hoàn tiền chỉ cho đơn đã huỷ (`PaymentService.php:373-375`). Không có cách ghi nhận trong hệ thống. | Không có hoàn một phần (BA R-13 để ngỏ), không có giao bù, không thu hồi điểm (BA F-17 để ngỏ). |
| S4 | **Tiền về nhưng đơn đã huỷ** (khách chuyển sau khi hết hạn 15 phút) | Giao dịch được lưu ở `bank_transactions` với `payment_id = NULL` (chưa khớp), ghi `error_log` (`PaymentService.php:247-249`, `:268-276`). Nhân viên thấy ở `/admin/giao-dich` nhưng không gắn được vào đơn đã huỷ vì cần yêu cầu thanh toán còn `pending` (`PaymentService.php:318-327`). | Không có nút "đã hoàn cho giao dịch này"; giao dịch nằm mãi ở danh sách chưa khớp. |
| S5 | **Thanh toán lỗi khác**: chuyển thiếu tiền, sai nội dung | Lưu "chưa khớp"; nhân viên gắn tay khi đủ tiền (UC-4.2). Thiếu tiền thì không gắn được. | Không xử lý thu thêm/hoàn phần thiếu. |
| S6 | **Chuyển thừa tiền** | Đủ hoặc thừa đều được coi là đã trả (`$transfer->amount < $payment->amount` mới bị từ chối, `PaymentService.php:256`). | Không ghi nhận phần thừa để hoàn (BA F-10 để ngỏ). |
| S7 | **Khách đã chuyển nhưng đơn tự huỷ** | Nếu khách bấm "Tôi đã chuyển khoản" thì đơn không tự huỷ (`app/Services/PaymentService.php:189-205`). Nếu không bấm: như S4. | Như S4. |
| S8 | **Đơn đã thanh toán bị huỷ** | Có: nhân viên chuyển tiền ngoài hệ thống rồi bấm "Đã hoàn tiền" (UC-4.3, `PaymentService.php:358-395`). | Chỉ thiếu thông báo cho khách. |

**Luồng chính — [Đề xuất] luồng chung cho mọi sự cố:**
1. Người xử lý mở chi tiết đơn (hoặc giao dịch chưa khớp, hoặc tin liên hệ) và bấm "Ghi nhận sự cố".
2. Hệ thống hiện form: loại sự cố (S1–S7 hoặc "Khác"), mô tả (bắt buộc), nguồn (nhân viên phát hiện / khách báo / hệ thống), đơn và giao dịch liên quan (điền sẵn).
3. Người xử lý gửi. Hệ thống lưu `incidents` (`status = 'open'`), ghi `activity_logs`, thêm dòng lịch sử đơn "Ghi nhận sự cố: <loại>" (không đổi trạng thái đơn).
4. Người xử lý liên hệ khách (điện thoại hoặc UC-7.2), cập nhật `status = 'in_progress'` và ghi chú.
5. Người xử lý chọn cách xử lý, hệ thống dẫn tới thao tác tương ứng:
   - Huỷ đơn (UC-4.1) — S1, S2.
   - Hoàn toàn bộ (UC-4.3) — S8, và S4 khi có thao tác mới "Đã hoàn cho giao dịch chưa khớp".
   - Hoàn một phần [mới] — S3, S6: nhập số tiền ≤ số đã thu, ghi `incidents.refund_amount`.
   - Tặng mã bù (UC-7.3) — S3, S1 lỗi do quán.
   - Giao bù/làm lại món [mới] — S3: tạo đơn mới 0 đồng liên kết `incidents` (*nhóm chọn*).
   - Không xử lý (khách sai) — S2, ghi kết luận.
6. Người xử lý đóng sự cố: chọn kết luận `resolved` hoặc `rejected`, ghi kết quả.
7. Hệ thống lưu `resolved_at`, `handled_by`; nếu chọn thì gửi email kết quả cho khách (UC-7.2).

**Luồng thay thế / ngoại lệ:**
- A1 (S2): Khách có ≥ N lần bị huỷ vì bom hàng (gợi ý N = 2) → hệ thống gắn cờ `users.cod_blocked = 1` (đề xuất); trang thanh toán ẩn COD cho khách đó, chỉ cho chuyển khoản. Chủ tiệm gỡ cờ được.
- A2 (S4): Hệ thống tự tạo sự cố `open` loại S4 khi giao dịch tiền vào khớp nội dung với một đơn đã huỷ (thay cho chỉ ghi `error_log`).
- A3 (S3, đơn có điểm): chủ tiệm chọn thu hồi điểm → ghi `point_transactions` số âm, giảm `users.points` không dưới 0 (*nhóm chọn*, BA F-17 để ngỏ).
- E1: Hoàn một phần lớn hơn số đã thu → "Số tiền hoàn không được lớn hơn số khách đã trả."
- E2: Đóng sự cố khi chưa có kết luận → "Vui lòng ghi kết quả xử lý."

**Quy tắc nghiệp vụ (đề xuất):**
- Mỗi sự cố gắn tối đa một đơn; một đơn có thể có nhiều sự cố.
- Trạng thái: `open` → `in_progress` → `resolved` | `rejected`. Không mở lại sau khi đóng (tạo sự cố mới).
- Mọi thao tác tiền (hoàn toàn bộ/một phần) chỉ ghi sổ, việc chuyển tiền làm ngoài hệ thống (giống R-13).
- Lý do huỷ cho S1/S2 nên chọn từ danh sách cố định để đếm được (ví dụ "Giao thất bại", "Khách không nhận hàng"), không chỉ gõ tự do như hiện tại.

**Dữ liệu (đề xuất):**

```sql
CREATE TABLE incidents (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id            INT UNSIGNED NULL,
  user_id             INT UNSIGNED NULL,
  bank_transaction_id INT UNSIGNED NULL,
  contact_id          INT UNSIGNED NULL,
  type        ENUM('delivery_failed','refused_cod','wrong_item','late_payment','payment_mismatch','overpaid','other') NOT NULL,
  source      ENUM('staff','customer','system') NOT NULL,
  description VARCHAR(1000) NOT NULL,
  status      ENUM('open','in_progress','resolved','rejected') NOT NULL DEFAULT 'open',
  resolution  ENUM('cancel','refund','partial_refund','coupon','redeliver','none') NULL,
  refund_amount INT UNSIGNED NULL,
  result_note VARCHAR(500) NULL,
  created_by  INT UNSIGNED NULL,
  handled_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL
  -- khoá ngoại tới orders, users, bank_transactions, contacts: ON DELETE SET NULL
) ENGINE=InnoDB;
-- Tuỳ chọn cho A1: ALTER TABLE users ADD COLUMN cod_blocked TINYINT(1) NOT NULL DEFAULT 0;
```

Đọc/ghi thêm: `orders`, `order_status_history`, `payments`, `bank_transactions`, `user_coupons`, `point_transactions`, `activity_logs`.

**Giao diện & route (đề xuất):** `GET /admin/su-co` (danh sách, lọc loại/trạng thái), `GET /admin/su-co/{id}`, `POST /admin/don-hang/{id}/su-co` (tạo từ đơn), `POST /admin/giao-dich/{id}/su-co` (tạo từ giao dịch chưa khớp), `POST /admin/su-co/{id}/cap-nhat`, `POST /admin/su-co/{id}/dong`; middleware `Admin(owner,staff)`; hoàn một phần và gỡ cờ COD: `Admin(owner)`.

**Việc còn thiếu so với yêu cầu nhóm:** Cần nhóm chốt: (1) danh sách loại sự cố nào làm; (2) có thêm trạng thái đơn "giao thất bại" không (gắn với Q-02, UC-4.6); (3) có hoàn một phần, thu hồi điểm, chặn COD không.

---

---

User story và tiêu chí chấp nhận của các use case trong file này: xem `../../2-trien-khai/1-user-story/03-sau-mua-cskh.md`.
