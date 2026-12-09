-- UC-5.7 Nhập bảng giá từ file CSV: mỗi lần tải file lên là một dòng (bản xem trước kèm giá cũ lúc xem); "Áp dụng" đổi
-- status sang 'applied'. Danh sách các dòng cũng là lịch sử nhập bảng giá.
-- rows_json: [{"line": số dòng trong file, "product_id": ?int, "code": "mã món trong file", "name": tên món,
--              "old": ?int giá lúc xem, "new": ?int giá mới, "old_price_old": ?int, "new_price_old": ?int, "error": ?string}]
CREATE TABLE IF NOT EXISTS price_imports (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  file_name     VARCHAR(190) NOT NULL,
  status        ENUM('preview','applied') NOT NULL DEFAULT 'preview',
  row_count     INT UNSIGNED NOT NULL DEFAULT 0,            -- số dòng dữ liệu đọc được
  changed_count INT UNSIGNED NOT NULL DEFAULT 0,            -- số món có giá mới khác giá cũ
  error_count   INT UNSIGNED NOT NULL DEFAULT 0,            -- số dòng lỗi (khác 0 thì không cho áp dụng)
  rows_json     MEDIUMTEXT NOT NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  applied_at    DATETIME NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
