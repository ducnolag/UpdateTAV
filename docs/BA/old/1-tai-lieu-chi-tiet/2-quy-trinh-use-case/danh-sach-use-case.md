# Danh sách use case — phân gói để chia việc vẽ sơ đồ

Cập nhật: 01/12/2026 · Đối chiếu với code trên nhánh `main`

Cách sắp xếp: **Tác nhân → Gói chức năng (use case) → Yêu cầu chi tiết**.

Cột **Hiện trạng**: ✅ đã có trên `main` · ⚠️ có một phần · ❌ chưa làm · ❓ cần nhóm làm rõ
Mục ghi **(bổ sung)** là mục không có trong danh sách gốc của nhóm, thêm vào cho đủ sơ đồ hoặc đủ tiêu chí đồ án.

## Tác nhân

| Tác nhân | Ghi chú |
|---|---|
| Khách vãng lai | Xem món, thêm giỏ hàng (giỏ lưu trong session); phải đăng nhập mới đặt hàng |
| Khách hàng | Đã có tài khoản |
| Nhân viên quầy | Role `staff` |
| Chủ tiệm (quản trị) | Role `owner`, có mọi quyền của nhân viên |
| Người giao hàng | ❓ Chỉ có nếu nhóm chốt làm (xem 4.6) |
| Hệ thống ngoài | Google (đăng nhập), ngân hàng / VietQR / SePay (báo tiền về), VNPAY (nếu làm), Gmail (gửi thư), Grab / ShopeeFood (đơn sàn) |

---

## I. PHÍA KHÁCH HÀNG

### Gói 1 — Tài khoản

| # | Use case | Yêu cầu chi tiết | Hiện trạng |
|---|---|---|---|
| 1.1 | Đăng ký tài khoản | | ✅ |
| 1.2 | Đăng nhập bằng mật khẩu | Khoá tạm khi nhập sai nhiều lần | ✅ |
| 1.3 | Đăng nhập và đăng ký bằng Google | | ✅ |
| 1.4 | Quên mật khẩu | Gửi mã qua email | ✅ |
| 1.5 | Quản lý sổ địa chỉ | Thêm, sửa, xoá, đặt mặc định; dùng lại ở bước đặt hàng (2.3) | ✅ |
| 1.6 | Quản lý hồ sơ, đổi mật khẩu **(bổ sung)** | | ✅ |
| 1.7 | Đăng xuất **(bổ sung)** | | ✅ |

### Gói 2 — Mua hàng

| # | Use case | Yêu cầu chi tiết | Hiện trạng |
|---|---|---|---|
| 2.1 | Xem và tìm món **(bổ sung)** | Lọc theo danh mục, tìm theo tên, xem chi tiết món | ✅ |
| 2.2 | Quản lý giỏ hàng | • Thêm, sửa số lượng, xoá món, xoá hết<br>• *Nghiên cứu:* giỏ hàng cho khách vãng lai. Hiện giỏ khách lưu trong session, đăng nhập thì gộp vào CSDL. Backlog Q1 đã chốt dùng CSDL + cookie (tiêu chí D3 cần cookie id giỏ) | ⚠️ |
| 2.3 | Đặt hàng | • Kiểm tra khách đã có sổ địa chỉ chưa; cho chọn địa chỉ như TikTok Shop / Shopee<br>• Khi bấm đặt, kiểm tra lại món trong giỏ còn bán hay đã hết<br>• Còn 1 món mà 2 người bấm đặt cùng lúc: ❓ sản phẩm hiện không có số lượng tồn (chỉ có trạng thái còn / hết hàng), cần chốt "còn 1 món" tính theo đâu | ⚠️ |
| 2.4 | Đặt một phần giỏ hàng **(bổ sung, tiêu chí D4–D5)** | Chọn một số món trong giỏ để đặt; món chưa chọn vẫn ở lại giỏ | ❌ (có sẵn ở nhánh `btl/php-thuan`) |
| 2.5 | Thanh toán chuyển khoản VietQR | Hiện mã VietQR theo đơn; tiền về thì SePay báo, tự xác nhận | ✅ |
| 2.6 | Thanh toán COD | Trả tiền khi nhận hàng | ✅ |
| 2.7 | Thanh toán qua cổng VNPAY **(bổ sung, tiêu chí A1)** | VietQR là mã QR, không phải API cổng thanh toán nên không đạt A1 | ❌ (có sẵn ở `btl/php-thuan`) |
| 2.8 | Nhận mail xác nhận đã thanh toán **(bổ sung, tiêu chí A3)** | Thư có hoá đơn đính kèm, BCC chủ tiệm. Hiện chỉ có thư xác nhận đặt đơn | ❌ (có sẵn ở `btl/php-thuan`) |
| 2.9 | Chọn tuỳ chọn / giá trên món | ❓ Ghi chú gốc: "nút bấm chọn giá trên website hệ thống xử lý". Nếu là chọn size / topping làm đổi giá thì đã có (`product_options`) | ❓ |

### Gói 3 — Sau mua hàng

| # | Use case | Yêu cầu chi tiết | Hiện trạng |
|---|---|---|---|
| 3.1 | Xem đơn hàng đã mua | Xem trong trang hồ sơ cá nhân | ✅ |
| 3.2 | Theo dõi trạng thái đơn **(bổ sung)** | | ✅ |
| 3.3 | Huỷ đơn, đặt lại đơn cũ **(bổ sung)** | | ✅ |
| 3.4 | Đánh giá món đã mua | • Chỉ người đã mua mới được đánh giá ✅<br>• Nút đánh giá nằm **trong đơn hàng**, đánh giá **một lần cho cả đơn**, hệ thống tự gắn vào từng món (đặt cả mì trộn lẫn mì cay thì đánh giá hiện ở cả hai) ❌. Hiện khách đánh giá từng món ở trang sản phẩm | ⚠️ |
| 3.5 | Xoá đánh giá | Khách tự xoá được (liên quan 7.3) | ❌ |
| 3.6 | Đổi điểm lấy mã giảm giá | | ✅ |
| 3.7 | Gửi liên hệ | | ✅ |
| 3.8 | Xem tin tức, bình luận **(bổ sung)** | | ✅ |

---

## II. PHÍA QUÁN (NHÂN VIÊN / CHỦ TIỆM)

### Gói 4 — Xử lý đơn và bán hàng

| # | Use case | Yêu cầu chi tiết | Hiện trạng |
|---|---|---|---|
| 4.1 | Xử lý đơn hàng | Xác nhận, chuẩn bị, giao, hoàn tất; huỷ đơn bắt buộc ghi lý do | ✅ |
| 4.2 | Nhân viên xác nhận giao dịch | Xác nhận tay đã nhận tiền chuyển khoản; gắn giao dịch ngân hàng vào đơn | ✅ |
| 4.3 | Hoàn tiền, in hoá đơn **(bổ sung)** | | ✅ |
| 4.4 | Bán tại quầy | • Kiểm tra khách đã có tài khoản chưa ❌ (hiện chỉ nhập tên và số điện thoại)<br>• Cho tạo nhiều đơn cùng lúc ❌ | ⚠️ |
| 4.5 | Nhập tổng kết doanh thu sàn | | ✅ |
| 4.6 | Giao hàng | ❓ *Nghiên cứu:* vai trò người giao hàng của quán (tham khảo Jollibee, KFC); đơn qua Grab / Shopee thì tài xế tự đến lấy. Nếu làm thì thêm: phân công người giao, màn hình người giao, bàn giao tiền COD (có sẵn ở `btl/php-thuan`) | ❌ |

### Gói 5 — Kho và sản phẩm

| # | Use case | Yêu cầu chi tiết | Hiện trạng |
|---|---|---|---|
| 5.1 | Quản lý sản phẩm | Thêm, sửa, xoá, đổi trạng thái còn / hết hàng, cập nhật giá hàng loạt | ✅ |
| 5.2 | Sửa tag gắn trên mỗi sản phẩm | ❓ Tag nào: nhãn hiển thị ("Bán chạy", "Mới") hay tag để lọc món? | ❓ |
| 5.3 | Quản lý danh mục **(bổ sung)** | | ✅ |
| 5.4 | Quản lý nhà cung cấp, nguyên liệu, định mức món **(bổ sung)** | Định mức dùng để tự trừ kho khi đơn hoàn tất | ✅ |
| 5.5 | Lập phiếu nhập hàng | | ✅ |
| 5.6 | Lập phiếu kiểm kho (cân kho) | So tồn trên hệ thống với tồn đếm thực tế rồi điều chỉnh. ❓ "Cân kho" có phải là việc này không? | ✅ |

### Gói 6 — Khuyến mãi và nội dung

| # | Use case | Yêu cầu chi tiết | Hiện trạng |
|---|---|---|---|
| 6.1 | Kịch bản khuyến mãi | Giảm theo danh mục, mua X giảm Y | ✅ |
| 6.2 | Quản lý mã giảm giá **(bổ sung)** | | ✅ |
| 6.3 | Quản lý hạng thành viên **(bổ sung)** | | ✅ |
| 6.4 | Module flash sale | Liên quan 2.3 (tranh chấp món cuối) | ❌ |
| 6.5 | Tạo tin tức | Kèm duyệt bình luận | ✅ |
| 6.6 | Quản lý banner, giao diện **(bổ sung)** | | ✅ |

### Gói 7 — Chăm sóc khách hàng

| # | Use case | Yêu cầu chi tiết | Hiện trạng |
|---|---|---|---|
| 7.1 | Xử lý liên hệ **(bổ sung)** | Xem, đánh dấu đã xử lý | ✅ |
| 7.2 | Gửi email CSKH | Trả lời khách qua email | ❌ |
| 7.3 | Xử lý khách không hài lòng | Tạo mã giảm giá tặng riêng khách để dùng lần sau (bảng `user_coupons` đã có, hiện chỉ dùng cho đổi điểm) | ❌ |
| 7.4 | Xử lý đánh giá | Liên hệ khách trước, hỏi khách có đồng ý xoá không; admin xoá hoặc khách tự xoá. Hiện admin chỉ ẩn / hiện được | ⚠️ |
| 7.5 | Xử lý sự cố | ❓ Sự cố gì: giao thất bại, khách bom hàng, lỗi thanh toán? | ❓ |

### Gói 8 — Hệ thống và phân quyền

| # | Use case | Yêu cầu chi tiết | Hiện trạng |
|---|---|---|---|
| 8.1 | Quản lý nhân viên | Thêm, sửa, khoá, đặt lại mật khẩu, gán role | ✅ |
| 8.2 | Thêm role | ❓ Gộp vào 8.1 hay là thêm role mới (vd người giao hàng, 4.6)? Hiện có 3 role cố định: khách, nhân viên, chủ tiệm | ❓ |
| 8.3 | Quản lý khách hàng **(bổ sung)** | Xem, khoá tài khoản | ✅ |
| 8.4 | Cấu hình tiệm **(bổ sung)** | Phí ship theo khu vực, mã QR, thông tin liên hệ, hoá đơn | ✅ |
| 8.5 | Thống kê doanh thu **(bổ sung)** | | ✅ |
| 8.6 | Xem nhật ký thao tác **(bổ sung)** | | ✅ |
| 8.7 | Sao lưu, khôi phục CSDL **(bổ sung)** | Lệnh `php bin/db-backup.php`, `bin/db-restore.php` | ✅ |

---

## III. Gợi ý chia việc vẽ sơ đồ

| Người | Gói | Loại sơ đồ nên vẽ |
|---|---|---|
| TV1 | 1 + 8 (tài khoản, hệ thống) | Use case, activity đăng nhập Google, quên mật khẩu |
| TV2 | 2 (mua hàng) | Use case, activity đặt hàng, **sequence cho ca 2 người tranh món cuối**, sequence thanh toán VietQR / VNPAY |
| TV3 | 3 + 7 (sau mua, CSKH) | Use case, activity đánh giá / xử lý đánh giá |
| TV4 | 4 (đơn, quầy, giao hàng) | Use case, activity xử lý đơn, bán tại quầy, giao hàng |
| TV5 | 5 + 6 (kho, khuyến mãi) | Use case, activity nhập kho / kiểm kho, flash sale |

## IV. Cần thống nhất trước khi vẽ

1. **2.9** "Nút chọn giá" nghĩa là gì?
2. **2.3 / 6.4** "Còn 1 món": sản phẩm chưa có số lượng tồn. Thêm cột tồn cho món, hay tính theo nguyên liệu trong kho?
3. **2.2** Giỏ khách vãng lai: giữ session như hiện tại, hay theo Q1 (CSDL + cookie)?
4. **4.6 / 8.2** Có làm vai trò người giao hàng không? Kết quả quyết định có thêm tác nhân "Người giao hàng" vào sơ đồ hay không.
5. **3.4** Đổi cách đánh giá sang "một lần cho cả đơn" như ghi chú, hay giữ đánh giá từng món?
6. **5.2, 5.6, 7.5** Làm rõ "tag sản phẩm", "cân kho", "xử lý sự cố".

## V. Tóm tắt việc phải code thêm trên `main`

| Ưu tiên | Việc | Use case |
|---|---|---|
| P1 (tiêu chí đồ án) | Cổng VNPAY, mail biên nhận thanh toán, đặt một phần giỏ, cookie giỏ hàng | 2.7, 2.8, 2.4, 2.2 |
| P1 (nhóm yêu cầu) | Đánh giá trong đơn hàng, khách xoá đánh giá, chống tranh món cuối | 3.4, 3.5, 2.3 |
| P2 | Bán tại quầy: tìm tài khoản khách, nhiều đơn cùng lúc | 4.4 |
| P2 | Tặng mã giảm giá cho khách, gửi email CSKH, admin xoá đánh giá | 7.2, 7.3, 7.4 |
| P2 | Flash sale | 6.4 |
| Tuỳ quyết định | Vai trò người giao hàng + COD | 4.6, 8.2 |
