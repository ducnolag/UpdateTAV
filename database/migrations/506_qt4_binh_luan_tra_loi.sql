-- UC-4.11 bước 7 (D-64): câu trả lời của tiệm cho một bình luận (nhân viên hoặc chủ tiệm viết, hiện ngay dưới bình luận, ghi tên tiệm).
-- Mỗi bình luận một câu trả lời đang hiện (sửa, xoá được); khách xoá bình luận thì câu trả lời bị gỡ theo (deleted_at).
CREATE TABLE IF NOT EXISTS post_comment_replies (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  comment_id INT UNSIGNED NOT NULL,
  staff_id   INT UNSIGNED NULL,
  content    VARCHAR(1000) NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  deleted_at DATETIME NULL,
  deleted_by INT UNSIGNED NULL,
  FOREIGN KEY (comment_id) REFERENCES post_comments(id) ON DELETE CASCADE,
  FOREIGN KEY (staff_id)   REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_post_comment_replies (comment_id, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
