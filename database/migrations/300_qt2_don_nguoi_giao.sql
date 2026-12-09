-- UC-2.17 - UC-2.19: thông tin giao hàng hiện tại của đơn giao tận nơi.
--   shipper_id        người giao của quán đang được phân công (NULL: chưa phân công hoặc giao bằng tài xế ngoài)
--   external_driver   1: đơn giao bằng tài xế ngoài (UC-2.17, khi không có người giao nào làm ca)
--   redelivery_count  số lần đã giao lại sau khi giao thất bại (UC-2.19, tối đa theo tham số delivery_max_redeliveries)
--   failure_reason    mã lý do của lần giao thất bại gần nhất (App\Services\Order\DeliveryService::FAIL_REASONS);
--   failure_note      phần ghi rõ của người giao; cả hai được xoá khi đơn được giao lại
--   delivered_at      lúc báo giao thành công
--   cod_collected     tiền COD người giao của quán đã thu của khách và đang giữ cho tới khi bàn giao (UC-2.20); NULL: không thu
ALTER TABLE orders
  ADD COLUMN shipper_id       INT UNSIGNED NULL AFTER staff_id,
  ADD COLUMN external_driver  TINYINT(1) NOT NULL DEFAULT 0 AFTER shipper_id,
  ADD COLUMN redelivery_count TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER external_driver,
  ADD COLUMN failure_reason   VARCHAR(30) NULL AFTER cancel_reason,
  ADD COLUMN failure_note     VARCHAR(255) NULL AFTER failure_reason,
  ADD COLUMN delivered_at     DATETIME NULL AFTER failure_note,
  ADD COLUMN cod_collected    INT UNSIGNED NULL AFTER delivered_at,
  ADD CONSTRAINT fk_orders_shipper FOREIGN KEY (shipper_id) REFERENCES users(id) ON DELETE SET NULL,
  ADD INDEX idx_orders_shipper (shipper_id, status);
