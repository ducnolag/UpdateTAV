-- UC-5.2 Nhãn (tag) trên sản phẩm (D-16): danh sách nhãn cố định do chủ tiệm quản lý, mỗi món gắn tối đa N nhãn
-- (tham số product_max_tags), khách lọc thực đơn theo nhãn. Nhãn tự động "Tạm hết", "-X%" không nằm trong bảng này.
CREATE TABLE IF NOT EXISTS tags (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(50) NOT NULL UNIQUE,
  slug       VARCHAR(60) NOT NULL UNIQUE,                   -- dùng trên URL bộ lọc: /san-pham?nhan=<slug>
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_tags (
  product_id INT UNSIGNED NOT NULL,
  tag_id     INT UNSIGNED NOT NULL,
  PRIMARY KEY (product_id, tag_id),
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (tag_id)     REFERENCES tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Danh sách nhãn ban đầu theo D-16; chủ tiệm thêm / đổi tên / xoá ở Quản trị > Nhãn món.
INSERT IGNORE INTO tags (name, slug) VALUES
  ('Bán chạy', 'ban-chay'),
  ('Mới', 'moi'),
  ('Cay', 'cay'),
  ('Chay', 'chay'),
  ('Combo', 'combo');
