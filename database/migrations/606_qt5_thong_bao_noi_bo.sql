-- Thông báo nội bộ dùng chung cho khu vực quản trị (chuông ở thanh đầu trang). Mô-đun nào cũng ghi được qua
-- App\Services\System\Notifier::notify(). Lần đầu dùng cho UC-5.9 bước 22 (TT-5.9): báo người lập kết quả duyệt / từ chối.
-- Mỗi dòng là một thông báo gửi cho MỘT tài khoản; read_at NULL = chưa đọc. Thông báo cũ tự dọn theo tham số
-- notification_keep_count (giữ N thông báo mới nhất cho mỗi người nhận).
CREATE TABLE IF NOT EXISTS notifications (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,                         -- người nhận
  type       VARCHAR(60)  NOT NULL,                         -- loại, ví dụ 'stock.change_decided' (để lọc / đánh dấu đã đọc theo loại)
  title      VARCHAR(150) NOT NULL,
  body       VARCHAR(500) NOT NULL DEFAULT '',              -- nội dung ngắn (ví dụ lý do từ chối)
  link       VARCHAR(255) NULL,                             -- đường dẫn nội bộ mở khi bấm vào thông báo
  read_at    DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user (user_id, read_at, id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
