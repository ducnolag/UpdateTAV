-- UC-2.20: phiếu bàn giao tiền COD (người giao nộp tiền về quầy).
--   expected_amount  tổng tiền COD của các đơn trong phiếu
--   received_amount  số tiền quầy thực nhận
--   difference       thực nhận - phải nộp (âm: thiếu, dương: thừa); khác 0 thì note (lý do) là bắt buộc
CREATE TABLE IF NOT EXISTS cod_handovers (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  shipper_id      INT UNSIGNED NOT NULL,
  received_by     INT UNSIGNED NULL,
  expected_amount INT UNSIGNED NOT NULL,
  received_amount INT UNSIGNED NOT NULL,
  difference      INT NOT NULL DEFAULT 0,
  note            VARCHAR(255) NULL,
  created_at      DATETIME NOT NULL,
  FOREIGN KEY (shipper_id)  REFERENCES users(id),
  FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (shipper_id, created_at),
  INDEX (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
