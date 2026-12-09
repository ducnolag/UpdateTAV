-- UC-5.5 (D-43, D-79, D-87): phiếu nhập do nhân viên kho lập ở trạng thái "Chờ duyệt", chỉ cộng tồn khi chủ tiệm duyệt.
-- Phiếu có sẵn và phiếu chủ tiệm tự lập là 'approved' (đã cộng tồn). stock_request_id: yêu cầu nhập hàng đã duyệt mà phiếu dựa vào.
-- decided_at: thời điểm phiếu được áp (cộng tồn) hoặc bị từ chối; received_at vẫn là thời điểm lập phiếu.
ALTER TABLE purchase_orders
  ADD COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved' AFTER note,
  ADD COLUMN stock_request_id INT UNSIGNED NULL AFTER status,
  ADD COLUMN decided_by INT UNSIGNED NULL AFTER stock_request_id,
  ADD COLUMN decided_at DATETIME NULL AFTER decided_by,
  ADD COLUMN reject_reason VARCHAR(200) NULL AFTER decided_at,
  ADD CONSTRAINT fk_purchase_orders_stock_request FOREIGN KEY (stock_request_id) REFERENCES stock_requests(id) ON DELETE SET NULL,
  ADD CONSTRAINT fk_purchase_orders_decided_by FOREIGN KEY (decided_by) REFERENCES users(id) ON DELETE SET NULL,
  ADD INDEX idx_purchase_orders_status (status);
