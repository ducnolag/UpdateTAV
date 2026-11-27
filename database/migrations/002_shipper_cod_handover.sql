-- Vai trò nhân viên giao hàng, phân công giao, giao thất bại và theo dõi - bàn giao tiền COD.

-- Vai trò thứ 4: nhân viên giao hàng (chỉ thấy và xử lý các đơn được phân công cho mình)
ALTER TABLE users MODIFY role ENUM('customer','staff','shipper','owner') NOT NULL DEFAULT 'customer';

-- Trạng thái "Giao thất bại": người giao báo kèm lý do, quầy xem rồi kết thúc đơn (huỷ)
ALTER TABLE orders MODIFY status ENUM('pending','confirmed','preparing','shipping','failed','completed','cancelled') NOT NULL DEFAULT 'pending';

-- Người giao được phân công và lý do giao thất bại
ALTER TABLE orders
  ADD COLUMN shipper_id    INT UNSIGNED NULL AFTER staff_id,
  ADD COLUMN failed_reason VARCHAR(255) NULL AFTER cancel_reason,
  ADD CONSTRAINT fk_orders_shipper FOREIGN KEY (shipper_id) REFERENCES users(id) ON DELETE SET NULL,
  ADD KEY idx_orders_shipper_status (shipper_id, status);

-- Tiền COD: người giao ghi nhận đã thu khi giao xong; quầy xác nhận đã nhận tiền bàn giao.
-- Mỗi đơn tối đa MỘT dòng (UNIQUE order_id): bấm lặp "đã thu tiền" không ghi hai lần;
-- xác nhận bàn giao chỉ cập nhật dòng còn handed_over_at IS NULL nên không xác nhận hai lần.
CREATE TABLE IF NOT EXISTS cod_handovers (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id       INT UNSIGNED NOT NULL,
  shipper_id     INT UNSIGNED NULL,
  amount         INT UNSIGNED NOT NULL,
  collected_at   DATETIME NOT NULL,
  handed_over_at DATETIME NULL,
  received_by    INT UNSIGNED NULL,
  UNIQUE KEY uq_cod_order (order_id),
  KEY idx_cod_pending (handed_over_at, shipper_id),
  CONSTRAINT fk_cod_order    FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_cod_shipper  FOREIGN KEY (shipper_id)  REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_cod_receiver FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
