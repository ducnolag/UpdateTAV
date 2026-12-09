-- UC-4.11 (D-62): chủ tiệm khoá / mở quyền bình luận của tài khoản spam, kèm lý do. Khách bị khoá không gửi, sửa được bình luận
-- nhưng vẫn xoá được bình luận của mình và vẫn mua hàng bình thường; không có thời hạn, chủ tiệm mở khi muốn.
ALTER TABLE users
  ADD COLUMN comment_locked_at DATETIME NULL AFTER order_status_email,
  ADD COLUMN comment_locked_reason VARCHAR(255) NULL AFTER comment_locked_at,
  ADD COLUMN comment_locked_by INT UNSIGNED NULL AFTER comment_locked_reason;
