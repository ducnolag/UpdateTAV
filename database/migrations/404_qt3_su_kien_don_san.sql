-- UC-3.3: sổ trao đổi với sàn của từng đơn nhận qua API.
--   direction 'in'  : sàn gửi tới tiệm  - type 'created' (đơn mới), 'duplicate' (gửi lặp, bỏ qua), 'cancelled' (sàn huỷ, đã huỷ đơn),
--                                         'cancel_refused' (sàn báo huỷ khi đơn đã hoàn tất, không huỷ)
--   direction 'out' : tiệm báo về sàn   - type 'accepted' (đã nhận), 'ready' (đã sẵn sàng); delivered = 1 khi bộ kết nối gửi được
-- Sàn giả lập đọc các dòng 'out' làm "trạng thái sàn nhận được"; trang quản trị dùng id dòng 'cancelled' mới nhất để báo nhân viên dừng làm món.
CREATE TABLE IF NOT EXISTS platform_order_events (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED NOT NULL,
  channel_id INT UNSIGNED NOT NULL,
  direction  ENUM('in','out') NOT NULL,
  type       VARCHAR(30) NOT NULL,
  delivered  TINYINT(1) NOT NULL DEFAULT 1,
  note       VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_poe_order (order_id, id),
  KEY idx_poe_type (direction, type, id),
  KEY idx_poe_channel (channel_id, id),
  FOREIGN KEY (order_id)   REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (channel_id) REFERENCES sales_channels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
