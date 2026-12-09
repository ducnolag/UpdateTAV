-- UC-1.4 (D-46): mọi yêu cầu gửi mã đặt lại mật khẩu được ghi theo EMAIL, kể cả email không có tài khoản hoặc tài khoản
-- bị chủ tiệm khoá (user_id NULL / không gửi mã). Nhờ vậy giới hạn gửi mã và các câu báo lỗi mã giống hệt nhau
-- với mọi email, không lộ email nào đã có tài khoản.
ALTER TABLE password_reset_codes
  MODIFY user_id INT UNSIGNED NULL,
  ADD COLUMN email VARCHAR(150) NULL AFTER user_id,
  ADD INDEX idx_reset_email (email, created_at);
