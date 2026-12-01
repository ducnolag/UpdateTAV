# Danh mục sơ đồ phải vẽ

Cập nhật: 01/12/2026 · Sinh từ cột "Yêu cầu tài liệu" trong `../2-quy-trinh-use-case/bang-use-case.md`.

Tổng: 7 hoạt động cấp quy trình · 7 sơ đồ use case · 16 hoạt động · 11 tuần tự · 2 trạng thái = **43 sơ đồ**.

Lưu file vào đúng thư mục con, tên file bắt đầu bằng mã sơ đồ, ví dụ `3-hoat-dong/HD-2.3-dat-hang.drawio` (+ bản `.png` để chèn báo cáo).

## Quy ước chung

- Dùng chung một công cụ cho cả nhóm (draw.io, hoặc PlantUML / Mermaid để sửa bằng chữ và lưu trong git).
- Sơ đồ hoạt động: dùng làn bơi (swimlane) theo tác nhân và "Hệ thống"; mỗi nhánh rẽ lấy từ mục "Trường hợp đặc biệt" của use case.
- Sơ đồ tuần tự: đối tượng theo kiến trúc `Tác nhân → Giao diện → Controller → Service → Repository → CSDL`, hệ thống ngoài vẽ bên phải.
- Xong một sơ đồ: khớp bảng use case, đủ nhánh lỗi chính, một thành viên khác đã xem, đã xuất PNG; đánh ☑ ở bảng use case.

| Mã | Loại | Nội dung | Thư mục | Người vẽ | Trạng thái |
|---|---|---|---|---|---|
| HĐQT-1 | Hoạt động cấp quy trình | QT-1 Tài khoản và truy cập | `1-hoat-dong-quy-trinh/` | | ☐ |
| HĐQT-2 | Hoạt động cấp quy trình | QT-2 Bán hàng online | `1-hoat-dong-quy-trinh/` | | ☐ |
| HĐQT-3 | Hoạt động cấp quy trình | QT-3 Bán tại quầy và kênh sàn | `1-hoat-dong-quy-trinh/` | | ☐ |
| HĐQT-4 | Hoạt động cấp quy trình | QT-4 Sau bán và chăm sóc khách hàng | `1-hoat-dong-quy-trinh/` | | ☐ |
| HĐQT-5 | Hoạt động cấp quy trình | QT-5 Vận hành kho và sản phẩm | `1-hoat-dong-quy-trinh/` | | ☐ |
| HĐQT-6 | Hoạt động cấp quy trình | QT-6 Khuyến mãi và nội dung | `1-hoat-dong-quy-trinh/` | | ☐ |
| HĐQT-7 | Hoạt động cấp quy trình | QT-7 Quản trị hệ thống | `1-hoat-dong-quy-trinh/` | | ☐ |
| SĐUC-QT1 | Use case | QT-1 Tài khoản và truy cập | `2-use-case/` | | ☐ |
| SĐUC-QT2 | Use case | QT-2 Bán hàng online | `2-use-case/` | | ☐ |
| SĐUC-QT3 | Use case | QT-3 Bán tại quầy và kênh sàn | `2-use-case/` | | ☐ |
| SĐUC-QT4 | Use case | QT-4 Sau bán và chăm sóc khách hàng | `2-use-case/` | | ☐ |
| SĐUC-QT5 | Use case | QT-5 Vận hành kho và sản phẩm | `2-use-case/` | | ☐ |
| SĐUC-QT6 | Use case | QT-6 Khuyến mãi và nội dung | `2-use-case/` | | ☐ |
| SĐUC-QT7 | Use case | QT-7 Quản trị hệ thống | `2-use-case/` | | ☐ |
| HĐ-MAU | Hoạt động (mẫu) | Thêm / sửa / xoá dữ liệu chung | `3-hoat-dong/` | | ☐ |
| HĐ-1.1 | Hoạt động | UC-1.1 Đăng ký tài khoản | `3-hoat-dong/` | | ☐ |
| HĐ-1.4 | Hoạt động | UC-1.4 Quên mật khẩu | `3-hoat-dong/` | | ☐ |
| HĐ-2.2 | Hoạt động | UC-2.2 Quản lý giỏ hàng | `3-hoat-dong/` | | ☐ |
| HĐ-2.3 | Hoạt động | UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao) | `3-hoat-dong/` | | ☐ |
| HĐ-2.5 | Hoạt động | UC-2.5 Thanh toán chuyển khoản VietQR (gồm hết hạn thanh toán) | `3-hoat-dong/` | | ☐ |
| HĐ-3.4 | Hoạt động | UC-3.4 Đánh giá món đã mua | `3-hoat-dong/` | | ☐ |
| HĐ-3.6 | Hoạt động | UC-3.6 Đổi điểm lấy mã giảm giá | `3-hoat-dong/` | | ☐ |
| HĐ-4.1 | Hoạt động | UC-4.1 Xử lý đơn hàng | `3-hoat-dong/` | | ☐ |
| HĐ-4.4 | Hoạt động | UC-4.4 Bán tại quầy | `3-hoat-dong/` | | ☐ |
| HĐ-4.6 | Hoạt động | UC-4.6 Giao hàng | `3-hoat-dong/` | | ☐ |
| HĐ-5.5 | Hoạt động | UC-5.5 Lập phiếu nhập hàng | `3-hoat-dong/` | | ☐ |
| HĐ-5.6 | Hoạt động | UC-5.6 Lập phiếu kiểm kho (cân kho) | `3-hoat-dong/` | | ☐ |
| HĐ-6.4 | Hoạt động | UC-6.4 Module flash sale | `3-hoat-dong/` | | ☐ |
| HĐ-7.4 | Hoạt động | UC-7.4 Xử lý đánh giá | `3-hoat-dong/` | | ☐ |
| HĐ-7.5 | Hoạt động | UC-7.5 Xử lý sự cố | `3-hoat-dong/` | | ☐ |
| TT-MAU | Tuần tự (mẫu) | Thêm / sửa / xoá dữ liệu chung | `4-tuan-tu/` | | ☐ |
| TT-1.2 | Tuần tự | UC-1.2 Đăng nhập bằng mật khẩu | `4-tuan-tu/` | | ☐ |
| TT-1.3 | Tuần tự | UC-1.3 Đăng nhập và đăng ký bằng Google | `4-tuan-tu/` | | ☐ |
| TT-2.3 | Tuần tự | UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao) | `4-tuan-tu/` | | ☐ |
| TT-2.3b | Tuần tự | UC-2.3 Đặt hàng (gồm áp mã giảm giá, tính tiền và phí giao) — 2 người cùng đặt món cuối | `4-tuan-tu/` | | ☐ |
| TT-2.5 | Tuần tự | UC-2.5 Thanh toán chuyển khoản VietQR (gồm hết hạn thanh toán) | `4-tuan-tu/` | | ☐ |
| TT-2.7 | Tuần tự | UC-2.7 Thanh toán qua cổng VNPAY | `4-tuan-tu/` | | ☐ |
| TT-3.6 | Tuần tự | UC-3.6 Đổi điểm lấy mã giảm giá | `4-tuan-tu/` | | ☐ |
| TT-4.1 | Tuần tự | UC-4.1 Xử lý đơn hàng — hoàn tất đơn: trừ kho, cộng điểm | `4-tuan-tu/` | | ☐ |
| TT-4.2 | Tuần tự | UC-4.2 Nhân viên xác nhận giao dịch | `4-tuan-tu/` | | ☐ |
| TT-6.4 | Tuần tự | UC-6.4 Module flash sale — giữ suất flash sale | `4-tuan-tu/` | | ☐ |
| TTH-DON | Trạng thái | Vòng đời đơn hàng (bản nháp: `../2-quy-trinh-use-case/00-tong-quan.md` mục 7) | `5-trang-thai/` | | ☐ |
| TTH-TT | Trạng thái | Vòng đời thanh toán | `5-trang-thai/` | | ☐ |
