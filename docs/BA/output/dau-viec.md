# Đầu việc

Cập nhật: 08/12/2026 · Bản kế hoạch để nhóm phân công. Chi tiết từng việc: `README.md` chỉ chỗ tra cứu.

Điền tên vào cột **Người làm**, xong thì đổi ☐ thành ☑.

Phạm vi liệt kê: 67 đặc tả · 7 + 7 sơ đồ cấp quy trình · 15 sơ đồ hoạt động · 13 sơ đồ tuần tự · 4 sơ đồ chung. Phần 2 có 45 story cần code còn hiệu lực theo `2-trien-khai.md` mục 3; story đã bỏ không tính vào việc cần làm. Các dấu ☐ là chỗ nhóm cần xác nhận trạng thái, không khẳng định việc chưa được làm.


## Phần 1 — Tài liệu

### QT-1 Tài khoản và truy cập

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-1 | | ☐ |
| Sơ đồ use case SĐUC-QT1 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-1.1 Đăng ký tài khoản | ☐ | ☐ HĐ-1.1 | — | |
| UC-1.2 Đăng nhập bằng mật khẩu | ☐ | ☐ HĐ-1.2 | ☐ TT-1.2 | |
| UC-1.3 Đăng nhập và đăng ký bằng Google | ☐ | ☐ HĐ-1.3 (2 nhánh) | ☐ TT-1.3 | |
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
| UC-2.15 Nhân viên xác nhận giao dịch | ☐ | — | ☐ TT-2.15 | |
| UC-2.14 Xử lý đơn hàng | ☐ | ☐ HĐ-2.14 | ☐ TT-2.14 (hoàn tất đơn: trừ kho, mời đánh giá) | |
| UC-2.17 Phân công người giao | ☐ | — | — | |
| UC-2.18 Nhận và giao đơn | ☐ | ☐ HĐ-2.18 (làn bơi Quầy · Người giao · Hệ thống, có nhánh giao thất bại) | — | |
| UC-2.19 Xử lý đơn giao thất bại | ☐ | ☐ HĐ-2.19 | — | |
| UC-2.20 Bàn giao tiền COD | ☐ | — | ☐ TT-2.20 (chặn bàn giao hai lần cho cùng một đơn) | |
| UC-2.12 Theo dõi trạng thái đơn | ☐ | — | — | |
| UC-2.11 Xem đơn hàng đã mua | ☐ | — | — | |
| UC-2.13 Huỷ đơn, đặt lại đơn cũ | ☐ | — | — | |
| UC-2.16 Hoàn tiền, in hoá đơn | ☐ | — | — | |

### QT-3 Bán tại quầy và kênh sàn

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-3 | | ☐ |
| Sơ đồ use case SĐUC-QT3 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-3.1 Bán tại quầy | ☐ | ☐ HĐ-3.1 | ☐ TT-3.1 (gắn khách → lưu đơn → trừ kho → cộng điểm) | |
| UC-3.2 Nhập tổng kết doanh thu sàn | ☐ | ☐ HĐ-3.2 | — | |
| UC-3.3 Nhận đơn từ sàn tự động | ☐ | ☐ HĐ-3.3 | ☐ TT-3.3 (sàn gửi đơn → xác thực đơn → tạo đơn → báo lại sàn → huỷ / hoàn tất) | |

### QT-4 Sau bán và chăm sóc khách hàng

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-4 | | ☐ |
| Sơ đồ use case SĐUC-QT4 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-4.1 Đánh giá món đã mua | ☐ | ☐ HĐ-4.1 | — | |
| UC-4.2 Sửa, xoá đánh giá (khách tự làm) | ☐ | — | — | |
| UC-4.3 Đổi điểm lấy mã giảm giá | ☐ | ☐ HĐ-4.3 | ☐ TT-4.3 | |
| UC-4.4 Gửi liên hệ | ☐ | — | — | |
| UC-4.5 Xem tin tức, bình luận | ☐ | ☐ HĐ-4.5 | — | |
| UC-4.6 Xử lý liên hệ | ☐ | — | — | |
| UC-4.7 Gửi email CSKH | ☐ | — | — | |
| UC-4.8 Xử lý khách không hài lòng (tặng, nâng cấp mã giảm giá) | ☐ | — | — | |
| UC-4.9 Xử lý đánh giá | ☐ | ☐ HĐ-4.9 | — | |
| UC-4.10 Xử lý sự cố | ☐ | ☐ HĐ-4.10 | — | |
| UC-4.11 Quản lý tin tức và bình luận | ☐ | dùng HĐ-MAU (phía khách xem HĐ-4.5) | dùng TT-MAU | |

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
| UC-5.8 Tạo yêu cầu nhập hàng | ☐ | — | — | |
| UC-5.9 Duyệt yêu cầu thay đổi kho | ☐ | — | — | |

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
| UC-6.5 Quản lý banner và giao diện | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-6.6 Xem trang thông tin | ☐ | — | — | |

### QT-7 Quản trị hệ thống

| Đầu việc | Người làm | Xong |
|---|---|:-:|
| Sơ đồ hoạt động cấp quy trình HĐQT-7 | | ☐ |
| Sơ đồ use case SĐUC-QT7 | | ☐ |

| Use case | Đặc tả | Sơ đồ hoạt động | Sơ đồ tuần tự | Người làm |
|---|:-:|---|---|---|
| UC-7.1 Quản lý nhân viên | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-7.2 Thêm role | ☐ | — | — | |
| UC-7.3 Quản lý khách hàng | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-7.4 Cấu hình tiệm | ☐ | dùng HĐ-MAU | dùng TT-MAU | |
| UC-7.5 Thống kê doanh thu | ☐ | — | — | |
| UC-7.6 Xem nhật ký thao tác | ☐ | — | — | |
| UC-7.7 Sao lưu, khôi phục CSDL | ☐ | — | — | |
| UC-7.8 Cấp và thu hồi khoá API | ☐ | — | — | |
| UC-7.9 Phản hồi dữ liệu qua API | ☐ | — | ☐ TT-7.9 (ứng dụng → kiểm tra Bearer token → phản hồi JSON) | |
| UC-7.10 Xuất dữ liệu ra file CSV | ☐ | — | — | |
| UC-7.11 Xem trang tổng quan quản trị | ☐ | — | — | |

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
| [US-2.9.2] Lọc món theo khoảng giá (tuỳ chọn, D-13) | | ☐ | ☐ |
| [US-2.2.3] Giỏ còn nguyên khi đóng trình duyệt mở lại | | ☐ | ☐ |
| [US-2.4.1] Chỉ đặt một số món trong giỏ | | ☐ | ☐ |
| [US-2.3.3] Khi hai khách cùng đặt món chỉ còn 1 phần thì chỉ một người đặt được | | ☐ | ☐ |
| [US-2.3.5] Khách quét mã QR ở quầy / bàn để tự đặt món "Tại quán" | | ☐ | ☐ |
| [US-2.5.3] Đơn VietQR đã có tiền tự chuyển sang "Đã xác nhận" | | ☐ | ☐ |
| [US-2.7.1] Trả bằng thẻ qua VNPAY | | ☐ | ☐ |
| [US-2.7.2] Thử lại khi thanh toán VNPAY thất bại | | ☐ | ☐ |
| [US-2.8.1] Nhận thư biên nhận kèm hoá đơn khi thanh toán xong | | ☐ | ☐ |
| [US-2.17.1] Phân công đơn giao tận nơi cho một người giao | | ☐ | ☐ |
| [US-2.17.2] Xem đơn của mình và báo đã giao hoặc giao thất bại | | ☐ | ☐ |
| [US-2.17.3] Xác nhận đã nhận tiền COD người giao nộp về | | ☐ | ☐ |

### QT-3 Bán tại quầy và kênh sàn

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-3.1.3] Gắn tài khoản khách để tích điểm | | ☐ | ☐ |
| [US-3.1.4] Mở nhiều đơn cùng lúc | | ☐ | ☐ |

### QT-4 Sau bán và chăm sóc khách hàng

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-4.1.2] Đánh giá một lần cho cả đơn ngay trong trang đơn | | ☐ | ☐ |
| [US-4.1.3] Dữ liệu đánh giá cũ (từng món) được chuyển sang cấu trúc mới | | ☐ | ☐ |
| [US-4.1.4] Trang món chỉ dẫn tôi sang trang đơn | | ☐ | ☐ |
| [US-4.1.5] Hệ thống tự duyệt đánh giá theo số sao và từ cấm (D-23) | | ☐ | ☐ |
| [US-4.2.1] Tự xoá đánh giá 1–2 sao trong 7 ngày | | ☐ | ☐ |
| [US-4.2.2] Biết đánh giá nào do khách tự xoá | | ☐ | ☐ |
| [US-4.5.3] Xoá bình luận của mình | | ☐ | ☐ |
| [US-4.7.1] Trả lời khách bằng email ngay trong trang liên hệ | | ☐ | ☐ |
| [US-4.7.2] Xem lịch sử thư đã gửi cho một khách | | ☐ | ☐ |
| [US-4.8.1] Tặng riêng một khách mã giảm giá vào ví | | ☐ | ☐ |
| [US-4.8.2] Nhận email báo có mã quà | | ☐ | ☐ |
| [US-4.9.2] Ghi lại kết quả liên hệ khách về một đánh giá xấu | | ☐ | ☐ |
| ~~[US-4.9.3] Xoá đánh giá khi khách đã đồng ý~~ (bỏ, D-39) | | — | — |
| [US-4.9.4] Nhận quà khi đánh giá lại đạt từ 3 sao sau khi tiệm xử lý | | ☐ | ☐ |
| [US-4.10.1] Ghi nhận sự cố gắn với một đơn | | ☐ | ☐ |
| [US-4.10.2] Thấy ngay tiền khách chuyển cho đơn đã huỷ | | ☐ | ☐ |
| [US-4.10.3] Chặn COD với khách bom hàng nhiều lần | | ☐ | ☐ |
| [US-4.11.3] Bình luận mới phải chờ duyệt mới hiện | | ☐ | ☐ |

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
| [US-6.5.3] Đặt thời gian bắt đầu/kết thúc cho banner | | ☐ | ☐ |

### QT-7 Quản trị hệ thống

| Story | Người làm | Code | Kiểm thử |
|---|---|:-:|:-:|
| [US-7.1.5] Nâng một khách đã có tài khoản thành nhân viên | | ☐ | ☐ |
| [US-7.2.2] Có vai trò "Người giao hàng" chỉ thấy đơn được giao cho mình | | ☐ | ☐ |
| [US-7.4.5] Chọn cách tính quà đánh giá lại | | ☐ | ☐ |
| [US-7.5.3] Thấy số khách mới đăng ký trong kỳ | | ☐ | ☐ |
| [US-7.7.3] Bấm nút sao lưu và tải file về trong trang quản trị | | ☐ | ☐ |
| [US-7.7.4] Bản sao lưu có cả ảnh món và banner | | ☐ | ☐ |
