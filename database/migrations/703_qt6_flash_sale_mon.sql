-- UC-6.4 (D-18, D-88): món của một đợt flash sale: giá flash, tổng số suất, giới hạn mỗi khách.
-- Còn N suất = quantity - held_qty - used_qty. Tạo đơn thì tăng held_qty (giữ suất); đơn Hoàn tất thì chuyển từ held_qty
-- sang used_qty; đơn huỷ trước khi hoàn tất thì giảm held_qty. Mọi thay đổi dùng lệnh có điều kiện trên dòng đã khoá.
CREATE TABLE IF NOT EXISTS flash_sale_items (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  flash_sale_id      INT UNSIGNED NOT NULL,
  product_id         INT UNSIGNED NOT NULL,
  flash_price        INT UNSIGNED NOT NULL,              -- giá flash của một phần (thay cho products.price; phụ thu lựa chọn vẫn cộng)
  quantity           INT UNSIGNED NOT NULL,              -- tổng số suất của món trong đợt
  per_customer_limit INT UNSIGNED NULL,                  -- mỗi khách mua tối đa bao nhiêu suất trong đợt; NULL: không giới hạn
  held_qty           INT UNSIGNED NOT NULL DEFAULT 0,    -- suất đang giữ cho các đơn chưa hoàn tất
  used_qty           INT UNSIGNED NOT NULL DEFAULT 0,    -- suất đã dùng (đơn đã Hoàn tất)
  FOREIGN KEY (flash_sale_id) REFERENCES flash_sales(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id)    REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY uq_flash_sale_product (flash_sale_id, product_id),
  KEY idx_flash_sale_items_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
