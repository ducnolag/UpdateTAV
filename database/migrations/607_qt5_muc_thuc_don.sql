-- Các mục của thực đơn phía khách, theo thứ tự: Mì Trộn, Mì Cay, Ăn Vặt, (Ăn Kèm), Nước Uống, rồi các nhãn Combo, Món mới, Bán chạy.
-- Mọi lệnh đổi dữ liệu theo slug nên chạy được cả trên CSDL đang dùng lẫn CSDL mới dựng (schema.sql + seed.php; seed.php
-- cũng đã ghi sẵn tên và thứ tự này cho trường hợp nạp dữ liệu mẫu SAU khi chạy migration).

-- Danh mục: "Đồ Uống" đổi tên hiển thị thành "Nước Uống", GIỮ slug 'douong' để liên kết cũ không gãy. "Ăn Kèm" giữ nguyên.
UPDATE categories SET name = 'Nước Uống' WHERE slug = 'douong' AND name = 'Đồ Uống';
UPDATE categories SET sort_order = 1 WHERE slug = 'mitron';
UPDATE categories SET sort_order = 2 WHERE slug = 'micay';
UPDATE categories SET sort_order = 3 WHERE slug = 'anvat';
UPDATE categories SET sort_order = 4 WHERE slug = 'ankem';
UPDATE categories SET sort_order = 5 WHERE slug = 'douong';

-- Nhãn khởi tạo còn lại: Bán chạy, Món mới (đổi tên từ "Mới"), Combo. Hai nhãn "Cay", "Chay" chỉ xoá khi chưa món nào gắn.
UPDATE IGNORE tags SET name = 'Món mới', slug = 'mon-moi' WHERE slug = 'moi';
DELETE FROM tags
 WHERE slug IN ('cay', 'chay')
   AND NOT EXISTS (SELECT 1 FROM product_tags pt WHERE pt.tag_id = tags.id);
INSERT IGNORE INTO tags (name, slug) VALUES ('Combo', 'combo');

-- sort_order: thứ tự nhãn trên thanh lọc của khách và trên thẻ món.
-- source: 'manual' = chủ tiệm gắn tay ở form sản phẩm; 'combo' = nhãn đi theo ô "Là combo" của món (products.is_combo),
-- để phía khách chỉ có MỘT nguồn cho mục "Combo": món nào is_combo = 1 thì tự nằm dưới nhãn này, không gắn tay.
ALTER TABLE tags
  ADD COLUMN sort_order INT NOT NULL DEFAULT 100 AFTER slug,
  ADD COLUMN source ENUM('manual','combo') NOT NULL DEFAULT 'manual' AFTER sort_order;

UPDATE tags SET source = 'combo', sort_order = 1 WHERE slug = 'combo';
UPDATE tags SET sort_order = 2 WHERE slug = 'mon-moi';
UPDATE tags SET sort_order = 3 WHERE slug = 'ban-chay';
-- Nhãn "Combo" nếu lỡ đã gắn tay thì bỏ: từ nay chỉ theo products.is_combo
DELETE pt FROM product_tags pt JOIN tags t ON t.id = pt.tag_id WHERE t.source = 'combo';
