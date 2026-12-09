-- UC-2.8, UC-2.12: hàng chờ gửi thư. Thư được xếp vào đây TRONG giao dịch ghi nhận tiền / đổi trạng thái đơn và chỉ gửi
-- sau khi giao dịch đã lưu xong, nên lỗi gửi thư không bao giờ làm hỏng việc ghi tiền (giao dịch bị huỷ thì dòng này cũng mất).
--   type        'payment_receipt' (biên nhận thanh toán) | 'order_status' (email đổi trạng thái đơn) | 'raw' (thư dựng sẵn)
--   dedupe_key  khoá chống xếp trùng (mỗi lần thanh toán một biên nhận, mỗi trạng thái của đơn một email); NULL: không chống trùng
--   payload     dữ liệu của thư, dạng JSON
--   status      'pending' chờ gửi | 'sending' đang gửi | 'sent' đã gửi | 'failed' gửi lỗi (đã ghi nhật ký) | 'skipped' bỏ, không gửi
CREATE TABLE IF NOT EXISTS mail_queue (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type         VARCHAR(40) NOT NULL,
  dedupe_key   VARCHAR(100) NULL,
  order_id     INT UNSIGNED NULL,
  payload      TEXT NULL,
  status       ENUM('pending','sending','sent','failed','skipped') NOT NULL DEFAULT 'pending',
  attempts     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error   VARCHAR(500) NULL,
  created_at   DATETIME NOT NULL,
  processed_at DATETIME NULL,
  UNIQUE KEY uq_mail_queue_dedupe (dedupe_key),
  INDEX (status, id),
  INDEX (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
