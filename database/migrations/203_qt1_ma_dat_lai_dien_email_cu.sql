-- Điền cột email cho các mã đặt lại mật khẩu đã có từ trước file 202 (chạy lại được).
UPDATE password_reset_codes c
  JOIN users u ON u.id = c.user_id
   SET c.email = u.email
 WHERE c.email IS NULL;
