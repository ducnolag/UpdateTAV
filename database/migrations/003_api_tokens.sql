-- Token truy cập Web API (Bearer token). Chỉ lưu bản băm SHA-256 của token: lộ CSDL cũng không dùng được token.
CREATE TABLE IF NOT EXISTS api_tokens (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  name         VARCHAR(100) NOT NULL,                 -- tên thiết bị/ứng dụng do người dùng đặt
  token_hash   CHAR(64) NOT NULL,
  last_used_at DATETIME NULL,
  expires_at   DATETIME NOT NULL,
  revoked_at   DATETIME NULL,                         -- thu hồi (đăng xuất) thì không dùng được nữa
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_api_token (token_hash),
  KEY idx_api_token_user (user_id),
  CONSTRAINT fk_api_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
