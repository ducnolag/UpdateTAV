-- UC-3.3: mã món trên sàn của từng dòng món trong đơn nhận qua API (NULL: dòng món của đơn web / quầy / sàn ghi tay).
-- Dòng có external_item_code mà product_id NULL là món sàn chưa ghép với món của tiệm, chờ nhân viên ghép tay.
ALTER TABLE order_items
  ADD COLUMN external_item_code VARCHAR(60) NULL AFTER product_id;
