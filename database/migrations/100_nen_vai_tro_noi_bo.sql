-- D-12: hệ thống có 4 vai trò nội bộ. Thêm "warehouse" (Nhân viên kho) và "shipper" (Người giao hàng) vào users.role.
-- Giá trị mới đặt ở cuối danh sách để các dòng đang có không phải đổi. Hằng và nhãn: App\Models\User.
ALTER TABLE users
  MODIFY role ENUM('customer','staff','owner','warehouse','shipper') NOT NULL DEFAULT 'customer';
