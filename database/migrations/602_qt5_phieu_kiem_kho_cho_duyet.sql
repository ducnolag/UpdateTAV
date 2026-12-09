-- UC-5.6 (D-43): phiếu kiểm kho có dòng lệch do nhân viên kho lập ở trạng thái "Chờ duyệt"; chủ tiệm duyệt thì hệ thống
-- cộng / trừ đúng phần chênh lệch (actual_qty - system_qty của từng dòng) vào tồn hiện tại. Phiếu không lệch, phiếu chủ tiệm
-- tự lập và phiếu có sẵn là 'approved'.
ALTER TABLE stock_counts
  ADD COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved' AFTER note,
  ADD COLUMN decided_by INT UNSIGNED NULL AFTER status,
  ADD COLUMN decided_at DATETIME NULL AFTER decided_by,
  ADD COLUMN reject_reason VARCHAR(200) NULL AFTER decided_at,
  ADD CONSTRAINT fk_stock_counts_decided_by FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
  ADD INDEX idx_stock_counts_status (status);
