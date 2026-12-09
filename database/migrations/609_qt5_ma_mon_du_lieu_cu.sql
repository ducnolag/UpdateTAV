-- Điền mã món cho các món đang có: tiền tố theo danh mục + số thứ tự 3 chữ số theo id trong từng tiền tố
-- (MC001 Mì Cay, MT001 Mì Trộn, AV001 Ăn Vặt, AK001 Ăn Kèm, NU001 Nước Uống; danh mục khác: SP001...).
-- Chỉ điền món chưa có mã nên chạy lại không đổi gì. CSDL mới dựng chưa có món: seed.php tự điền mã sau khi nạp món.
UPDATE products p
  JOIN (
        SELECT x.id, CONCAT(x.prefix, LPAD(ROW_NUMBER() OVER (PARTITION BY x.prefix ORDER BY x.id), 3, '0')) AS sku
          FROM (
                SELECT p2.id,
                       CASE c.slug WHEN 'micay' THEN 'MC' WHEN 'mitron' THEN 'MT' WHEN 'anvat' THEN 'AV'
                                   WHEN 'ankem' THEN 'AK' WHEN 'douong' THEN 'NU' ELSE 'SP' END AS prefix
                  FROM products p2 JOIN categories c ON c.id = p2.category_id
                 WHERE p2.sku IS NULL
               ) x
       ) n ON n.id = p.id
   SET p.sku = n.sku
 WHERE p.sku IS NULL;
