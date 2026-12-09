-- D-14, D-88: số phần của món mà dòng đơn này đã trừ vào products.portion_left lúc đặt (0: món không giới hạn số phần).
-- Khi đơn huỷ / quá hạn thanh toán, số này được cộng trả lại cho món rồi đặt về 0, nên chỉ trả đúng một lần.
ALTER TABLE order_items
  ADD COLUMN portion_held SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER quantity;
