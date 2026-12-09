-- UC-2.12: khách tắt được email báo đổi trạng thái đơn trong hồ sơ (thư huỷ đơn và biên nhận thanh toán vẫn gửi).
ALTER TABLE users
  ADD COLUMN order_status_email TINYINT(1) NOT NULL DEFAULT 1 AFTER email_verified_at;
