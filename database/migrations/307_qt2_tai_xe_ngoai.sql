-- UC-2.17: tài xế ngoài (nhân viên đặt một tài xế Grab / ShopeeFood / Be rồi nhờ chuyển) của lần giao HIỆN TẠI của đơn.
--   external_carrier       hãng: mã của App\Services\Order\DeliveryService::EXTERNAL_CARRIERS (grab, shopeefood, be, other)
--   external_driver_name   tên tài xế (không bắt buộc, sửa được sau khi đặt xe)
--   external_driver_phone  số điện thoại tài xế (không bắt buộc)
--   external_driver_fee    tổng phí thuê tài xế ngoài tiệm đã trả cho đơn này (cộng mọi lần giao, xem delivery_assignments.driver_fee).
--                          Đây là chi phí của tiệm, KHÔNG nằm trong tổng tiền của khách.
-- Ba cột đầu được xoá khi đơn đổi sang người giao của quán hoặc được giao lại; phí thuê thì giữ.
ALTER TABLE orders
  ADD COLUMN external_carrier      VARCHAR(20) NULL AFTER external_driver,
  ADD COLUMN external_driver_name  VARCHAR(100) NULL AFTER external_carrier,
  ADD COLUMN external_driver_phone VARCHAR(15) NULL AFTER external_driver_name,
  ADD COLUMN external_driver_fee   INT UNSIGNED NOT NULL DEFAULT 0 AFTER external_driver_phone;
