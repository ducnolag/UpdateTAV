-- UC-6.4: đợt flash sale do chủ tiệm tạo (tên, giờ bắt đầu / kết thúc). Các món của đợt nằm ở flash_sale_items.
-- Đợt "đang chạy" khi starts_at <= bây giờ < ends_at; không có cột bật / tắt (muốn dừng sớm thì sửa giờ kết thúc).
CREATE TABLE IF NOT EXISTS flash_sales (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(150) NOT NULL,
  starts_at  DATETIME NOT NULL,
  ends_at    DATETIME NOT NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  KEY idx_flash_sales_window (starts_at, ends_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
