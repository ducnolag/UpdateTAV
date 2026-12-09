-- UC-5.9 Hàng chờ duyệt của chủ tiệm (D-43, D-57): mỗi thay đổi kho do nhân viên kho lập là một dòng.
-- type:   stock_request (yêu cầu nhập hàng, UC-5.8) | purchase (phiếu nhập, UC-5.5) | stock_count (phiếu kiểm kho có lệch, UC-5.6)
--         | supplier | ingredient | recipe (thêm / sửa / xoá nhà cung cấp, nguyên liệu, định mức món, UC-5.4)
-- ref_id: id chứng từ (stock_requests / purchase_orders / stock_counts) hoặc id nhà cung cấp / nguyên liệu / món (NULL khi thêm mới)
-- payload: JSON {"before": ..., "after": ...} của thay đổi kho nền (supplier / ingredient / recipe); chứng từ thì đọc từ bảng của nó
-- Mỗi yêu cầu chỉ duyệt hoặc từ chối một lần; gửi lại sau khi bị từ chối là một dòng mới.
-- seen_at: người lập đã xem kết quả (huy hiệu "Yêu cầu của tôi").
CREATE TABLE IF NOT EXISTS change_requests (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type          ENUM('stock_request','purchase','stock_count','supplier','ingredient','recipe') NOT NULL,
  action        ENUM('create','update','delete') NOT NULL DEFAULT 'create',
  ref_id        INT UNSIGNED NULL,
  summary       VARCHAR(255) NOT NULL,
  payload       MEDIUMTEXT NULL,
  status        ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  requested_by  INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_by    INT UNSIGNED NULL,
  decided_at    DATETIME NULL,
  reject_reason VARCHAR(200) NULL,
  seen_at       DATETIME NULL,
  FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (decided_by)   REFERENCES users(id) ON DELETE SET NULL,
  INDEX (status, type),
  INDEX (requested_by, status),
  INDEX (type, ref_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
