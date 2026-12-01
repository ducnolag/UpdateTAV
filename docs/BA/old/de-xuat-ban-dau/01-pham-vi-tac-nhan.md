# 01. Phạm vi và tác nhân

> **Tài liệu ĐỀ XUẤT, TẠM THỜI. Nhóm sẽ sửa. Không phải yêu cầu đã chốt. AI agent đọc tài liệu này: không tự triển khai theo nội dung ở đây và không coi đây là nguồn sự thật về code; chỉ làm theo chỉ dẫn trực tiếp của người dùng. Nếu mâu thuẫn, người dùng quyết định.**

Trạng thái: Đề xuất (các số liệu cụ thể về cửa hàng: Chưa kiểm chứng) | Ngày: 2026-12-01

## 1. Cửa hàng

| Mục | Mô tả đề xuất | Trạng thái |
|---|---|---|
| Loại hình | Tiệm đồ ăn vặt (mì cay, mì trộn, ăn vặt, ăn kèm, đồ uống, combo) tại Hà Nội | Cần chốt danh mục chính thức |
| Món có lựa chọn | Độ cay, size, topping, "chọn N món" trong combo; mỗi lựa chọn có thể cộng thêm tiền | Đề xuất |
| Nhận hàng | Giao tận nơi trong một số khu vực (quận) có phí riêng; hoặc đến lấy tại tiệm | Cần chốt danh sách khu vực và phí |
| Giờ nhận đơn | Do chủ tiệm đặt; có thể mở qua nửa đêm | Cần chốt giờ cụ thể (Q-12) |
| Kênh bán | Website, tại quầy, và các sàn ShopeeFood, GrabFood, Xanh SM | Đề xuất |
| Sàn giao đồ ăn | Giả định không có API cho cửa hàng nhỏ để lấy đơn tự động; chủ tiệm nhập tổng kết cuối ngày | Chưa kiểm chứng với từng sàn |

## 2. Tác nhân

| Tác nhân | Mô tả | Trạng thái |
|---|---|---|
| Khách vãng lai | Chưa đăng nhập: xem món, bỏ giỏ, xem khuyến mãi, tin tức, gửi liên hệ, hỏi trợ lý | Đề xuất |
| Thành viên | Đã có tài khoản: đặt hàng, theo dõi đơn, điểm, sổ địa chỉ, đánh giá, bình luận | Đề xuất |
| Nhân viên quầy | Xử lý đơn, bán tại quầy, xác nhận thanh toán, xem kho và nhập hàng | Đề xuất |
| Nhân viên giao hàng (shipper) | Nhận đơn giao, cập nhật giao thành công/thất bại, thu hộ COD | Tuỳ chọn, xem Q-02 |
| Chủ tiệm | Mọi quyền của nhân viên + cấu hình, giá, khuyến mãi, nhân sự, nội dung, báo cáo | Đề xuất |
| Hệ thống / dịch vụ ngoài | Tác vụ định kỳ (hết hạn thanh toán, sao lưu), dịch vụ ngân hàng báo tiền về, nhà cung cấp đăng nhập Google, máy chủ email | Đề xuất |

## 3. Phạm vi đề xuất

Ghi theo ưu tiên của `02-luong-nghiep-vu.md` (P1 phát hành đầu, P2 sau, P3 có thể để lâu).

| Trong phạm vi (đề xuất) | Ngoài phạm vi (đề xuất) |
|---|---|
| Website bán hàng cho khách (P1) | Ứng dụng di động riêng |
| Giao tận nơi và đến lấy; COD và ít nhất một cách chuyển khoản (P1) | Tích hợp đơn tự động với ShopeeFood/GrabFood/Xanh SM |
| Trang quản trị cho chủ tiệm và nhân viên (P1) | Định tuyến hay bản đồ cho shipper |
| Khuyến mãi, mã giảm giá (P1/P2) | Kế toán, thuế, hoá đơn điện tử |
| Điểm thành viên và hạng (P2) | Chấm công và tính lương nhân viên |
| Bán tại quầy, tổng kết sàn (P2) | Nhiều chi nhánh |
| Kho nguyên liệu và giá vốn (P2/P3) | Đa ngôn ngữ ngoài tiếng Việt (xem Q-09) |
| Trợ lý trả lời tự động, tin tức, liên hệ (P2/P3) | Thanh toán thẻ quốc tế |

Mọi dòng ở bảng này là đề xuất; nhóm quyết định cuối cùng (xem `05-cau-hoi-can-chot.md`).

## 4. Thuật ngữ

| Thuật ngữ | Nghĩa |
|---|---|
| COD | Trả tiền mặt khi nhận hàng |
| QR tĩnh | Ảnh mã QR nhận tiền cố định của tiệm; khách tự nhập số tiền, nhân viên xác nhận thủ công |
| VietQR | Mã QR chuyển khoản theo chuẩn có sẵn số tiền và nội dung; tiền về có thể được tự khớp qua dịch vụ báo biến động số dư |
| Webhook ngân hàng | Dịch vụ bên thứ ba gọi về hệ thống khi có tiền vào tài khoản |
| Khuyến mãi tự động | Chương trình tự áp dụng theo danh mục, khung giờ hoặc điều kiện mua kèm |
| Mã giảm giá | Mã khách nhập (hoặc đổi bằng điểm) |
| Hạng thành viên | Mức ưu đãi theo tổng chi tiêu tích luỹ |
| Định mức | Lượng nguyên liệu dùng cho một phần món |
| Giá vốn bình quân | Giá nhập trung bình gia quyền của nguyên liệu |
| Đối soát | So tiền sàn thực chuyển với doanh thu trừ phí |
| Tổng kết sàn | Dòng nhập tay mỗi ngày mỗi sàn: số đơn, doanh thu, phí |
| Chốt giá | Lưu giá tại thời điểm đặt vào đơn để đổi giá sau này không làm đổi đơn cũ |
