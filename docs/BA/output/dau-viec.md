# Đầu việc

Cập nhật: 01/12/2026 · Bản kế hoạch. Chi tiết từng việc: `README.md` chỉ chỗ tra cứu.

Điền tên vào cột **Người làm**, xong thì đổi ☐ thành ☑.

Tổng: 67 đặc tả · 7 + 7 sơ đồ cấp quy trình · 15 sơ đồ hoạt động · 13 sơ đồ tuần tự · 4 sơ đồ chung · 42 story cần code.


## Phần 1 — Tài liệu

### QT-1 Tài khoản và truy cập

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-1 | | ☐ |
| Sơ đồ use case SĐUC-QT1 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-1.1 Đăng ký tài khoản | ☐ | ☐ HĐ-1.1 | — | |
| UC-1.2 Đăng nhập bằng mật khẩu | ☐ | — | ☐ TT-1.2 | |
| UC-1.3 Đăng nhập và đăng ký bằng Google | ☐ | — | ☐ TT-1.3 | |
| UC-1.4 Quên mật khẩu | ☐ | ☐ HĐ-1.4 | — | |
| UC-1.6 Quản lý hồ sơ, đổi mật khẩu | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-1.5 Quản lý sổ địa chỉ | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-1.7 Đăng xuất | ☐ | — | — | |

### QT-2 Bán hàng online

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-2 | | ☐ |
| Sơ đồ use case SĐUC-QT2 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-2.1 Xem và tìm món | ☐ | — | — | |
| UC-2.10 Hỏi trợ lý gợi ý món | ☐ | — | — | |
| UC-2.9 Chọn tuỳ chọn / giá trên món | ☐ | — | — | |
| UC-2.2 Quản lý giỏ hàng | ☐ | ☐ HĐ-2.2 | — | |
| UC-2.4 Đặt một phần giỏ hàng | ☐ | — | — | |
| UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao) | ☐ | ☐ HĐ-2.3 | ☐ TT-2.3<br>☐ TT-2.3b (2 người cùng đặt món cuối) | |
| UC-2.6 Thanh toán COD | ☐ | — | — | |
| UC-2.5 Thanh toán chuyển khoản VietQR (gồm hết hạn thanh toán) | ☐ | ☐ HĐ-2.5 | ☐ TT-2.5 | |
| UC-2.7 Thanh toán qua cổng VNPAY | ☐ | — | ☐ TT-2.7 | |
| UC-2.8 Nhận mail xác nhận đã thanh toán | ☐ | — | — | |
| UC-4.2 Nhân viên xác nhận giao dịch | ☐ | — | ☐ TT-4.2 | |
| UC-4.1 Xử lý đơn hàng | ☐ | ☐ HĐ-4.1 | ☐ TT-4.1 (hoàn tất đơn: trừ kho, cộng điểm) | |
| UC-4.6 Phân công người giao | ☐ | — | — | |
| UC-4.7 Nhận và giao đơn | ☐ | ☐ HĐ-4.7 (làn bơi Quầy · Người giao · Hệ thống, có nhánh giao thất bại) | — | |
| UC-4.8 Xử lý đơn giao thất bại | ☐ | — | — | |
| UC-4.9 Bàn giao tiền COD | ☐ | — | ☐ TT-4.9 (chặn bàn giao hai lần cho cùng một đơn) | |
| UC-3.2 Theo dõi trạng thái đơn | ☐ | — | — | |
| UC-2.11 Nhận thông báo trạng thái đơn | ☐ | — | — | |
| UC-3.1 Xem đơn hàng đã mua | ☐ | — | — | |
| UC-3.3 Huỷ đơn, đặt lại đơn cũ | ☐ | — | — | |
| UC-4.3 Hoàn tiền, in hoá đơn | ☐ | — | — | |

### QT-3 Bán tại quầy và kênh sàn

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-3 | | ☐ |
| Sơ đồ use case SĐUC-QT3 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-4.4 Bán tại quầy | ☐ | ☐ HĐ-4.4 | — | |
| UC-4.5 Nhập tổng kết doanh thu sàn | ☐ | — | — | |
| UC-4.10 Nhận đơn từ sàn tự động | ☐ | — | ☐ TT-4.10 (sàn gửi đơn → kiểm chữ ký → tạo đơn → báo lại sàn) | |

### QT-4 Sau bán và chăm sóc khách hàng

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-4 | | ☐ |
| Sơ đồ use case SĐUC-QT4 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-3.4 Đánh giá món đã mua | ☐ | ☐ HĐ-3.4 | — | |
| UC-3.5 Xoá đánh giá (khách tự xoá) | ☐ | — | — | |
| UC-3.6 Đổi điểm lấy mã giảm giá | ☐ | ☐ HĐ-3.6 | ☐ TT-3.6 | |
| UC-3.7 Gửi liên hệ | ☐ | — | — | |
| UC-3.8 Xem tin tức, bình luận | ☐ | — | — | |
| UC-7.1 Xử lý liên hệ | ☐ | — | — | |
| UC-7.2 Gửi email CSKH | ☐ | — | — | |
| UC-7.3 Xử lý khách không hài lòng (tặng mã giảm giá) | ☐ | — | — | |
| UC-7.4 Xử lý đánh giá | ☐ | ☐ HĐ-7.4 | — | |
| UC-7.5 Xử lý sự cố | ☐ | ☐ HĐ-7.5 | — | |

### QT-5 Vận hành kho và sản phẩm

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-5 | | ☐ |
| Sơ đồ use case SĐUC-QT5 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-5.3 Quản lý danh mục | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-5.1 Quản lý sản phẩm | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-5.7 Nhập bảng giá từ file CSV | ☐ | — | — | |
| UC-5.2 Sửa tag gắn trên mỗi sản phẩm | ☐ | — | — | |
| UC-5.4 Quản lý nhà cung cấp, nguyên liệu, định mức món | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-5.5 Lập phiếu nhập hàng | ☐ | ☐ HĐ-5.5 | — | |
| UC-5.6 Lập phiếu kiểm kho (cân kho) | ☐ | ☐ HĐ-5.6 | — | |

### QT-6 Khuyến mãi và nội dung

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-6 | | ☐ |
| Sơ đồ use case SĐUC-QT6 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-6.1 Kịch bản khuyến mãi | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-6.2 Quản lý mã giảm giá | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-6.3 Quản lý hạng thành viên | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-6.4 Module flash sale | ☐ | ☐ HĐ-6.4 | ☐ TT-6.4 (giữ suất flash sale) | |
| UC-6.5 Tạo tin tức và duyệt bình luận | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-6.6 Quản lý banner và giao diện | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-6.7 Chia sẻ món lên Facebook | ☐ | — | — | |
| UC-6.8 Xem trang thông tin | ☐ | — | — | |

### QT-7 Quản trị hệ thống

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-7 | | ☐ |
| Sơ đồ use case SĐUC-QT7 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-8.1 Quản lý nhân viên | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-8.2 Thêm role | ☐ | — | — | |
| UC-8.3 Quản lý khách hàng | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-8.4 Cấu hình tiệm | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-8.5 Thống kê doanh thu | ☐ | — | — | |
| UC-8.6 Xem nhật ký thao tác | ☐ | — | — | |
| UC-8.7 Sao lưu, khôi phục CSDL | ☐ | — | — | |
| UC-8.8 Cấp và thu hồi khoá API | ☐ | — | — | |
| UC-8.9 Tra cứu dữ liệu qua Web API | ☐ | — | ☐ TT-8.9 (ứng dụng → kiểm tra Bearer token → trả JSON) | |
| UC-8.10 Xuất dữ liệu ra file CSV | ☐ | — | — | |
| UC-8.11 Xem trang tổng quan quản trị | ☐ | — | — | |

### Sơ đồ chung

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động mẫu HĐ-MAU (thêm / sửa / xoá) | | ☐ |
| Sơ đồ tuần tự mẫu TT-MAU (thêm / sửa / xoá) | | ☐ |
| Sơ đồ trạng thái đơn hàng (có Giao thất bại) | | ☐ |
| Sơ đồ trạng thái thanh toán | | ☐ |

## Phần 2 — Triển khai (story cần code)

Story đã có trong code không liệt kê ở đây; chúng chỉ cần chạy ca kiểm thử.

### QT-2 Bán hàng online

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-2.9.2] <chức năng "chọn giá" theo cách hiểu nhóm chốt> | | ☐ | ☐ |
| [US-2.2.3] Giỏ còn nguyên khi đóng trình duyệt mở lại | | ☐ | ☐ |
| [US-2.4.1] Chỉ đặt một số món trong giỏ | | ☐ | ☐ |
| [US-2.3.3] Khi hai khách cùng đặt món chỉ còn 1 phần thì chỉ một người đặt được | | ☐ | ☐ |
| [US-2.5.3] Đơn VietQR đã có tiền tự chuyển sang "Đã xác nhận" | | ☐ | ☐ |
| [US-2.7.1] Trả bằng thẻ qua VNPAY | | ☐ | ☐ |
| [US-2.7.2] Thử lại khi thanh toán VNPAY thất bại | | ☐ | ☐ |
| [US-2.8.1] Nhận thư biên nhận kèm hoá đơn khi thanh toán xong | | ☐ | ☐ |
| [US-4.6.1] Phân công đơn giao tận nơi cho một người giao | | ☐ | ☐ |
| [US-4.6.2] Xem đơn của mình và báo đã giao hoặc giao thất bại | | ☐ | ☐ |
| [US-4.6.3] Xác nhận đã nhận tiền COD người giao nộp về | | ☐ | ☐ |

### QT-3 Bán tại quầy và kênh sàn

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-4.4.3] Tìm khách theo số điện thoại | | ☐ | ☐ |
| [US-4.4.4] Mở nhiều đơn cùng lúc | | ☐ | ☐ |

### QT-4 Sau bán và chăm sóc khách hàng

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-3.4.2] Đánh giá một lần cho cả đơn ngay trong trang đơn | | ☐ | ☐ |
| [US-3.4.3] Dữ liệu đánh giá cũ (từng món) được chuyển sang cấu trúc mới | | ☐ | ☐ |
| [US-3.4.4] Trang món chỉ dẫn tôi sang trang đơn | | ☐ | ☐ |
| [US-3.5.1] Tự xoá đánh giá của mình | | ☐ | ☐ |
| [US-3.5.2] Biết đánh giá nào do khách tự xoá | | ☐ | ☐ |
| [US-3.8.3] Xoá bình luận của mình | | ☐ | ☐ |
| [US-7.2.1] Trả lời khách bằng email ngay trong trang liên hệ | | ☐ | ☐ |
| [US-7.2.2] Xem lịch sử thư đã gửi cho một khách | | ☐ | ☐ |
| [US-7.3.1] Tặng riêng một khách mã giảm giá vào ví | | ☐ | ☐ |
| [US-7.3.2] Nhận email báo có mã quà | | ☐ | ☐ |
| [US-7.4.2] Ghi lại kết quả liên hệ khách về một đánh giá xấu | | ☐ | ☐ |
| [US-7.4.3] Xoá đánh giá khi khách đã đồng ý | | ☐ | ☐ |
| [US-7.5.1] Ghi nhận sự cố gắn với một đơn | | ☐ | ☐ |
| [US-7.5.2] Thấy ngay tiền khách chuyển cho đơn đã huỷ | | ☐ | ☐ |
| [US-7.5.3] Chặn COD với khách bom hàng nhiều lần | | ☐ | ☐ |

### QT-5 Vận hành kho và sản phẩm

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-5.2.1] Gắn nhãn "Bán chạy"/"Mới" cho món | | ☐ | ☐ |
| [US-5.2.2] Lọc món theo tag (ví dụ "Cay", "Chay") | | ☐ | ☐ |
| [US-5.6.2] Báo cáo xuất–nhập–tồn theo kỳ | | ☐ | ☐ |

### QT-6 Khuyến mãi và nội dung

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-6.3.2] Được cảnh báo khi đổi mức hạng làm khách bị xuống hạng | | ☐ | ☐ |
| [US-6.4.1] Tạo đợt flash sale với giá đặc biệt, số suất và khung giờ | | ☐ | ☐ |
| [US-6.4.2] Mua món giá flash trong khung giờ và thấy số suất còn lại | | ☐ | ☐ |
| [US-6.4.3] Hệ thống không bao giờ bán vượt số suất khi nhiều người đặt cùng lúc | | ☐ | ☐ |
| [US-6.5.3] Bình luận mới phải chờ duyệt mới hiện | | ☐ | ☐ |
| [US-6.6.3] Đặt thời gian bắt đầu/kết thúc cho banner | | ☐ | ☐ |

### QT-7 Quản trị hệ thống

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-8.1.5] Nâng một khách đã có tài khoản thành nhân viên | | ☐ | ☐ |
| [US-8.2.2] Có vai trò "Nhân viên giao hàng" chỉ thấy đơn được giao cho mình | | ☐ | ☐ |
| [US-8.5.3] Thấy số khách mới đăng ký trong kỳ | | ☐ | ☐ |
| [US-8.7.3] Bấm nút sao lưu và tải file về trong trang quản trị | | ☐ | ☐ |
| [US-8.7.4] Bản sao lưu có cả ảnh món và banner | | ☐ | ☐ |
