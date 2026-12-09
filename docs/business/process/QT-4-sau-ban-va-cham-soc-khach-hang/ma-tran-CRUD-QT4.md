# Ma trận CRUD QT-4 Sau bán và chăm sóc khách hàng

Ma trận phân tích **đề xuất** theo use case trong `docs/md/luong-nghiep-vu.md`, không phải SQL đã kiểm chứng. Tên có `*` là thực thể chưa có bảng trong `database/schema.sql`.

| Thực thể / Use case | UC-4.1 | UC-4.2 | UC-4.3 | UC-4.4 | UC-4.5 | UC-4.6 | UC-4.7 | UC-4.8 | UC-4.9 | UC-4.10 | UC-4.11 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| users | R | R | R | R | R |  |  | R | R, U | R | R, U |
| orders | R | R | R |  |  |  |  | R | R | R |  |
| order_items | R | R |  |  |  |  |  |  | R | R |  |
| order_reviews* | C, R | R, U, D | R |  |  |  | R |  | R, U |  |  |
| reviews | C | C, R, D |  |  |  |  |  |  | C, R, D |  |  |
| order_review_history* | C | C |  |  |  |  |  |  | C, R |  |  |
| point_transactions | C |  | C, R |  |  |  |  |  | C | C |  |
| coupons |  |  | R |  |  |  |  | R | R | R |  |
| user_coupons |  |  | C |  |  |  |  | C, U | C, U | C |  |
| coupon_gifts* |  | R, U | R |  |  |  |  | C, R, U | R |  |  |
| contacts |  |  |  | C |  | R, U, D | R, U |  |  |  |  |
| customer_emails* |  |  |  |  |  | R | C, R, U | C | C | C, R |  |
| posts |  |  |  |  | R |  |  |  |  |  | C, R, U, D |
| post_comments |  |  |  |  | C, R, U, D |  |  |  |  |  | R, U |
| post_comment_replies* |  |  |  |  | R, D |  |  |  |  |  | C, R, U, D |
| post_comment_history* |  |  |  |  | C |  |  |  |  |  | C, R |
| incidents* |  |  |  |  |  | C | R | R | R | C, R, U |  |
| incident_events* |  |  |  |  |  |  |  |  |  | C, R |  |
| hoan_tien* |  |  |  |  |  |  |  |  |  | C, R, U |  |
| payments |  |  |  |  |  |  |  |  |  | R |  |
| bank_transactions |  |  |  |  |  |  |  |  |  | R |  |
| activity_logs |  |  |  |  |  |  |  |  | C |  |  |

**C** tạo · **R** đọc · **U** sửa · **D** xoá. Ô trống: không xác định thao tác trực tiếp. D là xoá theo nghĩa nghiệp vụ; xoá mềm hay cứng cần được quyết định khi thiết kế dữ liệu.
Tên bảng không có `*` lấy từ schema prototype, không có nghĩa là UC tương ứng đã được triển khai. Cần đối chiếu lại sơ đồ tuần tự và CSDL trước khi sử dụng để lập trình.

`hoan_tien*` (tên cũ ở ma trận QT-4: `support_refunds*`) là sổ hoàn tiền chung của UC-4.10 và UC-2.16 theo D-86, không phải hai sổ riêng.

Đối chiếu mã (D-93): tên thực thể đề xuất trước đây được thay bằng tên bảng đã tạo ở `database/migrations/500`–`514` (chưa có trong `database/schema.sql`): `review_history*` → `order_review_history*`; `email_history*` → `customer_emails*`; `support_tickets*` → `incidents*` kèm `incident_events*` (diễn biến ticket); bỏ `comment_restrictions*` vì khoá quyền bình luận là cột của `users` (UC-4.11 sửa `users`). Đánh giá của đơn lưu ở `order_reviews*` (mỗi đơn một dòng, xoá là xoá mềm); `reviews` là bản chiếu của đánh giá đang hiện xuống từng món, được tạo lại hoặc gỡ mỗi khi đánh giá hiện / ẩn / sửa / xoá. Thêm `coupon_gifts*` (sổ tặng, nâng cấp mã và quà giữ chờ đánh giá lại), `post_comment_replies*` (câu trả lời của tiệm), `post_comment_history*` (dấu vết sửa, xoá, ẩn bình luận). Thư xác nhận đã nhận liên hệ của UC-4.4 đi qua hàng chờ gửi thư chung, không ghi `customer_emails*`. Ticket "Lệch tiền COD người giao nộp" do hệ thống tự mở từ UC-2.20 được tính vào ô UC-4.10 của `incidents*`.
