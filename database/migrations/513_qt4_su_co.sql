-- UC-4.10 (D-24, D-42, D-74, D-83, D-86): sổ sự cố (ticket). Mỗi ticket gắn tối đa một đơn; một đơn có thể có nhiều ticket.
--   type        delivery_failed (giao thất bại / khách bom hàng) | wrong_missing (sai / thiếu món) | defective (món lỗi / khách trả hàng)
--               | orphan_payment (tiền về cho đơn đã huỷ) | cod_mismatch (phiếu nộp tiền COD lệch; việc nội bộ, không gắn khách)
--   source      nơi biết sự cố: contact (tin liên hệ) | phone | counter (tại quầy) | staff (nhân viên phát hiện) | system (hệ thống tự mở)
--   status      new (Mới) -> processing (Đang xử lý) -> awaiting_transfer (Chờ chuyển tiền) -> resolved (Đã giải quyết) / rejected (Từ chối)
--   fault       bên chịu lỗi nhân viên xác định khi kiểm tra: customer | shop | shipper | platform | unknown
--   pending_action  việc khắc phục đang dang dở, còn thì chưa đóng được: none | redelivery (đang giao lại) | replacement (đang giao bù)
--   user_id     tài khoản của đơn (khách xem ở "Sự cố của tôi"); đơn không gắn tài khoản thì ghi contact_name + contact_phone / contact_email
--   dedupe_key  khoá chống mở trùng của ticket hệ thống tự mở: 'orphan:<id giao dịch>' | 'cod:<id phiếu>'
CREATE TABLE IF NOT EXISTS incidents (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code                VARCHAR(20) NOT NULL,
  order_id            INT UNSIGNED NULL,
  user_id             INT UNSIGNED NULL,
  contact_name        VARCHAR(100) NULL,
  contact_phone       VARCHAR(15) NULL,
  contact_email       VARCHAR(150) NULL,
  type                VARCHAR(20) NOT NULL,
  source              VARCHAR(20) NOT NULL DEFAULT 'staff',
  description         TEXT NOT NULL,
  status              ENUM('new','processing','awaiting_transfer','resolved','rejected') NOT NULL DEFAULT 'new',
  cause               VARCHAR(500) NULL,
  fault               VARCHAR(20) NULL,
  pending_action      ENUM('none','redelivery','replacement') NOT NULL DEFAULT 'none',
  conclusion          VARCHAR(1000) NULL,
  reject_reason       VARCHAR(500) NULL,
  contact_id          INT UNSIGNED NULL,
  bank_transaction_id INT UNSIGNED NULL,
  cod_handover_id     INT UNSIGNED NULL,
  dedupe_key          VARCHAR(100) NULL,
  created_by          INT UNSIGNED NULL,
  created_at          DATETIME NOT NULL,
  verified_by         INT UNSIGNED NULL,
  verified_at         DATETIME NULL,
  closed_by           INT UNSIGNED NULL,
  closed_at           DATETIME NULL,
  updated_at          DATETIME NOT NULL,
  UNIQUE KEY uq_incidents_code (code),
  UNIQUE KEY uq_incidents_dedupe (dedupe_key),
  FOREIGN KEY (order_id)    REFERENCES orders(id),
  FOREIGN KEY (user_id)     REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (closed_by)   REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_incidents_status (status, created_at),
  INDEX idx_incidents_order (order_id, type, status),
  INDEX idx_incidents_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
