-- UC-1.2 (D-33): sai mật khẩu 5 lần liên tiếp thì khoá ĐĂNG NHẬP BẰNG MẬT KHẨU của tài khoản (khác users.status = 'locked'
-- là chủ tiệm khoá cả tài khoản). Khoá không tự hết: mở bằng liên kết trong email cảnh báo hoặc đặt lại mật khẩu (UC-1.4).
--   login_locked_at          thời điểm bị khoá; NULL: không khoá
--   login_unlock_hash        bản băm (HMAC-SHA256) của mã trong liên kết mở khoá mới nhất; không lưu mã gốc
--   login_unlock_expires_at  hạn của liên kết đó
-- Email chưa có tài khoản không có dòng ở bảng này: khoá của email đó tính bằng số dòng trong login_attempts (D-49).
ALTER TABLE users
  ADD COLUMN login_locked_at DATETIME NULL AFTER status,
  ADD COLUMN login_unlock_hash CHAR(64) NULL AFTER login_locked_at,
  ADD COLUMN login_unlock_expires_at DATETIME NULL AFTER login_unlock_hash,
  ADD INDEX idx_users_login_unlock (login_unlock_hash);
