-- Trạng thái đơn "Giao thất bại" (failed). Chỉ thêm giá trị; bước chuyển trạng thái do quy trình giao hàng khai báo (UC-2.19).
-- Nhãn hiển thị: App\Models\Order::STATUS_LABELS. order_status_history.status là VARCHAR(20) nên không cần đổi.
ALTER TABLE orders
  MODIFY status ENUM('pending','confirmed','preparing','shipping','completed','cancelled','failed') NOT NULL DEFAULT 'pending';
