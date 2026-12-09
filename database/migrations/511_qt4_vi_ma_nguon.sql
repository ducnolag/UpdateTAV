-- UC-4.8, UC-4.10: ví mã ghi rõ mã đến từ đâu.
--   source       'redeem' đổi bằng điểm (UC-4.3) | 'gift' quà từ tiệm (UC-4.8) | 'refund' hoàn tiền sự cố bằng mã (UC-4.10)
--                | 'review' mã kèm thưởng đánh giá / quà đánh giá lại (UC-4.1, UC-4.2)
--   gift_id      dòng sổ tặng mã (coupon_gifts) đã đưa mã vào ví
--   is_personal  1: dòng coupons của mã này được tạo riêng cho đúng dòng ví này (tạo nhanh, nâng cấp, hoàn tiền) nên sửa được mức / hạn
--   note         lý do tặng / hoàn (khách thấy)
ALTER TABLE user_coupons
  ADD COLUMN source ENUM('redeem','gift','refund','review') NOT NULL DEFAULT 'redeem' AFTER coupon_id,
  ADD COLUMN gift_id INT UNSIGNED NULL AFTER source,
  ADD COLUMN is_personal TINYINT(1) NOT NULL DEFAULT 0 AFTER gift_id,
  ADD COLUMN note VARCHAR(255) NULL AFTER is_personal,
  ADD COLUMN upgraded_at DATETIME NULL AFTER note;
