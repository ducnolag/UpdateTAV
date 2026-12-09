-- Bình luận cũ đang bị ẩn (is_visible = 0) trước khi có cột status: coi là "tiệm đã ẩn".
UPDATE post_comments SET status = 'hidden' WHERE is_visible = 0 AND status = 'visible' AND deleted_at IS NULL;
