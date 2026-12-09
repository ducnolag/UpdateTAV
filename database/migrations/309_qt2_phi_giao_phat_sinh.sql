-- UC-2.19: phí giao phát sinh tiệm chịu. Đơn ĐÃ thanh toán được giao lại sang khu vực có phí giao cao hơn thì
-- tổng tiền của khách giữ nguyên (không thu / trả thêm); phần chênh (phí khu vực mới - phí giao đã tính cho khách,
-- nếu dương) ghi vào cột này như một chi phí của tiệm, cùng loại với phí thuê tài xế ngoài. 0: không phát sinh.
ALTER TABLE orders
  ADD COLUMN extra_shipping_cost INT UNSIGNED NOT NULL DEFAULT 0 AFTER shipping_discount;
