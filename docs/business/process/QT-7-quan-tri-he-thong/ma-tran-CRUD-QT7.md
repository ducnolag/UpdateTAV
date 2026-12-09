# Ma trận CRUD QT-7 Quản trị hệ thống

Ma trận phân tích **đề xuất** theo use case trong `docs/md/luong-nghiep-vu.md`, không phải SQL đã kiểm chứng. Tên có `*` là thực thể chưa có bảng trong `database/schema.sql`.

| Thực thể / Use case | UC-7.1 | UC-7.2 | UC-7.3 | UC-7.4 | UC-7.5 | UC-7.6 | UC-7.7 | UC-7.8 | UC-7.9 | UC-7.10 | UC-7.11 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| users | C, R, U, D | R, U | R, U |  | R |  |  | R | R |  |  |
| staff_profiles | C, R, U, D | R, U |  |  |  |  |  |  |  |  |  |
| membership_tiers |  |  | R | R |  |  |  |  |  |  |  |
| settings |  |  |  | R, U |  |  | R |  |  |  |  |
| orders |  |  | R |  | R |  |  |  | R | R | R |
| payments |  |  |  |  | R |  |  |  | R | R | R |
| order_items |  |  |  |  | R |  |  |  |  |  |  |
| hoan_tien* |  |  |  |  | R |  |  |  |  |  |  |
| channel_daily_summaries |  |  |  |  | R |  |  |  |  | R | R |
| activity_logs | C | C | C | C |  | R | C | C | C | R |  |
| api_keys* |  |  |  |  |  |  |  | C, R, U, D | R, U |  |  |
| backup_records* |  |  |  |  |  |  | C, R |  |  |  |  |
| products |  |  |  |  |  |  |  |  | R | R | R |
| reviews |  |  | R |  |  |  |  |  | R | R |  |

**C** tạo · **R** đọc · **U** sửa · **D** xoá. Ô trống: không xác định thao tác trực tiếp. D là xoá theo nghĩa nghiệp vụ; xoá mềm hay cứng cần được quyết định khi thiết kế dữ liệu.
Tên bảng không có `*` lấy từ schema prototype, không có nghĩa là UC tương ứng đã được triển khai. Cần đối chiếu lại sơ đồ tuần tự và CSDL trước khi sử dụng để lập trình.

UC-7.5 chỉ trừ khoản đã hoàn của đơn hoàn tất, không trừ khoản chờ hoặc khoản của đơn huỷ (D-89). Dòng đơn cung cấp dữ liệu món/số lượng; nguồn giá vốn lúc bán chưa có trường tương ứng trong schema prototype.
