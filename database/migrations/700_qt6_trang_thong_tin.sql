-- UC-6.6 Xem trang thông tin: nội dung trang Chính sách, Hướng dẫn do chủ tiệm sửa trong Quản trị > Trang thông tin.
-- Mỗi trang (khoá = đường dẫn công khai bỏ dấu "/" đầu, ví dụ 'chinh-sach/thanh-toan') có nhiều nhất một dòng.
-- Chưa có dòng, hoặc cột để NULL: website dùng nội dung mặc định của mã nguồn (app/Views/pages/policies, guides).
CREATE TABLE IF NOT EXISTS content_pages (
  page_key         VARCHAR(60) NOT NULL PRIMARY KEY,
  title            VARCHAR(150) NULL,                       -- tiêu đề trang (thẻ title, H1); NULL = tiêu đề mặc định
  meta_description VARCHAR(300) NULL,                       -- mô tả cho Google; NULL = mô tả mặc định
  body             MEDIUMTEXT NULL,                         -- nội dung HTML đã lọc an toàn; NULL = nội dung mặc định
  updated_by       INT UNSIGNED NULL,
  updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
