-- UC-4.1, UC-4.2, UC-4.9 (D-09, D-23, D-29..D-32, D-39, D-74): MỘT đánh giá cho CẢ ĐƠN đặt trên website đã hoàn tất.
-- Bảng reviews cũ (mỗi dòng một món) được giữ làm "bản chiếu" của đánh giá lên từng món còn bán trong đơn
-- (reviews.order_review_id, migration 502): trang món và điểm trung bình của món vẫn đọc từ reviews.is_visible như cũ.
--   status              'visible' đang hiện ở các món | 'pending' vướng từ cấm (khách chọn "Vẫn gửi"), chờ tiệm xem lại
--                       | 'hidden' tiệm giữ ẩn / ẩn vì vi phạm (kèm hidden_reason, khách thấy lý do)
--   first_submitted_at  lần gửi đánh giá ĐẦU TIÊN của đơn: mốc tính hạn sửa / xoá / đánh giá lại, không bao giờ đặt lại (D-74)
--   is_rereview         0: bản gửi lần đầu | 1: bản đã sửa hoặc gửi lại sau khi xoá (không còn thưởng thường, chỉ còn quà đánh giá lại)
--   deleted_at          khách tự xoá (đánh giá 1-2 sao, trong hạn): gỡ khỏi mọi món, gửi lại được trong hạn cũ
--   handle_status       việc xử lý của nhân viên (UC-4.9): 'none' không cần | 'open' cần liên hệ khách
--                       | 'agreed' khách đồng ý đánh giá lại (đang chờ bản mới) | 'closed' đã đóng
--   handle_result       kết quả liên hệ / lý do đóng: agreed | declined | self_deleted | unreachable | rereviewed | edited | expired
--   contact_attempts    số lần liên hệ không được (đủ review_contact_max_attempts lần thì chủ tiệm quyết)
--   rewarded_points     điểm thưởng đã trao cho đánh giá này (mỗi đơn một lần, D-09); rewarded_at: lúc trao
CREATE TABLE IF NOT EXISTS order_reviews (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id           INT UNSIGNED NOT NULL,
  user_id            INT UNSIGNED NOT NULL,
  rating             TINYINT UNSIGNED NOT NULL,
  comment            VARCHAR(1000) NULL,
  status             ENUM('visible','pending','hidden') NOT NULL DEFAULT 'visible',
  banned_words       VARCHAR(255) NULL,
  hidden_reason      VARCHAR(255) NULL,
  moderated_by       INT UNSIGNED NULL,
  moderated_at       DATETIME NULL,
  is_rereview        TINYINT(1) NOT NULL DEFAULT 0,
  edit_count         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  first_submitted_at DATETIME NOT NULL,
  submitted_at       DATETIME NOT NULL,
  deleted_at         DATETIME NULL,
  deleted_by         INT UNSIGNED NULL,
  handle_status      ENUM('none','open','agreed','closed') NOT NULL DEFAULT 'none',
  handle_result      VARCHAR(20) NULL,
  handle_note        VARCHAR(500) NULL,
  contact_attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_contact_at    DATETIME NULL,
  handled_by         INT UNSIGNED NULL,
  handle_closed_at   DATETIME NULL,
  rewarded_points    INT UNSIGNED NULL,
  rewarded_at        DATETIME NULL,
  UNIQUE KEY uq_order_reviews_order (order_id),
  FOREIGN KEY (order_id)     REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)      REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (deleted_by)   REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (handled_by)   REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_order_reviews_queue (status, handle_status, deleted_at),
  INDEX idx_order_reviews_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
