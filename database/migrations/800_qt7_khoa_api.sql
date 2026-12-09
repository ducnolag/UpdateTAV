-- UC-7.8 Cấp và thu hồi khoá API: mỗi khoá chủ tiệm cấp cho một ứng dụng ngoài là một dòng.
-- Hệ thống CHỈ lưu bản băm SHA-256 của khoá (key_hash); khoá gốc hiện đúng một lần lúc tạo, không lưu ở đâu.
--   scope        quyền của khoá: 'menu' chỉ đọc thực đơn; 'orders' đọc thực đơn và đơn hàng
--                (nhãn hiển thị: App\Services\System\ApiKeyService::SCOPES)
--   expires_at   hết hạn sau số ngày của tham số api_key_ttl_days (mặc định 30); không gia hạn, hết hạn thì tạo khoá mới
--   last_used_at lần gần nhất khoá được dùng gọi /api/v1 thành công (UC-7.9)
--   revoked_at   thời điểm thu hồi (NULL: chưa thu hồi); thu hồi là mất tác dụng ngay
CREATE TABLE IF NOT EXISTS api_keys (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  scope        ENUM('menu','orders') NOT NULL DEFAULT 'menu',
  key_hash     CHAR(64) NOT NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME NOT NULL,
  expires_at   DATETIME NOT NULL,
  last_used_at DATETIME NULL,
  revoked_at   DATETIME NULL,
  revoked_by   INT UNSIGNED NULL,
  UNIQUE KEY uq_api_keys_hash (key_hash),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (revoked_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
