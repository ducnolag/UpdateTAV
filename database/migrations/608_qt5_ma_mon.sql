-- Mã món (SKU): mã riêng của từng món, dùng ở danh sách / form sản phẩm, tìm kiếm ở quản trị, cột "Mã món" của file CSV bảng giá
-- (UC-5.7), file xuất CSV sản phẩm và API v1. Duy nhất. Cột cho phép NULL chỉ để dữ liệu nạp ngoài form (seed) không lỗi;
-- form sản phẩm luôn ghi mã (để trống thì hệ thống tự sinh mã kế tiếp theo danh mục). Điền mã cho món đang có: file 609.
ALTER TABLE products
  ADD COLUMN sku VARCHAR(20) NULL AFTER id,
  ADD UNIQUE INDEX uq_products_sku (sku);
