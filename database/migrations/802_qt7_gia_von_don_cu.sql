-- UC-7.5: các dòng món của đơn đã có từ trước khi thêm cột order_items.unit_cost (file 801) không có giá vốn lúc bán.
-- Điền một lần bằng giá vốn ước tính theo định mức và giá vốn bình quân HIỆN TẠI; món chưa có định mức vẫn để NULL
-- (trang Thống kê ghi "chưa đủ dữ liệu"). Chạy lại được: chỉ điền dòng còn NULL.
UPDATE order_items i
  JOIN (SELECT pi.product_id, ROUND(SUM(pi.quantity * g.avg_cost)) AS cost
          FROM product_ingredients pi JOIN ingredients g ON g.id = pi.ingredient_id
         GROUP BY pi.product_id) c ON c.product_id = i.product_id
   SET i.unit_cost = c.cost
 WHERE i.unit_cost IS NULL;
