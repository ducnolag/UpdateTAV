-- UC-4.4, UC-4.6: tin liên hệ gắn với tài khoản (khi người gửi đã đăng nhập) và mã đơn liên quan (không bắt buộc);
-- lưu ai đánh dấu đã xử lý, lúc nào.
ALTER TABLE contacts
  ADD COLUMN user_id INT UNSIGNED NULL AFTER id,
  ADD COLUMN order_code VARCHAR(20) NULL AFTER phone,
  ADD COLUMN handled_by INT UNSIGNED NULL AFTER status,
  ADD COLUMN handled_at DATETIME NULL AFTER handled_by,
  ADD INDEX idx_contacts_status (status, created_at),
  ADD INDEX idx_contacts_user (user_id);
