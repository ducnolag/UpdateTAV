-- UC-2.16: trạng thái tiền của đơn có thêm "Đã hoàn một phần" (tổng đã hoàn nhỏ hơn số thực trả đã xác minh).
-- "Đã hoàn toàn bộ" ('refunded') chỉ ghi khi tổng hoàn đủ số thực trả.
ALTER TABLE orders
  MODIFY payment_status ENUM('unpaid','paid','partial_refund','refunded') NOT NULL DEFAULT 'unpaid';
