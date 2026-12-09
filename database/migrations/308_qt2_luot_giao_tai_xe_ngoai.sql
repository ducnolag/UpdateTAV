-- UC-2.17: thông tin tài xế ngoài của TỪNG lượt giao trong sổ phân công (đơn giao lại có thể đi một tài xế khác).
--   carrier       hãng (mã như orders.external_carrier); NULL với lượt của người giao của quán
--   driver_name   tên tài xế
--   driver_phone  số điện thoại tài xế
--   driver_fee    phí thuê tài xế của lượt này; NULL: chưa nhập (nhập lúc chuyển hoặc bổ sung trước khi đơn hoàn tất)
ALTER TABLE delivery_assignments
  ADD COLUMN carrier      VARCHAR(20) NULL AFTER external_driver,
  ADD COLUMN driver_name  VARCHAR(100) NULL AFTER carrier,
  ADD COLUMN driver_phone VARCHAR(15) NULL AFTER driver_name,
  ADD COLUMN driver_fee   INT UNSIGNED NULL AFTER driver_phone;
