# Đặc tả use case — Gói 4: Xử lý đơn và bán hàng

Cập nhật: 01/12/2026 · Đối chiếu code nhánh `main`

Phạm vi: các use case phía quán từ 4.1 đến 4.6 trong danh sách use case (`docs/BA/output/1-tai-lieu/2-quy-trinh-use-case/danh-sach-use-case.md`), gồm xử lý đơn, xác nhận giao dịch, hoàn tiền và in hoá đơn, bán tại quầy, tổng kết doanh thu sàn và giao hàng.

Quy ước chung cho cả gói:

- **Nhân viên quầy** = tài khoản role `staff`; **Chủ tiệm** = role `owner`, có mọi quyền của nhân viên.
- Middleware: `$adminAll` = `AdminMiddleware('owner', 'staff')`, `$adminOwner` = `AdminMiddleware('owner')`, `$commerceAll` = `AdminMiddleware('owner', 'staff')` (`config/routes.php:64-65`, `:225`).
- Mọi thao tác ghi dùng `POST`; lỗi nghiệp vụ ném `ValidationException`, màn hình quay lại trang trước và hiện thông báo lỗi (flash).
- Nhãn trạng thái đơn (`app/Models/Order.php:7-14`): `pending` Chờ xác nhận · `confirmed` Đã xác nhận · `preparing` Đang chuẩn bị · `shipping` Đang giao · `completed` Hoàn tất · `cancelled` Đã huỷ.
- Trạng thái thanh toán của đơn: `unpaid` Chưa thanh toán · `paid` Đã thanh toán · `refunded` Đã hoàn tiền.

---

## UC-4.1 Xử lý đơn hàng

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Nhân viên quầy, Chủ tiệm. Phụ: Hệ thống (tự huỷ đơn quá hạn thanh toán), Khách hàng (nhận kết quả trên trang đơn) |
| Mục tiêu | Đưa đơn website đi hết vòng đời: xác nhận, chuẩn bị, giao, hoàn tất; hoặc huỷ kèm lý do |
| Mức ưu tiên / Hiện trạng | P1 · ✅ đã có |
| Tiền điều kiện | Người dùng đã đăng nhập khu quản trị với role `staff` hoặc `owner`. Đơn tồn tại và chưa ở trạng thái cuối (`completed`, `cancelled`) |
| Kích hoạt | Có đơn mới (huy hiệu số đơn chờ, tiếng báo), hoặc nhân viên mở `/admin/don-hang` |
| Hậu điều kiện (thành công) | `orders.status` đổi sang trạng thái mới; thêm 1 dòng `order_status_history`; ghi `activity_logs`; nếu đơn chưa có người xử lý thì `orders.staff_id` = người bấm. Khi hoàn tất: chạy các việc kéo theo (xem bảng chuyển trạng thái) |
| Quan hệ | «include» Xem chi tiết đơn; «extend» bởi UC-4.2 (đơn chuyển khoản phải có tiền trước), UC-4.3 (hoàn tiền sau khi huỷ đơn đã thanh toán, in hoá đơn); liên quan UC-3.2 (khách theo dõi), UC-3.3 (khách tự huỷ), UC-4.6 (giao hàng), UC-5.4 (định mức để trừ kho) |
| Luồng BA liên quan | F-12, F-11, F-15; R-06, R-09, R-10, R-17, R-18, R-23, R-26 |

**Luồng chính:**

1. Nhân viên mở `/admin/don-hang`.
2. Hệ thống huỷ trước các đơn chuyển khoản đã quá hạn mà khách chưa báo đã chuyển (`AdminOrderService.php:58`), rồi hiện danh sách 20 đơn/trang, mới nhất trước, kèm số đơn theo từng trạng thái.
3. Nhân viên lọc (trạng thái, kênh, phương thức thanh toán, trạng thái thanh toán, từ ngày, đến ngày, từ khoá ≤ 100 ký tự, "chờ kiểm tra tiền") và bấm vào một đơn.
4. Hệ thống hiện chi tiết đơn: món, tiền, giá vốn ước tính theo định mức, yêu cầu thanh toán, giao dịch ngân hàng đã gắn, lịch sử trạng thái, và **chỉ các nút hợp lệ** cho trạng thái hiện tại (`AdminOrderService.php:109-143`).
5. Nhân viên bấm nút bước kế tiếp ("Xác nhận đơn", "Bắt đầu chuẩn bị", "Giao hàng", "Hoàn tất đơn").
6. Hệ thống khoá dòng đơn (`SELECT … FOR UPDATE`), kiểm tra bước chuyển có trong bảng cho phép và điều kiện tiền (đơn chuyển khoản phải đã thanh toán) (`OrderService.php:184-197`).
7. Hệ thống cập nhật trạng thái, ghi lịch sử, ghi nhật ký; nếu là `completed` thì chạy các việc kéo theo trong cùng giao dịch (`OrderService.php:209-237`).
8. Hệ thống quay về trang chi tiết đơn (hoặc danh sách nếu thao tác từ danh sách) với thông báo `Đơn <mã> đã chuyển sang "<nhãn>".`
9. Lặp lại bước 5–8 tới khi đơn `completed`.

**Luồng thay thế / ngoại lệ:**

- **A1 – Huỷ đơn (tại bước 5):** nhân viên nhập lý do (3–200 ký tự) và bấm "Huỷ đơn". Hệ thống chuyển `cancelled`, ghi `cancel_reason` = `Tiệm huỷ: <lý do>`, trả lại lượt dùng mã giảm giá, cho hết hiệu lực yêu cầu chuyển khoản còn chờ (`OrderService.php:204-207`). Thông báo: `Đã huỷ đơn <mã>.`; nếu đơn đã thanh toán thì thêm `Đơn đã thanh toán: hãy hoàn tiền cho khách rồi bấm "Đã hoàn tiền".` → tiếp UC-4.3.
- **A2 – Đơn đến lấy (tại bước 5, trạng thái `preparing`):** đơn `fulfillment = pickup` có thêm nút "Hoàn tất đơn" ngay từ "Đang chuẩn bị" (`OrderService.php:157-164`).
- **A3 – Đơn chuyển khoản còn chờ tiền (tại bước 4):** hệ thống ẩn mọi nút chuyển trạng thái, chỉ hiện "Xác nhận đã nhận tiền" và "Huỷ đơn" → UC-4.2.
- **A4 – Báo đơn mới (song song):** mỗi trang quản trị gọi `GET /admin/don-hang/thong-bao` 20 giây/lần (`public/js/admin.js:268`). Khi có đơn web mới hoặc thêm khách báo đã chuyển khoản, hệ thống hiện thanh "Đơn mới", phát tiếng báo (WebAudio, chỉ sau lần chạm/bấm phím đầu tiên) và thêm `(Đơn mới)` vào tiêu đề tab.
- **A5 – Hệ thống tự huỷ:** đơn chuyển khoản quá `payment_expire_minutes` (mặc định 15 phút) mà khách chưa báo đã chuyển bị huỷ với lý do `Hết hạn thanh toán`, người thực hiện = hệ thống (`OrderService.php:404-435`). Chạy khi đơn được mở hoặc bằng `bin/expire-payments.php`.
- **E1 – Bước chuyển không hợp lệ (tại bước 6):** `Không thể chuyển đơn từ "<hiện tại>" sang "<mới>".` (ví dụ hai nhân viên cùng bấm, người sau nhận lỗi này).
- **E2 – Trạng thái gửi lên không thuộc 4 bước (tại bước 6):** `Trạng thái đơn hàng không hợp lệ.` (huỷ phải đi qua A1).
- **E3 – Đơn chuyển khoản chưa có tiền (tại bước 6):** `Đơn này thanh toán chuyển khoản nhưng chưa nhận được tiền nên chưa thể xử lý tiếp.`
- **E4 – Lý do huỷ sai (A1):** để trống → `Vui lòng nhập lý do huỷ đơn.`; ngắn/dài quá → `Lý do huỷ đơn phải từ 3 đến 200 ký tự.`
- **E5 – Không tìm thấy đơn:** `Không tìm thấy đơn hàng.` (trang chi tiết trả 404).

**Bảng chuyển trạng thái đơn (đủ để vẽ state diagram):**

| Từ | Đến | Ai được làm | Điều kiện | Tác dụng phụ |
|---|---|---|---|---|
| (bắt đầu) | `pending` | Khách hàng (đặt trên website, UC-2.3) | Đặt hàng hợp lệ | Tạo `orders`, `order_items`, giữ lượt mã; nếu chuyển khoản thì tạo `payments` (hết hạn sau 15 phút); gửi mail xác nhận đặt đơn |
| (bắt đầu) | `completed` | Nhân viên, Chủ tiệm (UC-4.4 bán tại quầy / ghi đơn sàn) | Có ít nhất 1 món, kênh hợp lệ | Ghi thẳng `completed` + `paid`; tăng lượt bán; trừ kho theo định mức; không tích điểm (`user_id` NULL) |
| `pending` | `confirmed` | Nhân viên, Chủ tiệm | Đơn COD: không điều kiện. Đơn `bank_qr`/`momo_qr`: `payment_status = paid` | Ghi lịch sử, `staff_id` nếu trống |
| `pending` | `confirmed` | Hệ thống, khi nhân viên xác nhận tiền / gắn giao dịch (UC-4.2) | Yêu cầu thanh toán đang `pending` | `payments.status = paid`, `confirmed_by`; `orders.payment_status = paid`; 2 dòng lịch sử ("Đã nhận thanh toán (nhân viên xác nhận)", "Xác nhận đơn sau khi nhận thanh toán") |
| `pending` | `pending` (giữ nguyên) | Hệ thống (webhook SePay, UC-2.5) | Giao dịch khớp nội dung, đủ tiền, chưa quá hạn | Chỉ đặt `paid`, ghi lịch sử "Đã nhận thanh toán"; **không** tự chuyển `confirmed` |
| `confirmed` | `preparing` | Nhân viên, Chủ tiệm | Như trên (đơn chuyển khoản phải `paid`) | Lịch sử |
| `preparing` | `shipping` | Nhân viên, Chủ tiệm | Như trên. Code **không** chặn đơn đến lấy | Lịch sử |
| `preparing` | `completed` | Nhân viên, Chủ tiệm | Chỉ đơn `fulfillment = pickup` | Như dòng `shipping → completed` |
| `shipping` | `completed` | Nhân viên, Chủ tiệm | Như trên | COD `unpaid` → `paid`; `products.sold_count` tăng; trừ nguyên liệu theo định mức (1 lần/đơn); nếu có `user_id`: cộng `total_spent`, điểm = ⌊total / 10.000⌋ (cấu hình `loyalty_spend_per_point`), ghi `point_transactions`, `orders.points_earned`, xét lên hạng |
| `pending` | `cancelled` | Khách hàng (UC-3.3) | Còn `pending`, lý do 1–200 ký tự | `cancel_reason = Khách huỷ: …`; trả lượt mã; yêu cầu thanh toán chờ → hết hạn |
| `pending` | `cancelled` | Hệ thống | Đơn chuyển khoản quá hạn, chưa `paid`, khách chưa báo đã chuyển | `cancel_reason = Hết hạn thanh toán`; `payments.status = expired`; trả lượt mã |
| `pending`, `confirmed`, `preparing`, `shipping` | `cancelled` | Nhân viên, Chủ tiệm | Lý do 3–200 ký tự | `cancel_reason = Tiệm huỷ: …`; trả lượt mã; yêu cầu thanh toán chờ → hết hạn; đơn đã `paid` **giữ** `paid` chờ hoàn tiền (UC-4.3) |
| `cancelled` | `cancelled` (giữ nguyên) | Nhân viên, Chủ tiệm (UC-4.3 hoàn tiền) | Đơn `paid` | `payment_status = refunded`; `payments.status = refunded` |
| `completed`, `cancelled` | — | — | Trạng thái cuối, không chuyển tiếp | — |

Nguồn: `OrderService.php:25-32` (bảng chuyển), `:157-164` (đơn đến lấy), `:177-237` (đổi trạng thái và việc kéo theo), `PaymentService.php:285-310`, `InventoryService.php:519-535`.

**Quy tắc nghiệp vụ:**

- Chỉ đi tới, không quay lui; `completed` và `cancelled` là trạng thái cuối (R-06).
- Mỗi lần chuyển ghi `order_status_history` (trạng thái, người làm, ghi chú, thời điểm) và `activity_logs` với hành động `order.status` / `order.cancel`.
- Đổi trạng thái chạy trong một giao dịch CSDL, khoá dòng đơn trước (R-09).
- Đơn `bank_qr`, `momo_qr` chưa `paid` chỉ được huỷ, không được xử lý tiếp (R-10, `OrderService.php:195`).
- Nhân viên huỷ phải nhập lý do 3–200 ký tự; khách đọc được lý do trên trang đơn (`AdminOrderService.php:187-196`).
- Trừ kho đúng một lần cho mỗi đơn, chỉ khi `completed`; tồn nguyên liệu được phép âm (bán trước, nhập sau) (`InventoryService.php:514-535`, R-23).
- Điểm chỉ cộng khi `completed` và đơn có tài khoản khách (R-18).
- Không gửi email khi đổi trạng thái (chỉ có thư xác nhận đặt đơn lúc đặt).
- Danh sách: 20 đơn/trang (`AdminOrderService::PER_PAGE`).
- Đồng hồ báo đơn mới: `pending` = số đơn đang chờ xác nhận (mọi kênh); `notified` = số đơn `pending` có yêu cầu chuyển khoản mà khách đã bấm "Tôi đã chuyển khoản"; `latest_id` = id đơn website mới nhất (`AdminOrderRepository.php:203-215`).

**Dữ liệu:**

- Đọc: `orders`, `order_items`, `order_status_history`, `payments`, `bank_transactions`, `sales_channels`, `product_ingredients`, `ingredients` (giá vốn ước tính).
- Ghi: `orders.status`, `orders.cancel_reason`, `orders.staff_id`, `orders.payment_status`, `orders.points_earned`; `order_status_history`; `coupon_usages`/`coupons` (trả lượt); `payments.status`; `products.sold_count`; `ingredients.stock_qty`, `stock_movements` (`ref_type = 'order'`); `users` (chi tiêu, điểm, hạng); `point_transactions`; `activity_logs`.

**Giao diện & route:**

| Màn hình | Route | Quyền |
|---|---|---|
| Danh sách đơn | `GET /admin/don-hang` (tham số `trang-thai`, `kenh`, `thanh-toan`, `tt-thanh-toan`, `tu`, `den`, `q`, `cho-kiem-tra`, `trang`) | `$adminAll` |
| Báo đơn mới (JSON) | `GET /admin/don-hang/thong-bao` | `$adminAll` |
| Chi tiết đơn | `GET /admin/don-hang/{id}` (`app/Views/admin/orders/show.php`) | `$adminAll` |
| Chuyển trạng thái | `POST /admin/don-hang/{id}/trang-thai` (trường `status`) | `$adminAll` |
| Huỷ đơn | `POST /admin/don-hang/{id}/huy` (trường `reason`) | `$adminAll` |

**Việc còn thiếu so với yêu cầu nhóm:**

- Không có thư báo khách khi đơn đổi trạng thái (BA F-15 để ngỏ ở Q-10).
- Đơn đến lấy vẫn bấm được "Giao hàng" (BA R-06 nói đơn đến lấy bỏ bước "đang giao"). Đề xuất ẩn bước `shipping` khi `fulfillment = pickup`.
- Chưa có trạng thái "giao thất bại" (xem UC-4.6).

---

## UC-4.2 Nhân viên xác nhận giao dịch

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Nhân viên quầy, Chủ tiệm. Phụ: Hệ thống ngoài – ngân hàng / SePay (báo tiền về), Khách hàng (bấm "Tôi đã chuyển khoản") |
| Mục tiêu | Ghi nhận đã nhận tiền chuyển khoản khi hệ thống không tự xác nhận được: QR tĩnh MoMo, hoặc tiền về sai/thiếu nội dung |
| Mức ưu tiên / Hiện trạng | P1 · ✅ đã có |
| Tiền điều kiện | Đơn có yêu cầu thanh toán (`payments`) đang `pending` và đơn chưa huỷ. Với gắn giao dịch: có dòng `bank_transactions` chưa khớp (`payment_id IS NULL`) |
| Kích hoạt | (a) Khách bấm "Tôi đã chuyển khoản", huy hiệu chuyển màu khẩn; (b) nhân viên thấy tiền về trong app ngân hàng; (c) có giao dịch trong danh sách "Giao dịch chưa khớp" |
| Hậu điều kiện (thành công) | `payments.status = paid`, `paid_at`, `confirmed_by` = nhân viên; `orders.payment_status = paid`; đơn `pending` chuyển luôn `confirmed`. Nếu gắn giao dịch: `bank_transactions.payment_id` = yêu cầu thanh toán |
| Quan hệ | «extend» UC-4.1 (mở khoá xử lý đơn chuyển khoản); liên quan UC-2.5 (tự xác nhận qua SePay) |
| Luồng BA liên quan | F-10, F-11; R-10, R-11, R-12 |

**Luồng chính (xác nhận tay từ trang đơn):**

1. Nhân viên lọc danh sách đơn với "chờ kiểm tra tiền" (`cho-kiem-tra=1`) hoặc mở đơn từ thanh báo.
2. Hệ thống hiện khung thanh toán: số tiền cần chuyển, nội dung chuyển khoản (mã đơn), thời điểm khách báo đã chuyển hoặc giờ đơn sẽ tự huỷ.
3. Nhân viên đối chiếu tiền về trong app ngân hàng/MoMo rồi bấm "Xác nhận đã nhận tiền".
4. Hệ thống kiểm tra yêu cầu thanh toán mới nhất còn `pending` (`AdminOrderService.php:199-211`), khoá đơn rồi khoá yêu cầu thanh toán.
5. Hệ thống đánh dấu `paid`, ghi người xác nhận, thêm lịch sử "Đã nhận thanh toán (nhân viên xác nhận)"; nếu đơn đang `pending` thì chuyển `confirmed` và thêm lịch sử "Xác nhận đơn sau khi nhận thanh toán" (`PaymentService.php:285-310`).
6. Hệ thống ghi nhật ký `order.payment_confirm` và báo `Đã xác nhận nhận tiền cho đơn <mã>. Đơn chuyển sang "Đã xác nhận".`

**Luồng thay thế / ngoại lệ:**

- **A1 – Gắn giao dịch ngân hàng chưa khớp (thay bước 1–3):** nhân viên mở `/admin/giao-dich`. Hệ thống liệt kê giao dịch `payment_id IS NULL` (20/trang, mới nhất trước) và tối đa 100 đơn đang chờ tiền (đơn khách đã báo lên trước). Nhân viên chọn/nhập mã đơn cho một giao dịch và bấm "Gắn". Hệ thống kiểm tra mã đơn (`^[A-Z0-9]{6,20}$`), giao dịch, số tiền, rồi chạy bước 5 và gán `bank_transactions.payment_id` (`PaymentService.php:318-346`). Thông báo: `Đã gắn giao dịch vào đơn <mã> và xác nhận thanh toán. Đơn đang ở "<nhãn>".`
- **A2 – Đơn đã `confirmed` trở đi (tại bước 5):** chỉ đặt `paid`, không đổi trạng thái đơn (trường hợp này hiếm vì đơn chuyển khoản chưa có tiền không qua được `pending`).
- **E1 – Không có yêu cầu chờ (bước 4):** `Đơn này không có yêu cầu chuyển khoản nào đang chờ xác nhận.`
- **E2 – Yêu cầu vừa hết hạn/đã trả (bước 5):** `Yêu cầu thanh toán này không còn ở trạng thái chờ nên không xác nhận được.`
- **E3 – Đơn đã huỷ:** `Đơn hàng đã bị huỷ nên không xác nhận thanh toán được.`
- **E4 – A1, chưa chọn đơn:** `Vui lòng chọn đơn hàng để gắn giao dịch.`; mã sai/không có: `Không tìm thấy đơn hàng có mã "<mã>".`; giao dịch không có: `Không tìm thấy giao dịch ngân hàng.`
- **E5 – A1, đơn không chờ tiền:** `Đơn <mã> không có yêu cầu chuyển khoản nào đang chờ.`
- **E6 – A1, giao dịch đã gắn:** `Giao dịch này đã được gắn với một đơn khác.`
- **E7 – A1, thiếu tiền:** `Giao dịch chỉ có <x>, ít hơn số tiền của đơn <mã> (<y>). Nếu khách đã chuyển bù đủ, hãy xác nhận ở trang đơn hàng.`

**Quy tắc nghiệp vụ:**

- Giao dịch ngân hàng chỉ ghi một lần nhờ khoá duy nhất (`provider`, `provider_txn_id`); không khớp, thiếu tiền, quá hạn thì để "chưa khớp", không tự đánh dấu đã trả (R-11).
- Một giao dịch chỉ gắn được vào một yêu cầu thanh toán; số tiền giao dịch phải ≥ số tiền yêu cầu. Tiền dư không được xử lý riêng.
- Khoá theo thứ tự đơn → yêu cầu thanh toán → giao dịch (R-09).
- Khách đã bấm "Tôi đã chuyển khoản" thì đơn không tự huỷ khi hết 15 phút; chờ nhân viên kiểm tra (R-12).
- `confirmed_by` NULL = hệ thống tự xác nhận; có giá trị = nhân viên xác nhận tay.

**Dữ liệu:**

- Đọc: `payments` (yêu cầu mới nhất của đơn), `bank_transactions`, `orders`.
- Ghi: `payments.status`, `paid_at`, `confirmed_by`; `orders.payment_status`, `orders.status`, `orders.staff_id`; `order_status_history`; `bank_transactions.payment_id`; `activity_logs` (`order.payment_confirm`, `bank.attach`).

**Giao diện & route:**

| Màn hình | Route | Quyền |
|---|---|---|
| Nút trên chi tiết đơn | `POST /admin/don-hang/{id}/xac-nhan-thanh-toan` | `$adminAll` |
| Giao dịch chưa khớp | `GET /admin/giao-dich` (`app/Views/admin/transactions/index.php`) | `$adminAll` |
| Gắn giao dịch | `POST /admin/giao-dich/{id}/gan` (trường `order_code`) | `$adminAll` |
| Webhook ngân hàng (hệ thống) | `POST /webhook/ngan-hang/sepay` | Không cần đăng nhập, kiểm tra khoá webhook |

**Việc còn thiếu so với yêu cầu nhóm:** không có (BA còn câu hỏi mở: xử lý tiền dư, cho nhân viên bỏ qua kiểm tra tiền — code hiện không cho).

---

## UC-4.3 Hoàn tiền, in hoá đơn

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Nhân viên quầy, Chủ tiệm. Phụ: Khách hàng (nhận tiền hoàn ngoài hệ thống, nhận hoá đơn giấy) |
| Mục tiêu | (a) Ghi sổ đã hoàn tiền cho đơn bị huỷ sau khi đã thu tiền; (b) in hoá đơn khổ 80 mm cho một đơn |
| Mức ưu tiên / Hiện trạng | P2 (BA: F-11 hoàn tiền P1/P2, F-27 in hoá đơn P2) · ✅ đã có |
| Tiền điều kiện | Đã đăng nhập quản trị. Hoàn tiền: đơn `cancelled` và `payment_status = paid`, nhân viên **đã** chuyển trả tiền cho khách ngoài hệ thống. In hoá đơn: đơn tồn tại (mọi trạng thái) |
| Kích hoạt | Hoàn tiền: sau UC-4.1 A1 (thông báo nhắc hoàn tiền). In: nút "In hoá đơn" ở chi tiết đơn hoặc sau khi tạo đơn tại quầy |
| Hậu điều kiện (thành công) | Hoàn tiền: `orders.payment_status = refunded`; `payments.status = refunded`, `refunded_at`, `refund_note`; lịch sử "Đã hoàn <số tiền> cho khách[: ghi chú]". In: trình duyệt mở hộp thoại in |
| Quan hệ | «extend» UC-4.1 (sau huỷ đơn đã thanh toán); In hoá đơn được UC-4.4 «extend» (mời in sau khi tạo đơn) |
| Luồng BA liên quan | F-11, F-27; R-13 |

**Luồng chính (hoàn tiền):**

1. Nhân viên mở chi tiết đơn đã huỷ và đã thanh toán; hệ thống hiện khung "Ghi nhận hoàn tiền" (`canRefund`, `AdminOrderService.php:142`).
2. Nhân viên chuyển trả tiền cho khách bên ngoài hệ thống (app ngân hàng, MoMo, tiền mặt).
3. Nhân viên nhập ghi chú (không bắt buộc, ≤ 200 ký tự, ví dụ "chuyển MoMo lúc 14:20") và bấm "Đã hoàn tiền"; trình duyệt hỏi lại `Ghi nhận ĐÃ HOÀN <tiền> cho khách của đơn <mã>? …`.
4. Hệ thống khoá đơn, kiểm tra `cancelled` + `paid` (`PaymentService.php:358-395`).
5. Hệ thống đánh dấu yêu cầu thanh toán đã trả (nếu có) là `refunded`, đặt `orders.payment_status = refunded`, ghi lịch sử và nhật ký `order.refund`.
6. Hệ thống báo `Đã ghi nhận hoàn tiền cho đơn <mã>.`

**Luồng chính (in hoá đơn):**

1. Nhân viên bấm "In hoá đơn" (mở tab mới).
2. Hệ thống hiện trang `GET /admin/don-hang/{id}/in` không có khung quản trị: tiêu đề tiệm, số điện thoại, mã đơn, món, giảm giá, tổng, số tiền bằng chữ, lời chân trang (lấy từ cấu hình `receipt_title`, `receipt_phones`, `receipt_footer`).
3. Trang tự gọi `window.print()` khi tải xong; nhân viên chọn máy in.

**Luồng thay thế / ngoại lệ:**

- **A1 – In lại (bước 3 in):** nút "In hoá đơn" trên trang in để in thêm bản.
- **E1 – Đơn chưa huỷ:** `Chỉ ghi nhận hoàn tiền cho đơn đã huỷ.`
- **E2 – Đã hoàn trước đó:** `Đơn này đã được ghi nhận hoàn tiền trước đó.`
- **E3 – Đơn chưa thanh toán:** `Đơn này chưa thanh toán nên không có gì để hoàn.`
- **E4 – Ghi chú quá dài:** `Ghi chú hoàn tiền tối đa 200 ký tự.`
- **E5 – Đơn không tồn tại (in):** trang 404 quản trị.

**Quy tắc nghiệp vụ:**

- Hệ thống chỉ ghi sổ, không tự chuyển tiền (F-11).
- Chỉ hoàn cho đơn đã huỷ và đã thanh toán; mỗi đơn một lần; hoàn toàn bộ, không hoàn một phần (R-13). Số tiền ghi = số tiền yêu cầu thanh toán đã trả, nếu không có thì `orders.total`.
- Đơn `completed` không hoàn tiền được (không có luồng trả hàng).
- In hoá đơn được cho mọi trạng thái đơn, không ghi nhật ký.

**Dữ liệu:**

- Đọc: `orders`, `order_items`, `payments`, `settings` (`receipt_title`, `receipt_phones`, `receipt_footer`).
- Ghi (hoàn tiền): `orders.payment_status`; `payments.status`, `refunded_at`, `refund_note`; `order_status_history`; `activity_logs`.

**Giao diện & route:**

| Màn hình | Route | Quyền |
|---|---|---|
| Ghi nhận hoàn tiền | `POST /admin/don-hang/{id}/hoan-tien` (trường `note`) | `$adminAll` |
| In hoá đơn 80 mm | `GET /admin/don-hang/{id}/in` (`app/Views/admin/orders/receipt.php`) | `$adminAll` |
| Sửa nội dung hoá đơn | `POST /admin/cau-hinh/hoa-don` (UC-8.4) | `$adminOwner` |

**Việc còn thiếu so với yêu cầu nhóm:** chưa có thư biên nhận thanh toán kèm hoá đơn gửi khách (UC-2.8, ❌).

---

## UC-4.4 Bán tại quầy

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Nhân viên quầy, Chủ tiệm. Phụ: Khách mua trực tiếp; Grab / ShopeeFood / Xanh SM (khi ghi chi tiết đơn sàn) |
| Mục tiêu | Tạo nhanh đơn đã thu tiền cho khách mua tại tiệm, hoặc ghi lại chi tiết một đơn sàn để có số liệu món bán và trừ kho |
| Mức ưu tiên / Hiện trạng | P2 · ⚠️ có một phần (thiếu tìm tài khoản khách, thiếu nhiều đơn cùng lúc) |
| Tiền điều kiện | Đã đăng nhập quản trị; có ít nhất một kênh bán đang bật khác `web` (`store` "Tại quầy" hoặc kênh sàn) |
| Kích hoạt | Khách gọi món tại quầy, hoặc tài xế sàn đến lấy đơn |
| Hậu điều kiện (thành công) | Tạo 1 đơn `status = completed`, `payment_status = paid`, `fulfillment = pickup`, `user_id = NULL`, `staff_id` = nhân viên; lịch sử "Bán tại quầy" hoặc "Nhân viên ghi nhận đơn <sàn>"; tăng lượt bán; trừ kho theo định mức; ghi nhật ký `order.pos` |
| Quan hệ | «include» Tính tiền xem trước; «extend» bởi UC-4.3 (in hoá đơn); dùng chung luật giá với UC-2.2 (lựa chọn món), UC-6.1/6.2 (khuyến mãi, mã giảm giá); bổ trợ UC-4.5 |
| Luồng BA liên quan | F-19, F-20, F-27; R-01, R-03, R-05, R-09, R-26 |

**Luồng chính (khách mua tại quầy):**

1. Nhân viên mở `/admin/ban-hang`.
2. Hệ thống hiện thực đơn (món không ẩn thuộc danh mục đang bật; món tạm hết hiện mờ, không chọn được), nhóm lựa chọn của từng món, danh sách kênh bán và giá riêng theo kênh.
3. Nhân viên chọn kênh "Tại quầy", bấm món, chọn lựa chọn, số lượng, ghi chú món.
4. Sau mỗi thay đổi, trình duyệt gửi `POST /admin/ban-hang/tinh-tien`; hệ thống tính lại từ CSDL theo `PricingService::quoteForCounter` và trả về các dòng khuyến mãi, mã giảm giá, tổng tiền (JSON).
5. Nhân viên nhập mã giảm giá (không bắt buộc), tên khách (≤ 100 ký tự), số điện thoại (không bắt buộc), ghi chú đơn (≤ 500 ký tự), thu tiền mặt, bấm "Lưu đơn".
6. Hệ thống kiểm tra kênh, món, giới hạn; tính lại giá; giữ lượt mã; khoá các món theo id tăng dần; tạo đơn và dòng món; ghi lịch sử; chạy việc kéo theo của đơn hoàn tất — tất cả trong một giao dịch (`OrderService.php:255-315`).
7. Hệ thống chuyển về `/admin/ban-hang?don=<id>` với thông báo `Đã tạo đơn <mã> - <tổng>.` kèm nút "In hoá đơn" và "Xem đơn".

**Luồng thay thế / ngoại lệ:**

- **A1 – Ghi đơn sàn (tại bước 3):** nhân viên chọn kênh sàn (ShopeeFood, GrabFood, Xanh SM). Hệ thống dùng giá riêng của kênh (`product_channel_prices`) nếu có, không áp khuyến mãi, không nhận mã giảm giá; hiện ô "Mã đơn trên sàn" (không bắt buộc, ≤ 50 ký tự). Khi lưu: `payment_method = channel`, `channel_fee` = tổng × % phí của kênh, làm tròn tới đồng (`AdminPosService.php:157`); lịch sử "Nhân viên ghi nhận đơn <tên sàn>".
- **A2 – Mời in hoá đơn (sau bước 7):** → UC-4.3.
- **A3 – Lỗi khi lưu:** hệ thống quay lại màn hình, giữ nguyên giỏ đang soạn (`items_json`) và các ô đã nhập.
- **E1 – Không có món:** `Đơn chưa có món nào. Hãy chọn ít nhất một món.`
- **E2 – Quá 50 dòng:** `Mỗi đơn tối đa 50 dòng món.`
- **E3 – Dữ liệu món sai dạng:** `Dữ liệu món không hợp lệ. Vui lòng tải lại trang và chọn lại món.`
- **E4 – Kênh sai hoặc đã tắt:** `Kênh bán không hợp lệ hoặc đã bị tắt. Vui lòng tải lại trang và chọn lại.`
- **E5 – Món hết/ngừng bán, lựa chọn sai:** `Món "<tên>" đang tạm hết hàng.` / `Món này không tồn tại hoặc đã ngừng bán.` / `Lựa chọn không hợp lệ cho món này.`
- **E6 – Số lượng:** `Số lượng phải là số nguyên từ 1 đến 50.`
- **E7 – Vượt trần:** `Tổng tiền đơn vượt quá 50.000.000₫. Vui lòng kiểm tra lại số lượng.` (`AdminPosService.php:141-143`)
- **E8 – Mã giảm giá không dùng được:** `<lý do của mã> Hãy bỏ mã rồi lưu lại.`; mã vừa hết lượt lúc lưu: `Mã <mã> vừa hết lượt sử dụng. Hãy bỏ mã rồi lưu lại.`
- **E9 – Mã đơn sàn sai dạng:** `Mã đơn trên sàn chỉ gồm chữ không dấu, số và các ký tự - _ # / .`
- **E10 – Trùng mã đơn sàn:** `Mã đơn sàn "<mã>" đã được ghi cho kênh này rồi.` (khoá duy nhất `uq_channel_external`)
- **E11 – Số điện thoại sai:** `Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.`

**Quy tắc nghiệp vụ:**

- Giá không lấy từ trình duyệt; request chỉ mang id món, id lựa chọn, số lượng, ghi chú (R-01).
- Giá gốc theo kênh: có `product_channel_prices` thì dùng, không thì `products.price`, cộng phụ thu lựa chọn.
- Tại quầy: áp khuyến mãi tự động + tối đa một mã giảm giá; không có ưu đãi hạng, không phí giao, không dùng mã đổi điểm hay mã chỉ cho khách mới (`PricingService.php:73-83`).
- Đơn sàn bán đúng giá sàn, không giảm; phí sàn = tổng × `commission_rate` %, làm tròn tới đồng.
- Giới hạn: 50 dòng/đơn, 1–50 phần/dòng, tổng tiền hàng (trước giảm) ≤ 50.000.000₫, `items_json` ≤ 60.000 byte.
- Đơn ghi thẳng `completed` + `paid`, phương thức `cash` (tại quầy) hoặc `channel` (sàn) (R-26).
- Không tích điểm vì `user_id` NULL.
- Mỗi cặp (kênh, mã đơn sàn) chỉ ghi một lần.

**Dữ liệu:**

- Đọc: `products`, `categories`, `product_options`, `product_option_choices`, `sales_channels`, `product_channel_prices`, `promotions`, `coupons`.
- Ghi: `orders` (`channel_id`, `external_code`, `staff_id`, `fulfillment`, `receiver_name`, `phone`, `note`, `subtotal`, `promotion_discount`, `coupon_discount`, `coupon_id`, `channel_fee`, `total`, `payment_method`, `payment_status`, `status`), `order_items`, `order_status_history`, `coupons`/`coupon_usages` (giữ lượt), `products.sold_count`, `ingredients`, `stock_movements`, `activity_logs`.

**Giao diện & route:**

| Màn hình | Route | Quyền |
|---|---|---|
| Màn hình bán hàng | `GET /admin/ban-hang` (`app/Views/admin/pos/index.php`, `public/js/admin-pos.js`) | `$adminAll` |
| Tính tiền xem trước (JSON) | `POST /admin/ban-hang/tinh-tien` | `$commerceAll` |
| Lưu đơn | `POST /admin/ban-hang` (trường `channel_id`, `items_json`, `customer_name`, `customer_phone`, `note`, `coupon_code`, `external_code`) | `$adminAll` |

**Việc còn thiếu so với yêu cầu nhóm (Đề xuất):**

- **Kiểm tra khách đã có tài khoản chưa** (❌). Đề xuất:
  1. Nhân viên nhập số điện thoại (hoặc email); trình duyệt gọi `GET /admin/ban-hang/tim-khach?sdt=…` (route mới, `$adminAll`).
  2. Hệ thống tìm trong `users` (role `customer`, không bị khoá); trả về họ tên, hạng, điểm hiện có (không trả email đầy đủ).
  3. Có tài khoản: nhân viên bấm "Gắn khách"; đơn lưu `user_id`, áp ưu đãi hạng và cho dùng mã gắn tài khoản; khi hoàn tất được tích điểm như đơn website.
  4. Không có: giữ như hiện tại (khách lẻ), có thể gợi ý khách đăng ký sau.
  - Cần đổi `createCounterSale` nhận `user_id` và `PricingService` dùng `quote(..., userId)` thay `COUNTER_CUSTOMER`. Rủi ro: nhân viên gắn nhầm khách để tích điểm hộ → ghi nhật ký `order.pos` kèm id khách.
- **Tạo nhiều đơn cùng lúc** (❌). Đề xuất: màn hình có nhiều "tab đơn" (ví dụ Đơn 1, Đơn 2, Bàn 3), mỗi tab giữ giỏ riêng trong `localStorage` của trình duyệt; lưu tab nào thì gửi đúng giỏ của tab đó qua route hiện có, tab còn lại giữ nguyên. Không cần đổi CSDL. Phương án khác: thêm trạng thái "đơn tạm" (`draft`) trong `orders` để nhiều máy cùng thấy — phức tạp hơn, đụng bảng chuyển trạng thái.
- Chỉ thu tiền mặt tại quầy; chưa có chuyển khoản/QR tại quầy (chưa được nhóm yêu cầu, ghi nhận để cân nhắc).

---

## UC-4.5 Nhập tổng kết doanh thu sàn

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: Chủ tiệm. Phụ: Grab / ShopeeFood / Xanh SM (nguồn số liệu, nhập tay) |
| Mục tiêu | Mỗi ngày ghi một dòng số đơn và doanh thu cho mỗi sàn, biết phí sàn, tiền thực nhận và chênh lệch đối soát |
| Mức ưu tiên / Hiện trạng | P2 · ✅ đã có |
| Tiền điều kiện | Đăng nhập với role `owner`; có kênh `type = platform` |
| Kích hoạt | Cuối ngày, hoặc ô nhắc "chưa nhập tổng kết" ở trang Tổng quan |
| Hậu điều kiện (thành công) | Một dòng `channel_daily_summaries` cho (sàn, ngày) được tạo mới hoặc ghi đè; nhật ký `summary.save` |
| Quan hệ | Bổ trợ UC-4.4 (đơn sàn chi tiết); dữ liệu dùng cho UC-8.5 (thống kê) |
| Luồng BA liên quan | F-20; R-02, R-22 |

**Luồng chính:**

1. Chủ tiệm mở `/admin/tong-ket-san`.
2. Hệ thống hiện bảng N ngày gần nhất (7, 14, 30, 60; mặc định 14) × các sàn; mỗi ô là "đã nhập", "thiếu", "hôm nay" hoặc "không cần" (`AdminSummaryService.php:42-78`); dòng tổng theo sàn.
3. Chủ tiệm bấm một ô; hệ thống mở form điền sẵn số đã lưu (nếu có).
4. Chủ tiệm nhập số đơn, doanh thu trước phí, phí sàn (để trống → tự tính), số tiền sàn thực trả (để trống → chưa đối soát), ghi chú; trình duyệt gợi ý phí và tiền tiệm nhận khi gõ.
5. Hệ thống kiểm tra dữ liệu, lưu (một dòng mỗi sàn mỗi ngày), ghi nhật ký.
6. Hệ thống báo `Đã lưu tổng kết <sàn> ngày <dd/mm/yyyy>: tiệm thực nhận <net> sau phí.`, kèm `Chênh lệch đối soát: +/-<x>.` nếu có chênh lệch khác 0.

**Luồng thay thế / ngoại lệ:**

- **A1 – Sửa (tại bước 5):** (sàn, ngày) đã có → ghi đè, thông báo `Đã cập nhật tổng kết …`, nhật ký thêm "(sửa)".
- **A2 – Xoá:** chủ tiệm bấm xoá một tổng kết nhập nhầm → `Đã xoá tổng kết.`; không tồn tại → `Tổng kết này không tồn tại hoặc đã bị xoá.`
- **A3 – Nhắc thiếu:** trang Tổng quan liệt kê cặp (ngày, sàn đang bật) trong 7 ngày đã qua chưa nhập, không xét ngày trước khi tiệm có dữ liệu đầu tiên (`AdminSummaryService.php:87-107`).
- **E1 – Chưa chọn sàn:** `Vui lòng chọn sàn.`
- **E2 – Ngày:** trống → `Vui lòng chọn ngày tổng kết.`; tương lai → `Ngày tổng kết không được ở tương lai.`; trước 2020-01-01 → `Ngày tổng kết không hợp lệ.`
- **E3 – Có doanh thu nhưng 0 đơn:** `Đã có doanh thu thì số đơn phải từ 1 trở lên.`
- **E4 – Phí lớn hơn doanh thu:** `Phí sàn không được lớn hơn doanh thu.`
- **E5 – Số đơn ngoài 0–10.000, số tiền sai dạng:** thông báo của `AdminInput` (chưa kiểm chứng câu chữ cụ thể).

**Quy tắc nghiệp vụ:**

- Mỗi sàn mỗi ngày đúng một dòng (`UNIQUE (channel_id, summary_date)`).
- Phí gợi ý = doanh thu × `commission_rate` %, làm tròn **gần nhất** tới đồng (`AdminSummaryService.php:193-196`). BA R-02 đề xuất làm tròn xuống; code đang dùng `round()`.
- Tiền tiệm nhận (net) = doanh thu − phí; chênh lệch = thực nhận − net (âm: sàn trả thiếu) (R-22).
- Số đơn 0–10.000.
- Tổng kết sàn **không** tạo đơn và **không** trừ kho; muốn có số liệu món và trừ kho thì ghi từng đơn qua UC-4.4 A1.

**Dữ liệu:**

- Đọc: `sales_channels` (`type = 'platform'`, `commission_rate`, `is_active`), `channel_daily_summaries`, `orders` (ngày hoạt động đầu tiên).
- Ghi: `channel_daily_summaries` (`channel_id`, `summary_date`, `order_count`, `gross_revenue`, `channel_fee`, `received_amount`, `note`, `created_by`); `activity_logs` (`summary.save`, `summary.delete`).

**Giao diện & route:**

| Màn hình | Route | Quyền |
|---|---|---|
| Bảng tổng kết + form | `GET /admin/tong-ket-san` (tham số `ngay`, `kenh`, `ngay-tk`) (`app/Views/admin/summaries/index.php`) | `$adminOwner` |
| Lưu | `POST /admin/tong-ket-san` | `$adminOwner` |
| Xoá | `POST /admin/tong-ket-san/{id}/xoa` | `$adminOwner` |
| Sửa % phí sàn | `POST /admin/cau-hinh/kenh-ban/{id}/sua` (UC-8.4) | `$adminOwner` |

---

## UC-4.6 Giao hàng

| Mục | Nội dung |
|---|---|
| Tác nhân chính / phụ | Chính: tuỳ phương án — Người giao hàng của quán (a, c) hoặc Nhân viên quầy (b). Phụ: Khách hàng, tài xế Grab/ShopeeFood |
| Mục tiêu | Đưa đơn giao tận nơi tới khách, ghi nhận giao xong hoặc giao thất bại, và quản lý tiền COD người giao cầm về |
| Mức ưu tiên / Hiện trạng | P3 / tuỳ quyết định (note.md mục V) · ❌ chưa làm trên `main`; ❓ cần nhóm chốt có vai trò người giao hàng không (note.md IV.4, BA Q-02). Đã có sẵn ở nhánh `btl/php-thuan` |
| Tiền điều kiện | Đơn website `fulfillment = delivery` ở `confirmed`/`preparing` |
| Kích hoạt | Món đã chuẩn bị xong |
| Hậu điều kiện (thành công) | Đơn `completed`; với COD: tiền được ghi nhận đã thu và (phương án a/c) đã bàn giao về quầy |
| Quan hệ | «extend» UC-4.1 (thay bước `preparing → shipping → completed`); liên quan UC-8.2 (thêm role), UC-7.5 (sự cố giao thất bại) |
| Luồng BA liên quan | F-13; R-06, R-26 |

**Hiện trạng trên `main`:** không có tác nhân người giao. Nhân viên tự bấm "Giao hàng" (`shipping`) rồi "Hoàn tất đơn" (`completed`) ở UC-4.1; đơn COD tự thành `paid` lúc hoàn tất. Không có cột người giao, không có trạng thái giao thất bại, không theo dõi tiền COD.

**Phương án (chưa chốt):**

| | (a) Có người giao riêng của quán (kiểu Jollibee, KFC) | (b) Chỉ dùng tài xế Grab/Shopee tự đến lấy | (c) Kết hợp |
|---|---|---|---|
| Mô tả | Thêm role `shipper`; quầy phân công đơn; người giao có màn hình riêng; bàn giao tiền COD | Đơn giao của website gọi xe/tài xế sàn bên ngoài; trong hệ thống chỉ có trạng thái như hiện tại | Đơn website giao bằng người của quán; đơn sàn để tài xế sàn tự lấy (ghi qua UC-4.4 A1) |
| Ưu điểm | Biết ai cầm đơn, ai cầm tiền; có "giao thất bại" kèm lý do; đối soát COD rõ; thêm tác nhân cho sơ đồ | Không phải code thêm; đúng thực tế tiệm nhỏ; không quản lý tiền mặt ngoài quầy | Sát thực tế nhất; tận dụng code `btl/php-thuan`; đơn sàn không cần phân công |
| Nhược điểm | Thêm role, bảng, màn hình; phải gộp từ `btl/php-thuan` (đụng `OrderService`, `schema.sql`, `routes.php`); tiệm phải có người giao thật | Không biết tiền COD nằm ở đâu; không ghi được giao thất bại; trạng thái `shipping` chỉ là nhãn | Vẫn có toàn bộ chi phí của (a); cần quy tắc rõ đơn nào phân công, đơn nào không |
| Thay đổi CSDL | `users.role` thêm `shipper`; `orders.status` thêm `failed`; `orders.shipper_id`, `orders.failed_reason`; bảng `cod_handovers` | Không | Như (a) |

**Luồng chính đề xuất (phương án a/c, theo code `btl/php-thuan`):**

1. Nhân viên mở chi tiết đơn giao tận nơi ở `confirmed`/`preparing`, chọn người giao đang hoạt động và bấm "Phân công" (`POST /admin/don-hang/{id}/phan-cong`). Hệ thống ghi `orders.shipper_id`, lịch sử "Phân công giao cho <tên>" (đổi người được tới trước khi bắt đầu giao).
2. Người giao đăng nhập, mở `/giao-hang`; hệ thống chỉ hiện đơn được phân công cho mình, đơn đã xong, và tổng tiền COD đang cầm.
3. Người giao bấm "Bắt đầu giao" (`POST /giao-hang/{id}/bat-dau`): `preparing → shipping`, lịch sử "Người giao nhận hàng đi giao".
4. Giao xong, người giao bấm "Đã giao" (`POST /giao-hang/{id}/da-giao`): `shipping → completed`, chạy việc kéo theo của UC-4.1; đơn COD được `paid` và tạo dòng `cod_handovers` (người giao, số tiền, `collected_at`).
5. Cuối ca, người giao nộp tiền; nhân viên mở `/admin/tien-cod`, bấm "Đã nhận" (`POST /admin/tien-cod/{id}/da-nhan`); hệ thống ghi `handed_over_at`, `received_by`, nhật ký `cod.handover`.

**Luồng thay thế / ngoại lệ (đề xuất, theo `btl/php-thuan`):**

- **A1 – Giao thất bại (tại bước 4):** người giao bấm "Giao thất bại" (`POST /giao-hang/{id}/that-bai`), lý do 3–200 ký tự (không liên lạc được, khách từ chối nhận…). Đơn `shipping → failed`, lưu `failed_reason`. Quầy xem rồi huỷ đơn (`failed → cancelled`).
- **E1 – Chưa phân công mà bấm "Giao hàng":** `Hãy phân công nhân viên giao hàng cho đơn trước khi chuyển sang "Đang giao".`
- **E2 – Phân công sai lúc:** `Chỉ phân công được đơn giao tận nơi đã xác nhận và chưa bắt đầu giao.`
- **E3 – Người giao thao tác đơn không phải của mình:** `Không tìm thấy đơn được phân công cho bạn.`
- **E4 – Bấm lặp / quầy vừa đổi trạng thái:** `Đơn <mã> đang ở trạng thái "<nhãn>", thao tác này không còn áp dụng.`
- **E5 – Xác nhận bàn giao hai lần:** `Khoản tiền của đơn <mã> đã được xác nhận trước đó.`

**Quy tắc nghiệp vụ (đề xuất):**

- Người giao chỉ thấy và chỉ thao tác đơn được phân công cho mình.
- Mỗi đơn tối đa một dòng `cod_handovers` (`UNIQUE order_id`); xác nhận bàn giao chỉ cập nhật dòng còn `handed_over_at IS NULL`.
- Bảng chuyển trạng thái bổ sung: `shipping → failed`, `failed → cancelled`.
- Câu hỏi còn mở (BA R-26): đơn COD có người giao tính "đã thanh toán" lúc người giao báo giao xong (cách `btl/php-thuan` đang làm) hay lúc quầy nhận tiền bàn giao.

**Dữ liệu (đề xuất):** `users.role`, `orders.shipper_id`, `orders.failed_reason`, `orders.status` (`failed`), `cod_handovers` (`order_id`, `shipper_id`, `amount`, `collected_at`, `handed_over_at`, `received_by`). Xem `git show btl/php-thuan:database/migrations/002_shipper_cod_handover.sql`.

**Giao diện & route (đề xuất, theo `btl/php-thuan`):**

| Màn hình | Route | Quyền |
|---|---|---|
| Phân công người giao | `POST /admin/don-hang/{id}/phan-cong` | `$adminAll` |
| Đối soát tiền COD | `GET /admin/tien-cod`, `POST /admin/tien-cod/{id}/da-nhan` | `$adminAll` |
| Đơn giao của tôi | `GET /giao-hang` | `$shipperOnly` = `AdminMiddleware('shipper')` |
| Bắt đầu / đã giao / thất bại | `POST /giao-hang/{id}/bat-dau`, `/da-giao`, `/that-bai` | `$shipperOnly` |

**Việc còn thiếu so với yêu cầu nhóm:** toàn bộ UC, chờ nhóm chốt phương án.

---

---

User story và tiêu chí chấp nhận của các use case trong file này: xem `../../2-trien-khai/1-user-story/04-don-ban-hang.md`.
