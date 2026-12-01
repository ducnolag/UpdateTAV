# Đặc tả use case — Gói 2: Mua hàng

Cập nhật: 01/12/2026 · Đối chiếu code nhánh main

Phạm vi: các use case 2.1–2.9 trong `docs/BA/output/1-tai-lieu/2-quy-trinh-use-case/danh-sach-use-case.md` (xem món, giỏ hàng, đặt hàng, thanh toán VietQR / COD / VNPAY, mail biên nhận, đặt một phần giỏ, tuỳ chọn món), kèm 3 use case con tách ra để vẽ sơ đồ (2.3.1, 2.3.2, 2.5.1).

Quy ước:
- Đường dẫn `file:dòng` tính trên nhánh `main` tại thời điểm cập nhật.
- **Đề xuất** = chưa có trên `main`, viết theo nhánh `btl/php-thuan` hoặc theo BA. Không phải mô tả code hiện có.
- "BA" = `docs/BA/02-luong-nghiep-vu.md` (F-xx) và `docs/BA/03-quy-tac-nghiep-vu.md` (R-xx). Hai tài liệu này là đề xuất, chưa chốt.
- Thuật ngữ: *khách vãng lai* = chưa đăng nhập; *khách hàng / thành viên* = đã đăng nhập (role `customer`); *dòng giỏ* = một món + một bộ lựa chọn; *yêu cầu thanh toán* = một dòng bảng `payments`.

## Danh sách use case

| Mã | Tên | Hiện trạng (note.md) | Ưu tiên |
|---|---|---|---|
| UC-2.1 | Xem và tìm món | ✅ | P1 |
| UC-2.2 | Quản lý giỏ hàng | ⚠️ | P1 |
| UC-2.3 | Đặt hàng | ⚠️ | P1 |
| UC-2.3.1 | Áp / gỡ mã giảm giá (tách từ 2.3) | ✅ | P1 |
| UC-2.3.2 | Tính tiền đơn: khuyến mãi, hạng, phí giao (tách từ 2.3) | ✅ | P1 |
| UC-2.4 | Đặt một phần giỏ hàng | ❌ (có ở `btl/php-thuan`) | P1 |
| UC-2.5 | Thanh toán chuyển khoản VietQR | ✅ | P1 |
| UC-2.5.1 | Hết hạn thanh toán (tách từ 2.5) | ✅ | P1 |
| UC-2.6 | Thanh toán COD | ✅ | P1 |
| UC-2.7 | Thanh toán qua cổng VNPAY | ❌ (có ở `btl/php-thuan`) | P1 |
| UC-2.8 | Nhận mail xác nhận đã thanh toán | ❌ (có ở `btl/php-thuan`) | P1 |
| UC-2.9 | Chọn tuỳ chọn / giá trên món | ❓ | P2 (chờ chốt) |

Ưu tiên lấy theo note.md mục V (P1 cho 2.2 cookie, 2.3 tranh món cuối, 2.4, 2.7, 2.8) và theo BA F-07…F-10 (P1) cho các mục đã có.

---

### UC-2.1 Xem và tìm món

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách vãng lai, khách hàng / — |
| Mục tiêu | Tìm món theo danh mục hoặc từ khoá, xem chi tiết món để quyết định thêm vào giỏ |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Không có. Không cần đăng nhập |
| Kích hoạt | Khách mở `/san-pham`, bấm một danh mục, gõ ô tìm kiếm hoặc bấm một món |
| Hậu điều kiện (thành công) | Khách thấy danh sách món hoặc trang chi tiết món. Không ghi gì vào CSDL |
| Quan hệ | «extend» bởi UC-2.2 (thêm vào giỏ từ trang chi tiết / bảng "Thêm nhanh"); «include» UC-2.9 khi món có nhóm lựa chọn |
| Luồng BA liên quan | F-07; R-07 |

**Luồng chính:**
1. Khách mở `/san-pham`.
2. Hệ thống hiện cả thực đơn chia theo danh mục (không phân trang), mỗi danh mục sắp theo kiểu mặc định "Bán chạy" (`ProductController.php:84-86`, `CatalogService::fullMenu`).
3. Khách chọn một danh mục.
4. Hệ thống chuyển tới `/san-pham/danh-muc/{slug}`, hiện món của danh mục, 12 món mỗi trang (`CatalogService.php:15`).
5. Khách chọn kiểu sắp xếp (`?sap-xep=`) hoặc trang (`?trang=`).
6. Hệ thống sắp lại theo một trong 5 kiểu: `moi-nhat`, `ban-chay`, `gia-tang`, `gia-giam`, `ten` (`CatalogService.php:19-25`).
7. Khách bấm vào một món.
8. Hệ thống mở `/san-pham/{slug}`: ảnh, mô tả, giá, giá cũ, các nhóm lựa chọn, ô ghi chú, ô số lượng (1–50), đánh giá, món liên quan (8 món cùng danh mục) (`ProductController.php:29-51`).

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 1: khách gõ từ khoá (`?q=`). Hệ thống cắt khoảng trắng thừa, giới hạn 100 ký tự, tách tối đa 6 từ; mỗi từ phải có trong **tên hoặc mô tả** món; món có tên chứa nguyên cụm từ xếp trước (`CatalogService.php:88-116`, `ProductRepository.php:41-63, 153-169`). Tiêu đề trang: "Tìm kiếm: <từ khoá>".
- A2 — tại bước 7: khách bấm "Thêm nhanh" trên thẻ món. Trình duyệt gọi `GET /api/mon/{id}` lấy món và nhóm lựa chọn dạng JSON rồi hiện bảng chọn nhanh (`ProductController.php:54-65`). Tiếp tục UC-2.2.
- A3 — tại bước 8: món có `status = 'sold_out'`. Trang vẫn hiện món, gắn nhãn "Tạm hết", hiện cảnh báo "Món này đang tạm hết. Bạn xem các món khác trong …" và không có form thêm giỏ (`products/show.php:118-127`).
- E1 — tại bước 3 hoặc 7: slug không tồn tại, món `hidden`, hoặc danh mục đã tắt (`categories.is_active = 0`). Hệ thống trả 404 "Không tìm thấy trang" (`ProductRepository.php:79-89`).
- E2 — tại A2: món không còn. JSON 404 "Món này không còn trên thực đơn."
- E3 — tại A1: không có món khớp. Trang hiện danh sách rỗng (tổng 0).

**Quy tắc nghiệp vụ:**
- Món `hidden` và món thuộc danh mục tắt không bao giờ hiện (`ProductRepository.php:155`).
- Món `sold_out` vẫn hiện nhưng không thêm được vào giỏ (R-07).
- Ký tự `%` và `_` trong từ khoá được escape, người dùng không tự chèn ký tự đại diện LIKE (`ProductRepository.php:172-175`).
- Kiểu sắp xếp lạ trên URL bị thay bằng `ban-chay`.

**Dữ liệu:** đọc `products` (name, slug, description, price, price_old, image_url, status, sold_count, rating_avg, rating_count), `categories` (is_active, slug), `product_options`, `product_option_choices`, `reviews`. Không ghi.

**Giao diện & route:**
- `GET /san-pham` — trang thực đơn (`products/index.php`).
- `GET /san-pham/danh-muc/{slug}` — theo danh mục.
- `GET /san-pham/{slug}` — chi tiết (`products/show.php`).
- `GET /api/mon/{id}` — JSON cho "Thêm nhanh".
- Không middleware (`config/routes.php:32-34, 188`).

**Việc còn thiếu so với yêu cầu nhóm:** note.md ghi "tìm theo tên"; code tìm cả trong mô tả. Không phải lỗi, chỉ cần thống nhất khi viết báo cáo.

---

### UC-2.2 Quản lý giỏ hàng

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách vãng lai, khách hàng / — |
| Mục tiêu | Gom các món muốn mua (kèm lựa chọn, số lượng, ghi chú) trước khi đặt |
| Mức ưu tiên / Hiện trạng | P1 / ⚠️ (giỏ khách vãng lai đang ở session, chưa có cookie mã giỏ — tiêu chí D3) |
| Tiền điều kiện | Món đang `available`, danh mục đang bật |
| Kích hoạt | Khách bấm "Thêm vào giỏ" ở trang món / bảng "Thêm nhanh", hoặc sửa số lượng / xoá ở trang `/gio-hang` hay giỏ trượt (mini-cart) |
| Hậu điều kiện (thành công) | Khách vãng lai: giỏ cập nhật trong `$_SESSION['cart']`. Thành viên: bảng `cart_items` cập nhật. Số trên biểu tượng giỏ (`$_SESSION['cart_count']`) được tính lại |
| Quan hệ | «include» UC-2.9 (kiểm tra lựa chọn); «extend» UC-2.1; là tiền đề của UC-2.3 và UC-2.4. Có use case con "Gộp giỏ khi đăng nhập" (luồng A4) gắn với UC-1.2 / 1.3 |
| Luồng BA liên quan | F-08; R-01, R-02, R-20 |

**Luồng chính (thêm món):**
1. Khách chọn lựa chọn, số lượng, ghi chú rồi bấm "Thêm vào giỏ".
2. Trình duyệt gửi `POST /gio-hang/them` gồm `product_id`, `choice_ids[]`, `quantity`, `note`, CSRF token. Không gửi giá.
3. Hệ thống kiểm tra số lượng là số nguyên 1–50 (`CartService.php:433-438`).
4. Hệ thống làm sạch ghi chú: bỏ ký tự điều khiển, tối đa 255 ký tự (`CartService.php:454-469`).
5. Hệ thống chuẩn hoá `choice_ids`: bỏ trùng, sắp tăng dần (`CartService.php:441-452`).
6. Hệ thống đọc món từ CSDL (chỉ món thuộc danh mục đang bật) và kiểm tra trạng thái (`CartService.php:50-56`, `CartRepository.php:21-39`).
7. Hệ thống kiểm tra bộ lựa chọn theo UC-2.9 (`CartService.php:57-61`).
8. Hệ thống tạo khoá dòng `"<product_id>:<choice_ids>"`. Nếu dòng đã có thì cộng dồn số lượng; nếu là dòng mới thì kiểm tra giỏ chưa đủ 50 dòng (`CartService.php:67-78`).
9. Hệ thống ghi: khách vãng lai → session; thành viên → `INSERT … ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + n, 50)` (`CartService.php:80-91`, `CartRepository.php:104-114`).
10. Hệ thống tính lại giỏ từ CSDL và trả JSON (nếu `Accept: application/json`) hoặc flash + chuyển về `/gio-hang`. Thông báo: `Đã thêm "<tên món>" vào giỏ hàng.`

**Luồng thay thế / ngoại lệ:**
- A1 — Sửa số lượng: khách đổi số ở `/gio-hang` → `POST /gio-hang/cap-nhat` (`line`, `quantity`). Hệ thống kiểm tra 1–50, dòng phải còn trong giỏ và còn đặt được, rồi đặt lại số lượng. Thông báo "Đã cập nhật số lượng." (`CartService.php:98-118`).
- A2 — Xoá một dòng: `POST /gio-hang/xoa` (`line`). Khoá dòng sai dạng hoặc không có thì coi như đã xoá. Thông báo "Đã xoá món khỏi giỏ hàng." (`CartService.php:121-129`).
- A3 — Xoá hết: `POST /gio-hang/xoa-het`. Thông báo "Đã xoá toàn bộ giỏ hàng." (`CartService.php:131-140`).
- A4 — Gộp giỏ khi đăng nhập (mật khẩu, Google, sau đăng ký): `AuthService::completeLogin` gọi `mergeGuestCartIntoUser` (`AuthService.php:218-222`). Trong **một giao dịch**: bỏ dòng có món đã bị xoá khỏi CSDL; dòng trùng thì cộng dồn nhưng không vượt 50; dòng mới mà giỏ thành viên đã đủ 50 dòng thì bỏ qua; sau đó xoá giỏ trong session (`CartService.php:146-180`).
- A5 — Xem giỏ: `GET /gio-hang`. Với `Accept: application/json` trả JSON cho giỏ trượt (dòng, tổng, `can_checkout`, `max_quantity`) (`CartController.php:23-58`).
- A6 — Món trong giỏ đổi trạng thái sau khi thêm: món `hidden` (hoặc danh mục tắt, hoặc món bị xoá) → dòng bị **xoá hẳn** khỏi giỏ ở lần đọc kế tiếp (`CartService.php:249-253`). Món `sold_out` → dòng vẫn hiện, `available = false`, lý do "Món này đang tạm hết hàng.". Lựa chọn bị tắt / đổi nhóm → lý do "Lựa chọn của món này đã thay đổi. Vui lòng xoá và thêm lại món." (`CartService.php:380-386`).
- E1 — tại bước 3: "Số lượng phải là số nguyên từ 1 đến 50."
- E2 — tại bước 4: "Ghi chú tối đa 255 ký tự." / "Ghi chú chứa ký tự không hợp lệ."
- E3 — tại bước 6: món không có / `hidden` → "Món này không tồn tại hoặc đã ngừng bán."; món `sold_out` → "Món này đang tạm hết hàng."
- E4 — tại bước 8: giỏ đủ 50 dòng → "Giỏ hàng chỉ chứa tối đa 50 dòng món. Vui lòng xoá bớt trước khi thêm món mới."; cộng dồn vượt 50 → "Mỗi món chỉ đặt tối đa 50 phần (trong giỏ đang có <n>)."
- E5 — tại A1: dòng không còn trong giỏ → "Món này không còn trong giỏ hàng. Vui lòng tải lại trang."; dòng không đặt được → trả đúng lý do của dòng (chỉ được xoá).
- Mọi lỗi trả HTTP 422 khi gọi JSON, hoặc flash `error` rồi về `/gio-hang` (`CartController.php:102-118`).

**Quy tắc nghiệp vụ:**
- Giỏ **không lưu giá**. Đơn giá = `products.price` + tổng `price_delta` các lựa chọn, tối thiểu 0; tính lại mỗi lần đọc giỏ (`CartService.php:351-388`; R-01).
- Tối đa 50 dòng, mỗi dòng tối đa 50 phần, ghi chú tối đa 255 ký tự (`CartService.php:19-21`; R-20).
- Cùng món + cùng bộ lựa chọn = cùng dòng, số lượng cộng dồn. Ghi chú mới thay ghi chú cũ (nếu có).
- Tạm tính chỉ cộng các dòng `available` (`CartService.php:270-277`).
- Nút "Thanh toán" chỉ bật khi có ít nhất một dòng đặt được (`hasPurchasableLine`, `cart/index.php:95-96`).
- Mọi POST có CSRF token (`Router.php:41-43`).
- Khách vãng lai: giỏ sống theo phiên. Cookie phiên có `lifetime = 0` (`Session.php:14-15`) nên **đóng trình duyệt là mất giỏ**. Đăng xuất xoá toàn bộ session (`Auth.php:30-34`); giỏ thành viên vẫn còn trong `cart_items`.

**Dữ liệu:**
- Đọc: `products`, `categories.is_active`, `product_options`, `product_option_choices`.
- Ghi (thành viên): `cart_items` (user_id, product_id, choice_ids, quantity, note); khoá duy nhất `(user_id, product_id, choice_ids)` (`schema.sql:207-218`).
- Ghi (khách vãng lai): `$_SESSION['cart']` = mảng [khoá dòng ⇒ product_id, choice_ids, quantity, note]; `$_SESSION['cart_count']`.

**Giao diện & route:** màn hình `cart/index.php`, giỏ trượt (JS); `GET /gio-hang`, `POST /gio-hang/them`, `POST /gio-hang/cap-nhat`, `POST /gio-hang/xoa`, `POST /gio-hang/xoa-het` — không middleware, có CSRF (`routes.php:38-42`).

**Việc còn thiếu so với yêu cầu nhóm:**
- Backlog Q1 / tiêu chí D3 chốt **CSDL + cookie**: bảng `carts` (user_id hoặc `token_hash` SHA-256) + `cart_items.cart_id`, cookie `tav_cart` (64 ký tự hex, HttpOnly, 30 ngày), dọn giỏ vãng lai bỏ quên sau 30 ngày. **Có sẵn ở `btl/php-thuan`:** `database/migrations/001_carts_cookie_token.sql`, `app/Services/CartService.php` (`cartId`, `guestCartIdFromCookie`), `app/Repositories/CartRepository.php`, `bin/cleanup-carts.php`.
- Khi gộp giỏ, dòng bị bỏ (giỏ đủ 50 dòng) hoặc số lượng bị cắt về 50 **không báo cho khách**.
- Ô ghi chú ở trang món có `maxlength="200"` (`products/show.php:181`) trong khi máy chủ cho 255. Nên thống nhất một số.

---

### UC-2.3 Đặt hàng

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Gmail (thư xác nhận đặt đơn) |
| Mục tiêu | Chuyển giỏ hàng thành đơn hàng với giá, phí, ưu đãi được chốt tại thời điểm đặt |
| Mức ưu tiên / Hiện trạng | P1 / ⚠️ (thiếu cơ chế "còn 1 món", xem mục Tranh món cuối) |
| Tiền điều kiện | Đã đăng nhập; giỏ có ít nhất 1 dòng đặt được; kênh bán `web` đang bật; đang trong giờ nhận đơn |
| Kích hoạt | Khách bấm "Thanh toán" ở giỏ, rồi bấm "Đặt hàng" ở `/thanh-toan` |
| Hậu điều kiện (thành công) | Có 1 dòng `orders` (`status = 'pending'`, `payment_status = 'unpaid'`), các dòng `order_items`, 1 dòng `order_status_history`; nếu có mã: `coupons.used_count + 1`, 1 dòng `coupon_usages` (và `user_coupons.used_order_id` với mã đổi điểm); nếu chuyển khoản: 1 dòng `payments`; giỏ trống; mã đã áp bị quên khỏi session; thư xác nhận được gửi sau khi trả trang |
| Quan hệ | «include» UC-2.3.2 (tính tiền); «extend» bởi UC-2.3.1 (mã giảm giá); «include» một trong UC-2.5 / UC-2.6 / UC-2.7 (theo phương thức); «include» UC-1.2 khi chưa đăng nhập; dùng dữ liệu UC-1.5 (sổ địa chỉ); «extend» bởi UC-2.4 (đề xuất) |
| Luồng BA liên quan | F-09, F-15; R-01…R-05, R-08, R-09, R-21 |

**Luồng chính:**
1. Khách bấm "Thanh toán" ở `/gio-hang`.
2. Hệ thống (AuthMiddleware) kiểm tra đăng nhập và tài khoản không bị khoá.
3. Hệ thống dựng trang `/thanh-toan` (`CheckoutService::page`, `CheckoutService.php:102-120`): danh sách dòng đặt được và dòng không đặt được, khu vực giao đang bật, **sổ địa chỉ** của khách (địa chỉ mặc định đứng đầu), các phương thức thanh toán đang bật, giờ mở cửa, bảng tóm tắt tiền (UC-2.3.2).
4. Hệ thống chọn sẵn cách nhận "Giao tận nơi" và **địa chỉ đầu tiên trong sổ có khu vực còn giao** (thường là địa chỉ mặc định) (`CheckoutService.php:176-205`).
5. Khách chọn cách nhận hàng (giao tận nơi / đến lấy) và chọn một địa chỉ trong sổ (dạng danh sách radio, như Shopee / TikTok Shop) hoặc "Giao đến địa chỉ khác".
6. Hệ thống tính thử lại bằng `GET /thanh-toan` (Accept JSON) mỗi khi đổi lựa chọn và cập nhật bảng tóm tắt, không tải lại trang (`CheckoutController.php:29-36`).
7. Khách (tuỳ chọn) áp mã giảm giá — UC-2.3.1.
8. Khách chọn phương thức thanh toán, nhập ghi chú đơn (tối đa 500 ký tự), bấm "Đặt hàng".
9. Trình duyệt gửi `POST /thanh-toan` gồm `fulfillment`, `address_id` hoặc (`receiver_name`, `phone`, `zone_id`, `address_line`, `save_address`), `note`, `payment_method`. Mọi trường tiền trong request bị bỏ qua.
10. Hệ thống kiểm tra trước giao dịch: kênh `web` bật, đang trong giờ, `fulfillment` hợp lệ, `payment_method` đang bật, ghi chú ≤ 500 ký tự (`CheckoutService.php:218-238`).
11. Hệ thống mở **giao dịch CSDL** (`CheckoutService.php:256-375`) và:
    1. khoá dòng `users` của khách bằng `SELECT … FOR UPDATE` (`OrderRepository.php:55-58`) — hai lần bấm của cùng khách chạy lần lượt;
    2. đọc lại giỏ từ CSDL, **kiểm tra lại từng dòng còn đặt được** (`CheckoutService.php:262-273`);
    3. lấy thông tin người nhận: từ sổ địa chỉ (`address_id > 0`) hoặc từ form (`CheckoutService.php:382-421`);
    4. tính lại toàn bộ tiền (UC-2.3.2) với mã đang lưu trong session;
    5. kiểm tra lại mã, kiểm tra khu vực có giao;
    6. giữ lượt mã bằng UPDATE có điều kiện (`PricingRepository.php:135-142`);
    7. kiểm tra lại kênh `web` còn bật;
    8. sinh mã đơn `TAV` + 8 ký tự (bỏ I, O, 0, 1), thử tối đa 5 lần nếu trùng (`OrderService.php:55-63`), ghi `orders`;
    9. ghi `order_items`, sao chép tên món, chuỗi lựa chọn, đơn giá, `choice_ids`, ghi chú (chốt giá);
    10. ghi lịch sử `pending` "Khách đặt hàng trên website";
    11. nếu có mã: đánh dấu mã trong ví (mã đổi điểm), ghi `coupon_usages`;
    12. nếu `bank_qr` / `momo_qr`: tạo yêu cầu thanh toán (UC-2.5);
    13. nếu khách tích "Lưu địa chỉ": lưu vào sổ khi sổ chưa đủ 10 và địa chỉ chưa trùng;
    14. xoá giỏ;
    15. commit.
12. Hệ thống quên mã giảm giá trong session, flash "Đặt hàng thành công! Mã đơn của bạn là <mã>." và chuyển tới `/don-hang/{code}` (`CheckoutController.php:56-73`).
13. Sau khi đã trả trang, hệ thống gửi thư xác nhận đặt đơn (`defer` → `Mailer::sendOrderConfirmation`); lỗi thư chỉ ghi log (`CheckoutService.php:442-454`).

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 2: khách chưa đăng nhập. Hệ thống lưu `intended_url = /thanh-toan`, chuyển tới `/dang-nhap`. Sau khi đăng nhập: gộp giỏ (UC-2.2 A4) rồi quay lại `/thanh-toan` (`AuthMiddleware.php:23-26`, `AuthController.php:162-170`).
- A2 — tại bước 5: khách chưa có sổ địa chỉ. Form hiện ô nhập người nhận, số điện thoại, khu vực, địa chỉ và ô "Lưu địa chỉ" (`checkout/index.php:104-150`). Địa chỉ đầu tiên được lưu sẽ thành mặc định.
- A3 — tại bước 5: chọn "Đến lấy tại tiệm". Chỉ cần tên (2–100 ký tự) và số điện thoại; không có phí giao; địa chỉ và khu vực để NULL.
- A4 — tại bước 5: địa chỉ trong sổ thuộc khu vực đã tắt. Radio bị vô hiệu kèm dòng "Tiệm đã ngừng giao tới khu vực này" (`checkout/index.php:88-95`).
- A5 — tại bước 3: có dòng không đặt được. Trang vẫn mở, liệt kê riêng các dòng này và **khoá nút "Đặt hàng"** cho tới khi khách xoá chúng ở giỏ (`checkout/index.php:24`).
- A6 — tại bước 3: ngoài giờ hoặc kênh `web` tắt. Trang vẫn mở, hiện ô cảnh báo và khoá nút đặt.
- E1 — tại bước 3: giỏ không còn dòng đặt được → về `/gio-hang` kèm "Các món trong giỏ hiện không đặt được. Vui lòng chọn món khác." hoặc "Giỏ hàng đang trống. Hãy chọn món trước khi thanh toán." (`CheckoutController.php:46-51`).
- E2 — tại bước 10: kênh tắt → "Tiệm đang tạm ngừng nhận đơn trên website. Bạn vui lòng gọi <store_phone> để đặt món hoặc quay lại sau nhé."; ngoài giờ → "Tiệm nhận đơn online từ <open_time> đến <close_time>[ hôm sau]. Hiện đang ngoài giờ nhận đơn, bạn vui lòng quay lại sau nhé."; "Vui lòng chọn cách nhận hàng."; "Vui lòng chọn phương thức thanh toán."; "Ghi chú cho đơn hàng tối đa 500 ký tự."
- E3 — tại bước 11.2: giỏ trống (thường do bấm hai lần, lần sau chạy sau khi lần trước đã xoá giỏ) → "Giỏ hàng đang trống nên chưa thể đặt hàng."; một món vừa hết / vừa ẩn → `Món "<tên>" trong giỏ hiện không đặt được. Vui lòng xoá món này khỏi giỏ hàng rồi đặt lại.`
- E4 — tại bước 11.3: "Địa chỉ đã chọn không còn trong sổ địa chỉ của bạn. Vui lòng chọn lại."; "Tiệm đã ngừng giao tới khu vực của địa chỉ này. Vui lòng chọn địa chỉ khác."; "Vui lòng nhập tên người nhận (2 - 100 ký tự)."; "Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0."; "Vui lòng nhập địa chỉ nhận hàng (số nhà, ngõ, tên đường...)." (5–255 ký tự); "Vui lòng chọn khu vực giao hàng. Tiệm chỉ giao trong các khu vực có trong danh sách."
- E5 — tại bước 11.5: mã không còn hợp lệ → `<lý do> Hãy gỡ mã rồi đặt lại.`; giao mà không có khu vực → "Tiệm chưa giao hàng tới khu vực này. Vui lòng chọn khu vực khác hoặc đến lấy tại tiệm."
- E6 — tại bước 11.6: người khác vừa dùng lượt mã cuối → "Mã <CODE> vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại."
- E7 — tại bước 11.7: "Tiệm đang tạm ngừng nhận đơn trên website…" (chủ tiệm tắt kênh đúng lúc khách bấm).
- E8 — tại bước 11.11: mã đổi điểm đã dùng ở đơn khác → "Mã <CODE> trong ví của bạn đã được dùng. Hãy gỡ mã rồi đặt lại."
- E9 — tại bước 11.12: phương thức chuyển khoản vừa bị gỡ cấu hình → "Tiệm hiện chưa nhận thanh toán chuyển khoản. Vui lòng chọn phương thức khác."; tổng 0₫ → "Đơn 0₫ không cần chuyển khoản. Vui lòng chọn thanh toán khi nhận hàng." (`PaymentService.php:114-121`).
- E10 — tại bước 11: CSDL báo deadlock (1213) hoặc hết thời gian chờ khoá (1205) → rollback, "Hệ thống đang bận xử lý một yêu cầu khác. Vui lòng bấm đặt hàng lại." (`CheckoutService.php:241-249`, `OrderRepository.php:46-49`).
- Mọi lỗi E2–E10: rollback toàn bộ, flash `error`, giữ lại các trường form (không có trường tiền), quay về `/thanh-toan` (`CheckoutController.php:58-64, 145-154`).

**Quy tắc nghiệp vụ:**
- Mọi số tiền tính lại ở máy chủ ngay trong giao dịch đặt (R-01). Trang xem trước và lúc đặt dùng cùng `PricingService::quote`.
- Đơn mới luôn `status = 'pending'` (Chờ xác nhận), `payment_status = 'unpaid'`, kênh `web`.
- Giờ nhận đơn mặc định 10:30–04:00 hôm sau (`Settings.php:25-26`); cấu hình trống hoặc sai dạng thì không chặn (`CheckoutService.php:57-70`).
- Sổ địa chỉ tối đa 10 địa chỉ (`AddressService.php:17`); sổ đầy thì bỏ qua việc lưu, đơn vẫn đặt được (`CheckoutService.php:361-370`).
- Số điện thoại: `^0\d{9}$` (R-15).
- Mã đơn: `TAV` + 8 ký tự từ `ABCDEFGHJKLMNPQRSTUVWXYZ23456789` (R-25).
- Đơn lưu bản sao tên, lựa chọn, đơn giá; sửa sản phẩm sau đó không làm đổi đơn (R-08).
- Thứ tự khoá trong giao dịch đặt: `users` (FOR UPDATE) → `coupons` (UPDATE có điều kiện) → ghi `orders`. Giữ lượt mã **trước** khi ghi đơn để tránh kẹt chéo (`CheckoutService.php:285-289`; R-09).
- **Không khoá dòng `products`** khi đặt trên web: món được đọc bằng SELECT thường (`CartRepository.php:21-39`).

**Dữ liệu:**
- Đọc: `cart_items` / session, `products`, `product_options`, `product_option_choices`, `addresses` (+ `delivery_zones.is_active`), `delivery_zones`, `promotions`, `membership_tiers` qua `users`, `coupons`, `coupon_usages`, `user_coupons`, `sales_channels` (code `web`, `is_active`), `settings`.
- Ghi: `users` (chỉ khoá), `coupons.used_count`, `orders` (code, channel_id, user_id, fulfillment, receiver_name, phone, address, zone_id, note, subtotal, promotion_discount, coupon_discount, shipping_fee, shipping_discount, total, coupon_id, payment_method, payment_status, status, created_at), `order_items` (order_id, product_id, product_name, options_text, unit_price, quantity, line_total, choice_ids, note), `order_status_history`, `user_coupons.used_order_id`, `coupon_usages`, `payments` (nếu chuyển khoản), `addresses` (nếu lưu), xoá `cart_items`.

**Giao diện & route:** màn hình `checkout/index.php`, `orders/show.php`; `GET /thanh-toan` (HTML hoặc JSON xem trước), `POST /thanh-toan` — middleware `AuthMiddleware`, có CSRF (`routes.php:46-47`).

#### Ca tranh món cuối (2 người cùng đặt)

**Hiện trạng trên `main`:**
- Bảng `products` **không có cột số lượng tồn**, chỉ có `status ∈ {available, sold_out, hidden}` (`schema.sql:106-125`). Nhân viên bấm "Tạm hết" bằng tay (`POST /admin/san-pham/{id}/trang-thai`).
- Hai khách **khác nhau** cùng đặt một món: hai giao dịch khoá hai dòng `users` khác nhau nên chạy song song; cả hai đọc `status = 'available'` và **cả hai đơn đều thành công**. Không có khái niệm "món cuối".
- Cùng một khách bấm hai lần: bị tuần tự hoá bởi khoá `users`; lần sau gặp E3 "Giỏ hàng đang trống nên chưa thể đặt hàng." (R-08).
- Tranh **lượt mã giảm giá cuối** đã được xử lý: `UPDATE coupons SET used_count = used_count + 1 WHERE id = ? AND is_active = 1 AND (usage_limit IS NULL OR used_count < usage_limit)`; ai UPDATE sau nhận `rowCount = 0` → E6. Đây là mẫu nên dùng lại cho món.
- Khoá dòng món theo id tăng dần đã có sẵn nhưng chỉ dùng cho bán tại quầy: `OrderRepository::lockProducts` (`OrderRepository.php:65-76`).

**❓ Cần nhóm chốt "còn 1 món" tính theo đâu** (note.md IV.2):

| Phương án | Cách làm | Ưu | Nhược |
|---|---|---|---|
| PA1. Cột tồn cho món | Thêm `products.stock_qty INT NULL` (NULL = không giới hạn). Nhân viên nhập số phần còn bán trong ngày. Trừ khi đặt, trả lại khi huỷ / hết hạn thanh toán | Đơn giản, chính xác, dễ vẽ sequence, khớp ý "còn 1 món" | Nhân viên phải nhập tồn mỗi ngày; món làm tại chỗ thường không có "tồn" thật |
| PA2. Tính theo nguyên liệu | Dùng `ingredients.stock_qty` và định mức `product_ingredients`; giữ chỗ nguyên liệu khi đặt | Tận dụng module kho (5.4–5.6) | Phức tạp: kho hiện trừ khi đơn **hoàn tất** (`OrderService::onCompleted`), phải đổi sang giữ chỗ khi đặt và trả khi huỷ; sai số định mức; một nguyên liệu dùng cho nhiều món |
| PA3. Chỉ giới hạn trong flash sale | Bảng suất flash sale (vd `flash_sale_items.quota`, `sold`), tranh chấp chỉ xảy ra với món đang flash sale (6.4) | Phạm vi nhỏ, đúng nhu cầu "săn món" | Cần làm module 6.4 trước; món thường vẫn không giới hạn |
| PA4. Giữ trạng thái còn/hết, chỉ khoá dòng | Trong giao dịch đặt: `lockProducts` rồi đọc lại `status` | Chặn được ca "nhân viên vừa bấm Tạm hết đúng lúc khách đặt" | Không giải quyết "còn 1 món" vì không có con số tồn |

**Cơ chế đề xuất (áp cho PA1, tương tự cho PA3) — đủ để vẽ sequence:**
1. Trong `createOrder`, ngay sau `lockUser` và **trước** khi giữ lượt mã: gọi `lockProducts(ids tăng dần)` → `SELECT id, status, stock_qty FROM products WHERE id IN (…) ORDER BY id FOR UPDATE`.
2. Đọc lại giỏ (giá, trạng thái) sau khi đã khoá.
3. Với mỗi dòng (gộp số lượng theo `product_id`): `UPDATE products SET stock_qty = stock_qty - :q WHERE id = :id AND status = 'available' AND (stock_qty IS NULL OR stock_qty >= :q)`. `rowCount = 0` → ném lỗi, rollback.
4. Nếu `stock_qty` về 0: `UPDATE products SET status = 'sold_out'` trong cùng giao dịch.
5. Huỷ đơn / hết hạn thanh toán (UC-2.5.1): cộng trả `stock_qty` trong giao dịch huỷ, khoá đơn trước rồi khoá món (cùng thứ tự với `changeStatus`).
6. Thứ tự khoá thống nhất: `users` → `products` (id tăng dần) → `coupons` → ghi `orders`. Deadlock vẫn rơi vào E10 (đã có).
7. Thông báo đề xuất: `Món "<tên>" chỉ còn <n> phần. Vui lòng giảm số lượng hoặc xoá món khỏi giỏ.` / `Món "<tên>" vừa hết hàng. Vui lòng xoá món khỏi giỏ hàng rồi đặt lại.` (chưa có trong code).

Sequence (A và B cùng đặt 1 phần, `stock_qty = 1`):
1. A: BEGIN; khoá `users#A`; `SELECT … products#7 FOR UPDATE` → giữ khoá X.
2. B: BEGIN; khoá `users#B`; `SELECT … products#7 FOR UPDATE` → **chờ** A.
3. A: `UPDATE products SET stock_qty = 0 … WHERE stock_qty >= 1` → 1 dòng; đặt `sold_out`; ghi đơn; COMMIT → nhả khoá.
4. B: được khoá, đọc `stock_qty = 0`, `status = 'sold_out'` → lỗi "vừa hết hàng"; ROLLBACK; B về `/thanh-toan` kèm thông báo.
5. Nếu dùng UPDATE có điều kiện mà không SELECT FOR UPDATE: B chờ ở câu UPDATE, sau khi A commit thì UPDATE của B khớp 0 dòng → cùng kết quả. FOR UPDATE chỉ cần khi muốn đọc giá trị để báo "chỉ còn n phần".

**Việc còn thiếu so với yêu cầu nhóm:**
- "Khi bấm đặt, kiểm tra lại món còn bán hay đã hết": **đã có** (bước 11.2), nhưng đọc không khoá nên vẫn có khe nhỏ giữa lúc đọc và lúc commit.
- "Còn 1 món mà 2 người cùng đặt": **chưa có**, chờ chốt phương án ở bảng trên.

---

### UC-2.3.1 Áp / gỡ mã giảm giá

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / — |
| Mục tiêu | Xem trước mức giảm của một mã trước khi đặt |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Đang ở `/thanh-toan`, đã đăng nhập |
| Kích hoạt | Khách gõ mã rồi bấm "Áp dụng", hoặc bấm "Gỡ" |
| Hậu điều kiện (thành công) | Mã lưu trong `$_SESSION['checkout_coupon']`; bảng tóm tắt hiện dòng giảm. Chưa giữ lượt mã (lượt chỉ giữ khi đặt, UC-2.3 bước 11.6) |
| Quan hệ | «extend» UC-2.3; «include» UC-2.3.2 |
| Luồng BA liên quan | F-16; R-03, R-05 |

**Luồng chính:**
1. Khách nhập mã (tối đa 30 ký tự) và bấm "Áp dụng".
2. Trình duyệt gửi `POST /thanh-toan/ma-giam-gia` (`coupon_action = apply`, `coupon_code`, kèm `fulfillment`, `address_id`, `zone_id` đang chọn).
3. Hệ thống viết hoa, cắt khoảng trắng; rỗng → lỗi E1.
4. Hệ thống tính thử đơn với mã (UC-2.3.2) theo cách nhận và khu vực đang chọn.
5. Mã hợp lệ: lưu vào session, trả "Đã áp dụng mã <CODE>." cùng bảng tóm tắt mới (`CheckoutController.php:76-108`, `CheckoutService.php:152-164`).

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 1: khách bấm "Gỡ" (`coupon_action = remove`) → xoá khỏi session, "Đã gỡ mã giảm giá."
- A2 — tại bước 2: không có JS → form gửi thường, flash rồi về `/thanh-toan`, giữ lại lựa chọn trong form.
- E1 — "Vui lòng nhập mã giảm giá."
- E2 — tại bước 4 (`PricingService.php:203-290`), lần lượt:
  - sai dạng `^[A-Z0-9_-]{1,30}$` → "Mã giảm giá không hợp lệ.";
  - không có → `Mã giảm giá "<CODE>" không tồn tại.`;
  - tắt → "Mã <CODE> hiện không còn được áp dụng.";
  - chưa tới giờ → "Mã <CODE> chưa đến thời gian áp dụng (bắt đầu từ HH:MM dd/mm/YYYY).";
  - hết hạn → "Mã <CODE> đã hết hạn.";
  - mã đổi điểm chưa có trong ví hoặc đã dùng → "Mã <CODE> là mã đổi bằng điểm; bạn chưa có mã này trong ví hoặc đã dùng rồi.";
  - mã khách mới mà khách đã có đơn không huỷ → "Mã <CODE> chỉ dành cho đơn hàng đầu tiên.";
  - hết tổng lượt → "Mã <CODE> đã hết lượt sử dụng.";
  - khách dùng đủ lượt → "Bạn đã dùng mã <CODE> đủ <n> lần cho phép.";
  - chưa đạt đơn tối thiểu → "Mã <CODE> áp dụng cho đơn có tiền hàng từ <min> (tiền hàng sau khuyến mãi của bạn là <x>).";
  - mã miễn phí giao cho đơn đến lấy → "Mã <CODE> chỉ giảm phí giao hàng, không áp dụng cho đơn đến lấy tại tiệm.";
  - mã miễn phí giao chưa chọn khu vực → "Vui lòng chọn khu vực giao hàng trước khi dùng mã <CODE>.";
  - phí giao bằng 0 → "Đơn này không có phí giao hàng nên không cần dùng mã <CODE>.";
  - không còn gì để giảm → "Đơn này không còn khoản nào để mã <CODE> giảm thêm."
- Lỗi trả HTTP 422 (JSON) hoặc flash `error`; mã **không** được lưu vào session.

**Quy tắc nghiệp vụ:**
- Một mã mỗi đơn. Loại: `percent` (có trần `max_discount`), `fixed`, `free_shipping` (`value` = mức miễn tối đa).
- Đơn tối thiểu so với **tiền hàng sau khuyến mãi tự động và ưu đãi hạng** (`merchandiseAfterPromotions`).
- Mã đã lưu vẫn bị kiểm tra lại từ đầu lúc đặt; không âm thầm bỏ mã (UC-2.3 E5).

**Dữ liệu:** đọc `coupons`, `coupon_usages` (đếm lượt theo khách), `user_coupons` (ví), `orders` (khách mới), `delivery_zones`. Ghi session `checkout_coupon`.

**Giao diện & route:** ô mã trong `checkout/index.php:223-231`; `POST /thanh-toan/ma-giam-gia` — `AuthMiddleware`, CSRF (`routes.php:48`).

---

### UC-2.3.2 Tính tiền đơn (khuyến mãi, hạng thành viên, phí giao theo khu vực)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Hệ thống (được gọi từ UC-2.3, UC-2.3.1) / — |
| Mục tiêu | Ra cùng một con số ở trang xem trước và lúc ghi đơn |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Có danh sách dòng giỏ đã tính đơn giá |
| Kích hoạt | Mở / đổi lựa chọn ở trang thanh toán; áp mã; bấm đặt |
| Hậu điều kiện (thành công) | Một `PriceBreakdown`: subtotal, các dòng khuyến mãi, giảm hạng, phí giao, giảm phí giao, giảm mã, tổng, lỗi mã (nếu có). Không ghi CSDL |
| Quan hệ | Được «include» bởi UC-2.3, UC-2.3.1 (và bán tại quầy 4.4 qua `quoteForCounter`) |
| Luồng BA liên quan | F-09, F-16, F-17; R-02, R-03, R-04 |

**Luồng chính** (`PricingService::quote`, `PricingService.php:39-71`):
1. Bỏ các dòng không đặt được; subtotal = tổng `line_total` các dòng còn lại.
2. Khuyến mãi tự động: lấy `promotions` đang hiệu lực theo ngày giờ và **khung giờ trong ngày** (có thể qua nửa đêm). Mỗi dòng chỉ hưởng **một** chương trình có % cao nhất; `buy_x_discount_y` chỉ áp khi giỏ có món thuộc danh mục X (`PricingService.php:90-152`).
3. Ưu đãi hạng: % của hạng × (subtotal − khuyến mãi), có trần `max_discount` (`PricingService.php:178-197`).
4. Phí giao: nếu giao tận nơi và có khu vực đang bật → `delivery_zones.shipping_fee`; đến lấy → 0.
5. Mã giảm giá (nếu có) — xem UC-2.3.1.
6. Tổng = subtotal − khuyến mãi − hạng − mã + phí giao − giảm phí giao.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 4: khu vực chưa chọn hoặc đã tắt → phí 0, `zone = null`. Lúc đặt, giao tận nơi mà `zone = null` → UC-2.3 E5.
- A2 — tại bước 5: mã không hợp lệ → không ném lỗi, chỉ ghi `couponError`; nơi gọi tự quyết định.

**Quy tắc nghiệp vụ:**
- Tiền là số nguyên đồng; phần trăm làm tròn xuống (`intdiv`) (R-02).
- Không khoản giảm nào làm tiền âm (R-04).
- Thứ tự cố định: khuyến mãi → hạng → mã → phí giao (R-03). Khớp BA.
- Khách bán tại quầy (`userId = 0`) không có hạng, không dùng mã đổi điểm / mã khách mới.

**Dữ liệu:** đọc `promotions`, `categories` của món, `users.tier_id` → `membership_tiers` (discount_percent, max_discount), `delivery_zones` (shipping_fee, is_active), `coupons`, `coupon_usages`, `user_coupons`, `orders`.

**Giao diện & route:** bảng tóm tắt ở `/thanh-toan`; JSON `summary` từ `GET /thanh-toan` (Accept JSON) và `POST /thanh-toan/ma-giam-gia`.

**Việc còn thiếu so với yêu cầu nhóm:** dữ liệu mẫu tạo 3 khu vực với `shipping_fee` mặc định 0 (`schema.sql:571`). Chủ tiệm cần nhập phí ở `/admin/cau-hinh` để "phí giao theo khu vực" có ý nghĩa khi demo.

---

### UC-2.4 Đặt một phần giỏ hàng — **Đề xuất**

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng (chọn món có thể làm khi chưa đăng nhập) / — |
| Mục tiêu | Chỉ đặt một số món trong giỏ; món chưa chọn vẫn ở lại giỏ |
| Mức ưu tiên / Hiện trạng | P1 / ❌ — có sẵn ở `btl/php-thuan` (tiêu chí D4–D5) |
| Tiền điều kiện | Giỏ có ít nhất 1 dòng đặt được |
| Kích hoạt | Khách tích chọn các dòng ở `/gio-hang` rồi bấm "Thanh toán" |
| Hậu điều kiện (thành công) | Đơn chỉ chứa các dòng đã chọn; các dòng đó bị xoá khỏi giỏ; dòng chưa chọn còn nguyên. Nếu đã chọn hết mọi dòng thì xử lý như đặt cả giỏ (xoá giỏ, xoá cookie mã giỏ — D3) |
| Quan hệ | «extend» UC-2.3; dựa trên UC-2.2 |
| Luồng BA liên quan | F-08 (BA ghi "đề xuất: không ở bản đầu"); R-08 |

**Luồng chính** (theo `btl/php-thuan`):
1. Khách tích ô chọn ở các dòng muốn đặt tại `/gio-hang`, bấm "Thanh toán".
2. Trình duyệt gửi `POST /gio-hang/chon` với `lines[]` = khoá các dòng.
3. Hệ thống bỏ khoá lạ / dòng đã bị xoá ở tab khác; dòng đã chọn mà không đặt được → lỗi E2; không còn dòng nào → lỗi E1.
4. Hệ thống lưu danh sách khoá vào `$_SESSION['checkout_lines']` và chuyển tới `/thanh-toan`.
5. Trang thanh toán và bản xem trước chỉ tính các dòng đã chọn (`linesForCheckout`), hiện dấu "đang đặt một phần giỏ".
6. Khách đặt như UC-2.3. Trong giao dịch, hệ thống đọc `linesForCheckout()` thay cho cả giỏ.
7. Sau khi ghi đơn, hệ thống gọi `removeOrderedLines(lines)`: còn dòng khác → chỉ xoá các dòng đã đặt và quên `checkout_lines`; hết dòng → xoá cả giỏ.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 1: khách không tích gì → hệ thống đặt cả giỏ (không có `checkout_lines`).
- A2 — tại bước 5: mọi dòng đã chọn bị xoá ở tab khác → quay về đặt cả giỏ.
- E1 — tại bước 3: "Vui lòng chọn ít nhất một món để thanh toán."
- E2 — tại bước 3: `Món "<tên>" hiện không đặt được. Vui lòng bỏ chọn món này.`
- Lỗi khi đặt: như UC-2.3.

**Quy tắc nghiệp vụ:**
- Danh sách dòng chọn lưu ở session, không lưu ở CSDL.
- Việc xoá dòng đã đặt nằm **trong cùng giao dịch** tạo đơn.

**Dữ liệu:** đọc / ghi `$_SESSION['checkout_lines']`; xoá `cart_items` theo (`cart_id`, `product_id`, `choice_ids`) trên nhánh `btl/php-thuan`.

**Giao diện & route:** ô chọn trên `cart/index.php`; `POST /gio-hang/chon` (không middleware, có CSRF).

**Có sẵn ở `btl/php-thuan`:** `app/Services/CartService.php` (`pickForCheckout`, `linesForCheckout`, `isPartialCheckout`, `removeOrderedLines`), `app/Controllers/CartController.php` (`pick`), `app/Services/CheckoutService.php`, `app/Views/cart/index.php`, `public/js/cart.js`, `config/routes.php`.

**Việc còn thiếu so với yêu cầu nhóm:** BA F-08 đề xuất "không làm ở bản đầu" nhưng note.md / backlog D4–D5 xếp P1. Nhóm cần thống nhất.

---

### UC-2.5 Thanh toán chuyển khoản VietQR

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Ngân hàng + SePay (gọi webhook), nhân viên (xử lý giao dịch chưa khớp, UC-4.2) |
| Mục tiêu | Khách trả tiền trước bằng quét mã; hệ thống tự ghi nhận đã thanh toán khi tiền về |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Cấu hình đủ `bank_bin`, `bank_account_no`, `bank_account_name` (`PaymentService.php:56-61`); có `SEPAY_WEBHOOK_KEY` trong `.env` để tự xác nhận; tổng đơn ≥ 1₫ |
| Kích hoạt | Khách chọn "Chuyển khoản ngân hàng (VietQR)" (`bank_qr`) và đặt hàng thành công |
| Hậu điều kiện (thành công) | `payments.status = 'paid'`, `paid_at`, `confirmed_by = NULL`; `orders.payment_status = 'paid'`; `bank_transactions.payment_id` gắn với yêu cầu; lịch sử "Đã nhận thanh toán". **Trạng thái đơn vẫn là `pending`** |
| Quan hệ | Được «include» bởi UC-2.3; «extend» bởi UC-2.5.1 (hết hạn), UC-2.8 (mail biên nhận, đề xuất); liên quan UC-4.2 (xác nhận tay / gắn giao dịch) |
| Luồng BA liên quan | F-10, F-11; R-10, R-11, R-12 |

**Luồng chính:**
1. Trong giao dịch đặt hàng (UC-2.3 bước 11.12), hệ thống tạo yêu cầu thanh toán: `transfer_content` = mã đơn (đổi mã ngẫu nhiên khác nếu trùng, tối đa 5 lần), `amount` = tổng đơn, `expires_at` = lúc đặt + `payment_expire_minutes` (mặc định **15 phút**, tối thiểu 1) (`PaymentService.php:114-135`, `Settings.php:32`).
2. Hệ thống chuyển khách tới `/don-hang/{code}`.
3. Hệ thống dựng chuỗi VietQR chuẩn EMVCo/NAPAS (mã động, số tiền, nội dung, CRC16) (`VietQrService.php:21-48`); trình duyệt vẽ QR bằng thư viện `qrcode-generator`. Trang hiện ngân hàng, số tài khoản, chủ tài khoản, số tiền, nội dung (có nút "Chép") và đồng hồ đếm ngược.
4. Trình duyệt hỏi `GET /don-hang/{code}/trang-thai` **mỗi 3 giây** (`public/js/order.js:105`).
5. Khách mở app ngân hàng, quét mã, xác nhận chuyển.
6. SePay gọi `POST /webhook/ngan-hang/sepay` với header `Authorization: Apikey <khoá>` và JSON (`id`, `transferAmount`, `content`, `transactionDate`, `transferType`).
7. Hệ thống xác thực khoá bằng `hash_equals` (`SepayWebhook.php:15-26`) và đọc dữ liệu (`SepayWebhook.php:28-50`).
8. Hệ thống mở giao dịch CSDL, ghi `bank_transactions` (khoá duy nhất `provider + provider_txn_id`) (`PaymentService.php:224-235`).
9. Hệ thống chuẩn hoá nội dung (chỉ giữ chữ, số, viết hoa) và tìm yêu cầu `bank_qr` có `transfer_content` nằm trong nội dung, ưu tiên yêu cầu đang chờ (`PaymentRepository.php:69-78`).
10. Hệ thống khoá **đơn trước**, rồi khoá yêu cầu thanh toán (`FOR UPDATE`), kiểm tra: yêu cầu đang `pending`, đơn chưa huỷ, chưa quá hạn (tính theo giờ ngân hàng ghi nhận), số tiền ≥ số tiền đơn.
11. Hệ thống đặt `payments.status = 'paid'`, `orders.payment_status = 'paid'`, gắn `bank_transactions.payment_id`, ghi lịch sử "Đã nhận thanh toán" (`PaymentService.php:260-265`). Commit.
12. Hệ thống trả `{"success": true}` cho SePay.
13. Lần hỏi trạng thái kế tiếp thấy `paid = true`; trang ẩn mã QR, hiện "Đã nhận thanh toán".

**Luồng thay thế / ngoại lệ:**
- A1 — Phương thức QR ảnh tĩnh `momo_qr` (có khi cấu hình `payment_qr_image`): bước 3 hiện ảnh QR có sẵn của tiệm, khách tự nhập số tiền và lời nhắn; khách bấm "Tôi đã chuyển khoản" → `POST /don-hang/{code}/da-chuyen-khoan` → ghi `customer_notified_at`, lịch sử "Khách báo đã chuyển khoản, chờ tiệm kiểm tra", thông báo "Cảm ơn bạn! Tiệm sẽ kiểm tra và xác nhận đơn ngay khi nhận được tiền." (`PaymentService.php:189-205`). Từ đó đơn **không tự huỷ**; nhân viên xác nhận tay (UC-4.2), đơn chuyển luôn sang `confirmed`.
- A2 — tại bước 8: giao dịch báo lặp → `ON DUPLICATE KEY` không chèn → dừng, kết quả `duplicate`, vẫn trả `success: true`.
- A3 — tại bước 6: `transferType ≠ 'in'` (tiền ra) → bỏ qua, trả `success: true`.
- A4 — tại bước 9–10: không tìm thấy nội dung / yêu cầu không còn chờ / đơn đã huỷ / thiếu tiền → giao dịch **vẫn được lưu** với `payment_id = NULL` (chưa khớp), ghi log "[thanh-toan] Giao dịch … chưa khớp được yêu cầu thanh toán nào, cần nhân viên kiểm tra."; nhân viên gắn tay ở UC-4.2. Không bao giờ tự đánh dấu đã trả (R-11).
- A5 — tại bước 10: tiền về sau hạn → gọi `expirePayment` (UC-2.5.1) rồi để chưa khớp.
- A6 — tại bước 3: tiệm đã gỡ cấu hình ngân hàng sau khi đặt → "Chưa hiện được thông tin chuyển khoản. Bạn gọi tiệm để được hướng dẫn thanh toán nhé."
- E1 — tại bước 7: thiếu / sai khoá, hoặc chưa cấu hình `SEPAY_WEBHOOK_KEY` → HTTP 401 `{"success": false, "message": "Unauthorized"}`.
- E2 — tại bước 7: JSON không đọc được (thiếu `id`, `transferAmount` không phải số) → ghi log, vẫn trả `success: true` để SePay không gửi lại (`WebhookController.php:28-36`).
- E3 — tại A1: yêu cầu không còn chờ → "Đơn hàng không còn ở trạng thái chờ thanh toán."; đã quá hạn → "Đã hết thời gian thanh toán của đơn này. Nếu bạn đã chuyển khoản, vui lòng liên hệ tiệm."

**Quy tắc nghiệp vụ:**
- Nội dung chuyển khoản = mã đơn, chỉ chữ hoa và số (ngân hàng hay bỏ ký tự đặc biệt).
- Mỗi giao dịch ngân hàng xử lý đúng một lần (khoá duy nhất `uq_bank_txn`) (R-11).
- Thứ tự khoá ở mọi nơi: đơn → yêu cầu thanh toán (→ giao dịch ngân hàng) (R-09).
- Hạn xét theo `min(now, transactionDate)` (R-12).
- Đơn chuyển khoản chưa có tiền **không được chuyển sang trạng thái xử lý tiếp**, chỉ được huỷ: "Đơn này thanh toán chuyển khoản nhưng chưa nhận được tiền nên chưa thể xử lý tiếp." (`OrderService.php:195-197`; R-10).
- Route webhook **không có CSRF**, xác thực bằng khoá (`routes.php:58`).

**Dữ liệu:**
- Ghi `payments` (order_id, method, transfer_content, amount, status, expires_at, customer_notified_at, paid_at, confirmed_by), `bank_transactions` (provider, provider_txn_id, amount, content, received_at, raw_payload ≤ 60 000 ký tự, payment_id), `orders.payment_status`, `order_status_history`.
- Đọc `settings` (bank_bin, bank_name, bank_account_no, bank_account_name, payment_expire_minutes, payment_qr_*).

**Giao diện & route:** `orders/show.php` (khối "pay-card", "pay-done", "pay-expired"); `GET /don-hang/{code}`, `GET /don-hang/{code}/trang-thai` (JSON), `POST /don-hang/{code}/da-chuyen-khoan` — `AuthMiddleware`; `POST /webhook/ngan-hang/sepay` — không middleware, không CSRF (`routes.php:51-53, 58`).

**Việc còn thiếu so với yêu cầu nhóm:**
- note.md ghi "tiền về thì SePay báo, **tự xác nhận**". Code tự xác nhận **thanh toán** (`payment_status = paid`) nhưng **không** chuyển đơn sang "Đã xác nhận"; nhân viên vẫn phải bấm. Trong khi đó xác nhận tay (`confirmManually`) và VNPAY ở `btl/php-thuan` đều chuyển luôn `pending → confirmed`. BA R-10 chỉ nói về nhân viên xác nhận. Cần nhóm chốt có cho webhook chuyển luôn sang `confirmed` không.
- Khối "pay-done" ghi "Món của bạn đang được chuẩn bị." dù đơn vẫn "Chờ xác nhận" — chữ chưa khớp trạng thái.
- note.md chỉ nhắc VietQR; code còn phương thức `momo_qr` (ảnh QR tĩnh, nhân viên xác nhận). Nên thêm vào sơ đồ như một nhánh.

---

### UC-2.5.1 Hết hạn thanh toán

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Hệ thống (lúc có người mở đơn; lịch chạy `bin/expire-payments.php`) / Khách hàng (thấy kết quả) |
| Mục tiêu | Không giữ đơn và lượt mã vô thời hạn khi khách không trả tiền |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Có yêu cầu `payments.status = 'pending'`, `customer_notified_at IS NULL`, `expires_at < now` |
| Kích hoạt | (a) khách mở `/don-hang/{code}` hoặc trang hỏi trạng thái 3 giây/lần; (b) chạy `php bin/expire-payments.php`; (c) webhook báo tiền về sau hạn (UC-2.5 A5) |
| Hậu điều kiện (thành công) | `payments.status = 'expired'`; đơn chưa thanh toán chuyển `cancelled`, `cancel_reason = 'Hết hạn thanh toán'`; lượt mã được trả; lịch sử ghi "Hết hạn thanh toán" (người thực hiện NULL) |
| Quan hệ | «extend» UC-2.5 (và UC-2.7 đề xuất) |
| Luồng BA liên quan | F-11; R-12, R-17 |

**Luồng chính:**
1. Hệ thống lấy id các yêu cầu đang chờ, khách chưa báo đã chuyển, `expires_at < now` (lọc theo đơn nếu đang mở một đơn) (`PaymentRepository.php:119-133`).
2. Với mỗi yêu cầu, mở giao dịch, khoá đơn rồi khoá yêu cầu (`OrderService.php:416-436`).
3. Đọc lại; nếu không còn quá hạn (vừa được trả / khách vừa báo) → bỏ qua.
4. Đặt `payments.status = 'expired'`.
5. Nếu đơn chưa thanh toán và còn huỷ được → `changeStatus(cancelled, null, 'Hết hạn thanh toán')`: ghi lịch sử, trả lượt mã, vô hiệu mọi yêu cầu còn chờ (`OrderService.php:177-214`).
6. Commit. Trang đơn hiện "Hết thời gian thanh toán — Đơn đã tự huỷ. Nếu bạn đã chuyển khoản, hãy gọi tiệm để được hỗ trợ."

**Luồng thay thế / ngoại lệ:**
- A1 — tại kích hoạt (b): script in "<thời gian> - Đã cho hết hạn <n> yêu cầu thanh toán."; chạy từ web thì từ chối "Chỉ chạy bằng dòng lệnh." (`bin/expire-payments.php`).
- A2 — tại bước 1: khách đã bấm "Tôi đã chuyển khoản" → không bao giờ tự hết hạn; chờ nhân viên.

**Quy tắc nghiệp vụ:** hạn mặc định 15 phút; tiền về sau hạn không tự khớp; đơn đã trả tiền không bị huỷ do hết hạn.

**Dữ liệu:** `payments`, `orders` (status, cancel_reason), `order_status_history`, `coupons.used_count`, `coupon_usages`, `user_coupons`.

**Giao diện & route:** gián tiếp qua `GET /don-hang/{code}`, `GET /don-hang/{code}/trang-thai`; lệnh CLI.

**Việc còn thiếu so với yêu cầu nhóm:** chưa có hướng dẫn đặt lịch chạy script trên máy chủ (cron) trong tài liệu triển khai (chưa kiểm chứng ở `docs/`).

---

### UC-2.6 Thanh toán COD

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Nhân viên quầy (hoàn tất đơn) |
| Mục tiêu | Trả tiền mặt khi nhận món |
| Mức ưu tiên / Hiện trạng | P1 / ✅ |
| Tiền điều kiện | Luôn có, không cần cấu hình |
| Kích hoạt | Khách chọn "Thanh toán khi nhận hàng (COD)" (`cod`) rồi đặt hàng |
| Hậu điều kiện (thành công) | Đơn `payment_method = 'cod'`, `payment_status = 'unpaid'`; không có dòng `payments`. Khi nhân viên chuyển đơn sang `completed` thì `payment_status = 'paid'` |
| Quan hệ | Được «include» bởi UC-2.3; nối sang UC-4.1 (xử lý đơn) |
| Luồng BA liên quan | F-10, F-12; R-26 |

**Luồng chính:**
1. Khách chọn COD ở trang thanh toán (mặc định đang chọn).
2. Hệ thống đặt hàng theo UC-2.3; không tạo yêu cầu thanh toán.
3. Hệ thống chuyển tới trang đơn; không có khối QR.
4. Nhân viên xử lý đơn `pending → confirmed → preparing → shipping → completed` (đơn đến lấy được hoàn tất từ `preparing`) (`OrderService.php:25-32, 157-164`).
5. Khi hoàn tất, hệ thống đặt đơn COD thành "đã thanh toán", cộng lượt bán, trừ kho, cộng điểm (`OrderService::onCompleted`).

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 4: khách tự huỷ khi đơn còn `pending` (UC-3.3).
- E1 — không có lỗi riêng; lỗi chung như UC-2.3.

**Quy tắc nghiệp vụ:** đơn COD được xử lý ngay không cần chờ tiền; tiền coi như thu khi hoàn tất (R-26).

**Dữ liệu:** ghi `orders.payment_method`, `orders.payment_status` (khi hoàn tất).

**Giao diện & route:** như UC-2.3.

---

### UC-2.7 Thanh toán qua cổng VNPAY — **Đề xuất**

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách hàng / Cổng VNPAY (sandbox) |
| Mục tiêu | Thanh toán qua API cổng thanh toán (tiêu chí A1) bằng thẻ ATM, Visa/Master/JCB hoặc QR ngân hàng |
| Mức ưu tiên / Hiện trạng | P1 / ❌ — có sẵn ở `btl/php-thuan`. Trên `main` chỉ có giá trị `vnpay` trong ENUM `orders.payment_method` và `payments.method` (`schema.sql:243, 292`) |
| Tiền điều kiện | `.env` có `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET` (và `VNPAY_URL`, mặc định sandbox) |
| Kích hoạt | Khách chọn "Thanh toán online qua VNPAY" rồi đặt hàng |
| Hậu điều kiện (thành công) | `payments` (method `vnpay`) = `paid`; `orders.payment_status = 'paid'`; đơn `pending` chuyển luôn `confirmed`; giao dịch lưu ở `bank_transactions` với provider `vnpay`; thư biên nhận được gửi (UC-2.8) |
| Quan hệ | Được «include» bởi UC-2.3; «extend» bởi UC-2.5.1, UC-2.8 |
| Luồng BA liên quan | F-10 (BA xếp P3, note.md xếp P1 theo tiêu chí A1); R-10, R-11, R-12 |

**Luồng chính** (theo `btl/php-thuan`):
1. Trong giao dịch đặt hàng, hệ thống tạo yêu cầu thanh toán `vnpay` có hạn (`VnpayPayment::onOrderCreated` → `PaymentService::createRequest`).
2. Sau khi đặt, hệ thống chuyển khách tới `GET /thanh-toan/vnpay/{code}` thay vì trang đơn.
3. Hệ thống kiểm tra đơn của đúng khách, yêu cầu `vnpay` đang chờ, chưa quá hạn; dựng URL cổng với `vnp_Version 2.1.0`, `vnp_Amount = tổng × 100`, `vnp_TxnRef = transfer_content`, `vnp_ExpireDate = expires_at`, ký `vnp_SecureHash` = HMAC-SHA512; chuyển hướng sang VNPAY.
4. Khách thanh toán trên trang VNPAY.
5. Máy chủ VNPAY gọi IPN `GET /thanh-toan/vnpay/ipn`.
6. Hệ thống kiểm tra chữ ký → tìm yêu cầu theo `vnp_TxnRef` → so số tiền → kiểm tra `vnp_ResponseCode = '00'` và `vnp_TransactionStatus = '00'`.
7. Trong giao dịch: khoá đơn rồi yêu cầu; ghi `bank_transactions` (`vnpay`, `vnp_TransactionNo`); `markPaid`; `payment_status = 'paid'`; lịch sử "Đã nhận thanh toán qua VNPAY"; đơn `pending` → `confirmed` kèm lịch sử "Xác nhận đơn sau khi nhận thanh toán".
8. Hệ thống trả JSON `{"RspCode": "00", "Message": "Confirm Success"}`.
9. Trình duyệt khách quay về `GET /thanh-toan/vnpay/ket-qua`; hệ thống chạy cùng hàm xử lý (gọi lặp an toàn), flash "Thanh toán VNPAY thành công. Cảm ơn bạn!" và chuyển về trang đơn.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 9 trước khi IPN tới: Return URL tự ghi nhận; IPN đến sau nhận `RspCode 02` "Order already confirmed".
- A2 — tại bước 6: khách huỷ / thẻ lỗi → yêu cầu vẫn chờ; IPN trả `00`; Return flash "Thanh toán chưa thành công: <lý do theo mã>. Bạn có thể bấm "Thanh toán qua VNPAY" để thử lại."
- E1 — tại bước 3: "Đơn hàng này không còn chờ thanh toán qua VNPAY." / "Đã hết thời gian thanh toán của đơn này."; đơn của người khác → 404.
- E2 — tại bước 6: chữ ký sai → `RspCode 97` "Invalid signature"; không thấy đơn → `01` "Order not found"; sai số tiền → `04` "Invalid amount" và Return flash "Số tiền thanh toán không khớp với đơn hàng. Vui lòng liên hệ tiệm." (hằng `VNPAY_*` trong `PaymentService` của `btl/php-thuan`).
- E3 — quá hạn: như UC-2.5.1.

**Quy tắc nghiệp vụ:** chỉ tin kết quả có chữ ký hợp lệ; IPN và Return dùng chung một hàm, idempotent; khoá đơn trước rồi yêu cầu thanh toán.

**Dữ liệu:** `payments` (method `vnpay`, transfer_content dùng làm `vnp_TxnRef`), `bank_transactions` (provider `vnpay`), `orders`, `order_status_history`.

**Giao diện & route:** `GET /thanh-toan/vnpay/{code}` (`AuthMiddleware`), `GET /thanh-toan/vnpay/ket-qua`, `GET /thanh-toan/vnpay/ipn` (không middleware); hai route sau phải khai báo trước `/{code}`.

**Có sẵn ở `btl/php-thuan`:** `app/Controllers/VnpayController.php`, `app/Services/Payment/VnpayGateway.php`, `app/Services/Payment/VnpayPayment.php`, `app/Services/Payment/PaymentMethod.php`, `PaymentMethods.php`, `CodPayment.php`, `BankQrPayment.php`, `app/Services/PaymentService.php` (`vnpayUrl`, `handleVnpayResult`), `app/Repositories/PaymentRepository.php` (`findByTxnRef`), `config/routes.php`.

---

### UC-2.8 Nhận mail xác nhận đã thanh toán — **Đề xuất**

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Hệ thống / Khách hàng (người nhận), chủ tiệm (BCC), Gmail SMTP |
| Mục tiêu | Khách có biên nhận thanh toán kèm hoá đơn (tiêu chí A3) |
| Mức ưu tiên / Hiện trạng | P1 / ❌ — có sẵn ở `btl/php-thuan`. Trên `main` chỉ có thư **xác nhận đặt đơn** (`Mailer::sendOrderConfirmation`, `Mailer.php:117`) |
| Tiền điều kiện | Đơn có `user_id`; tài khoản có email; cấu hình máy chủ thư |
| Kích hoạt | Một thanh toán chuyển sang `paid`: webhook SePay, VNPAY, hoặc nhân viên xác nhận tay (cả ba đều đưa đơn vào danh sách gửi thư ở `btl/php-thuan`) |
| Hậu điều kiện (thành công) | Thư "Thanh toán thành công - đơn <mã>" tới khách, BCC tới `MAIL_SHOP_BCC` (trống thì email cửa hàng), đính kèm hoá đơn |
| Quan hệ | «extend» UC-2.5, UC-2.7 |
| Luồng BA liên quan | F-15 |

**Luồng chính** (theo `btl/php-thuan`):
1. Trong giao dịch ghi nhận tiền, hệ thống đưa id đơn vào danh sách chờ gửi (`PaymentService::$paidOrders`).
2. Sau khi giao dịch ngoài cùng **đã commit**, hệ thống hẹn gửi thư bằng `defer` (sau khi trả lời request).
3. Hệ thống đọc đơn, món, yêu cầu đã trả; dựng thư: mã đơn, số tiền, phương thức, thời điểm trả, link đơn; đính kèm hoá đơn (`app/Views/emails/invoice.php`, dạng HTML).
4. Hệ thống gửi qua PHPMailer (hoặc socket SMTP dự phòng), BCC chủ tiệm.

**Luồng thay thế / ngoại lệ:**
- A1 — tại bước 2: giao dịch bị rollback → không gửi.
- E1 — tại bước 4: gửi lỗi → ghi log "[thanh-toan] Không gửi được thư biên nhận cho đơn #<id>: …"; thanh toán không bị ảnh hưởng.

**Quy tắc nghiệp vụ:** chỉ gửi khi tiền đã ghi xong; không bao giờ làm hỏng thanh toán vì lỗi thư.

**Dữ liệu:** đọc `orders`, `order_items`, `payments`, `users.email`; cấu hình `.env` `MAIL_SHOP_BCC`.

**Giao diện & route:** không có màn hình; thư HTML.

**Có sẵn ở `btl/php-thuan`:** `app/Services/Mailer.php` (`send` có cc/bcc/attachments, `sendPaymentReceipt`, `shopCopyAddress`), `app/Services/PaymentService.php` (`flushPaidNotifications`, `sendPaymentReceipt`), `app/Views/emails/invoice.php`.

**Việc còn thiếu so với yêu cầu nhóm:** đơn COD hoàn tất (coi như đã thu tiền) không có thư biên nhận, kể cả trên `btl/php-thuan`.

---

### UC-2.9 Chọn tuỳ chọn / giá trên món

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Khách vãng lai, khách hàng / — |
| Mục tiêu | Chọn size, độ cay, topping… làm đổi đơn giá của món |
| Mức ưu tiên / Hiện trạng | P2 (chờ chốt) / ❓ — phần "chọn lựa chọn làm đổi giá" đã có (`product_options`) |
| Tiền điều kiện | Món có ít nhất một nhóm lựa chọn |
| Kích hoạt | Khách mở trang món hoặc bảng "Thêm nhanh" |
| Hậu điều kiện (thành công) | Bộ `choice_ids` hợp lệ được gửi kèm khi thêm giỏ; đơn giá = giá món + tổng phụ thu |
| Quan hệ | Được «include» bởi UC-2.2 (kiểm tra khi thêm) và UC-2.1 (hiển thị) |
| Luồng BA liên quan | F-07 (câu hỏi Q-15: phụ thu có được âm không) |

**Luồng chính:**
1. Hệ thống hiện từng nhóm lựa chọn: nhóm chọn một (`max_select = 1`) là radio, nhóm chọn nhiều là checkbox; kèm gợi ý "chọn đúng n" / "chọn a–b" / "chọn tối đa n"; lựa chọn tắt (`is_available = 0`) bị vô hiệu, ghi "tạm hết" (`products/show.php:134-172`).
2. Nhóm bắt buộc chọn một được tích sẵn lựa chọn đầu còn phục vụ.
3. Khách đổi lựa chọn; trình duyệt cộng `data-delta` để hiện giá tạm (chỉ để xem).
4. Khách bấm "Thêm vào giỏ"; máy chủ kiểm tra lại (UC-2.2 bước 7) và tự tính giá.

**Luồng thay thế / ngoại lệ** (`CartService.php:397-431`):
- E1 — id lựa chọn không thuộc món: "Lựa chọn không hợp lệ cho món này."
- E2 — lựa chọn đã tắt: `Lựa chọn "<tên>" hiện không còn phục vụ. Vui lòng chọn lại.`
- E3 — thiếu: "Vui lòng chọn <tên nhóm>." (nhóm `min_select = 1`) hoặc `Vui lòng chọn ít nhất <n> mục cho "<tên nhóm>".`
- E4 — thừa: `Chỉ được chọn tối đa <n> mục cho "<tên nhóm>".`
- A1 — lựa chọn bị tắt sau khi đã vào giỏ: dòng giỏ thành "không đặt được" (UC-2.2 A6).

**Quy tắc nghiệp vụ:**
- `min_select = 0` là không bắt buộc; mặc định `min = max = 1` (`schema.sql:128-135`).
- `price_delta` là số nguyên **có thể âm** (cột `INT`, không UNSIGNED); đơn giá tối thiểu 0.
- Giá từ trình duyệt bị bỏ qua.

**Dữ liệu:** đọc `product_options` (name, min_select, max_select), `product_option_choices` (name, price_delta, is_available); lưu `choice_ids` (chuỗi id tăng dần, ≤ 255 ký tự) vào `cart_items` / session, `order_items.choice_ids`, `order_items.options_text`.

**Giao diện & route:** form trên `products/show.php`, bảng "Thêm nhanh" (`GET /api/mon/{id}`), `POST /gio-hang/them`.

**❓ "Nút bấm chọn giá trên website hệ thống xử lý" — các cách hiểu:**

| Cách hiểu | Hiện trạng | Ưu | Nhược |
|---|---|---|---|
| H1. Chọn size / topping làm đổi giá | Đã có (`product_options`) | Không phải code thêm, chỉ vẽ sơ đồ | Có thể không đúng ý người viết ghi chú |
| H2. Lọc món theo khoảng giá (vd < 30k, 30–50k) trên trang thực đơn | Chưa có; chỉ có sắp xếp giá tăng / giảm | Dễ làm (thêm điều kiện `price BETWEEN`) | Thêm tham số URL, giao diện bộ lọc |
| H3. Giá riêng theo kênh bán (web / quầy / sàn) | Đã có bảng `product_channel_prices` dùng cho bán tại quầy (`schema.sql:160`) | Có sẵn dữ liệu | Không phải thao tác của khách trên web |
| H4. Nhân viên đổi giá hàng loạt | Đã có ở 5.1 ("cập nhật giá hàng loạt") | Có sẵn | Thuộc gói 5, không phải gói 2 |

**Việc còn thiếu so với yêu cầu nhóm:** cần nhóm chốt cách hiểu (note.md IV.1).

---

---

User story và tiêu chí chấp nhận của các use case trong file này: xem `../../2-trien-khai/1-user-story/02-mua-hang.md`.
