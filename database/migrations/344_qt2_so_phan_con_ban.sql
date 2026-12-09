-- D-14: "số phần còn bán" của món. NULL (để trống) = không giới hạn. Đặt hàng trên website trừ bằng lệnh có điều kiện
-- (UPDATE ... WHERE portion_left >= số lượng) nên hai khách cùng đặt phần cuối chỉ một người được; đơn huỷ / quá hạn
-- thanh toán thì trả lại phần (xem order_items.portion_held). Chủ tiệm nhập ở form sản phẩm.
ALTER TABLE products
  ADD COLUMN portion_left INT UNSIGNED NULL AFTER status;
