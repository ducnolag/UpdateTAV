-- UC-5.8 Yêu cầu nhập hàng (D-43, D-79, D-87): nhân viên kho lập, chủ tiệm duyệt (UC-5.9); yêu cầu KHÔNG làm đổi tồn kho.
-- Trạng thái: pending (Chờ duyệt) -> approved (Đã duyệt) | rejected (Từ chối, sửa rồi gửi lại được);
--             approved -> received (Đã nhập hàng) khi phiếu nhập liên kết được áp (purchase_order_id), cùng giao dịch cộng tồn.
-- Nhãn hiển thị: App\Services\Catalog\StockRequestService::STATUSES.
CREATE TABLE IF NOT EXISTS stock_requests (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code              VARCHAR(20) NOT NULL UNIQUE,            -- YCyymmdd-XXXX
  supplier_id       INT UNSIGNED NOT NULL,
  note              VARCHAR(255) NULL,
  total             INT UNSIGNED NOT NULL DEFAULT 0,        -- tổng tiền dự kiến
  status            ENUM('pending','approved','rejected','received') NOT NULL DEFAULT 'pending',
  created_by        INT UNSIGNED NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_by        INT UNSIGNED NULL,                      -- chủ tiệm duyệt / từ chối
  decided_at        DATETIME NULL,
  reject_reason     VARCHAR(200) NULL,
  purchase_order_id INT UNSIGNED NULL,                      -- phiếu nhập đã áp theo yêu cầu này (tối đa một phiếu, D-87)
  received_at       DATETIME NULL,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
  FOREIGN KEY (created_by)  REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (decided_by)  REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE SET NULL,
  INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_request_items (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  stock_request_id INT UNSIGNED NOT NULL,
  ingredient_id    INT UNSIGNED NOT NULL,
  quantity         DECIMAL(12,3) NOT NULL,                  -- số lượng dự kiến
  unit_cost        INT UNSIGNED NOT NULL DEFAULT 0,         -- đơn giá dự kiến
  FOREIGN KEY (stock_request_id) REFERENCES stock_requests(id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id)    REFERENCES ingredients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
