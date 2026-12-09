-- UC-1.1 (D-48): đăng ký bằng email phải xác minh email. Form đăng ký chỉ tạo một YÊU CẦU CHỜ KÍCH HOẠT ở bảng này;
-- tài khoản (users) chỉ được tạo khi khách bấm liên kết kích hoạt trong thư.
-- Mỗi thư kích hoạt đã gửi (kể cả "Gửi lại thư") là một dòng: đếm dòng theo email để giới hạn số thư gửi.
--   token_hash    bản băm (HMAC-SHA256) của mã trong liên kết; không lưu mã gốc
--   used_at       đã dùng để tạo tài khoản
--   cancelled_at  hết hiệu lực vì đã có liên kết mới hơn, hoặc vì email đã có tài khoản
CREATE TABLE IF NOT EXISTS pending_registrations (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(150) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  phone         VARCHAR(15) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  token_hash    CHAR(64) NOT NULL,
  expires_at    DATETIME NOT NULL,
  used_at       DATETIME NULL,
  cancelled_at  DATETIME NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pending_token (token_hash),
  INDEX idx_pending_email (email, created_at)
) ENGINE=InnoDB;
