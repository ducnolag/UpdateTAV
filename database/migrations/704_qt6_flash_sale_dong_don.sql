-- UC-6.4 (D-88): dòng đơn mua theo giá flash trỏ tới món của đợt (để đếm số suất mỗi khách đã mua) và ghi số suất còn giữ.
-- flash_held > 0: suất đang giữ; về 0 khi đơn Hoàn tất (đã chuyển thành suất đã dùng) hoặc khi đơn huỷ (đã trả suất),
-- nên việc dùng / trả suất chỉ xảy ra đúng một lần.
ALTER TABLE order_items
  ADD COLUMN flash_sale_item_id INT UNSIGNED NULL AFTER portion_held,
  ADD COLUMN flash_held SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER flash_sale_item_id,
  ADD CONSTRAINT fk_order_items_flash_sale_item FOREIGN KEY (flash_sale_item_id) REFERENCES flash_sale_items(id) ON DELETE SET NULL;
