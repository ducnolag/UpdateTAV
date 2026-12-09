-- UC-4.5 (D-62): dấu vết sửa, xoá, duyệt của bình luận.
--   action   create | edit | delete | show | keep_hidden | hide | reply | reply_edit | reply_delete
--   content  nội dung bình luận (hoặc câu trả lời) tại thời điểm đó
CREATE TABLE IF NOT EXISTS post_comment_history (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  comment_id INT UNSIGNED NOT NULL,
  action     VARCHAR(20) NOT NULL,
  content    VARCHAR(1000) NULL,
  note       VARCHAR(255) NULL,
  actor_id   INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (comment_id) REFERENCES post_comments(id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id)   REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_post_comment_history (comment_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
