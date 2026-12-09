-- UC-4.2, UC-4.9: dấu vết của một đánh giá để quán tra cứu (ai gửi / sửa / xoá / cho hiện / ẩn / ghi kết quả liên hệ, lúc nào).
--   action  submit | resubmit | edit | delete | show | keep_hidden | hide | contact | reward | gift | close
--   rating, comment: nội dung của bản đánh giá tại thời điểm đó (với submit / resubmit / edit / delete)
CREATE TABLE IF NOT EXISTS order_review_history (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  review_id  INT UNSIGNED NOT NULL,
  action     VARCHAR(20) NOT NULL,
  rating     TINYINT UNSIGNED NULL,
  comment    VARCHAR(1000) NULL,
  note       VARCHAR(500) NULL,
  actor_id   INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (review_id) REFERENCES order_reviews(id) ON DELETE CASCADE,
  FOREIGN KEY (actor_id)  REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_order_review_history (review_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
