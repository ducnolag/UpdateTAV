# Ma trận CRUD QT-1 Tài khoản và truy cập

Ma trận phân tích **đề xuất** theo use case trong `docs/md/luong-nghiep-vu.md`, không phải SQL đã kiểm chứng. Tên có `*` là thực thể chưa có bảng trong `database/schema.sql`.

| Thực thể / Use case | UC-1.1 | UC-1.2 | UC-1.3 | UC-1.4 | UC-1.5 | UC-1.6 | UC-1.7 |
| --- | --- | --- | --- | --- | --- | --- | --- |
| users | C | R | C, R | R, U | R | R, U | R |
| user_identities |  | R | C, R |  |  |  |  |
| password_reset_codes |  |  |  | C, R, U |  |  |  |
| login_attempts |  | C, R, U, D | C, U |  |  |  |  |
| pending_registrations* | C, R, U |  |  |  |  |  |  |
| addresses |  |  |  |  | C, R, U, D |  |  |
| membership_tiers | R |  |  |  |  | R |  |

**C** tạo · **R** đọc · **U** sửa · **D** xoá. Ô trống: không xác định thao tác trực tiếp. D là xoá theo nghĩa nghiệp vụ; xoá mềm hay cứng cần được quyết định khi thiết kế dữ liệu.
Tên bảng không có `*` lấy từ schema prototype, không có nghĩa là UC tương ứng đã được triển khai. Cần đối chiếu lại sơ đồ tuần tự và CSDL trước khi sử dụng để lập trình.
