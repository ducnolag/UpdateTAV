-- UC-2.19 (D-74): sổ ghi bom hàng. Mỗi dòng là một lần bom hàng kèm lý do; khoá duy nhất trên order_id
-- bảo đảm mỗi đơn chỉ ghi tối đa một lần. Tổng số lần của khách lưu ở users.no_show_count.
CREATE TABLE IF NOT EXISTS customer_no_shows (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  order_id    INT UNSIGNED NOT NULL,
  reason      VARCHAR(255) NOT NULL,
  recorded_by INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL,
  UNIQUE KEY uq_no_show_order (order_id),
  FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
