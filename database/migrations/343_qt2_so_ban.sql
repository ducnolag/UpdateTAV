-- UC-2.3: số bàn của đơn "Tại quán" (tuỳ chọn, khách tự nhập hoặc điền sẵn từ mã QR của bàn); NULL với mọi đơn khác.
ALTER TABLE orders
  ADD COLUMN table_number VARCHAR(20) NULL AFTER fulfillment;
