-- UC-6.3 Quản lý hạng thành viên: mức chi tiêu tối thiểu của các hạng không trùng nhau.
-- AdminTierService đã kiểm tra trước khi lưu; chỉ mục duy nhất chặn nốt trường hợp hai người lưu cùng lúc.
-- Nếu lệnh báo trùng dữ liệu: sửa mức chi tiêu của hạng bị trùng ở Quản trị > Hạng thành viên rồi chạy lại.
ALTER TABLE membership_tiers ADD UNIQUE KEY uq_membership_tiers_min_spent (min_spent);
