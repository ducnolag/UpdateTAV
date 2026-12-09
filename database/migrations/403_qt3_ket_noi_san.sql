-- UC-3.3: cấu hình kết nối API của từng sàn (mỗi sàn tối đa một dòng; không có dòng hoặc is_enabled = 0: chưa kết nối,
-- nhân viên ghi tay đơn sàn ở UC-3.1).
--   connector      bộ kết nối của sàn (D-51: mỗi sàn xác thực theo cách riêng); bản đồ án: 'mock' = sàn giả lập, chữ ký HMAC-SHA256
--   secret         khoá bí mật dùng chung với sàn để tính chữ ký
--   last_event_at  lần gần nhất sàn gửi dữ liệu hợp lệ tới địa chỉ nhận đơn
CREATE TABLE IF NOT EXISTS channel_connections (
  channel_id    INT UNSIGNED NOT NULL PRIMARY KEY,
  connector     VARCHAR(30) NOT NULL,
  secret        VARCHAR(100) NOT NULL,
  is_enabled    TINYINT(1) NOT NULL DEFAULT 1,
  last_event_at DATETIME NULL,
  updated_by    INT UNSIGNED NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (channel_id) REFERENCES sales_channels(id) ON DELETE CASCADE,
  FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
