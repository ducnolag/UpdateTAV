-- UC-2.17 - UC-2.19: sổ phân công giao hàng (thực thể "phân công giao" của ma trận CRUD QT-2).
-- Mỗi lần phân công / đổi người là một dòng; attempt là lượt giao của đơn (1 = lần giao đầu, 2 = giao lại lần 1...).
-- outcome NULL: lượt đang mở (đã phân công, chưa có kết quả). Mỗi đơn có nhiều nhất một dòng đang mở.
CREATE TABLE IF NOT EXISTS delivery_assignments (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id        INT UNSIGNED NOT NULL,
  shipper_id      INT UNSIGNED NULL,
  external_driver TINYINT(1) NOT NULL DEFAULT 0,
  assigned_by     INT UNSIGNED NULL,
  attempt         TINYINT UNSIGNED NOT NULL DEFAULT 1,
  assigned_at     DATETIME NOT NULL,
  picked_up_at    DATETIME NULL,
  outcome         ENUM('delivered','failed','replaced','cancelled') NULL,
  outcome_at      DATETIME NULL,
  failure_reason  VARCHAR(30) NULL,
  failure_note    VARCHAR(255) NULL,
  FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (shipper_id)  REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (order_id, id),
  INDEX (shipper_id, assigned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
