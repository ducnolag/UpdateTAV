# Ma trận CRUD QT-4 Sau bán và chăm sóc khách hàng

Ma trận phân tích **đề xuất** theo use case trong `docs/md/luong-nghiep-vu.md`, không phải SQL đã kiểm chứng. Tên có `*` là thực thể chưa có bảng trong `database/schema.sql`.

| Thực thể / Use case | UC-4.1 | UC-4.2 | UC-4.3 | UC-4.4 | UC-4.5 | UC-4.6 | UC-4.7 | UC-4.8 | UC-4.9 | UC-4.10 | UC-4.11 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| users | R | R | R | R | R |  |  | R | R, U | R | R |
| orders | R | R | R |  |  |  |  | R | R | R |  |
| order_items | R | R |  |  |  |  |  |  | R | R |  |
| reviews | C | R, U, D |  |  |  |  |  |  | R, U |  |  |
| review_history* |  | C |  |  |  |  |  |  | R |  |  |
| point_transactions | C |  | C, R |  |  |  |  |  | C | C |  |
| coupons |  |  | R |  |  |  |  | R | R | R |  |
| user_coupons |  |  | C |  |  |  |  | C, U | C, U | C |  |
| contacts |  |  |  | C |  | R, U, D | R, U |  |  |  |  |
| email_history* |  |  |  | C |  |  | C, R | C |  | C |  |
| posts |  |  |  |  | R |  |  |  |  |  | C, R, U, D |
| post_comments |  |  |  |  | C, R, U, D |  |  |  |  |  | R, U |
| comment_restrictions* |  |  |  |  | R |  |  |  |  |  | C, U |
| support_tickets* |  |  |  |  |  | C |  | R | R | C, R, U |  |
| hoan_tien* |  |  |  |  |  |  |  |  |  | C, R, U |  |
| payments |  |  |  |  |  |  |  |  |  | R |  |
| bank_transactions |  |  |  |  |  |  |  |  |  | R |  |
| activity_logs |  |  |  |  |  |  |  |  | C |  |  |

**C** tạo · **R** đọc · **U** sửa · **D** xoá. Ô trống: không xác định thao tác trực tiếp. D là xoá theo nghĩa nghiệp vụ; xoá mềm hay cứng cần được quyết định khi thiết kế dữ liệu.
Tên bảng không có `*` lấy từ schema prototype, không có nghĩa là UC tương ứng đã được triển khai. Cần đối chiếu lại sơ đồ tuần tự và CSDL trước khi sử dụng để lập trình.

`hoan_tien*` (tên cũ ở ma trận QT-4: `support_refunds*`) là sổ hoàn tiền chung của UC-4.10 và UC-2.16 theo D-86, không phải hai sổ riêng.
