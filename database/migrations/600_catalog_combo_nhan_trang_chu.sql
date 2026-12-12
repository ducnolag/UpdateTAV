ALTER TABLE tags ADD COLUMN show_home TINYINT(1) NOT NULL DEFAULT 0;

INSERT INTO categories (name, slug, sort_order, is_active)
SELECT 'Combo', 'combo', 100, 1
WHERE NOT EXISTS (SELECT 1 FROM categories WHERE slug = 'combo');

UPDATE products SET category_id = (SELECT id FROM categories WHERE slug = 'combo' LIMIT 1)
WHERE is_combo = 1;

DELETE FROM tags WHERE source = 'combo';
