-- Giỏ hàng lưu trong CSDL cho cả khách vãng lai và thành viên (mô hình Giỏ hàng - Chi tiết giỏ hàng).
--  - carts: mỗi thành viên một giỏ (user_id); khách vãng lai một giỏ nhận diện bằng mã ngẫu nhiên trong cookie tav_cart.
--    CSDL chỉ lưu bản băm SHA-256 của mã (token_hash): lộ CSDL cũng không dùng được để chiếm giỏ của khách.
--  - cart_items: chi tiết giỏ, thuộc về một giỏ (cart_id) thay vì trực tiếp thuộc người dùng như trước.

CREATE TABLE IF NOT EXISTS carts (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NULL,
  token_hash CHAR(64) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_user (user_id),
  UNIQUE KEY uq_cart_token (token_hash),
  KEY idx_cart_updated (updated_at),
  CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Mỗi thành viên đang có món trong giỏ được tạo một dòng carts, rồi chuyển chi tiết giỏ sang cart_id
INSERT INTO carts (user_id) SELECT DISTINCT user_id FROM cart_items;
ALTER TABLE cart_items ADD COLUMN cart_id INT UNSIGNED NULL AFTER id;
UPDATE cart_items ci JOIN carts c ON c.user_id = ci.user_id SET ci.cart_id = c.id;

ALTER TABLE cart_items DROP FOREIGN KEY cart_items_ibfk_1;
ALTER TABLE cart_items DROP INDEX uq_cart_line;
ALTER TABLE cart_items DROP COLUMN user_id;
ALTER TABLE cart_items MODIFY cart_id INT UNSIGNED NOT NULL;
ALTER TABLE cart_items
  ADD CONSTRAINT fk_cart_items_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  ADD UNIQUE KEY uq_cart_line (cart_id, product_id, choice_ids);
