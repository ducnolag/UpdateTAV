-- UC-2.16 / UC-4.10 (D-86): sổ hoàn tiền dùng chung. Mỗi dòng là một khoản hoàn có mã riêng, được GIỮ trước khi chi.
--   code         mã khoản hoàn (người chi ghi vào nội dung chuyển tiền, người xác nhận kết quả đối chiếu theo mã này)
--   source       nơi lập khoản hoàn: 'order' (UC-2.16, đơn đã huỷ) | 'incident' (UC-4.10, sự cố); source_id: id sự cố
--   method       hình thức hoàn: 'bank' | 'momo' | 'cash' (UC-2.16); mô-đun sự cố dùng thêm 'points' | 'coupon'
--   status       'held'      đang giữ, chờ chi (chiếm hạn mức)
--                'reconcile' chờ đối soát: chưa rõ kết quả chi (vẫn chiếm hạn mức, không chi lại)
--                'refunded'  đã hoàn: đã xác nhận chi thành công (cộng vào tổng đã hoàn, đúng một lần)
--                'released'  đã huỷ khoản giữ: xác nhận chưa chi (trả lại hạn mức)
--   reference    chứng từ / tham chiếu khi xác nhận kết quả
-- Số còn được hoàn của đơn = thực trả đã xác minh - tổng 'refunded' - tổng ('held' + 'reconcile').
CREATE TABLE IF NOT EXISTS refunds (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(20) NOT NULL,
  order_id    INT UNSIGNED NOT NULL,
  source      VARCHAR(20) NOT NULL DEFAULT 'order',
  source_id   INT UNSIGNED NULL,
  amount      INT UNSIGNED NOT NULL,
  method      VARCHAR(20) NOT NULL,
  status      ENUM('held','reconcile','refunded','released') NOT NULL DEFAULT 'held',
  note        VARCHAR(200) NULL,
  reference   VARCHAR(255) NULL,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL,
  resolved_by INT UNSIGNED NULL,
  resolved_at DATETIME NULL,
  UNIQUE KEY uq_refunds_code (code),
  FOREIGN KEY (order_id)    REFERENCES orders(id),
  FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (resolved_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX (order_id, status),
  INDEX (status, created_at),
  INDEX (source, source_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
