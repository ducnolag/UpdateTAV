# Đặc tả use case — Kho, sản phẩm, khuyến mãi và nội dung

Cập nhật: 01/12/2026 · Đối chiếu code nhánh main

Phạm vi: Gói 5 — Kho và sản phẩm (UC 5.1–5.6) và Gói 6 — Khuyến mãi và nội dung (UC 6.1–6.6) trong `docs/BA/output/1-tai-lieu/2-quy-trinh-use-case/danh-sach-use-case.md`.

Quy ước chung cho cả file:

- Mọi form POST đều phải có CSRF token (`app/Core/Router.php:41`). Lỗi nhập liệu ném `ValidationException`, controller quay lại form kèm thông báo và giữ dữ liệu đã nhập (`fail()`), thành công thì chuyển trang kèm thông báo (`done()`).
- Nhóm quyền trong `config/routes.php`: `$adminAll`/`$commerceAll` = `AdminMiddleware('owner','staff')` (chủ tiệm + nhân viên); `$adminOwner`/`$commerceOwner`/`$themeOwner` = `AdminMiddleware('owner')` (chỉ chủ tiệm). Middleware đọc lại tài khoản từ CSDL ở mỗi request (`config/routes.php:62`).
- Tiền là số nguyên VND, trần một khoản tiền nhập tay `AdminInput::MAX_MONEY` = 100.000.000đ (`app/Services/AdminInput.php:14`).
- Mọi thao tác ghi đều được ghi nhật ký bằng `ActivityLog::record(...)` (UC 8.6).
- Mức ưu tiên: `note.md` chỉ xếp ưu tiên cho việc còn phải code (6.4 = P2). Với UC đã có, mức ưu tiên lấy theo luồng BA tương ứng (`docs/BA/02-luong-nghiep-vu.md`) và ghi rõ nguồn.

---

## Gói 5 — Kho và sản phẩm

### UC-5.1 Quản lý sản phẩm

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm (thêm, sửa, xoá, cập nhật giá hàng loạt). Phụ: Nhân viên quầy (chỉ xem danh sách và bật/tắt "Tạm hết"); Cloudinary (lưu ảnh, nếu đã cấu hình) |
| Mục tiêu | Duy trì thực đơn: thông tin món, ảnh, giá web, giá theo sàn, nhóm lựa chọn, trạng thái bán |
| Mức ưu tiên / Hiện trạng | P1 (theo F-07, R-07) / ✅ |
| Tiền điều kiện | Đã đăng nhập quản trị với role phù hợp; có ít nhất một danh mục (UC-5.3) |
| Kích hoạt | Chủ tiệm mở "Sản phẩm" và bấm "Thêm", "Sửa", "Xoá", "Cập nhật giá"; nhân viên bấm công tắc "Tạm hết" |
| Hậu điều kiện (thành công) | Dòng `products` cùng `product_options`, `product_option_choices`, `product_channel_prices` được ghi trong một giao dịch; ảnh đã lưu; nhật ký có dòng `product.*` |
| Quan hệ | «include» Tải ảnh lên (dùng chung `ImageStorage`); «extend» Cập nhật giá hàng loạt (luồng A4); «extend» Đổi trạng thái nhanh (A3). Được dùng bởi UC-2.1, 2.2, 2.3, 2.9, 4.4, 5.4 |
| Luồng BA liên quan | F-07, F-08, F-20 (giá theo kênh); R-01, R-07, R-24 |

**Luồng chính (thêm sản phẩm):**

1. Chủ tiệm mở `GET /admin/san-pham/them`.
2. Hệ thống hiện form: danh mục (cây), tên, slug, mô tả, giá bán, giá cũ, combo, trạng thái, ảnh, nhóm lựa chọn (tối đa 10 nhóm, mỗi nhóm tối đa 20 lựa chọn), giá riêng cho từng kênh sàn (`sales_channels.type = 'platform'`).
3. Chủ tiệm nhập dữ liệu và bấm Lưu (`POST /admin/san-pham/them`).
4. Hệ thống kiểm tra thông tin món (`AdminProductService::validateProduct`, `app/Services/AdminProductService.php:273-298`).
5. Hệ thống kiểm tra các nhóm lựa chọn (`validateOptions`, dòng 328-407).
6. Hệ thống kiểm tra giá theo kênh (`validateChannelPrices`, dòng 413-421).
7. Nếu có ảnh, hệ thống kiểm tra và lưu ảnh **sau khi** mọi dữ liệu khác hợp lệ (dòng 145-148).
8. Hệ thống ghi món, nhóm lựa chọn và giá theo kênh trong một giao dịch (dòng 152-157), ghi nhật ký `product.create`.
9. Hệ thống chuyển tới trang sửa món vừa tạo, báo "Đã thêm sản phẩm."

**Luồng thay thế / ngoại lệ:**

- A1 (Sửa, tại bước 1): chủ tiệm mở `GET /admin/san-pham/{id}/sua`, form nạp sẵn dữ liệu. Nhóm/lựa chọn còn giữ được **cập nhật tại chỗ, không xoá rồi tạo lại**, để id lựa chọn trong giỏ của khách không hỏng (dòng 440-469). Có ảnh mới thì ảnh cũ chỉ bị xoá sau khi CSDL đã trỏ sang ảnh mới (dòng 201-204); tích "Xoá ảnh" thì `image_url` = NULL. Thành công: "Đã lưu sản phẩm."
- A2 (Xoá, `POST /admin/san-pham/{id}/xoa`): nếu món đã có trong `order_items` thì không xoá mà chuyển `status = 'hidden'` và báo "Sản phẩm đã có trong đơn hàng nên không xoá hẳn được. Đã chuyển sang trạng thái "Đang ẩn"." (dòng 226-240, `ProductController.php:89-91`). Chưa có đơn thì xoá hẳn (CASCADE xoá nhóm lựa chọn, giá theo kênh, định mức) và xoá file ảnh: "Đã xoá sản phẩm."
- A3 (Đổi trạng thái nhanh, `POST /admin/san-pham/{id}/trang-thai`, nhân viên hoặc chủ tiệm): chỉ đổi qua lại `available` ↔ `sold_out` (dòng 243-258). Trả JSON `{ok, message, status, label}` nếu gọi bằng AJAX, ngược lại quay về danh sách. Thông báo: `"<tên món>": Đang bán` / `Tạm hết`.
- A4 (Cập nhật giá hàng loạt): xem mục "Luồng con: cập nhật giá hàng loạt" bên dưới.
- A5 (Lọc danh sách, `GET /admin/san-pham`): lọc `q` (tên, tối đa 100 ký tự), `danh-muc`, `trang-thai`, sắp xếp `sap-xep` ∈ {moi-nhat, ten, gia-tang, gia-giam, ban-chay}, 20 món/trang (dòng 15-31, 58-81). Bộ lọc sai bị đưa về mặc định.
- E1 (bước 4): danh mục không tồn tại → "Danh mục không tồn tại."
- E2 (bước 4): tên dưới 2 hoặc trên 150 ký tự → thông báo độ dài của `AdminInput::text`.
- E3 (bước 4): slug nhập tay đã có món khác dùng → "Đường dẫn (slug) "x" đã được sản phẩm khác sử dụng." Slug để trống thì tự sinh từ tên, trùng thì thêm `-2`, `-3`… tới `-200` (dòng 304-321).
- E4 (bước 4): giá cũ ≤ giá bán → "Giá cũ (giá gạch ngang) phải lớn hơn giá bán. Để trống nếu món không giảm giá."
- E5 (bước 5): quá 10 nhóm → "Mỗi sản phẩm có tối đa 10 nhóm lựa chọn."; nhóm không có lựa chọn → "Nhóm "x" phải có ít nhất một lựa chọn."; quá 20 lựa chọn → "Nhóm "x" có tối đa 20 lựa chọn."
- E6 (bước 5): phụ thu làm giá ≤ 0 → "Phụ thu của "x" làm giá món nhỏ hơn hoặc bằng 0."
- E7 (bước 5): `min_select > max_select` → "Ở nhóm "x", số chọn tối thiểu không được lớn hơn số chọn tối đa."; `max_select` > số lựa chọn → "…số chọn tối đa (m) không được lớn hơn số lựa chọn (n)."; `min_select` > số lựa chọn đang phục vụ → "…khách phải chọn ít nhất m mục nhưng chỉ có n lựa chọn đang phục vụ."
- E8 (bước 5, khi sửa): id nhóm/lựa chọn gửi lên không thuộc món (có người sửa song song) → "Nhóm lựa chọn đã thay đổi ở nơi khác. Vui lòng tải lại trang rồi sửa lại."
- E9 (bước 7): ảnh > 3 MB → "Ảnh quá lớn. Dung lượng tối đa là 3 MB."; sai loại → "Chỉ nhận ảnh JPG, PNG hoặc WebP."; không phải ảnh thật → "File không phải là ảnh hợp lệ." (`app/Services/ImageStorage.php:18, 124-167`).
- E10 (bước 8): lỗi CSDL → giao dịch rollback, ảnh vừa lưu bị xoá (dòng 158-163).
- E11 (A3): trạng thái khác `available`/`sold_out` → "Trạng thái không hợp lệ."; món đang ẩn → "Sản phẩm đang ẩn. Chủ tiệm cần mở bán lại trong trang sửa sản phẩm." (HTTP 422 nếu AJAX).
- E12 (A1, A2, A3): id không tồn tại → "Sản phẩm không tồn tại hoặc đã bị xoá." hoặc trang 404.

**Luồng con: cập nhật giá hàng loạt (A4)** — `app/Services/AdminPriceService.php`

1. Chủ tiệm mở `GET /admin/san-pham/cap-nhat-gia`, chọn danh mục (trống = mọi danh mục), cách tính (`percent`/`fixed`), hướng (`up`/`down`), mức, làm tròn (0 / 500 / 1.000đ), bấm "Xem trước" (`xem-truoc=1`).
2. Hệ thống tính bảng giá mới, **chưa ghi CSDL**, hiện giá cũ/mới từng món và một `token` = SHA-256 của tham số + bảng giá (dòng 32-43, 164-171).
3. Chủ tiệm bấm "Áp dụng" (`POST /admin/san-pham/cap-nhat-gia`).
4. Hệ thống tính lại trong giao dịch có khoá `FOR UPDATE` các dòng món; nếu token khác → dừng (dòng 56-60).
5. Hệ thống cập nhật `price`, `price_old` các món có thay đổi, ghi nhật ký `product.bulk_price`, báo "Đã cập nhật giá cho n sản phẩm."
- E13 (bước 2/4): danh mục không có món → "Không có sản phẩm nào trong danh mục đã chọn."; có món ra giá ≤ 0 hoặc > 100.000.000đ → "Không thể áp dụng: n sản phẩm sẽ có giá nhỏ hơn hoặc bằng 0 (hoặc vượt mức cho phép): …" (liệt kê tối đa 5 tên).
- E14 (bước 4): giá đổi sau khi xem trước → "Giá sản phẩm đã thay đổi sau khi xem trước. Vui lòng xem lại bảng giá mới rồi áp dụng." và quay lại màn xem trước.

**Quy tắc nghiệp vụ:**

- Trạng thái món (`products.status`): `available` = Đang bán, `sold_out` = Tạm hết (khách thấy nhưng không đặt được), `hidden` = Đang ẩn (khách không thấy) (`AdminProductService.php:27-31`, R-07). Món thuộc danh mục đang tắt cũng bị ẩn với khách (`app/Repositories/ProductRepository.php:27`).
- Nhân viên chỉ được đổi `available` ↔ `sold_out`; mở bán lại món `hidden` chỉ chủ tiệm làm trong form sửa.
- Món đã có trong đơn không bao giờ bị xoá hẳn (R-07), chỉ ẩn.
- Giá cũ `price_old` chỉ có nghĩa khi lớn hơn `price`; nhãn "-X%" ngoài trang khách = `round((price_old - price) / price_old × 100)` (`app/helpers.php:254-260`).
- Nhóm lựa chọn: `0 ≤ min_select ≤ max_select ≤ số lựa chọn`, `min_select ≤ số lựa chọn đang phục vụ`; phụ thu `price_delta` trong khoảng ±10.000.000đ và `price + price_delta > 0`.
- Giá theo kênh chỉ khai cho kênh sàn (`type = 'platform'`); để trống = xoá giá riêng, dùng giá web. Giá theo kênh được bán tại quầy/đơn sàn đọc (`app/Services/AdminPosService.php:188`), website luôn dùng `products.price`.
- Cập nhật giá hàng loạt:
  - Theo %: `giá mới = intdiv(giá cũ × (100 ± mức) + 50, 100)` (làm tròn tới đồng gần nhất); mức % từ 1 đến 100.
  - Theo số tiền: `giá mới = giá cũ ± mức`.
  - Làm tròn bước `s`: `giá mới = intdiv(giá mới + s/2, s) × s`.
  - `price_old` được giữ nếu vẫn > giá mới, ngược lại đặt NULL.
  - Phạm vi: chỉ món có `category_id` đúng bằng danh mục chọn (không gồm danh mục con), **gồm cả món đang ẩn/tạm hết** (`AdminProductRepository.php:294-306`). Giá theo kênh sàn **không** đổi theo.
  - Một giao dịch: hoặc mọi món đổi, hoặc không món nào đổi.
- Ảnh: JPG/PNG/WebP, tối đa 3 MB. Khi lưu trên máy chủ (không cấu hình Cloudinary), hệ thống sinh thêm bản WebP thu nhỏ rộng 320/480/800 px cho `srcset` (`ImageVariants.php:16-26`, `ImageStorage.php:213-220`); lỗi sinh bản thu nhỏ không làm hỏng việc lưu ảnh. Dùng Cloudinary thì không sinh bản thu nhỏ cục bộ.

**Dữ liệu:**

- Đọc/ghi: `products` (category_id, name, slug, description, price, price_old, image_url, image_public_id, is_combo, status), `product_options` (name, min_select, max_select), `product_option_choices` (name, price_delta, is_available), `product_channel_prices` (product_id, channel_id, price).
- Chỉ đọc: `categories`, `sales_channels`, `order_items` (đếm để quyết định xoá hay ẩn), `products.sold_count` (sắp xếp bán chạy).
- Ghi: `activity_logs` (`product.create/update/delete/hide/status/bulk_price`).

**Giao diện & route:**

| Màn hình | Route | Quyền |
|---|---|---|
| Danh sách sản phẩm | `GET /admin/san-pham` | `$adminAll` |
| Bật/tắt Tạm hết | `POST /admin/san-pham/{id}/trang-thai` | `$adminAll` |
| Thêm | `GET`/`POST /admin/san-pham/them` | `$adminOwner` |
| Sửa | `GET`/`POST /admin/san-pham/{id}/sua` | `$adminOwner` |
| Xoá | `POST /admin/san-pham/{id}/xoa` | `$adminOwner` |
| Cập nhật giá hàng loạt | `GET`/`POST /admin/san-pham/cap-nhat-gia` | `$adminOwner` |

View: `app/Views/admin/products/index.php`, `form.php`, `bulk_price.php`.

**Việc còn thiếu so với yêu cầu nhóm:**

- Món không có số lượng tồn; "còn/hết" chỉ là trạng thái đặt tay (liên quan câu hỏi "còn 1 món" của UC 2.3 và UC-6.4).
- Cập nhật giá hàng loạt chưa có tuỳ chọn "gồm danh mục con" và chưa áp cho giá theo kênh sàn (nếu nhóm cần).

---

### UC-5.2 Sửa tag gắn trên mỗi sản phẩm

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm. Phụ: Khách (thấy nhãn / lọc theo tag) |
| Mục tiêu | Gắn nhãn cho món để làm nổi bật hoặc để khách lọc món |
| Mức ưu tiên / Hiện trạng | Chưa xếp (note.md để ❓, BA chưa có luồng riêng) / ❓ |
| Tiền điều kiện | Có sản phẩm (UC-5.1) |
| Kích hoạt | Chủ tiệm mở trang sửa sản phẩm hoặc trang quản lý tag |
| Hậu điều kiện (thành công) | Tuỳ phương án được chốt (xem dưới) |
| Quan hệ | «extend» UC-5.1 (thêm ô trong form sửa món); ảnh hưởng UC-2.1 (hiển thị, lọc) |
| Luồng BA liên quan | F-07 (khám phá món); chưa có R-xx riêng |

**Hiện trạng trong code (không có bảng/cột tag):** sản phẩm đang có các "nhãn" sau, tất cả đều **tự sinh từ dữ liệu**, không sửa tay được như một tag:

| Nhãn | Nơi hiện | Sinh từ | Nguồn |
|---|---|---|---|
| "Tạm hết" | Thẻ món, trang chi tiết | `status = 'sold_out'` | `app/Views/partials/product_card.php:20-21`, `products/show.php:118` |
| "-X%" | Thẻ món, trang chi tiết | `price_old > price` | `product_card.php:14, 22-23`, `helpers.php:254` |
| "Combo" | Chỉ danh sách quản trị | `is_combo = 1` | `app/Views/admin/products/index.php:113` |
| "Đã bán N" | Trang chi tiết | `sold_count > 0` | `products/show.php:107-108` |
| Sắp xếp "Bán chạy" | Danh sách khách và quản trị | `ORDER BY sold_count` | `CatalogService.php:21`, `AdminProductService.php:24` |
| "Bắt buộc"/"Tuỳ chọn" | Nhóm lựa chọn ở trang chi tiết | `min_select` | `products/show.php:152` |

Lọc món hiện chỉ theo danh mục (cây cha–con `categories.parent_id`) và từ khoá.

**Phương án (nhóm cần chốt, không tự chọn):**

| Phương án | Mô tả | Ưu | Nhược |
|---|---|---|---|
| P-A. Nhãn hiển thị đặt tay | Thêm cột `products.badge` (VARCHAR(30) NULL) hoặc ENUM cố định ('hot','new','best','spicy'…); một món một nhãn; chọn trong form UC-5.1 | Nhỏ nhất: 1 cột, 1 ô chọn, 1 dòng trong `product_card.php`. Không đụng truy vấn lọc | Không lọc được; dễ "quên gỡ" nhãn Mới; ENUM phải sửa schema khi thêm nhãn |
| P-B. Tag nhiều–nhiều để lọc và hiển thị | Bảng `tags(id, name, slug UNIQUE, color, show_on_card TINYINT, sort_order)` + `product_tags(product_id, tag_id, PK kép, CASCADE)`; trang CRUD tag `/admin/tag`; ô chọn nhiều tag trong form món; trang khách lọc `?tag=slug` | Linh hoạt (ví dụ "Cay", "Chay", "Bán chạy"); dùng được cho lọc, trợ lý tự động, SEO | Nhiều việc nhất: 2 bảng, 1 màn CRUD, sửa truy vấn danh sách khách; dễ chồng chéo với danh mục |
| P-C. Nhãn tự động theo quy tắc | Không thêm dữ liệu: "Mới" nếu `created_at` trong N ngày; "Bán chạy" nếu thuộc top K `sold_count`; giữ "-X%" | Không phải nhập tay, luôn đúng số liệu | Chủ tiệm không chủ động "đẩy" món được; cần thống nhất N, K |
| P-D. Kết hợp A + C | Nhãn tự động, cho phép chủ tiệm ghi đè/tắt bằng cột `badge` | Vừa tự động vừa chủ động | Phức tạp hơn A/C một chút; cần quy tắc ưu tiên khi cả hai cùng có |

**Luồng chính (khung chung nếu chọn P-A hoặc P-B, Đề xuất):**

1. Chủ tiệm mở `GET /admin/san-pham/{id}/sua`.
2. Hệ thống hiện ô "Nhãn" (P-A: một lựa chọn; P-B: nhiều tag).
3. Chủ tiệm chọn/bỏ nhãn và bấm Lưu.
4. Hệ thống kiểm tra nhãn thuộc danh sách hợp lệ, lưu cùng giao dịch của UC-5.1, ghi nhật ký `product.update`.
5. Trang khách hiện nhãn trên thẻ món; ưu tiên hiển thị: "Tạm hết" > "-X%" > nhãn đặt tay (đề xuất, để không che trạng thái hết món).

**Luồng thay thế / ngoại lệ (Đề xuất):**

- A1 (P-B): chủ tiệm quản lý tag tại `GET/POST /admin/tag` (thêm, sửa, xoá). Xoá tag đang gắn món: xoá liên kết (CASCADE) sau khi xác nhận.
- E1 (bước 4): nhãn/tag không tồn tại → "Nhãn không hợp lệ. Vui lòng tải lại trang."
- E2 (A1): trùng slug tag → "Tag "x" đã tồn tại."

**Quy tắc nghiệp vụ (Đề xuất):** tối đa 1 nhãn hiển thị trên thẻ món (P-A) hoặc tối đa 5 tag mỗi món (P-B); tên tag 2–30 ký tự; quyền như sửa sản phẩm (`$adminOwner`).

**Dữ liệu:** hiện tại không có. Đề xuất: `products.badge` (P-A) hoặc `tags`, `product_tags` (P-B).

**Giao diện & route:** hiện tại không có. Đề xuất: ô trong `admin/products/form.php`; P-B thêm `/admin/tag` (`$adminOwner`) và tham số `?tag=` ở `/san-pham`.

**Việc còn thiếu so với yêu cầu nhóm:** toàn bộ; cần chốt "tag" là nhãn hiển thị hay tag để lọc (câu hỏi 6 trong note.md).

---

### UC-5.3 Quản lý danh mục

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm |
| Mục tiêu | Tổ chức món theo nhóm cha–con để khách duyệt và để khuyến mãi áp theo danh mục |
| Mức ưu tiên / Hiện trạng | P1 (theo F-07) / ✅ (bổ sung) |
| Tiền điều kiện | Đăng nhập role `owner` |
| Kích hoạt | Chủ tiệm mở "Danh mục" |
| Hậu điều kiện (thành công) | Dòng `categories` được thêm/sửa/xoá; ảnh danh mục đã lưu; nhật ký `category.*` |
| Quan hệ | «include» Tải ảnh lên. Được dùng bởi UC-5.1 (bắt buộc chọn danh mục), UC-6.1 (danh mục được giảm / mua kèm), UC-2.1 |
| Luồng BA liên quan | F-07; R-07 |

**Luồng chính (thêm danh mục):**

1. Chủ tiệm mở `GET /admin/danh-muc/them`.
2. Hệ thống hiện form: tên, slug, danh mục cha, thứ tự hiển thị, bật/tắt, ảnh.
3. Chủ tiệm nhập và bấm Lưu (`POST /admin/danh-muc/them`).
4. Hệ thống kiểm tra (`AdminCategoryService::validate`, `app/Services/AdminCategoryService.php:146-166`) và kiểm tra cha hợp lệ (dòng 169-189).
5. Hệ thống lưu ảnh (nếu có) rồi ghi `categories`; lỗi ghi CSDL thì xoá ảnh vừa lưu (dòng 59-78).
6. Hệ thống báo "Đã thêm danh mục."

**Luồng thay thế / ngoại lệ:**

- A1 (Sửa, `GET/POST /admin/danh-muc/{id}/sua`): như thêm; đổi ảnh thì xoá ảnh cũ sau khi lưu; tích xoá ảnh thì `image_url` = NULL. "Đã lưu danh mục."
- A2 (Xoá, `POST /admin/danh-muc/{id}/xoa`): xem E4–E6. Thành công: "Đã xoá danh mục."
- A3 (Tắt danh mục): bỏ tích "bật" khi sửa; mọi món trong danh mục bị ẩn với khách nhưng dữ liệu vẫn còn.
- E1 (bước 4): tên dưới 2 / trên 100 ký tự → thông báo độ dài.
- E2 (bước 4): slug trùng → "Đường dẫn (slug) "x" đã được danh mục khác sử dụng." (danh mục không tự thêm số như sản phẩm).
- E3 (bước 4): cha không tồn tại → "Danh mục cha không tồn tại."; cha là chính nó hoặc con cháu → "Danh mục cha không được là chính danh mục này hoặc danh mục con của nó."
- E4 (A2): còn món → "Không thể xoá danh mục "x" vì còn n sản phẩm. Hãy chuyển các sản phẩm sang danh mục khác hoặc tắt danh mục."
- E5 (A2): còn danh mục con → "Không thể xoá danh mục "x" vì còn n danh mục con."
- E6 (A2): đang được khuyến mãi dùng → "Không thể xoá danh mục "x" vì đang được dùng trong chương trình khuyến mãi." (dòng 109-132)

**Quy tắc nghiệp vụ:**

- Cây danh mục không được vòng tròn; danh sách quản trị hiển thị theo cây, chặn sâu quá 10 cấp khi duyệt (dòng 24-48).
- Thứ tự hiển thị 0–9999.
- Danh mục tắt (`is_active = 0`) làm mọi món trong đó ẩn với khách (`ProductRepository.php:27, 84, 97`).
- Khuyến mãi theo danh mục cha áp cho cả món của danh mục con trực tiếp (chỉ 1 cấp, `PricingRepository.php:41-62`).

**Dữ liệu:** `categories` (parent_id, name, slug, image_url, sort_order, is_active); đọc `products`, `promotions` để chặn xoá; `activity_logs`.

**Giao diện & route:** `GET /admin/danh-muc`, `GET/POST /admin/danh-muc/them`, `GET/POST /admin/danh-muc/{id}/sua`, `POST /admin/danh-muc/{id}/xoa` — tất cả `$adminOwner` (`config/routes.php:70-75`). View `app/Views/admin/categories/`.

---

### UC-5.4 Quản lý nhà cung cấp, nguyên liệu, định mức món

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm. Phụ: Nhân viên quầy (chỉ xem tồn kho và sổ kho); Hệ thống (tự trừ kho khi đơn hoàn tất) |
| Mục tiêu | Khai báo danh mục kho: nơi mua, nguyên liệu (đơn vị, ngưỡng cảnh báo) và lượng nguyên liệu cho một phần món, để tự trừ kho và ước tính giá vốn |
| Mức ưu tiên / Hiện trạng | P3 (theo F-21, Q-06) / ✅ (bổ sung) |
| Tiền điều kiện | Đăng nhập role `owner` (xem tồn / sổ kho: `owner` hoặc `staff`) |
| Kích hoạt | Chủ tiệm mở "Kho" → "Nhà cung cấp" / "Nguyên liệu" / "Định mức" |
| Hậu điều kiện (thành công) | `suppliers`, `ingredients`, `product_ingredients` được ghi; đơn hoàn tất từ đó trở đi trừ kho theo định mức mới |
| Quan hệ | Được «include» bởi UC-5.5 (chọn nhà cung cấp, nguyên liệu), UC-5.6 (chọn nguyên liệu). Định mức được dùng khi đơn hoàn tất (UC-4.1) |
| Luồng BA liên quan | F-21; R-23 |

**Luồng chính (khai báo nguyên liệu và định mức):**

1. Chủ tiệm mở `GET /admin/kho/nguyen-lieu`, nhập tên, đơn vị (gói, kg, g, lít, ml, chai, quả…), ngưỡng cảnh báo, bấm Thêm (`POST /admin/kho/nguyen-lieu/them`).
2. Hệ thống kiểm tra (`InventoryService::saveIngredient`, `app/Services/InventoryService.php:185-204`), tạo nguyên liệu với tồn = 0, giá vốn = 0, báo "Đã thêm nguyên liệu. Tồn kho bắt đầu từ 0 - hãy tạo phiếu nhập hoặc phiếu kiểm kho."
3. Chủ tiệm mở `GET /admin/kho/dinh-muc`, hệ thống liệt kê món kèm số nguyên liệu đã khai.
4. Chủ tiệm chọn một món (`GET /admin/kho/dinh-muc/{productId}`); hệ thống hiện định mức hiện tại và **giá vốn ước tính một phần** = Σ(định mức × giá vốn bình quân) (dòng 248-265).
5. Chủ tiệm nhập các dòng (nguyên liệu, lượng cho MỘT phần) và bấm Lưu (`POST /admin/kho/dinh-muc/{productId}`).
6. Hệ thống kiểm tra (dòng 271-299), thay toàn bộ định mức của món trong một giao dịch, ghi nhật ký `recipe.update`, báo "Đã lưu định mức. Đơn hoàn tất từ bây giờ sẽ tự trừ kho theo định mức này."

**Luồng thay thế / ngoại lệ:**

- A1 (Nhà cung cấp, `GET /admin/kho/nha-cung-cap`): thêm/sửa tên (2–150), số điện thoại, địa chỉ (≤255), ghi chú (≤255) (dòng 142-159). "Đã thêm nhà cung cấp." / "Đã lưu nhà cung cấp."
- A2 (Xoá nhà cung cấp): đã có phiếu nhập → "Nhà cung cấp "x" đã có phiếu nhập nên không xoá được (giữ lịch sử nhập hàng)." (dòng 161-172)
- A3 (Sửa nguyên liệu): chỉ sửa tên, đơn vị, ngưỡng; **tồn kho và giá vốn không sửa tay** (chỉ đi qua phiếu nhập / kiểm kho).
- A4 (Xoá nguyên liệu): đã có trong sổ kho, định mức, phiếu nhập hoặc phiếu kiểm → "Nguyên liệu "x" đã có trong sổ kho hoặc định mức món nên không xoá được." (dòng 206-217, `InventoryRepository.php:99-108`)
- A5 (Lưu định mức rỗng): xoá hết định mức của món (món đó không còn trừ kho).
- A6 (Xem tồn, `GET /admin/kho`, nhân viên được xem): bảng nguyên liệu với tồn, giá vốn bình quân, giá trị tồn = `max(0, tồn) × avg_cost`, nhãn "Âm kho" / "Sắp hết" (tồn ≤ ngưỡng) / "Đủ" (dòng 585-601). Trang Tổng quan quản trị hiện tối đa 8 nguyên liệu sắp hết (`lowStock`, dòng 111-125).
- A7 (Sổ kho, `GET /admin/kho/nguyen-lieu/{id}`): xem mọi biến động của một nguyên liệu, 30 dòng/trang, loại Nhập / Xuất / Điều chỉnh.
- E1 (bước 2): trùng tên → "Đã có nguyên liệu tên "x"."; thiếu đơn vị → "Vui lòng nhập đơn vị tính (gói, kg, g, lít, ml, chai, quả...)."
- E2 (bước 2, 6): số lượng sai định dạng → "<Nhãn> phải là số không âm, tối đa 3 chữ số sau dấu phẩy (ví dụ 1,5)."; bằng 0 ở định mức → "<Nhãn> phải lớn hơn 0."; vượt trần → "<Nhãn> quá lớn."
- E3 (bước 6): một nguyên liệu nhập hai dòng → "Nguyên liệu "x" bị nhập hai dòng. Hãy gộp lại thành một dòng."; quá 100 dòng → "Mỗi món tối đa 100 nguyên liệu."; nguyên liệu không tồn tại → "Nguyên liệu không tồn tại. Vui lòng tải lại trang."
- E4 (bước 4–6): món không tồn tại → "Không tìm thấy món." / 404.

**Quy tắc nghiệp vụ:**

- Số lượng xử lý bằng số nguyên **phần nghìn** (1,5 kg = 1500) để không sai số, lưu `DECIMAL(12,3)` (dòng 11, 39-55). Nhập "1,5", "1.5", "0,250" đều được; "1.250.000" (≥ 2 nhóm chấm) hiểu là phân cách hàng nghìn (dòng 73-94).
- Định mức tính cho **một phần món**, không theo lựa chọn (topping/size không làm thay đổi lượng trừ kho).
- Tự trừ kho khi đơn chuyển sang Hoàn tất (`OrderService.php:216-223` → `InventoryService::deductForOrder`, dòng 519-535): lượng trừ của mỗi nguyên liệu = Σ(định mức × số lượng món trong đơn) (`InventoryRepository.php:266-276`); ghi `stock_movements` loại `out`, `ref_type = 'order'`. Đơn đã trừ (đã có movement `order` cùng `ref_id`) thì không trừ lần hai. Áp dụng cho cả đơn web, đơn tại quầy và đơn sàn.
- **Tồn được phép âm** (bán trước, nhập sau), có cảnh báo "Âm kho" (R-23 để ngỏ, code chọn "cho phép + cảnh báo").
- Giá vốn ước tính của đơn = Σ(định mức hiện tại × SL món × giá vốn bình quân hiện tại), chỉ với món có định mức (dòng 547-565); không phải giá vốn lịch sử.

**Dữ liệu:** `suppliers` (name, phone, address, note); `ingredients` (name, unit, stock_qty, min_qty, avg_cost); `product_ingredients` (product_id, ingredient_id, quantity — PK kép, CASCADE theo món); đọc `stock_movements`, `purchase_order_items`, `stock_count_items` để chặn xoá; `activity_logs` (`supplier.*`, `ingredient.*`, `recipe.update`).

**Giao diện & route** (`config/routes.php:255-269`):

| Màn hình | Route | Quyền |
|---|---|---|
| Tồn kho | `GET /admin/kho` | `$commerceAll` |
| Sổ kho một nguyên liệu | `GET /admin/kho/nguyen-lieu/{id}` | `$commerceAll` |
| Nhà cung cấp | `GET /admin/kho/nha-cung-cap`, `POST …/them`, `GET/POST …/{id}/sua`, `POST …/{id}/xoa` | `$commerceOwner` |
| Nguyên liệu | `GET /admin/kho/nguyen-lieu`, `POST …/them`, `GET/POST …/{id}/sua`, `POST …/{id}/xoa` | `$commerceOwner` |
| Định mức | `GET /admin/kho/dinh-muc`, `GET/POST /admin/kho/dinh-muc/{productId}` | `$commerceOwner` |

View `app/Views/admin/inventory/` (index, ingredients, ledger, recipes, …).

**Việc còn thiếu so với yêu cầu nhóm:** chưa liên kết trạng thái "Tạm hết" của món với tồn nguyên liệu (R-07 để ngỏ "tạm hết đặt tay hay tự theo kho"); chưa trừ kho theo lựa chọn/topping.

---

### UC-5.5 Lập phiếu nhập hàng

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Nhân viên quầy hoặc Chủ tiệm |
| Mục tiêu | Ghi nhận hàng nhập từ nhà cung cấp, cộng tồn và cập nhật giá vốn bình quân |
| Mức ưu tiên / Hiện trạng | P3 (theo F-21) / ✅ |
| Tiền điều kiện | Đã có nhà cung cấp và nguyên liệu (UC-5.4) |
| Kích hoạt | Người dùng bấm "Tạo phiếu nhập" |
| Hậu điều kiện (thành công) | Có `purchase_orders` (mã `PNyymmdd-XXXX`) + các `purchase_order_items`; `ingredients.stock_qty` tăng, `avg_cost` tính lại; mỗi dòng có một `stock_movements` loại `in` |
| Quan hệ | «include» UC-5.4 (chọn nhà cung cấp, nguyên liệu) |
| Luồng BA liên quan | F-21; R-09, R-23 |

**Luồng chính:**

1. Người dùng mở `GET /admin/kho/nhap-hang/them`.
2. Hệ thống hiện form: nhà cung cấp, ghi chú, 6 dòng trống (thêm dòng bằng JS, tối đa 100) gồm nguyên liệu, số lượng, đơn giá nhập.
3. Người dùng nhập và bấm Lưu (`POST /admin/kho/nhap-hang/them`).
4. Hệ thống kiểm tra nhà cung cấp và từng dòng (`purchaseLines`, `InventoryService.php:367-400`); dòng để trống nguyên liệu bị bỏ qua.
5. Hệ thống mở giao dịch, khoá các dòng `ingredients` liên quan theo id tăng dần (`FOR UPDATE`, `InventoryRepository.php:129`).
6. Hệ thống tính tổng tiền phiếu, sinh mã phiếu (thử lại tối đa 5 lần nếu trùng) và ghi `purchase_orders`.
7. Với mỗi dòng: ghi `purchase_order_items`, cộng tồn, tính lại `avg_cost`, ghi `stock_movements` (`in`, `ref_type = 'purchase'`, ghi chú "Nhập hàng") (dòng 345-358).
8. Hệ thống ghi nhật ký `purchase.create`, chuyển tới `GET /admin/kho/nhap-hang/{id}`, báo "Đã lưu phiếu nhập và cộng tồn kho."

**Luồng thay thế / ngoại lệ:**

- A1: xem danh sách phiếu (`GET /admin/kho/nhap-hang`, 30 phiếu/trang) và chi tiết (`GET /admin/kho/nhap-hang/{id}`).
- E1 (bước 4): chưa chọn nhà cung cấp → "Vui lòng chọn nhà cung cấp."
- E2 (bước 4): không có dòng nào → "Phiếu nhập chưa có dòng nào. Chọn nguyên liệu, số lượng và đơn giá."; quá 100 dòng → "Mỗi phiếu tối đa 100 dòng."
- E3 (bước 4): một nguyên liệu hai dòng → "Nguyên liệu "x" bị nhập hai dòng. Hãy gộp lại thành một dòng."
- E4 (bước 4): số lượng ≤ 0 hoặc sai định dạng → "Số lượng nhập của "x" phải lớn hơn 0." / "…phải là số không âm, tối đa 3 chữ số sau dấu phẩy (ví dụ 1,5)."; đơn giá sai → thông báo của `AdminInput::money` cho "đơn giá nhập của "x"".
- E5 (bước 6): tổng > 1.000.000.000đ → "Tổng tiền phiếu nhập quá lớn. Vui lòng kiểm tra lại số lượng và đơn giá."
- E6 (bước 7): nguyên liệu bị xoá giữa chừng → "Nguyên liệu không còn tồn tại. Vui lòng tải lại trang." (rollback toàn phiếu).

**Quy tắc nghiệp vụ:**

- Thành tiền một dòng = `round(SL_phần_nghìn × đơn giá / 1000)`; tổng phiếu = Σ thành tiền (dòng 393, 331-334).
- **Giá vốn bình quân gia quyền** (dòng 14-15, 350-351):
  `avg_mới = round((tồn_cũ × avg_cũ + SL_nhập × đơn_giá_nhập) / (tồn_cũ + SL_nhập))`, với `tồn_cũ = max(0, tồn hiện tại)` (tồn âm coi là 0 → avg mới = đơn giá nhập). Khớp R-23.
- Đơn giá nhập được phép = 0 (hàng tặng), tối đa 100.000.000đ.
- Phiếu nhập **không sửa, không xoá** được sau khi lưu (không có route); muốn sửa sai phải lập phiếu kiểm kho (UC-5.6).
- Toàn bộ phiếu trong một giao dịch; khoá nguyên liệu theo id tăng dần — cùng thứ tự với kiểm kho và trừ kho theo đơn để tránh kẹt chéo (R-09).
- Mã phiếu: `PN` + `ymd` + `-` + 4 ký tự từ bảng chữ bỏ I, O, 0, 1 (dòng 604-612).

**Dữ liệu:** ghi `purchase_orders` (code, supplier_id, staff_id, total, note, received_at), `purchase_order_items` (ingredient_id, quantity, unit_cost), `ingredients` (stock_qty, avg_cost), `stock_movements` (type `in`, quantity, ref_type `purchase`, ref_id, staff_id); đọc `suppliers`.

**Giao diện & route:** `GET /admin/kho/nhap-hang`, `GET/POST /admin/kho/nhap-hang/them`, `GET /admin/kho/nhap-hang/{id}` — `$commerceAll` (`config/routes.php:270-273`). View `admin/inventory/purchases.php`, `purchase_form.php`, `purchase_show.php`.

**Việc còn thiếu so với yêu cầu nhóm:** không có huỷ/sửa phiếu nhập; không có thanh toán công nợ nhà cung cấp (ngoài phạm vi hiện tại).

---

### UC-5.6 Lập phiếu kiểm kho (cân kho)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Nhân viên quầy hoặc Chủ tiệm |
| Mục tiêu | So tồn trên hệ thống với số đếm thực tế và điều chỉnh tồn về số thực tế, có ghi lý do |
| Mức ưu tiên / Hiện trạng | P3 (theo F-21) / ✅ (note.md hỏi ❓ "cân kho" có phải việc này không) |
| Tiền điều kiện | Đã có nguyên liệu (UC-5.4) |
| Kích hoạt | Người dùng bấm "Tạo phiếu kiểm kho" |
| Hậu điều kiện (thành công) | Có `stock_counts` (mã `KKyymmdd-XXXX`) + `stock_count_items`; nguyên liệu lệch có `stock_qty` = số đếm và một `stock_movements` loại `adjust` |
| Quan hệ | «include» UC-5.4 (danh sách nguyên liệu) |
| Luồng BA liên quan | F-21; R-09, R-23 |

**Luồng chính:**

1. Người dùng mở `GET /admin/kho/kiem-kho/them`.
2. Hệ thống hiện mọi nguyên liệu kèm tồn hệ thống hiện tại, ô "số đếm thực tế" và ô "lý do" cho từng dòng, ô ghi chú phiếu.
3. Người dùng nhập số đếm cho các nguyên liệu đã kiểm (ô trống = không kiểm) và bấm Lưu (`POST /admin/kho/kiem-kho/them`).
4. Hệ thống kiểm tra từng ô đã nhập (`InventoryService::createCount`, dòng 431-458).
5. Hệ thống mở giao dịch, khoá các nguyên liệu được kiểm theo id tăng dần, sinh mã phiếu, ghi `stock_counts`.
6. Với mỗi nguyên liệu: **chụp tồn hệ thống ngay lúc lưu** (đã khoá) làm `system_qty`, ghi `stock_count_items`; nếu chênh lệch ≠ 0 thì đặt `stock_qty = actual_qty` và ghi `stock_movements` (`adjust`, `ref_type = 'count'`, `quantity = chênh lệch`, ghi chú "Kiểm kho: <lý do>") (dòng 470-484).
7. Hệ thống ghi nhật ký `stockcount.create`, chuyển tới `GET /admin/kho/kiem-kho/{id}`, báo "Đã lưu phiếu kiểm kho và điều chỉnh tồn theo số đếm thực tế."

**Luồng thay thế / ngoại lệ:**

- A1: danh sách phiếu (`GET /admin/kho/kiem-kho`) có cột số dòng lệch; chi tiết phiếu (`GET /admin/kho/kiem-kho/{id}`) hiện tồn hệ thống, số đếm, chênh lệch, lý do.
- A2 (bước 6): số đếm bằng tồn hệ thống → vẫn ghi dòng phiếu nhưng không ghi sổ kho.
- E1 (bước 4): không nhập ô nào → "Nhập số đếm thực tế cho ít nhất một nguyên liệu."
- E2 (bước 4): số đếm sai định dạng → "Số đếm thực tế của "x" phải là số không âm, tối đa 3 chữ số sau dấu phẩy (ví dụ 1,5)." (cho phép 0).
- E3 (bước 4): lý do > 255 ký tự → thông báo độ dài "lý do chênh lệch của "x"".
- E4 (bước 4/6): nguyên liệu không tồn tại → "Nguyên liệu không tồn tại. Vui lòng tải lại trang." / "Nguyên liệu không còn tồn tại. Vui lòng tải lại trang."

**Quy tắc nghiệp vụ:**

- Chênh lệch = `actual_qty − system_qty`; tồn mới = `actual_qty` (ghi đè, không cộng dồn).
- `system_qty` lấy tại thời điểm lưu, không phải lúc mở form — nếu giữa lúc đếm có đơn hoàn tất trừ kho thì chênh lệch tính trên tồn mới nhất.
- Kiểm kho **không đổi giá vốn bình quân** `avg_cost`.
- Lý do không bắt buộc (BA chưa yêu cầu bắt buộc khi lệch).
- Phiếu kiểm không sửa, không xoá.

**Phương án cho câu hỏi "cân kho" (❓, nhóm chốt):**

| Cách hiểu | Mô tả | Ưu | Nhược |
|---|---|---|---|
| (a) Cân kho = kiểm kho | Đếm/cân thực tế rồi điều chỉnh tồn (đang làm) | Không cần làm thêm; khớp tên bảng `stock_counts` | Nếu nhóm hiểu khác thì thiếu chức năng |
| (b) Cân đối xuất–nhập–tồn theo kỳ | Báo cáo: tồn đầu kỳ + nhập − xuất ± điều chỉnh = tồn cuối kỳ, theo khoảng ngày | Dữ liệu đã đủ trong `stock_movements`; chỉ cần 1 truy vấn + 1 màn hình | Thêm màn báo cáo |
| (c) Cân nguyên liệu khi nhập/xuất | Ghi khối lượng thực cân khi nhận hàng | Sát thực tế bếp | Trùng với phiếu nhập (đã có số lượng thập phân) |

**Dữ liệu:** ghi `stock_counts` (code, staff_id, note, created_at), `stock_count_items` (ingredient_id, system_qty, actual_qty, reason), `ingredients.stock_qty`, `stock_movements` (`adjust`, `count`).

**Giao diện & route:** `GET /admin/kho/kiem-kho`, `GET/POST /admin/kho/kiem-kho/them`, `GET /admin/kho/kiem-kho/{id}` — `$commerceAll` (`config/routes.php:274-277`). View `admin/inventory/counts.php`, `count_form.php`, `count_show.php`.

**Việc còn thiếu so với yêu cầu nhóm:** chốt nghĩa "cân kho"; nếu là (b) thì cần báo cáo xuất–nhập–tồn. Giá trị `ref_type = 'manual'` (điều chỉnh tay) có trong schema nhưng chưa có màn hình dùng.

---

## Gói 6 — Khuyến mãi và nội dung

### UC-6.1 Kịch bản khuyến mãi

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm. Phụ: Hệ thống (tự áp khi tính tiền), Khách hàng, Nhân viên quầy (thấy kết quả) |
| Mục tiêu | Tạo chương trình giảm giá tự áp dụng: giảm % theo danh mục (có thể theo khung giờ) hoặc "mua kèm danh mục X giảm danh mục Y" |
| Mức ưu tiên / Hiện trạng | P2 (F-16: tự động là P2) / ✅ |
| Tiền điều kiện | Đăng nhập role `owner`; có danh mục (UC-5.3) |
| Kích hoạt | Chủ tiệm mở "Khuyến mãi" |
| Hậu điều kiện (thành công) | Dòng `promotions` được ghi; trang thanh toán, bán tại quầy và trang `/khuyen-mai` phản ánh ngay |
| Quan hệ | «include» UC-5.3; được «include» bởi tính tiền trong UC-2.3, UC-4.4 (`PricingService::quote`) |
| Luồng BA liên quan | F-16; R-02, R-03, R-04 |

**Luồng chính (thêm chương trình):**

1. Chủ tiệm mở `GET /admin/khuyen-mai/them`.
2. Hệ thống hiện form: tên, loại (`category_discount` / `buy_x_discount_y`), % giảm, danh mục được giảm (Y), danh mục phải mua kèm (X, chỉ loại mua X giảm Y), khung giờ trong ngày (tuỳ chọn), ngày bắt đầu, ngày kết thúc, bật/tắt.
3. Chủ tiệm nhập và bấm Lưu (`POST /admin/khuyen-mai/them`).
4. Hệ thống kiểm tra (`AdminPromotionService::validate`, `app/Services/AdminPromotionService.php:79-129`).
5. Hệ thống ghi `promotions`, nhật ký `promotion.create`, báo "Đã thêm chương trình khuyến mãi."

**Luồng thay thế / ngoại lệ:**

- A1 (Sửa): `GET/POST /admin/khuyen-mai/{id}/sua` → "Đã lưu chương trình khuyến mãi."
- A2 (Bật/tắt): `POST /admin/khuyen-mai/{id}/bat-tat` với `active=1|0` → "Đã bật/tắt chương trình "x"."
- A3 (Xoá): `POST /admin/khuyen-mai/{id}/xoa` → "Đã xoá chương trình khuyến mãi." Đơn cũ không bị ảnh hưởng vì đơn chỉ lưu số tiền giảm (dòng 59-65).
- A4 (Hệ thống áp dụng khi tính tiền, `PricingService::applyPromotions`, `app/Services/PricingService.php:90-152`):
  1. Lấy chương trình `is_active = 1` và `starts_at ≤ now ≤ ends_at`, rồi lọc theo khung giờ.
  2. Với mỗi dòng giỏ còn bán được: tìm các chương trình có danh mục được giảm trùng danh mục của món hoặc danh mục cha trực tiếp.
  3. Loại `buy_x_discount_y` chỉ hợp lệ khi giỏ có ít nhất một món thuộc danh mục X (hoặc con trực tiếp của X).
  4. Chọn chương trình % cao nhất; tiền giảm = `intdiv(thành tiền dòng × %, 100)`.
  5. Gộp tiền giảm theo nhãn "<tên> (-p% <danh mục>)" để hiện trên trang thanh toán.
- E1 (bước 4): thiếu danh mục X ở loại mua X giảm Y → "Chương trình "mua X giảm Y" cần chọn danh mục phải mua kèm (X)."
- E2 (bước 4): danh mục Y/X không tồn tại → "Danh mục được giảm không tồn tại." / "Danh mục phải mua kèm không tồn tại."
- E3 (bước 4): chỉ nhập một đầu khung giờ → "Khung giờ trong ngày phải nhập đủ giờ bắt đầu và giờ kết thúc, hoặc để trống cả hai."; hai giờ trùng nhau → "Giờ bắt đầu và giờ kết thúc trong ngày không được trùng nhau."; sai dạng → "… phải có dạng GG:PP, ví dụ 10:30."
- E4 (bước 4): kết thúc ≤ bắt đầu → "Ngày kết thúc phải sau ngày bắt đầu."
- E5 (bước 4): % ngoài 1–100 → thông báo khoảng của `AdminInput::int` cho "phần trăm giảm".
- E6 (A1–A3): id sai → "Chương trình khuyến mãi không tồn tại hoặc đã bị xoá."

**Quy tắc nghiệp vụ:**

- Thứ tự tính tiền (R-03, `PricingService.php:14-18`): (a) khuyến mãi tự động → (b) ưu đãi hạng trên phần còn lại → (c) một mã giảm giá → phí giao.
- Mỗi dòng món chỉ hưởng **một** chương trình, lấy % cao nhất (R-04); không cộng dồn chương trình trên một dòng.
- Phần trăm làm tròn **xuống** tới đồng (`intdiv`) (R-02).
- Khung giờ: `daily_end < daily_start` nghĩa là qua nửa đêm (ví dụ 22:30–02:30); hai đầu đều tính là trong khung (dòng 158-172).
- "Mua X giảm Y": chỉ cần có món X trong giỏ, **không giới hạn số lượng món Y được giảm** theo số lượng X (mua 1 X thì mọi món Y đều được giảm). Nếu X và Y trùng danh mục thì chính món đó tự thoả điều kiện.
- Danh mục: so khớp với danh mục của món và danh mục cha trực tiếp (1 cấp).
- Áp dụng cho cả website và bán tại quầy (`quoteForCounter`).
- Trang khách `/khuyen-mai` và trợ lý tự động đọc cùng bảng qua `OfferService` nên luôn khớp cách tính.

**Dữ liệu:** `promotions` (name, type, discount_percent, target_category_id, trigger_category_id, daily_start, daily_end, starts_at, ends_at, is_active); đọc `categories`, `products.category_id`; đơn lưu tổng giảm ở `orders` (không trỏ tới `promotions`).

**Giao diện & route:** `GET /admin/khuyen-mai`, `GET/POST /admin/khuyen-mai/them`, `GET/POST /admin/khuyen-mai/{id}/sua`, `POST /admin/khuyen-mai/{id}/bat-tat`, `POST /admin/khuyen-mai/{id}/xoa` — `$adminOwner` (`config/routes.php:98-104`). Trang khách `GET /khuyen-mai` (công khai). Danh sách quản trị gắn nhãn trạng thái "Đang chạy" / "Chưa bắt đầu" / …

**Việc còn thiếu so với yêu cầu nhóm:** BA F-16 đề xuất "xem trước tác dụng" của chương trình — code chưa có màn xem trước. Chưa có "mua X tặng Y" hay "giảm số tiền cố định" cho khuyến mãi tự động.

---

### UC-6.2 Quản lý mã giảm giá

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm. Phụ: Khách hàng (nhập mã khi thanh toán), Nhân viên quầy (nhập mã khi bán tại quầy), Hệ thống |
| Mục tiêu | Phát hành mã giảm %, giảm số tiền cố định hoặc miễn phí giao, có điều kiện và giới hạn lượt |
| Mức ưu tiên / Hiện trạng | P1 (F-16: mã là P1) / ✅ (bổ sung) |
| Tiền điều kiện | Đăng nhập role `owner` |
| Kích hoạt | Chủ tiệm mở "Mã giảm giá" |
| Hậu điều kiện (thành công) | Dòng `coupons` được ghi; khách dùng được trong thời gian hiệu lực |
| Quan hệ | Được «include» bởi UC-2.3, UC-4.4 (áp mã), UC-3.6 (mã đổi điểm, `points_cost`); liên quan UC-7.3 (tặng mã riêng, ❌) |
| Luồng BA liên quan | F-16, F-17; R-03, R-05, R-09, R-12, R-17 |

**Luồng chính (thêm mã):**

1. Chủ tiệm mở `GET /admin/ma-giam-gia/them`.
2. Hệ thống hiện form: mã, mô tả, loại (`percent`/`fixed`/`free_shipping`), giá trị, đơn tối thiểu, giảm tối đa (chỉ loại %), tổng lượt, lượt mỗi khách, chỉ khách mới, số điểm để đổi, thời điểm bắt đầu/kết thúc, bật/tắt.
3. Chủ tiệm nhập và bấm Lưu (`POST /admin/ma-giam-gia/them`).
4. Hệ thống chuẩn hoá mã thành chữ hoa và kiểm tra (`AdminCouponService::validate`, `app/Services/AdminCouponService.php:97-141`).
5. Hệ thống ghi `coupons`, nhật ký `coupon.create`, báo "Đã thêm mã giảm giá."

**Luồng thay thế / ngoại lệ:**

- A1 (Sửa): `GET/POST /admin/ma-giam-gia/{id}/sua` → "Đã lưu mã giảm giá."
- A2 (Bật/tắt): `POST /admin/ma-giam-gia/{id}/bat-tat` → "Đã bật/tắt mã X."
- A3 (Xoá): chỉ khi chưa ai dùng/đổi; ngược lại xem E5.
- A4 (Tìm kiếm danh sách): `GET /admin/ma-giam-gia?q=` (tối đa 50 ký tự); nhãn trạng thái "Đang chạy", "Chưa bắt đầu", "Hết lượt", …; nhãn "Khách mới", "Đổi n điểm".
- A5 (Hệ thống kiểm tra mã khi khách áp, `PricingService::couponError`, `PricingService.php:256-290`): lần lượt tắt → chưa tới giờ → hết hạn → mã gắn tài khoản dùng tại quầy → mã đổi điểm chưa có trong ví → khách mới đã có đơn → hết tổng lượt → hết lượt mỗi khách → chưa đạt đơn tối thiểu. Mã không hợp lệ thì báo lý do cụ thể (R-05).
- A6 (Giữ lượt khi đặt, `CheckoutService.php:284-288` + `PricingRepository.php:136-142`): `UPDATE coupons SET used_count = used_count + 1 WHERE id = ? AND is_active = 1 AND (usage_limit IS NULL OR used_count < usage_limit)` chạy trước khi ghi đơn; 0 dòng bị đổi → "Mã X vừa hết lượt sử dụng. Hãy gỡ mã rồi đặt lại."
- A7 (Trả lượt khi đơn huỷ/hết hạn thanh toán, `PricingRepository.php:167-180`): giảm `used_count` đúng số dòng `coupon_usages` của đơn, xoá các dòng đó và trả mã về ví (`user_coupons.used_order_id = NULL`); gọi lặp không trừ hai lần.
- E1 (bước 4): mã sai dạng → "Mã giảm giá gồm 3-30 ký tự, chỉ chữ cái A-Z và chữ số, không dấu, không khoảng trắng."
- E2 (bước 4): trùng mã → "Mã "X" đã tồn tại."
- E3 (bước 4): % ngoài 1–100; tiền ngoài 1–100.000.000đ → thông báo của `AdminInput`.
- E4 (bước 4): kết thúc ≤ bắt đầu → "Thời điểm kết thúc phải sau thời điểm bắt đầu."
- E5 (A3): `used_count > 0` hoặc đã có trong `coupon_usages`/`user_coupons` → "Mã "X" đã có khách sử dụng hoặc đổi bằng điểm nên không thể xoá. Bạn chỉ có thể tắt mã."

**Quy tắc nghiệp vụ:**

- Mã lưu chữ hoa, khách gõ hoa/thường đều khớp.
- `percent`: giảm = `intdiv(tiền hàng sau KM và hạng × %, 100)`, chặn bởi `max_discount` nếu có. `fixed`: giảm = `value`, `max_discount` luôn NULL. Cả hai không vượt tiền hàng còn lại (`PricingService.php:238-251`).
- `free_shipping`: giảm = `min(value, phí giao)`; chỉ cho đơn giao tận nơi đã chọn khu vực và có phí > 0.
- "Đơn tối thiểu" so với **tiền hàng sau khuyến mãi tự động và ưu đãi hạng** (`PriceBreakdown::merchandiseAfterPromotions`). BA R-05 ghi "sau khuyến mãi"; code trừ thêm cả ưu đãi hạng.
- Một mã mỗi đơn (R-03).
- Giới hạn: `usage_limit` 1–1.000.000 hoặc trống (không giới hạn); `per_user_limit` 1–1.000 (mặc định 1); `points_cost` 1–1.000.000 hoặc trống (mã công khai).
- Mã chỉ khách mới: hợp lệ khi khách chưa có đơn nào khác trạng thái `cancelled`.
- Tại quầy (khách lẻ) không dùng được mã đổi điểm và mã khách mới; không kiểm lượt mỗi khách.
- Chống tranh lượt cuối: điều kiện nằm trong câu UPDATE nên hai người đặt cùng lúc không cùng lấy được lượt cuối (R-09).

**Dữ liệu:** `coupons` (code, description, type, value, min_order, max_discount, usage_limit, per_user_limit, used_count, new_customer_only, points_cost, starts_at, ends_at, is_active); `coupon_usages` (coupon_id, user_id, order_id); `user_coupons` (ví mã).

**Giao diện & route:** `GET /admin/ma-giam-gia`, `GET/POST /admin/ma-giam-gia/them`, `GET/POST /admin/ma-giam-gia/{id}/sua`, `POST /admin/ma-giam-gia/{id}/bat-tat`, `POST /admin/ma-giam-gia/{id}/xoa` — `$adminOwner` (`config/routes.php:89-95`). Khách áp mã: `POST /thanh-toan/ma-giam-gia` (Auth); tại quầy: `POST /admin/ban-hang/tinh-tien`.

**Việc còn thiếu so với yêu cầu nhóm:** chưa có tặng mã riêng cho một khách (UC-7.3, bảng `user_coupons` đã sẵn).

---

### UC-6.3 Quản lý hạng thành viên

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm. Phụ: Hệ thống (xếp lại hạng cho khách) |
| Mục tiêu | Định nghĩa các hạng theo tổng chi tiêu và mức chiết khấu của từng hạng |
| Mức ưu tiên / Hiện trạng | P2 (theo F-17) / ✅ (bổ sung) |
| Tiền điều kiện | Đăng nhập role `owner`; luôn có hạng nền mức 0đ (dữ liệu nền "Thành viên") |
| Kích hoạt | Chủ tiệm mở "Hạng thành viên" |
| Hậu điều kiện (thành công) | `membership_tiers` được ghi; **mọi** khách được xếp lại `users.tier_id` trong cùng giao dịch |
| Quan hệ | Được «include» bởi tính tiền (UC-2.3, ưu đãi hạng); liên quan UC-3.6 (điểm) |
| Luồng BA liên quan | F-17; R-03, R-18 |

**Luồng chính (thêm hạng):**

1. Chủ tiệm mở `GET /admin/hang-thanh-vien/them`.
2. Hệ thống hiện form: tên hạng, mức chi tiêu tối thiểu, % chiết khấu, chiết khấu tối đa.
3. Chủ tiệm nhập và bấm Lưu (`POST /admin/hang-thanh-vien/them`).
4. Hệ thống kiểm tra (`AdminTierService::validate`, `app/Services/AdminTierService.php:81-103`).
5. Trong một giao dịch: thêm hạng rồi xếp lại hạng cho mọi khách (`AdminTierRepository::reassignAllUsers`, `app/Repositories/AdminTierRepository.php:63-71`).
6. Hệ thống ghi nhật ký `tier.create`, báo "Đã thêm hạng thành viên."

**Luồng thay thế / ngoại lệ:**

- A1 (Sửa): `GET/POST /admin/hang-thanh-vien/{id}/sua`, cũng xếp lại mọi khách → "Đã lưu hạng thành viên."
- A2 (Xoá): `POST /admin/hang-thanh-vien/{id}/xoa`; khách của hạng bị xoá về hạng thấp hơn gần nhất → "Đã xoá hạng thành viên."
- E1 (bước 4): tên ngoài 2–50 ký tự → thông báo độ dài.
- E2 (bước 4): sửa hạng nền mà mức ≠ 0 → "Hạng nền phải giữ mức chi tiêu tối thiểu là 0đ."
- E3 (bước 4): trùng mức chi tiêu → "Đã có hạng nền (mức chi tiêu 0đ). Hạng mới cần mức chi tiêu tối thiểu lớn hơn 0." hoặc "Đã có hạng khác dùng mức chi tiêu tối thiểu X."
- E4 (A2): xoá hạng nền → "Không thể xoá hạng nền "x" (mức chi tiêu 0đ) vì mọi khách mới đều thuộc hạng này."
- E5: id sai → "Hạng thành viên không tồn tại hoặc đã bị xoá."

**Quy tắc nghiệp vụ:**

- Hạng của khách = hạng có `min_spent` lớn nhất mà `min_spent ≤ users.total_spent`.
- Ưu đãi hạng = `intdiv((tiền hàng − KM tự động) × %, 100)`, chặn bởi `max_discount` nếu có (`PricingService.php:178-197`); khách lẻ tại quầy không có ưu đãi hạng.
- Mức chi tiêu 0–2.000.000.000đ, không trùng nhau; % chiết khấu 0–100.
- BA R-18 nói "không tự xuống hạng" (khi cộng chi tiêu lúc đơn hoàn tất). Code: khi chủ tiệm **thêm/sửa/xoá hạng**, `reassignAllUsers` xếp lại toàn bộ theo `total_spent`, nên khách **có thể bị xuống hạng** nếu chủ tiệm nâng mức.

**Dữ liệu:** `membership_tiers` (name, min_spent, discount_percent, max_discount); ghi `users.tier_id`; đọc `users.total_spent`.

**Giao diện & route:** `GET /admin/hang-thanh-vien`, `GET/POST …/them`, `GET/POST …/{id}/sua`, `POST …/{id}/xoa` — `$adminOwner` (`config/routes.php:111-116`).

---

### UC-6.4 Module flash sale (Đề xuất)

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm (tạo đợt), Khách hàng (mua giá flash). Phụ: Hệ thống (giữ suất, trả suất, đóng đợt) |
| Mục tiêu | Bán một số **suất** giới hạn của món với giá đặc biệt trong khung giờ, không bán vượt số suất khi nhiều người đặt cùng lúc |
| Mức ưu tiên / Hiện trạng | P2 (note.md mục V) / ❌ |
| Tiền điều kiện | Có sản phẩm đang bán (UC-5.1); khách đã đăng nhập khi đặt (UC-2.3) |
| Kích hoạt | Chủ tiệm tạo đợt flash sale; khách đặt hàng trong khung giờ có món flash |
| Hậu điều kiện (thành công) | Đơn có dòng món giá flash; số suất đã bán tăng đúng số lượng; không vượt `quota` |
| Quan hệ | «extend» UC-2.3 Đặt hàng (giá flash và giữ suất trong giao dịch đặt hàng); «extend» UC-4.4 (tuỳ chọn); dùng chung cơ chế trả lượt khi huỷ đơn (UC-3.3, 4.1, hết hạn thanh toán) |
| Luồng BA liên quan | F-09, F-11, F-16; R-01, R-04, R-08, R-09, R-12 |

**Thiết kế dữ liệu (Đề xuất):**

```sql
CREATE TABLE flash_sales (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(150) NOT NULL,
  starts_at  DATETIME NOT NULL,
  ends_at    DATETIME NOT NULL,
  is_active  TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE flash_sale_items (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  flash_sale_id  INT UNSIGNED NOT NULL,
  product_id     INT UNSIGNED NOT NULL,
  sale_price     INT UNSIGNED NOT NULL,          -- giá flash của món (chưa gồm phụ thu lựa chọn)
  quota          INT UNSIGNED NOT NULL,          -- tổng số suất
  sold_qty       INT UNSIGNED NOT NULL DEFAULT 0,-- số suất đã giữ (đơn chưa huỷ)
  per_user_limit INT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE (flash_sale_id, product_id),
  FOREIGN KEY (flash_sale_id) REFERENCES flash_sales(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id)    REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE flash_sale_usages (               -- mỗi đơn giữ bao nhiêu suất, để trả lại khi huỷ
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  flash_sale_item_id INT UNSIGNED NOT NULL,
  user_id            INT UNSIGNED NULL,
  order_id           INT UNSIGNED NOT NULL,
  quantity           INT UNSIGNED NOT NULL,
  FOREIGN KEY (flash_sale_item_id) REFERENCES flash_sale_items(id),
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  INDEX (flash_sale_item_id, user_id)
) ENGINE=InnoDB;
```

**Luồng chính — chủ tiệm tạo đợt (Đề xuất):**

1. Chủ tiệm mở `GET /admin/flash-sale/them`.
2. Hệ thống hiện form: tên đợt, bắt đầu, kết thúc, danh sách món (giá flash, số suất, giới hạn mỗi khách).
3. Chủ tiệm nhập và bấm Lưu (`POST /admin/flash-sale/them`).
4. Hệ thống kiểm tra: kết thúc > bắt đầu; `0 < sale_price < products.price`; `quota ≥ 1`; một món không nằm trong hai đợt chồng giờ.
5. Hệ thống ghi `flash_sales` + `flash_sale_items` trong một giao dịch, ghi nhật ký `flashsale.create`.

**Luồng chính — khách mua giá flash (Đề xuất, mở rộng UC-2.3):**

1. Khách xem món; trang hiện giá flash, đồng hồ đếm ngược và "còn N suất" (`quota − sold_qty`).
2. Khách thêm món vào giỏ (giỏ không lưu giá, R-01).
3. Khách bấm Đặt hàng.
4. Trong giao dịch đặt hàng (sau `lockUser`, cùng chỗ giữ lượt mã ở `CheckoutService.php:284-288`), hệ thống với mỗi dòng có món đang flash: kiểm tra giới hạn mỗi khách, rồi giữ suất bằng một câu UPDATE có điều kiện:
   `UPDATE flash_sale_items SET sold_qty = sold_qty + :q WHERE id = :id AND sold_qty + :q <= quota`
   (cùng kiểu `reserveCoupon`, `PricingRepository.php:136-142`).
5. UPDATE đổi 1 dòng → dòng đơn tính theo `sale_price` + phụ thu lựa chọn; ghi `flash_sale_usages`.
6. Hệ thống tạo đơn như UC-2.3.

**Luồng thay thế / ngoại lệ (Đề xuất):**

- A1 (bước 4): ngoài khung giờ hoặc đợt tắt → dòng tính giá thường, không giữ suất.
- A2 (huỷ đơn / hết hạn thanh toán / admin huỷ): trả suất trong cùng giao dịch huỷ: `sold_qty = sold_qty − quantity` theo `flash_sale_usages` của đơn rồi xoá các dòng đó (giống `releaseCouponOfOrder`, `PricingRepository.php:167-180`); gọi lặp không trả hai lần.
- A3 (thanh toán VietQR): suất được giữ tới khi đơn hết hạn thanh toán (R-12) thì trả lại.
- E1 (bước 4): UPDATE đổi 0 dòng (hết suất) → rollback toàn bộ, báo "Món "x" vừa hết suất giá flash. Giá hiện tại là Y. Vui lòng xem lại giỏ hàng rồi đặt lại." Không tự đổi sang giá thường mà không báo (giống cách xử lý mã giảm giá, `CheckoutService.php:276-279`).
- E2 (bước 4): vượt giới hạn mỗi khách → "Mỗi khách chỉ mua tối đa n suất "x" giá flash."
- E3 (bước 4): tranh chấp khoá/deadlock → "Hệ thống đang bận xử lý một yêu cầu khác. Vui lòng bấm đặt hàng lại." (đã có, `CheckoutService.php:247-248`).

**Quy tắc nghiệp vụ (Đề xuất):**

- Chống bán vượt: điều kiện `sold_qty + q ≤ quota` nằm trong chính câu UPDATE, InnoDB khoá dòng nên hai giao dịch cùng tranh suất cuối phải chạy lần lượt; giao dịch sau thấy hết suất. Không đọc-rồi-ghi ở PHP.
- Thứ tự khoá cố định (R-09): `users` → `coupons` → `flash_sale_items` (id tăng dần) → `orders`.
- Món giá flash **không** cộng thêm khuyến mãi tự động (UC-6.1) trên cùng dòng (R-04: một ưu đãi/dòng); ưu đãi hạng và mã giảm giá vẫn áp trên tổng (cần nhóm chốt).
- Số lượng một dòng vượt số suất còn lại: đề xuất từ chối cả dòng (đơn giản) thay vì tách nửa giá flash, nửa giá thường.
- `sold_qty` tính cả đơn chưa thanh toán; chỉ giảm khi đơn huỷ/hết hạn.
- Liên quan câu hỏi "còn 1 món" của UC 2.3: `quota` chính là số tồn cho món flash; nếu nhóm chọn thêm cột tồn cho món (`products.stock_qty`) thì dùng đúng cùng mẫu UPDATE có điều kiện.

**Dữ liệu (Đề xuất):** `flash_sales`, `flash_sale_items`, `flash_sale_usages`; đọc `products`; nên thêm `order_items.flash_sale_item_id` (NULL) để báo cáo.

**Giao diện & route (Đề xuất):** `GET /admin/flash-sale`, `GET/POST /admin/flash-sale/them`, `GET/POST /admin/flash-sale/{id}/sua`, `POST /admin/flash-sale/{id}/bat-tat` — `$adminOwner`. Khối "Flash sale" trên trang chủ và nhãn trên thẻ món; trang `/flash-sale` (công khai).

**Việc còn thiếu so với yêu cầu nhóm:** toàn bộ module. Kiểm thử bắt buộc: hai phiên cùng đặt suất cuối (sequence diagram của TV2).

---

### UC-6.5 Tạo tin tức và duyệt bình luận

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm. Phụ: Khách hàng (đọc, bình luận) |
| Mục tiêu | Đăng bài tin tức (có hẹn giờ, nháp) và kiểm soát bình luận |
| Mức ưu tiên / Hiện trạng | P2 (theo F-23) / ✅ |
| Tiền điều kiện | Đăng nhập role `owner` |
| Kích hoạt | Chủ tiệm mở "Tin tức" hoặc "Bình luận" |
| Hậu điều kiện (thành công) | `posts` được ghi; bài đã đăng và tới giờ hiện ở `/tin-tuc`; bình luận được ẩn/hiện/xoá |
| Quan hệ | «include» Tải ảnh lên (ảnh đại diện bài). Liên quan UC-3.8 (khách xem, bình luận) |
| Luồng BA liên quan | F-23 |

**Luồng chính (thêm bài):**

1. Chủ tiệm mở `GET /admin/tin-tuc/them`.
2. Hệ thống hiện form: tiêu đề, chuyên mục (gợi ý từ chuyên mục đã dùng), slug, tóm tắt, nội dung (chữ thuần), ảnh đại diện, thời điểm đăng, đăng ngay/nháp.
3. Chủ tiệm nhập và bấm Lưu (`POST /admin/tin-tuc/them`).
4. Hệ thống kiểm tra (`AdminPostService::validate`, `app/Services/AdminPostService.php:129-166`).
5. Hệ thống lưu ảnh (nếu có), ghi `posts` với `author_id` = người đang đăng nhập, nhật ký `post.create`, báo "Đã thêm bài viết."

**Luồng thay thế / ngoại lệ:**

- A1 (Sửa): `GET/POST /admin/tin-tuc/{id}/sua` → "Đã lưu bài viết." Đổi ảnh thì xoá ảnh cũ.
- A2 (Đăng/ẩn): `POST /admin/tin-tuc/{id}/dang` với `published=1|0` → "Đã đăng bài "x"." / "Đã ẩn bài "x"."
- A3 (Xoá bài): `POST /admin/tin-tuc/{id}/xoa` → xoá bài, ảnh và mọi bình luận (CASCADE) → "Đã xoá bài viết và các bình luận của bài."
- A4 (Hẹn giờ): `published_at` ở tương lai → danh sách quản trị gắn nhãn "Hẹn giờ đăng"; khách chỉ thấy khi `is_published = 1 AND published_at ≤ now` (`PostRepository.php:41, 69`).
- A5 (Duyệt bình luận): chủ tiệm mở `GET /admin/binh-luan`, lọc `dang-hien` / `da-an`, tìm theo từ khoá; bấm Ẩn/Hiện (`POST /admin/binh-luan/{id}/an-hien`, `visible=1|0`) → "Đã ẩn bình luận." / "Đã hiện lại bình luận."; bấm Xoá (`POST /admin/binh-luan/{id}/xoa`) → "Đã xoá bình luận."
- A6 (Khách bình luận, UC-3.8): `POST /tin-tuc/{slug}/binh-luan` (Auth) — bình luận **hiện ngay** (`PostService.php:92-115`).
- E1 (bước 4): tiêu đề ngoài 3–200; chuyên mục ngoài 2–50; tóm tắt > 500; nội dung > 60.000 ký tự → thông báo độ dài; nội dung < 10 ký tự → "Nội dung bài viết phải có ít nhất 10 ký tự."
- E2 (bước 4): slug nhập tay trùng → "Đường dẫn "x" đã được bài viết khác dùng." (slug để trống thì tự sinh và thêm số nếu trùng).
- E3 (A6): bình luận < 2 ký tự → "Bình luận phải có ít nhất 2 ký tự."; > 1.000 ký tự → thông báo độ dài; gửi lại trong 30 giây → "Bạn vừa gửi bình luận. Vui lòng đợi 30 giây rồi gửi tiếp."; bài chưa đăng → "Bài viết không tồn tại hoặc đã bị gỡ."
- E4: id bài/bình luận sai → "Bài viết không tồn tại hoặc đã bị xoá." / "Bình luận không tồn tại hoặc đã bị xoá."

**Quy tắc nghiệp vụ:**

- Nội dung bài là chữ thuần; khi hiển thị được escape rồi mới dựng đoạn văn (`Post::contentHtml`), không nhận HTML.
- Bình luận theo kiểu **hậu kiểm**: hiện ngay, chủ tiệm ẩn/xoá sau (khớp đề xuất F-23). Bình luận ẩn không hiện với khách.
- Dòng trống liên tiếp trong bình luận được gộp (tối đa một dòng trống).

**Dữ liệu:** `posts` (category, title, slug, thumbnail_url, excerpt, content, author_id, is_published, published_at); `post_comments` (post_id, user_id, content, is_visible, created_at); `activity_logs` (`post.*`, `comment.*`).

**Giao diện & route** (`config/routes.php:198-208`, tất cả `$adminOwner`): `GET /admin/tin-tuc`, `GET/POST /admin/tin-tuc/them`, `GET/POST /admin/tin-tuc/{id}/sua`, `POST /admin/tin-tuc/{id}/dang`, `POST /admin/tin-tuc/{id}/xoa`, `GET /admin/binh-luan`, `POST /admin/binh-luan/{id}/an-hien`, `POST /admin/binh-luan/{id}/xoa`. Trang khách: `GET /tin-tuc`, `GET /tin-tuc/{slug}`, `POST /tin-tuc/{slug}/binh-luan` (Auth).

**Việc còn thiếu so với yêu cầu nhóm:** note.md ghi "kèm duyệt bình luận". Nếu nhóm muốn **tiền kiểm** (bình luận chờ duyệt mới hiện) thì cần đổi mặc định `is_visible = 0` khi khách gửi và thêm bộ lọc "Chờ duyệt"; hiện code là hậu kiểm. Chưa có trình soạn thảo định dạng (in đậm, chèn ảnh trong bài).

---

### UC-6.6 Quản lý banner và giao diện

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm. Phụ: Khách (thấy ảnh trình chiếu, popup, chữ/ảnh giao diện) |
| Mục tiêu | Đổi ảnh trình chiếu trang chủ, popup quảng cáo, logo, ảnh và chữ của giao diện khách mà không cần lập trình |
| Mức ưu tiên / Hiện trạng | P2 banner (F-23), P3 giao diện (F-25) / ✅ (bổ sung) |
| Tiền điều kiện | Đăng nhập role `owner` |
| Kích hoạt | Chủ tiệm mở "Banner" hoặc "Giao diện" |
| Hậu điều kiện (thành công) | `banners` hoặc các dòng `settings` khoá `theme.*` được ghi; website cập nhật ngay |
| Quan hệ | «include» Tải ảnh lên (`ImageStorage`, thư mục `banners`, `theme`) |
| Luồng BA liên quan | F-23, F-25 |

**Luồng chính — banner:**

1. Chủ tiệm mở `GET /admin/banner/them`.
2. Hệ thống hiện form: loại (`slide` = Ảnh trình chiếu trang chủ, `popup` = Popup quảng cáo), tiêu đề, liên kết, thứ tự, bật/tắt, ảnh.
3. Chủ tiệm nhập và bấm Lưu (`POST /admin/banner/them`).
4. Hệ thống kiểm tra (`BannerService::validate`, `app/Services/BannerService.php:121-130`; `cleanLink`, dòng 35-53); ảnh bắt buộc khi thêm.
5. Hệ thống lưu ảnh (sinh bản WebP 480/800/1200/1600 px nếu lưu cục bộ), ghi `banners`, nhật ký `banner.create`, báo "Đã thêm banner."

**Luồng chính — giao diện (ThemeController):**

1. Chủ tiệm mở `GET /admin/giao-dien?nhom=<nhóm>`; hệ thống hiện 8 nhóm: Thương hiệu, Trang chủ, Người lập tiệm, Giới thiệu, Khuyến mãi mua hàng, Chân trang, Nút nổi trợ lý, Trang đăng nhập (`ThemeRegistry::GROUPS`).
2. Chủ tiệm sửa các ô chữ của nhóm và bấm Lưu (`POST /admin/giao-dien/chu`).
3. Hệ thống kiểm tra từng ô (độ dài, bắt buộc, URL chỉ https và đúng tên miền cho phép) (`ThemeService::validateText`, `validateUrl`, `app/Services/ThemeService.php:212-245`).
4. Hệ thống chỉ ghi các ô đã đổi, trong một giao dịch; ô bằng giá trị mặc định thì xoá dòng đã lưu (dòng 107-142); báo "Đã lưu n mục chữ. Website đã cập nhật." hoặc "Không có thay đổi nào."

**Luồng thay thế / ngoại lệ:**

- A1 (Sửa banner): `GET/POST /admin/banner/{id}/sua`; không chọn ảnh mới thì giữ ảnh cũ; ảnh cũ chỉ xoá nếu không banner nào khác dùng (dòng 85-99, 133-138) → "Đã lưu banner."
- A2 (Xoá banner): `POST /admin/banner/{id}/xoa` → "Đã xoá banner."
- A3 (Thay ảnh giao diện): `POST /admin/giao-dien/anh` (`key`, `image`) → kiểm tra theo luật của trường (photo: JPG/PNG/WebP, rộng 300–6000 px; logo: PNG/WebP, 100–3000 px, không sinh bản thu nhỏ; favicon: PNG/ICO, vuông, 32–512 px) (`ThemeRegistry.php:34-70`); lưu xong mới xoá ảnh cũ do chủ tiệm tải trước đó → "Đã thay ảnh. Website đã cập nhật."
- A4 (Khôi phục mặc định): `POST /admin/giao-dien/khoi-phuc` (`key`) → xoá dòng `theme.<key>` và ảnh đã tải → "Đã khôi phục mặc định." hoặc "Mục này đang dùng mặc định." (dòng 176-193).
- A5 (Khách thấy popup): popup đang bật đầu tiên theo thứ tự; hiện tối đa một lần mỗi ngày trên một trình duyệt (`localStorage` khoá `tav_popup_seen`, `public/js/site.js:697-710`); không hiện ở trang mua hàng/tài khoản (`app/Views/partials/popup.php:2-6`).
- E1 (banner, bước 4): chưa chọn ảnh khi thêm → "Vui lòng chọn ảnh cho banner."
- E2 (banner, bước 4): liên kết có khoảng trắng/ký tự lạ hoặc > 255 → "Liên kết không hợp lệ (không được chứa khoảng trắng, dấu ngoặc hay ký tự đặc biệt, tối đa 255 ký tự)."; không phải `/…` hay `https://…` → "Liên kết phải là đường dẫn trong website (bắt đầu bằng "/", ví dụ /khuyen-mai) hoặc địa chỉ https://..."
- E3 (giao diện, bước 4): nhóm không tồn tại → "Nhóm giao diện không tồn tại."; URL sai → ""<nhãn>" phải bắt đầu bằng https:// và thuộc <tên miền>."
- E4 (A3): chưa chọn ảnh → "Vui lòng chọn ảnh cho "<nhãn>"."; ảnh không vuông (favicon) → "Ảnh phải là ảnh vuông (ảnh vừa chọn là W×H px)."; quá nhỏ/quá lớn → "Ảnh quá nhỏ: cần rộng ít nhất N px …" / "Ảnh quá lớn: rộng tối đa N px …"; khoá sai → "Mục ảnh giao diện không tồn tại."
- E5 (A4): khoá sai → "Mục giao diện không tồn tại."

**Quy tắc nghiệp vụ:**

- Banner: tiêu đề ≤ 150; thứ tự 0–9999; liên kết rỗng, đường dẫn nội bộ `/…` (chặn `//`) hoặc `https://` có host, không có user/pass. Chặn `javascript:`.
- Giao diện: mỗi trường lưu một dòng `settings` khoá `theme.<khoá>`; chưa sửa thì dùng mặc định trong `ThemeRegistry` (giao diện giữ nguyên tới khi chủ tiệm đổi). Đoạn văn lưu một dòng (xuống dòng đổi thành dấu cách).
- Không nhận SVG (chỉ JPG/PNG/WebP/ICO theo trường) — khớp F-25.

**Dữ liệu:** `banners` (type, title, image_url, link, sort_order, is_active); `settings` (`key` = `theme.*`, `value`); `activity_logs` (`banner.*`, `theme.update`, `theme.image`, `theme.reset`).

**Giao diện & route:**

| Màn hình | Route | Quyền |
|---|---|---|
| Banner | `GET /admin/banner`, `GET/POST /admin/banner/them`, `GET/POST /admin/banner/{id}/sua`, `POST /admin/banner/{id}/xoa` | `$adminOwner` (`config/routes.php:191-196`) |
| Giao diện | `GET /admin/giao-dien`, `POST /admin/giao-dien/chu`, `POST /admin/giao-dien/anh`, `POST /admin/giao-dien/khoi-phuc` | `$themeOwner` (`config/routes.php:286-289`) |

**Việc còn thiếu so với yêu cầu nhóm:** banner chưa có thời gian bắt đầu/kết thúc (phải tắt tay khi hết đợt); chưa đổi được màu/phông chữ (chỉ chữ và ảnh).

---

---

User story và tiêu chí chấp nhận của các use case trong file này: xem `../../2-trien-khai/1-user-story/05-kho-khuyen-mai.md`.
