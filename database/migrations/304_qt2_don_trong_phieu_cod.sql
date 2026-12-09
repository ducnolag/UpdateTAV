-- UC-2.20: các đơn của một phiếu bàn giao COD. Khoá duy nhất trên order_id bảo đảm mỗi đơn chỉ bàn giao một lần.
CREATE TABLE IF NOT EXISTS cod_handover_orders (
  handover_id INT UNSIGNED NOT NULL,
  order_id    INT UNSIGNED NOT NULL,
  amount      INT UNSIGNED NOT NULL,
  PRIMARY KEY (handover_id, order_id),
  UNIQUE KEY uq_cod_handover_order (order_id),
  FOREIGN KEY (handover_id) REFERENCES cod_handovers(id) ON DELETE CASCADE,
  FOREIGN KEY (order_id)    REFERENCES orders(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
