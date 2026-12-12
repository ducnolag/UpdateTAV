-- Lịch lặp của mã giảm giá, khuyến mãi tự động và flash sale. Mỗi chương trình có tối đa một lịch.
-- Đợt hiện tại vẫn nằm ở starts_at / ends_at của chính chương trình; hết đợt thì hệ thống dời sang đợt kế tiếp
-- (mã giảm giá, khuyến mãi: dời giờ trên cùng dòng; flash sale: tạo đợt mới, đợt cũ giữ làm lịch sử).
CREATE TABLE IF NOT EXISTS recurring_schedules (
  id int unsigned NOT NULL AUTO_INCREMENT PRIMARY KEY,                     -- Mã lịch lặp (tự tăng)
  target_type enum('coupon','promotion','flash_sale') NOT NULL,           -- Loại chương trình
  target_id int unsigned NOT NULL,                                        -- Chương trình đang mang đợt hiện tại (với flash sale: đợt mới nhất)
  repeat_unit enum('day','week','month') NOT NULL,                        -- Lặp theo ngày, tuần hay tháng
  repeat_interval smallint unsigned NOT NULL DEFAULT 1,                   -- Mỗi bao nhiêu ngày / tuần / tháng
  missing_day enum('last','skip') NOT NULL DEFAULT 'last',               -- Lặp theo tháng, tháng không có ngày gốc: ngày cuối tháng hoặc bỏ qua
  repeat_until date DEFAULT NULL,                                         -- Không mở đợt nào bắt đầu sau ngày này (NULL: lặp mãi)
  base_starts_at datetime NOT NULL,                                       -- Giờ bắt đầu của đợt gốc (đợt số 0)
  base_ends_at datetime NOT NULL,                                         -- Giờ kết thúc của đợt gốc
  occurrence_index int unsigned NOT NULL DEFAULT 0,                       -- Số thứ tự của đợt hiện tại (0 là đợt gốc)
  is_finished tinyint(1) NOT NULL DEFAULT 0,                              -- Đã hết đợt để mở (quá ngày dừng, hoặc flash sale không còn món hợp lệ)
  created_at datetime NOT NULL DEFAULT current_timestamp(),               -- Thời điểm tạo lịch
  updated_at datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(), -- Lần sửa hoặc dời đợt gần nhất
  UNIQUE KEY uq_recurring_target (target_type, target_id),
  KEY idx_recurring_due (is_finished, target_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
