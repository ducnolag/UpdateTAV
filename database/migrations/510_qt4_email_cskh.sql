-- UC-4.7: lịch sử thư chăm sóc khách hàng do nhân viên / chủ tiệm gửi (và bản nháp khi gửi lỗi).
--   source / source_id  nơi bấm "Trả lời qua email": contact (tin liên hệ) | order | customer | review (đánh giá theo đơn) | incident
--   contact_id, order_id, user_id, incident_id: các đối tượng liên quan, để hiện lịch sử thư ở trang liên hệ, đơn, khách, sự cố
--   status  'sent' đã gửi | 'draft' chưa gửi được (lưu nháp, kèm error)
CREATE TABLE IF NOT EXISTS customer_emails (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  source      VARCHAR(20) NOT NULL,
  source_id   INT UNSIGNED NOT NULL,
  contact_id  INT UNSIGNED NULL,
  order_id    INT UNSIGNED NULL,
  user_id     INT UNSIGNED NULL,
  incident_id INT UNSIGNED NULL,
  to_email    VARCHAR(150) NOT NULL,
  to_name     VARCHAR(100) NOT NULL DEFAULT '',
  subject     VARCHAR(150) NOT NULL,
  body        TEXT NOT NULL,
  status      ENUM('sent','draft') NOT NULL DEFAULT 'draft',
  error       VARCHAR(500) NULL,
  staff_id    INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL,
  sent_at     DATETIME NULL,
  FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_customer_emails_source (source, source_id),
  INDEX idx_customer_emails_contact (contact_id),
  INDEX idx_customer_emails_order (order_id),
  INDEX idx_customer_emails_user (user_id),
  INDEX idx_customer_emails_incident (incident_id),
  INDEX idx_customer_emails_staff (staff_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
