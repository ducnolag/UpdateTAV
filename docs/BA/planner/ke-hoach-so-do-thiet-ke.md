# Kế hoạch vẽ sơ đồ và thiết kế

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất (người làm, ngày do nhóm điền; giờ công là ước lượng) | Ngày: 2026-12-02

Mục tiêu: điền nội dung cho 113 file sơ đồ có sẵn trong `docs/business/process/`, vẽ sơ đồ luồng màn hình vào `docs/design/ui/` và viết thiết kế CSDL vào `docs/design/csdl/`.

## 1. Nguồn để làm

| Nguồn | Dùng cho |
|---|---|
| `docs/BA/output/1-tai-lieu.md` | **Nguồn chính:** các bước của từng quy trình, mô tả use case (Ai dùng, Cách hoạt động, Quy tắc, Trường hợp đặc biệt) |
| `docs/BA/decision/quyet-dinh.md` | Quyết định đã chốt D-xx; câu chưa chốt thì vẽ theo cột "Đề xuất" và ghi chú lại |
| `docs/BA/old/1-tai-lieu-chi-tiet/3-dac-ta-use-case/` | Đặc tả chi tiết cũ: luồng phụ, câu thông báo thật, công thức |
| `docs/BA/input/BaoCao-LapTrinhWeb.docx` | Báo cáo cũ: kịch bản 16 use case (Bảng 11–26), bản đồ giao diện (Bảng 29), cấu trúc bảng CSDL (Bảng 30–55) |
| `config/routes.php`, `app/Controllers`, `app/Services`, `app/Views`, `database/schema.sql` | Tên màn hình, nút, lớp, bảng thật |

## 2. Quy chuẩn sơ đồ (theo mẫu nhóm đã chọn)

**Chung:** vẽ bằng draw.io, chữ tiếng Việt có dấu, font Times New Roman. Mở file `.drawio` rỗng có sẵn rồi vẽ vào, không đổi tên file.

### 2.1 Sơ đồ hoạt động (`HDQT-n`, `HD-x.y`)
- Đặt toàn bộ trong một khung chữ nhật. Có 1 nút bắt đầu; mỗi nhánh dừng thì có một nút kết thúc riêng.
- Mỗi hành động là một hộp bo góc. Câu bắt đầu bằng người làm: "Khách hàng …", "Nhân viên …", "Hệ thống …". Không chia làn.
- Rẽ nhánh bằng hình thoi để trống, **ghi điều kiện trên từng mũi tên đi ra** (Hợp lệ / Không hợp lệ, Còn hàng / Hết hàng…).
- Mọi nhánh lấy từ mục "Trường hợp đặc biệt" của use case. Lặp lại thì vẽ mũi tên quay về bước trước.
- Sơ đồ quy trình (`HDQT-n`) vẽ theo "Các bước của quy trình" và "Điểm rẽ nhánh" trong `1-tai-lieu.md`.

### 2.2 Sơ đồ use case + đặc tả (cùng một file `UC-x.y`)
- **Trang 1, sơ đồ:** khung hệ thống; tác nhân chính bên trái, tác nhân phụ / hệ thống ngoài bên phải; use case hình elip, có đánh số theo mã. Use case chính in đậm, kèm 2–6 use case con nối bằng nét đứt `<<include>>` (bắt buộc đi kèm) hoặc `<<extend>>` (tuỳ chọn).
- **Trang 2, đặc tả** (thêm trang mới trong draw.io, đặt tên "Đặc tả"): bảng 2 cột gồm các dòng:

| Tên ca sử dụng | … |
|---|---|
| Tác nhân | … |
| Điều kiện đầu vào | … |
| Các luồng sự kiện | **Luồng sự kiện chính:** 1) Tác nhân … 2) Hệ thống … (mục con a, b, c). **Luồng sự kiện phụ:** Luồng 1: … Luồng 2: … |
| Kết quả trả về | … |

- Sơ đồ tổng của quy trình (`SDUC-QTn`): đủ mọi use case của quy trình, các tác nhân, include / extend chính, tổng quát hoá tác nhân (Chủ tiệm (Admin) → Nhân viên; Khách hàng → Khách vãng lai).

### 2.3 Sơ đồ tuần tự (`TT-x.y`)
- Đối tượng xếp từ trái sang phải: tác nhân → boundary (màn hình) → control (xử lý) → entity (bảng) → dịch vụ ngoài. Dùng ký hiệu boundary / control / entity của draw.io (nhóm UML).
- Mỗi đối tượng có đường sống nét đứt và thanh kích hoạt. Tin nhắn trả về vẽ nét đứt.
- Rẽ nhánh dùng khung UML: `alt` (hai nhánh, có đường gạch ngăn `[else]`), `opt` (có thể xảy ra), `break` (dừng luồng). Tối đa khoảng 3 khung mỗi sơ đồ, chỉ cho nhánh nghiệp vụ (hết suất, thiếu điểm, khoá sai…).
- Không vẽ lỗi kỹ thuật chung (ghi CSDL lỗi, COMMIT lỗi, rollback) ở từng sơ đồ: đã vẽ một lần trong `_chung/TT-MAU`, sơ đồ khác ghi một dòng chú thích cuối trang.
- Khoảng 12–25 tin nhắn, một trang. Hai trang chỉ khi use case có hai luồng thật sự khác nhau. Mỗi bảng một đối tượng, không gộp ("tblOrders / Items" là sai).
- **Tên đối tượng:**
  - Boundary: `frm` + tên màn hình không dấu (`frmThanhToan`, `frmGioHang`, `frmQuanLyDonHang`); API thì dùng `api…` (`apiWebhookSePay`).
  - Control: dùng tên lớp thật nếu code đã có (`CheckoutController`, `CheckoutService`, `PricingService`). Chức năng mới đặt theo cùng kiểu (`DeliveryController`, `IncidentService`).
  - Entity: `tbl` + tên bảng viết PascalCase (`orders` → `tblOrders`, `order_items` → `tblOrderItems`).

### 2.4 Sơ đồ trạng thái (`_chung/TTH-…`)
- Mỗi trạng thái là một hộp bo góc. Mũi tên giữa các trạng thái ghi sự kiện và người làm.
- Trạng thái đơn: Chờ xác nhận → Đã xác nhận → Đang chuẩn bị → Đang giao → Hoàn tất; Đang giao → **Giao thất bại** → Đang chuẩn bị (giao lại) hoặc Đã huỷ. Đơn khách đến lấy: Đang chuẩn bị → Hoàn tất. Mọi trạng thái trước Hoàn tất đều huỷ được.
- Trạng thái thanh toán: Chưa thanh toán → Chờ chuyển khoản → Đã thanh toán / Hết hạn → Đã hoàn tiền. Đơn COD chuyển sang Đã thanh toán khi giao thành công.

### 2.5 Sơ đồ luồng màn hình (`docs/design/ui/`)
- Mỗi màn hình là một hộp: tên trang, đường dẫn (URL), 1–4 dòng về nội dung hoặc nút chính. Tô màu theo khu: khách (xanh dương), quản trị (cam), người giao (xanh lá), dịch vụ ngoài (tím).
- Mũi tên ghi **đúng chữ trên nút hoặc link**. Hệ thống tự chuyển trang (ví dụ chưa đăng nhập bị đưa về trang đăng nhập) thì vẽ nét đứt.
- Mỗi file không quá 16 màn hình. Màn hình chưa có code thì ghi thêm "(mới)" sau tên.

### 2.6 Thiết kế CSDL (`docs/design/csdl/*.md`)
- `README.md`: quy ước đặt tên và kiểu dữ liệu; danh sách bảng theo nhóm, cột Trạng thái (Có sẵn / Sửa / Mới); bảng tổng hợp các thay đổi so với `database/schema.sql`.
- Mỗi nhóm một file, gồm sơ đồ quan hệ (khối `mermaid erDiagram`) và với mỗi bảng một bảng cột: `| Cột | Kiểu | Null | Khoá | Mặc định | Mô tả |`, kèm chỉ mục, khoá duy nhất, khoá ngoại.
- Bảng có sẵn lấy đúng từ `database/schema.sql`. Bảng hoặc cột mới dùng đúng tên ở mục 3.

## 3. Quy ước dùng chung (mọi người phải theo)

- **Vai trò (D-12):** 4 vai trò nội bộ: **Chủ tiệm (Admin)**, **Nhân viên**, **Nhân viên kho** (chỉ làm UC-5.4, 5.5, 5.6), **Người giao hàng**. Khách hàng và khách vãng lai (chưa đăng nhập) là người dùng bên ngoài.
- **Bảng và cột dự kiến thêm.** Sơ đồ tuần tự và thiết kế CSDL đều dùng đúng tên ở bảng dưới:

| Bảng / cột | Dùng cho |
|---|---|
| `carts` (id, token_hash, user_id, expires_at) + `cart_items.cart_id` | Giỏ hàng CSDL + cookie (D-02, UC-2.2) |
| `users.role` thêm `shipper` và `warehouse` (tên đề xuất); `users.no_show_count` | Người giao hàng (D-04, D-05), nhân viên kho (D-12); khách bom hàng (UC-2.19) |
| `orders.shipper_id`, `assigned_at`, `picked_up_at`, `delivered_at`, `fail_reason`, `redelivery_count`; trạng thái đơn thêm `failed` | UC-2.17–2.19 |
| `cod_handovers` + `cod_handover_orders` (mỗi đơn một lần) | UC-2.20 |
| `products.portion_left` (để trống = không giới hạn) | Còn 1 món (D-14, UC-2.3) |
| `flash_sales` + `flash_sale_items` (sale_price, quota, sold, per_customer_limit) | UC-6.4 |
| `order_reviews` (order_id duy nhất) + `reviews.order_review_id` | Đánh giá theo đơn, hệ thống tự duyệt (D-23); thêm bảng từ cấm `banned_words` (tên đề xuất) |
| `tags` + `product_tags` | D-16, UC-5.2 |
| `incidents` | D-24, UC-4.10 |
| `api_tokens` (token_hash, scopes, expires_at, revoked_at) | UC-7.8, 7.9 |
| `channel_product_maps` | Nhận đơn sàn (UC-3.3) |
| `users.order_email_opt_out` | UC-2.12 |

## 4. Khối lượng và chia việc

Giờ công ước lượng: mỗi file use case (sơ đồ + đặc tả) khoảng 45 phút · mỗi sơ đồ hoạt động khoảng 45 phút · mỗi sơ đồ tuần tự khoảng 60 phút · hai sơ đồ cấp quy trình khoảng 1,75 giờ.

| Phần | File use case | Hoạt động | Tuần tự | Cấp quy trình | Giờ (ước lượng) |
|---|--:|--:|--:|--:|--:|
| QT-1 Tài khoản và truy cập | 7 | 2 | 2 | 2 | 10,5 |
| QT-2 Bán hàng online | 21 | 5 | 7 | 2 | 28,25 |
| QT-3 Bán tại quầy và kênh sàn | 3 | 1 | 1 | 2 | 5,75 |
| QT-4 Sau bán và chăm sóc khách hàng | 10 | 4 | 1 | 2 | 13,25 |
| QT-5 Vận hành kho và sản phẩm | 7 | 2 | 0 | 2 | 8,5 |
| QT-6 Khuyến mãi và nội dung | 8 | 1 | 1 | 2 | 9,5 |
| QT-7 Quản trị hệ thống | 11 | 0 | 1 | 2 | 11 |
| Sơ đồ chung (2 mẫu, 2 trạng thái) | | | | | 3 |
| Luồng màn hình (`docs/design/ui/`) | | | | | 8 |
| Thiết kế CSDL (`docs/design/csdl/`) | | | | | 8 |
| **Tổng** | **67** | **15** | **13** | **14** | **≈ 106** |

Ghi chú: số sơ đồ tuần tự tính cả TT-2.3b (hai khách cùng đặt món cuối). Ngoài ra còn 4 sơ đồ trong `_chung/`.

**Gợi ý chia cho 5 người**, khoảng 16–24 giờ mỗi người:

| Người | Phần | Giờ | Người làm | Bắt đầu | Xong |
|---|---|--:|---|---|---|
| TV1 | QT-1 + QT-7 | 21,5 | | | |
| TV2 | QT-2, trừ phần người giao hàng | 23,5 | | | |
| TV3 | QT-3 + QT-4 + phần người giao hàng của QT-2 (UC-2.17–2.20, HĐ-2.18, TT-2.20) | 23,75 | | | |
| TV4 | QT-5 + QT-6 + sơ đồ chung | 21 | | | |
| TV5 | Luồng màn hình + thiết kế CSDL | 16 | | | |

**Làm CSDL trước hoặc song song:** sơ đồ tuần tự dùng tên bảng, nên TV5 cần chốt `docs/design/csdl/README.md` (danh sách bảng) trong 1–2 ngày đầu.

## 5. Thứ tự làm trong mỗi quy trình

1. Đọc phần quy trình trong `1-tai-lieu.md` và các câu hỏi Q-xx liên quan.
2. Vẽ `HDQT-n` theo các bước của quy trình, rồi vẽ `SDUC-QTn`.
3. Với từng use case:
   - Viết đặc tả (trang 2) trước.
   - Vẽ sơ đồ use case (trang 1).
   - Nếu file có trong `so-do-hoat-dong/`, vẽ sơ đồ hoạt động từ luồng chính và các luồng phụ.
   - Nếu file có trong `so-do-tuan-tu/`, vẽ sơ đồ tuần tự.
4. Tự kiểm tra theo checklist ở mục 6, rồi nhờ một người khác xem lại.
5. Đánh ☑ vào cột "Yêu cầu tài liệu" trong `1-tai-lieu.md` và cột "Xong" trong `docs/BA/output/dau-viec.md`.

## 6. Checklist cho mỗi sơ đồ

- [ ] Đúng quy chuẩn mục 2 (ký hiệu, khung, tên đối tượng).
- [ ] Khớp mô tả use case: đủ bước chính, đủ các trường hợp đặc biệt.
- [ ] Hình thoi nào cũng có nhãn điều kiện trên mũi tên đi ra; không có nhánh cụt.
- [ ] Tên bảng, tên màn hình khớp mục 3 và `docs/design/`.
- [ ] Chữ không đè nhau, đường không cắt chéo vô lý, đọc được khi in A4.
- [ ] Câu hỏi chưa chốt thì vẽ theo đề xuất, ghi chú "(theo đề xuất Q-xx)" trong đặc tả.
- [ ] Đã xuất ảnh PNG (File → Export as → PNG) để chèn báo cáo; một người khác đã xem.

## 7. Mốc gợi ý

| Mốc | Nội dung | Ngày |
|---|---|---|
| M1 | Chốt danh sách bảng CSDL (`docs/design/csdl/README.md`) và mẫu một file use case chuẩn để cả nhóm làm theo | |
| M2 | Xong 7 sơ đồ hoạt động quy trình + 7 sơ đồ use case tổng | |
| M3 | Xong mọi file use case (sơ đồ + đặc tả) | |
| M4 | Xong sơ đồ hoạt động, tuần tự, trạng thái, luồng màn hình, CSDL | |
| M5 | Rà chéo toàn bộ, xuất PNG, đưa vào báo cáo | |

Gợi ý: làm xong **một file use case mẫu** (ví dụ UC-2.3 Đặt hàng) và **một sơ đồ tuần tự mẫu** trước, cả nhóm xem và thống nhất rồi mới chia nhau vẽ phần còn lại. Như vậy các sơ đồ sẽ đồng đều về kiểu.
