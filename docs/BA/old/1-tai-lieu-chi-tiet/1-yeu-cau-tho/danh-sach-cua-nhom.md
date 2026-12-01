# Bước 1 — Yêu cầu thô của nhóm

Cập nhật: 01/12/2026 · Chép nguyên văn danh sách nhóm đưa ra, chỉ sửa lỗi gõ rõ ràng. Không chỉnh nội dung ở đây; mọi phân tích làm ở bước 2.

## 1. Use case cần làm

- Đăng ký tài khoản
- Đăng nhập bằng mật khẩu
- Đăng nhập và đăng ký bằng Google
- Quên mật khẩu
- Quản lý sổ địa chỉ
- Quản lý giỏ hàng
- Đặt hàng
- Thanh toán chuyển khoản
- Đánh giá món đã mua
- Đổi điểm lấy mã giảm giá
- Xử lý đơn hàng
- Lập phiếu nhập hàng
- Lập phiếu kiểm kho
- Quản lý sản phẩm
- Nhập tổng kết doanh thu sàn
- Gửi liên hệ

## 2. Yêu cầu chi tiết và ý tưởng

- Lúc đặt hàng kiểm tra có sổ địa chỉ không, giống TikTok Shop, Shopee chọn địa chỉ
- Nghiên cứu quản lý giỏ hàng với khách vãng lai
- Hàng ở giỏ hàng, khi bấm đặt hàng phải kiểm tra lại cơ chế hết hàng chưa
- Thanh toán VietQR, thanh toán COD
- Quản lý đơn hàng, đơn hàng đã mua mới cho đánh giá, xem những đơn hàng đã mua trong hồ sơ
- Đánh giá ở trong đơn hàng, đặt hàng mới được cho đánh giá, đánh giá 1 lần xong tự chia tag trong các trang sản phẩm (ví dụ đặt cả mì trộn mì cay hiện đánh giá ở cả mì trộn lẫn mì cay)
- Chức năng thêm role
- Thêm quản lý nhân viên
- Cân kho
- Kịch bản khuyến mãi, tạo tin
- Xử lý khi còn 1 món và 2 người cùng bấm 1 lúc
- Sửa lại tag chức năng gắn trên mỗi sản phẩm
- Module flash sale
- Nút bấm chọn giá trên website hệ thống xử lý
- Xử lý khách không hài lòng, tạo mã giảm giá cho khách hỗ trợ lần sau
- Xử lý đánh giá, liên hệ hỗ trợ với khách hàng trước xem khách có thể xoá đánh giá không, admin xoá đánh giá hoặc khách có thể xoá
- Nghiên cứu role giao hàng của quán (tham khảo Jollibee, KFC), API Grab, Shopee thì tài xế tự đến lấy
- Gửi email CSKH
- Nhân viên xác nhận giao dịch
- Bán tại quầy thì kiểm tra xem có tài khoản chưa
- Cho tạo nhiều đơn tại bán tại quầy
- Xử lý sự cố

## 3. Nguồn yêu cầu khác

| Nguồn | Nội dung |
|---|---|
| `tieu-chi-do-an.md` (cùng thư mục) | Backlog tiêu chí đồ án A–H: thanh toán, bảo mật, kiến trúc, đặt hàng, kỹ thuật lập trình, đối chiếu môn học, ghi chú BTL |
| `../../../input/Ghi_chu_chi_tiet_huong_dan_BTL_Do_an_nhanh.docx` | Ghi chú hướng dẫn BTL |
| `../../../input/Huong dan trinh bay bao cao.docx` | Hướng dẫn trình bày báo cáo |
| `../../../input/BaoCao-LapTrinhWeb.docx` | Bản báo cáo đang viết |
| `docs/BA/` (trong repo) | Bộ BA đề xuất: luồng F-xx, quy tắc R-xx, câu hỏi Q-xx |
