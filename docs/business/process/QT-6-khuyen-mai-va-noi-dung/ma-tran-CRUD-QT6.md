# Ma trận CRUD QT-6 Khuyến mãi và nội dung

Ma trận phân tích **đề xuất** theo use case trong `docs/md/luong-nghiep-vu.md`, không phải SQL đã kiểm chứng. Tên có `*` là thực thể chưa có bảng trong `database/schema.sql`.

| Thực thể / Use case | UC-6.1 | UC-6.2 | UC-6.3 | UC-6.4 | UC-6.5 | UC-6.6 |
| --- | --- | --- | --- | --- | --- | --- |
| promotions | C, R, U, D |  |  |  |  |  |
| coupons | R | C, R, U, D |  | R |  |  |
| coupon_usages |  | R |  |  |  |  |
| user_coupons |  | R |  |  |  |  |
| membership_tiers |  |  | C, R, U, D |  |  |  |
| products | R |  |  | R |  |  |
| flash_sales* |  |  |  | C, R, U, D |  |  |
| flash_sale_items* |  |  |  | C, R, U, D |  |  |
| order_items |  |  |  | R, U |  |  |
| banners |  |  |  |  | C, R, U, D |  |
| settings |  |  |  |  | R, U | R |
| content_pages* |  |  |  |  |  | C, R, U, D |
| posts |  |  |  |  |  | R |

**C** tạo · **R** đọc · **U** sửa · **D** xoá. Ô trống: không xác định thao tác trực tiếp. D là xoá theo nghĩa nghiệp vụ; xoá mềm hay cứng cần được quyết định khi thiết kế dữ liệu.
Tên bảng không có `*` lấy từ schema prototype, không có nghĩa là UC tương ứng đã được triển khai. Cần đối chiếu lại sơ đồ tuần tự và CSDL trước khi sử dụng để lập trình.

UC-6.4 đọc dòng đơn để kiểm tra giới hạn suất mỗi khách. Thao tác tạo đơn và dòng đơn trong TT-6.4 thuộc bước đặt hàng của QT-2, không tính là lần tạo riêng tại QT-6.

Đối chiếu mã (D-92): đợt flash sale lưu ở `flash_sales*` (tên, giờ bắt đầu, giờ kết thúc) và `flash_sale_items*` (món, giá flash, số suất, giới hạn mỗi khách, `held_qty`, `used_qty`), không dùng bảng `promotions`; UC-6.4 ghi dấu giữ suất lên dòng đơn (`order_items.flash_sale_item_id`, `flash_held`). UC-6.6 lưu phần chủ tiệm đã sửa của trang Chính sách, Hướng dẫn ở `content_pages*`; "Khôi phục mặc định" xoá dòng đó. Ba bảng này tạo bằng migration `database/migrations/700`, `702`, `703`, chưa có trong `database/schema.sql`.
