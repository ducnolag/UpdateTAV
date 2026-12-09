-- UC-3.3: bảng ghép mã món trên sàn với món của tiệm (tblChannelProductMaps ở TT-3.3), mỗi sàn mỗi mã một dòng.
--   external_code  mã món trên sàn
--   external_name  tên món trên sàn (lấy từ đơn sàn gửi, để nhân viên nhận ra khi ghép)
--   product_id     món của tiệm; NULL: sàn đã gửi mã này nhưng chưa ai ghép
CREATE TABLE IF NOT EXISTS channel_product_maps (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  channel_id    INT UNSIGNED NOT NULL,
  external_code VARCHAR(60) NOT NULL,
  external_name VARCHAR(150) NULL,
  product_id    INT UNSIGNED NULL,
  updated_by    INT UNSIGNED NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_channel_item (channel_id, external_code),
  KEY idx_map_product (product_id),
  FOREIGN KEY (channel_id) REFERENCES sales_channels(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL,
  FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
