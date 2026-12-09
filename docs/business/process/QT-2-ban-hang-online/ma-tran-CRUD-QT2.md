# Ma trận CRUD QT-2 Bán hàng online

Ma trận phân tích **đề xuất** theo use case trong `docs/md/luong-nghiep-vu.md`, không phải SQL đã kiểm chứng. Tên có `*` là thực thể chưa có bảng trong `database/schema.sql`.

| Thực thể / Use case | UC-2.1 | UC-2.2 | UC-2.3 | UC-2.4 | UC-2.5 | UC-2.6 | UC-2.7 | UC-2.8 | UC-2.9 | UC-2.10 | UC-2.11 | UC-2.12 | UC-2.13 | UC-2.14 | UC-2.15 | UC-2.16 | UC-2.17 | UC-2.18 | UC-2.19 | UC-2.20 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| products | R | R | R, U | R |  |  |  |  | R | R |  |  | R | R |  |  |  |  |  |  |
| categories | R |  |  |  |  |  |  |  |  | R |  |  |  |  |  |  |  |  |  |  |
| product_options | R |  | R |  |  |  |  |  | R |  |  |  |  |  |  |  |  |  |  |  |
| product_option_choices |  |  | R |  |  |  |  |  | R |  |  |  |  |  |  |  |  |  |  |  |
| product_channel_prices | R |  | R |  |  |  |  |  | R |  |  |  |  |  |  |  |  |  |  |  |
| cart_items |  | C, R, U, D | R, D | R, D |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |
| addresses |  |  | R | R |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |
| users |  |  | R |  |  |  |  | R |  |  | R |  | R |  |  |  |  |  |  |  |
| orders |  |  | C | C | R, U | R, U | R, U | R |  |  | R | R | C, R, U | R, U | R | R, U | R, U | R, U | R, U | R |
| order_items |  |  | C | C |  |  |  |  |  |  | R |  | C, R | R |  | R | R | R | R |  |
| order_status_history |  |  | C |  | C | C | C | R |  |  | R | R | C | C |  |  | C | C | C |  |
| payments |  |  | C |  | R, U | C, U | C, U | R |  |  |  |  | R, U |  | R, U | R, U |  |  |  | R, U |
| bank_transactions |  |  |  |  | C, R |  |  |  |  |  |  |  |  |  | R, U | R |  |  |  |  |
| coupons |  |  | R | R |  |  |  |  |  |  |  |  | R |  |  |  |  |  |  |  |
| coupon_usages |  |  | C | C |  |  |  |  |  |  |  |  | R, U |  |  |  |  |  |  |  |
| user_coupons |  |  | R, U |  |  |  |  |  |  |  |  |  | U |  |  |  |  |  |  |  |
| promotions | R |  | R |  |  |  |  |  | R |  |  |  |  |  |  |  |  |  |  |  |
| sales_channels |  |  | R |  |  |  |  |  |  |  |  |  |  | R |  |  |  |  |  |  |
| phan_cong_giao* |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | C | R, U | R, U |  |
| ban_giao_cod* |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | C |  | R, U |
| hoan_tien* |  |  |  |  |  |  |  |  |  |  |  |  |  |  |  | C, R, U |  |  |  |  |
| mail_queue* |  |  |  |  |  |  |  | C, R, U |  |  |  |  |  |  |  |  |  |  |  |  |
| settings |  |  |  |  |  |  |  | R |  |  |  |  |  |  |  |  |  |  |  |  |
| activity_logs |  |  |  |  |  |  |  | C |  |  |  |  |  |  |  |  |  |  |  |  |

**C** tạo · **R** đọc · **U** sửa · **D** xoá. Ô trống: không xác định thao tác trực tiếp. D là xoá theo nghĩa nghiệp vụ; xoá mềm hay cứng cần được quyết định khi thiết kế dữ liệu.
Tên bảng không có `*` lấy từ schema prototype, không có nghĩa là UC tương ứng đã được triển khai. Cần đối chiếu lại sơ đồ tuần tự và CSDL trước khi sử dụng để lập trình.

UC-2.19 chỉ chuyển sang UC-2.16 khi cần hoàn tiền. UC-2.16 và UC-4.10 dùng chung sổ `hoan_tien*` (D-86); UC-7.5 chỉ đọc các khoản đã hoàn của đơn hoàn tất (D-89).

Đối chiếu mã (D-92): UC-2.2 còn tạo, đọc, sửa, xoá giỏ của khách vãng lai ở `guest_carts*`, `guest_cart_items*` (migration 340, 341; D-02), không thêm dòng để ma trận giữ một trang. Tài xế ngoài (UC-2.17), phí giao phát sinh (UC-2.19), tiền COD nhận từ tài xế ngoài (UC-2.14) là cột thêm của `orders`. Sự cố lệch tiền COD của UC-2.20 ghi ở UC-4.10.
