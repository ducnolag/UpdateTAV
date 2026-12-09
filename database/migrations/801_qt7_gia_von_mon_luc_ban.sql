-- UC-7.5 (D-69, D-89): lãi gộp ước tính = doanh thu sau hoàn - giá vốn, giá vốn = số lượng bán x GIÁ VỐN MÓN LÚC BÁN.
-- unit_cost là giá vốn một phần của món lúc bán (đồng) = tổng (định mức nguyên liệu x giá vốn bình quân của nguyên liệu)
-- tại thời điểm đơn được tạo; NULL: lúc bán món chưa khai báo định mức nên chưa tính được giá vốn.
-- Cột do listener config/listeners/qt7_quan_tri.php ghi (sự kiện order.placed, order.completed), không sửa lại về sau.
ALTER TABLE order_items
  ADD COLUMN unit_cost INT UNSIGNED NULL AFTER unit_price;
