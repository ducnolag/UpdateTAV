-- UC-2.17 / UC-2.14: tiền COD của đơn đi tài xế ngoài. Tài xế ngoài thu hộ rồi đưa tiền cho quầy; nhân viên chỉ bấm được
-- "Hoàn tất" sau khi xác nhận "Đã nhận đủ ... từ tài xế". Tiền về quầy trực tiếp nên đơn KHÔNG đi qua bàn giao tiền COD
-- của người giao của quán (orders.cod_collected, cod_handovers vẫn chỉ dành cho người giao của quán).
--   cod_received_amount  số tiền COD quầy đã nhận từ tài xế ngoài; NULL: không có khoản này
--   cod_received_by      nhân viên đã nhận tiền (người bấm "Hoàn tất")
--   cod_received_at      thời điểm nhận
ALTER TABLE orders
  ADD COLUMN cod_received_amount INT UNSIGNED NULL AFTER cod_collected,
  ADD COLUMN cod_received_by     INT UNSIGNED NULL AFTER cod_received_amount,
  ADD COLUMN cod_received_at     DATETIME NULL AFTER cod_received_by,
  ADD CONSTRAINT fk_orders_cod_received_by FOREIGN KEY (cod_received_by) REFERENCES users(id) ON DELETE SET NULL;
