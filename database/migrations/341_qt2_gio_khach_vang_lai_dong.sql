-- UC-2.2 (D-02): các dòng món trong giỏ của khách vãng lai, cùng dạng với cart_items (giỏ của tài khoản). Giỏ không lưu giá.
-- Khi khách đăng nhập, các dòng này được gộp vào cart_items rồi xoá cùng dòng guest_carts.
CREATE TABLE IF NOT EXISTS guest_cart_items (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id    INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  choice_ids VARCHAR(255) NOT NULL DEFAULT '',           -- id các lựa chọn, sắp tăng dần: "3,17"
  quantity   SMALLINT UNSIGNED NOT NULL,
  note       VARCHAR(255),
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (cart_id)    REFERENCES guest_carts(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_guest_cart_line (cart_id, product_id, choice_ids)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
