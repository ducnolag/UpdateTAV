-- UC-2.19 (D-25, D-74): số lần bom hàng đã ghi vào tài khoản khách (chi tiết từng lần ở bảng customer_no_shows).
-- Trang đặt hàng (UC-2.3) đọc cột này để bắt khách bom hàng nhiều lần phải trả trước.
ALTER TABLE users
  ADD COLUMN no_show_count SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER total_spent;
