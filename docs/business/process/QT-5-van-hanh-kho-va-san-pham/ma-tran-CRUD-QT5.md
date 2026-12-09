# Ma trận CRUD QT-5 Vận hành kho và sản phẩm

Ma trận phân tích **đề xuất** theo use case trong `docs/md/luong-nghiep-vu.md`, không phải SQL đã kiểm chứng. Tên có `*` là thực thể chưa có bảng trong `database/schema.sql`.

| Thực thể / Use case | UC-5.1 | UC-5.2 | UC-5.3 | UC-5.4 | UC-5.5 | UC-5.6 | UC-5.7 | UC-5.8 | UC-5.9 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| products | C, R, U, D | R, U |  | R, U |  |  | R, U |  |  |
| categories | R |  | C, R, U, D |  |  |  |  |  |  |
| suppliers |  |  |  | C, R, U, D | R |  |  | R |  |
| ingredients |  |  |  | C, R, U, D | R, U | R, U |  | R | R, U |
| product_ingredients |  |  |  | C, R, U, D | R | R |  |  |  |
| purchase_orders |  |  |  |  | C, R, U |  |  | R | R, U |
| purchase_order_items |  |  |  |  | C |  |  | R | R |
| stock_counts |  |  |  |  |  | C, R, U |  |  | R, U |
| stock_count_items |  |  |  |  |  | C |  |  | R |
| stock_movements |  |  |  |  | C | C |  |  | C |
| price_imports* |  |  |  |  |  |  | C, R, U |  |  |
| stock_requests* |  |  |  |  |  |  |  | C | R, U |
| product_channel_prices |  |  |  |  |  |  | R, U |  |  |
| activity_logs |  |  |  |  |  |  | C |  |  |
| tags* |  | C, R, U, D |  |  |  |  |  |  |  |
| product_tags* |  | C, R, D |  |  |  |  |  |  |  |
| notifications* |  |  |  |  |  |  |  |  | C |

**C** tạo · **R** đọc · **U** sửa · **D** xoá. Ô trống: không xác định thao tác trực tiếp. D là xoá theo nghĩa nghiệp vụ; xoá mềm hay cứng cần được quyết định khi thiết kế dữ liệu.
Tên bảng không có `*` lấy từ schema prototype, không có nghĩa là UC tương ứng đã được triển khai. Cần đối chiếu lại sơ đồ tuần tự và CSDL trước khi sử dụng để lập trình.

`tags*`, `product_tags*` (nhãn món, UC-5.2) và `notifications*` (thông báo nội bộ dùng chung, UC-5.9 báo người lập kết quả duyệt) được tạo bằng migration `database/migrations/604`, `606`, `607`, chưa có trong `database/schema.sql` (D-92).
