# Đặc tả use case — Tổng quan hệ thống

Cập nhật: 01/12/2026 · Đối chiếu code nhánh `main` (commit `c8cb0c1`)

File này cho cái nhìn toàn hệ thống: tác nhân, phân quyền, kiến trúc, nhóm dữ liệu, máy trạng thái và cách chia việc. Đặc tả chi tiết từng use case nằm ở `../3-dac-ta-use-case/` (file 01–05); bảng quy trình và use case ở `bang-use-case.md`.

## 1. Bộ tài liệu

| File | Nội dung |
|---|---|
| `00-tong-quan.md` | File này |
| `../3-dac-ta-use-case/01-tai-khoan-he-thong.md` | Gói 1 Tài khoản, Gói 8 Hệ thống và phân quyền |
| `../3-dac-ta-use-case/02-mua-hang.md` | Gói 2 Mua hàng (giỏ, đặt hàng, thanh toán) |
| `../3-dac-ta-use-case/03-sau-mua-cskh.md` | Gói 3 Sau mua hàng, Gói 7 Chăm sóc khách hàng |
| `../3-dac-ta-use-case/04-don-ban-hang.md` | Gói 4 Xử lý đơn và bán hàng |
| `../3-dac-ta-use-case/05-kho-khuyen-mai.md` | Gói 5 Kho và sản phẩm, Gói 6 Khuyến mãi và nội dung |
| `danh-sach-use-case.md` | Danh sách use case theo gói, cột hiện trạng, câu hỏi cần chốt |

Mỗi use case trong các file 01–05 có cùng khung: tác nhân, tiền / hậu điều kiện, luồng chính, luồng thay thế và ngoại lệ, quy tắc nghiệp vụ, dữ liệu, route, việc còn thiếu. User story của từng file nằm ở `../../2-trien-khai/1-user-story/` (cùng tên file).

Ký hiệu hiện trạng: ✅ đã có trên `main` · ⚠️ có một phần · ❌ chưa làm (đặc tả ghi **Đề xuất**) · ❓ nhóm cần chốt.

## 2. Tác nhân

| Tác nhân | Nhận diện trong hệ thống | Mô tả |
|---|---|---|
| Khách vãng lai | Chưa đăng nhập | Xem món, tin tức; thêm giỏ (giỏ lưu trong session); gửi liên hệ. Phải đăng nhập mới đặt hàng. |
| Khách hàng | `users.role = 'customer'` | Kế thừa khách vãng lai. Đặt hàng, thanh toán, xem đơn, đánh giá, đổi điểm, sổ địa chỉ. |
| Nhân viên quầy | `users.role = 'staff'` | Xử lý đơn, bán tại quầy, xác nhận giao dịch, kho (nhập hàng, kiểm kho), liên hệ, đánh giá. |
| Chủ tiệm | `users.role = 'owner'` | Kế thừa nhân viên. Thêm: sản phẩm, danh mục, giá, khuyến mãi, mã giảm giá, hạng thành viên, nhân viên, khách hàng, cấu hình, thống kê, nhật ký, tổng kết sàn, nội dung, giao diện. |
| Người giao hàng | ❓ chưa có role | Chỉ có nếu nhóm chốt làm (UC 4.6). Nhánh `btl/php-thuan` đã có bản làm thử. |
| Hệ thống ngoài | | Google OAuth (đăng nhập), SePay (webhook báo tiền về), VietQR (ảnh mã QR), VNPAY (❌ đề xuất), Gmail SMTP (gửi thư), Grab / ShopeeFood (đơn sàn, nhập tay), Cloudinary (lưu ảnh, tuỳ chọn). |

Tổng quát hoá: Chủ tiệm → Nhân viên quầy; Khách hàng → Khách vãng lai.

## 3. Ma trận phân quyền (theo `config/routes.php`)

Middleware: `AuthMiddleware` (đã đăng nhập), `AdminMiddleware('owner','staff')` (nhóm `$adminAll`, `$commerceAll`), `AdminMiddleware('owner')` (nhóm `$adminOwner`, `$commerceOwner`, `$themeOwner`).

| Chức năng | Vãng lai | Khách | Nhân viên | Chủ tiệm |
|---|:-:|:-:|:-:|:-:|
| Xem món, tin tức, trang tĩnh, gửi liên hệ | ✔ | ✔ | ✔ | ✔ |
| Giỏ hàng | ✔ (session) | ✔ (CSDL) | | |
| Thanh toán, đơn của tôi, sổ địa chỉ, điểm, đánh giá, bình luận | | ✔ | | |
| Tổng quan quản trị, danh sách sản phẩm, đổi trạng thái còn / hết món | | | ✔ | ✔ |
| Xử lý đơn, xác nhận thanh toán, hoàn tiền, in hoá đơn, giao dịch ngân hàng | | | ✔ | ✔ |
| Bán tại quầy | | | ✔ | ✔ |
| Liên hệ (xem, đánh dấu đã xử lý), đánh giá (ẩn / hiện) | | | ✔ | ✔ |
| Kho: tồn, sổ kho, phiếu nhập, kiểm kho | | | ✔ | ✔ |
| Kho: nhà cung cấp, nguyên liệu, định mức | | | | ✔ |
| Sản phẩm (thêm / sửa / xoá), danh mục, cập nhật giá | | | | ✔ |
| Khuyến mãi, mã giảm giá, hạng thành viên | | | | ✔ |
| Nhân viên, khách hàng, cấu hình, thống kê, nhật ký, tổng kết sàn | | | | ✔ |
| Tin tức, bình luận, banner, giao diện, xoá liên hệ | | | | ✔ |

## 4. Kiến trúc (PHP thuần, MVC tự xây)

```mermaid
flowchart LR
    B[Trình duyệt] -->|HTTP| FC["public/index.php<br/>Front Controller"]
    FC --> BS["app/bootstrap.php<br/>autoload, .env, session, log"]
    BS --> R["Core/Router<br/>config/routes.php"]
    R --> MW["Middleware<br/>Auth / Admin / Role + CSRF"]
    MW --> C[Controller]
    C --> S["Service<br/>nghiệp vụ, giao dịch"]
    S --> RP[Repository]
    RP --> DB[("MariaDB<br/>PDO")]
    C --> V["View<br/>layouts + partials"]
    S --> EXT["Dịch vụ ngoài<br/>Gmail, Google, SePay, VietQR"]
    WH[SePay webhook] -->|POST /webhook/ngan-hang/sepay| R
    CLI["bin/*.php<br/>cron, sao lưu"] --> S
```

Quy ước: Controller chỉ nhận input và chọn view; quy tắc nghiệp vụ nằm ở Service; SQL chỉ nằm ở Repository; lỗi nhập liệu ném `ValidationException`.

## 5. Sơ đồ use case tổng (theo gói)

```mermaid
flowchart LR
    VL([Khách vãng lai])
    KH([Khách hàng])
    NV([Nhân viên quầy])
    CT([Chủ tiệm])
    GH([Người giao hàng ❓])
    NG([Hệ thống ngoài])

    subgraph Khach[Phía khách hàng]
        G1[Gói 1 Tài khoản]
        G2[Gói 2 Mua hàng]
        G3[Gói 3 Sau mua hàng]
    end
    subgraph Quan[Phía quán]
        G4[Gói 4 Đơn và bán hàng]
        G5[Gói 5 Kho và sản phẩm]
        G6[Gói 6 Khuyến mãi và nội dung]
        G7[Gói 7 Chăm sóc khách hàng]
        G8[Gói 8 Hệ thống và phân quyền]
    end

    VL --> G1
    VL --> G2
    KH --> G1
    KH --> G2
    KH --> G3
    NV --> G4
    NV --> G5
    NV --> G7
    CT --> G4
    CT --> G5
    CT --> G6
    CT --> G7
    CT --> G8
    GH -.-> G4
    G1 -.- NG
    G2 -.- NG
```

Danh sách use case từng gói: xem `docs/BA/output/1-tai-lieu/2-quy-trinh-use-case/danh-sach-use-case.md`.

## 6. Nhóm dữ liệu chính (`database/schema.sql`)

| Cụm | Bảng | Dùng bởi gói |
|---|---|---|
| Người dùng | `users`, `user_identities` (Google), `password_reset_codes`, `login_attempts`, `staff_profiles`, `membership_tiers` | 1, 8 |
| Địa chỉ, giao hàng | `addresses`, `delivery_zones` | 1, 2 |
| Thực đơn | `categories`, `products`, `product_options`, `product_option_choices`, `sales_channels`, `product_channel_prices` | 2, 5 |
| Giỏ hàng | `cart_items` (thành viên; khách vãng lai dùng session) | 2 |
| Đơn hàng | `orders`, `order_items`, `order_status_history` | 2, 3, 4 |
| Thanh toán | `payments`, `bank_transactions` | 2, 4 |
| Ưu đãi | `coupons`, `coupon_usages`, `user_coupons`, `promotions`, `point_transactions` | 2, 3, 6 |
| Đánh giá, nội dung | `reviews`, `posts`, `post_comments`, `banners`, `contacts` | 3, 6, 7 |
| Kho | `suppliers`, `ingredients`, `product_ingredients`, `purchase_orders`, `purchase_order_items`, `stock_counts`, `stock_count_items`, `stock_movements` | 4, 5 |
| Kênh sàn | `channel_daily_summaries` | 4 |
| Hệ thống | `activity_logs`, `settings` | 8 |

Quan hệ cốt lõi: `users` 1–n `orders` 1–n `order_items` n–1 `products`; `orders` 1–n `payments`; `orders` n–1 `sales_channels` (web, tại quầy, các sàn); `products` n–n `ingredients` qua `product_ingredients` (định mức), dùng để trừ kho.

## 7. Máy trạng thái

### 7.1 Đơn hàng (`orders.status`, `OrderService::TRANSITIONS`)

```mermaid
stateDiagram-v2
    [*] --> pending: Khách đặt trên web
    [*] --> completed: Bán tại quầy / đơn sàn (ghi thẳng)
    pending --> confirmed: Nhân viên xác nhận
    confirmed --> preparing: Bắt đầu làm món
    preparing --> shipping: Giao đi / sẵn sàng lấy
    shipping --> completed: Đã giao
    preparing --> completed: Đơn đến lấy, khách nhận tại quầy
    pending --> cancelled
    confirmed --> cancelled
    preparing --> cancelled
    shipping --> cancelled
    completed --> [*]
    cancelled --> [*]
```

Mọi chuyển đổi được ghi vào `order_status_history`. Chi tiết ai được chuyển, điều kiện và tác dụng phụ (trừ kho, cộng điểm, gửi mail): xem UC 4.1 trong `04-don-ban-hang.md`.

### 7.2 Thanh toán

- `orders.payment_status`: `unpaid` → `paid` → `refunded`.
- `payments.status` (mỗi lần thanh toán online): `pending` → `paid` | `expired` (quá hạn, `bin/expire-payments.php`) → `refunded`.
- Phương thức (`orders.payment_method`): `cod`, `bank_qr` (VietQR, SePay tự xác nhận), `momo_qr` (ảnh QR của tiệm, nhân viên xác nhận), `vnpay` (❌ mới có trong ENUM), `cash` (tại quầy), `channel` (sàn thu hộ).

## 8. Luồng xuyên suốt (để vẽ sơ đồ hoạt động tổng)

1. Khách xem món (2.1), chọn tuỳ chọn (2.9), thêm vào giỏ (2.2).
2. Khách đăng nhập (1.2 / 1.3); giỏ session được gộp vào CSDL.
3. Khách thanh toán (2.3): chọn địa chỉ từ sổ (1.5), áp mã giảm giá / khuyến mãi (6.1, 6.2), chọn phương thức (2.5 / 2.6 / 2.7).
4. Hệ thống kiểm tra lại món, khoá dòng, tạo đơn `pending` trong một giao dịch, gửi mail xác nhận đơn.
5. Nếu chuyển khoản: SePay báo tiền về → đơn `paid` (hoặc nhân viên xác nhận tay, 4.2).
6. Nhân viên xử lý đơn (4.1): `confirmed` → `preparing` → `shipping` → `completed`; khi đơn hoàn tất, hệ thống trừ kho theo định mức (5.4) và cộng điểm.
7. Khách xem đơn (3.1), đánh giá (3.4), đổi điểm lấy mã (3.6).
8. Có vấn đề: khách liên hệ (3.7) → nhân viên xử lý (7.1–7.5): trả lời email, tặng mã, xử lý đánh giá, hoàn tiền (4.3).

## 9. Nên chia việc theo use case hay user story?

**Nên dùng cả hai, mỗi cái một việc:**

| | Use case | User story |
|---|---|---|
| Dùng để | Phân tích, thiết kế, vẽ sơ đồ, viết báo cáo | Chia việc, giao người, theo dõi tiến độ (Jira) |
| Độ lớn | Một mục tiêu trọn vẹn của tác nhân, nhiều luồng | Một lát nhỏ làm xong trong 1–3 ngày |
| Ví dụ | UC-2.3 Đặt hàng | US-2.3.1 chọn địa chỉ từ sổ · US-2.3.2 kiểm tra lại món khi bấm đặt · US-2.3.3 chống hai người cùng đặt món cuối |
| Kiểm tra xong | Đủ luồng chính + ngoại lệ | Đạt hết tiêu chí chấp nhận Cho / Khi / Thì |

**Lý do:**
- Use case như "Đặt hàng" quá lớn để giao một người và khó biết khi nào xong. Story nhỏ, có tiêu chí chấp nhận rõ, nên dễ chia, dễ ước lượng và dễ chấm "đã xong".
- Tiêu chí chấp nhận của story dùng lại được làm **ca kiểm thử** cho báo cáo (bộ test KT trong backlog H3.5).
- Use case vẫn cần cho báo cáo và sơ đồ UML; story không thay được phần đó.

**Cách làm đề xuất:**
1. Giữ mã liên kết: `UC-2.3` → `US-2.3.1`, `US-2.3.2`… Story trên Jira ghi mã UC để truy ngược.
2. Mỗi story là một **lát cắt dọc**: giao diện → route → service → CSDL, chạy thử được ngay (khớp nguyên tắc trong `docs/BA/07-ke-hoach-de-xuat.md`).
3. Story "Đã có" không cần code, nhưng vẫn giữ lại làm ca kiểm thử. Story "Cần làm" đưa vào backlog sprint, xếp theo ưu tiên P1 → P3.
4. Gom story thành **epic theo gói** (Epic Gói 2 Mua hàng…), để mỗi thành viên nhận trọn một epic và vẽ luôn sơ đồ của gói đó (bảng chia việc ở `../../2-trien-khai/2-code-jira/bang-chia-viec.md`).
5. Định nghĩa hoàn thành cho mỗi story: đạt hết tiêu chí chấp nhận; có CSRF và kiểm tra dữ liệu vào; không có lỗi trong `storage/logs/app.log`; thử trên điện thoại và máy tính; một thành viên khác đã thử lại.
