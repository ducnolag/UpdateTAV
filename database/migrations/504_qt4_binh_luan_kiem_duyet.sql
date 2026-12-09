-- UC-4.5, UC-4.11 (D-56, D-62): bình luận xử lý như đánh giá. is_visible vẫn là cờ "đang hiện dưới bài" (các câu truy vấn cũ đọc cột này);
-- các cột mới ghi lý do không hiện và dấu vết.
--   status         'visible' đang hiện | 'pending' vướng từ cấm (khách chọn "Vẫn gửi"), chờ xem lại | 'hidden' tiệm giữ ẩn / ẩn vì vi phạm
--   hidden_reason  lý do ẩn (khách thấy); moderated_by / moderated_at: người duyệt, ẩn, hiện lại gần nhất
--   edit_count     số lần khách đã sửa (tối đa comment_edit_max lần trong comment_edit_hours giờ); edited_at: lần sửa gần nhất -> nhãn "(đã sửa)"
--   deleted_at     khách tự xoá: KHÔNG xoá dòng (bình luận đã xoá vẫn tính vào giới hạn 5 mỗi bài / 20 mỗi ngày), chỉ đánh dấu và gỡ khỏi bài
ALTER TABLE post_comments
  ADD COLUMN status ENUM('visible','pending','hidden') NOT NULL DEFAULT 'visible' AFTER is_visible,
  ADD COLUMN banned_words VARCHAR(255) NULL AFTER status,
  ADD COLUMN hidden_reason VARCHAR(255) NULL AFTER banned_words,
  ADD COLUMN moderated_by INT UNSIGNED NULL AFTER hidden_reason,
  ADD COLUMN moderated_at DATETIME NULL AFTER moderated_by,
  ADD COLUMN edit_count TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER moderated_at,
  ADD COLUMN edited_at DATETIME NULL AFTER edit_count,
  ADD COLUMN deleted_at DATETIME NULL AFTER edited_at,
  ADD COLUMN deleted_by INT UNSIGNED NULL AFTER deleted_at,
  ADD INDEX idx_post_comments_user_time (user_id, created_at),
  ADD INDEX idx_post_comments_status (status, deleted_at);
