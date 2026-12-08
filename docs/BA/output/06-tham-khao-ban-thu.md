# 06. Tham khảo từ bản thử (không ràng buộc)

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Tham khảo, một số mục Chưa kiểm chứng | Ngày: 2026-12-01

> Ghi chú lưu từ lần rà ngày 01/12/2026; không phải kết quả kiểm tra code ngày 08/12/2026. Các đường dẫn/lớp, số liệu và tình trạng commit bên dưới có thể đã thay đổi. Muốn dùng để phân công hoặc đánh giá bản hiện tại, cần kiểm tra lại mã nguồn và trạng thái Git.

**Có thể bỏ bản thử và làm lại; đừng coi cấu trúc của nó là bắt buộc.**

Đây là nơi DUY NHẤT trong thư mục BA nhắc tới bản thử hiện có trong repo (PHP thuần + MariaDB, nhánh `main`, thời điểm viết còn thay đổi chưa commit). Bản thử là mẫu để tham khảo, có thể có lỗi và chưa có bộ kiểm thử tự động (repo không có thư mục `tests/`). Các ghi chú dưới đây được đọc nhanh từ mã ngày 2026-12-01; muốn chắc chắn hãy đọc lại code.

## 1. Bản thử gồm những mảng nào (tham khảo)

| Mảng | Ghi chú ngắn |
|---|---|
| Tài khoản | Đăng ký, đăng nhập mật khẩu, Google, quên mật khẩu bằng mã 6 số, hồ sơ, sổ địa chỉ |
| Thực đơn | Danh mục phân cấp, tìm kiếm, chi tiết, nhóm lựa chọn có phụ thu |
| Giỏ hàng | Khách: session; thành viên: bảng riêng; gộp khi đăng nhập |
| Đặt hàng | Giao/đến lấy, khu vực + phí, giờ nhận đơn, mã giảm giá, khuyến mãi tự động |
| Thanh toán | COD, ảnh QR tĩnh + xác nhận tay, VietQR + webhook SePay |
| Đơn hàng | Vòng đời 6 trạng thái, huỷ, đặt lại, in hoá đơn |
| Quản trị | Đơn, bán tại quầy, tổng kết sàn, thống kê, sản phẩm, danh mục, mã/khuyến mãi, khách, hạng, nhân viên, cấu hình, kho, banner, tin tức, bình luận, liên hệ, đánh giá, giao diện, nhật ký |
| Khác | Trợ lý trả lời theo từ khoá, đơn gần đây, robots/sitemap, ảnh WebP nhiều cỡ |
| Quy mô | 41 bảng trong `database/schema.sql`; 186 route trong `config/routes.php` (đếm ngày 2026-12-01) |
| Công cụ dòng lệnh | Trong `bin/` và `database/` (huỷ đơn quá hạn, ảnh, đóng gói ảnh, nạp dữ liệu mẫu, tạo chủ tiệm; một số script sao lưu/khôi phục/kiểm tra môi trường còn chưa commit) |

## 2. Lựa chọn thiết kế đáng xem lại (tham khảo)

- Tổ chức theo lớp Controller -> Service -> Repository (SQL chỉ ở Repository), không dùng framework.
- Giỏ không lưu giá; mọi con số tiền do một lớp tính giá duy nhất tạo ra, dùng chung cho xem trước và lúc đặt.
- Tiền là số nguyên VND; số lượng nguyên liệu lưu thập phân 3 chữ số.
- Mã giảm giá được giữ lượt trước khi ghi đơn; hủy đơn trả lượt.
- Giao dịch ngân hàng có khoá duy nhất để không xử lý hai lần.
- Cài đặt cửa hàng và chữ/ảnh giao diện lưu trong cùng một bảng khoá-giá trị.
- Ảnh nội dung nằm ngoài Git, có công cụ đóng gói/giải nén để chia sẻ.

## 3. Bài học (tham khảo, đã đối chiếu code nhưng nên tự kiểm tra)

| Bài học | Nơi thấy trong bản thử |
|---|---|
| Không lưu giá trong giỏ, không nhận giá từ client | Giỏ chỉ lưu mã món, lựa chọn, số lượng, ghi chú; giá tính lại từ CSDL (`CartService`, `PricingService`) |
| Khoá bản ghi theo thứ tự cố định để tránh deadlock khi đặt hàng đồng thời | Chú thích trong `CheckoutService` và `OrderService`: giữ lượt mã trước khi ghi đơn, khoá người dùng trước mã, khoá món theo id tăng dần ở bán tại quầy |
| Bắt lỗi tranh chấp khoá (1213, 1205) và báo khách thử lại | `OrderRepository::isLockConflict`, `CheckoutService::placeOrder` |
| Không đưa ảnh nội dung vào Git | `.gitignore` bỏ `public/uploads/*`; công cụ `bin/media.php` |
| Không nhận SVG tải lên khi chưa lọc (có thể chứa JavaScript) | Quy tắc ảnh logo trong `ThemeRegistry` |
| Kiểm tra loại file theo nội dung, đặt tên file ngẫu nhiên, thư mục tải lên không chạy mã | `ImageStorage`, `public/uploads/.htaccess` |
| Gửi email sau khi trả phản hồi, lỗi email không làm hỏng đơn | `defer()` trong `app/helpers.php`, `CheckoutService::sendConfirmation` |
| Đọc lại quyền người dùng từ CSDL mỗi request quản trị | `AuthMiddleware`, `AdminMiddleware` |
| Webhook từ chối mọi yêu cầu khi chưa cấu hình khoá | `SepayWebhook::isAuthorized` |

## 4. Chỗ cần kiểm chứng thêm hoặc nhóm nên cân nhắc

- Webhook SePay chưa được thử với giao dịch ngân hàng thật; Cloudinary và cấu hình Apache cũng chưa kiểm chứng trên máy chủ thật (Chưa kiểm chứng).
- Chưa có bộ kiểm thử tự động; kiểm thử bằng tay. Cách đã thử đồng thời không được ghi lại trong repo.
- Tài liệu cũ nhắc "đăng nhập mã OTP" nhưng route hiện tại không có đường đó (cần đối chiếu nếu đọc README gốc).
- Các script sao lưu, khôi phục, kiểm tra môi trường, dọn `storage/` trong `bin/` chưa commit ở thời điểm viết và tên file đang thay đổi; chưa thử trên CSDL thật vì MySQL không chạy lúc rà.
- Dữ liệu mẫu khuyến mãi có hạn cố định đến 31/12/2026; script nạp mẫu sản phẩm xoá và nạp lại danh mục, sản phẩm (không chạy trên dữ liệu thật).
- Giá trị `payment_method` và `payments.method` còn mục `vnpay` trong ENUM nhưng không thấy mã xử lý; cần xem là chỗ chừa sẵn hay mã thừa.
- Cấu hình `APP_DEBUG=true` trong file `.env.example`; môi trường thật phải tắt.
- `client_ip()` chỉ đọc `REMOTE_ADDR`; sau proxy/CDN IP sẽ sai (ảnh hưởng giới hạn tần suất, nhật ký).
- Không có luật chuyển HTTP sang HTTPS trong `public/.htaccess`.
