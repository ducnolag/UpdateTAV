# Ma trận CRUD QT-3 Bán tại quầy và kênh sàn

Ma trận phân tích **đề xuất** theo use case trong `docs/md/luong-nghiep-vu.md`, không phải SQL đã kiểm chứng. Tên có `*` là thực thể chưa có bảng trong `database/schema.sql`.

| Thực thể / Use case | UC-3.1 | UC-3.2 | UC-3.3 |
| --- | --- | --- | --- |
| orders | C | R | C, U |
| order_items | C |  | C |
| products | R |  | R |
| product_channel_prices | R |  | R |
| sales_channels | R | R | R |
| users | R |  |  |
| point_transactions | C |  |  |
| channel_daily_summaries |  | C, R, U, D | R, U |
| channel_product_maps* |  |  | R |
| stock_movements | C |  | C |

**C** tạo · **R** đọc · **U** sửa · **D** xoá. Ô trống: không xác định thao tác trực tiếp. D là xoá theo nghĩa nghiệp vụ; xoá mềm hay cứng cần được quyết định khi thiết kế dữ liệu.
Tên bảng không có `*` lấy từ schema prototype, không có nghĩa là UC tương ứng đã được triển khai. Cần đối chiếu lại sơ đồ tuần tự và CSDL trước khi sử dụng để lập trình.

UC-3.1 và UC-3.3 không tạo dòng `payments`: đơn quầy, đơn sàn ghi tay và đơn sàn nhận tự động chỉ ghi trạng thái tiền trên `orders.payment_status` (đối chiếu mã, D-92).
