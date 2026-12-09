-- UC-2.2 (D-02): giỏ hàng của khách vãng lai lưu trong CSDL. Trình duyệt giữ một cookie chứa mã ngẫu nhiên;
-- CSDL chỉ lưu bản băm SHA-256 của mã (token_hash), nên lộ CSDL cũng không dựng lại được cookie.
-- Giỏ không đổi gì quá số ngày của tham số "cart_guest_days" (mặc định 30) thì bị xoá (updated_at là mốc tính).
CREATE TABLE IF NOT EXISTS guest_carts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  token_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_guest_cart_token (token_hash),
  INDEX idx_guest_cart_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
