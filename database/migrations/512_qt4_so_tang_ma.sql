-- UC-4.8 (D-27, D-29, D-75): sổ tặng / nâng cấp mã giảm giá của nhân viên và chủ tiệm.
--   kind         'gift' tặng mã mới vào ví | 'upgrade' nâng cấp một mã khách đang có (tăng giá trị hoặc gia hạn)
--   status       'done' đã vào ví / đã có hiệu lực | 'pending' giữ "Chờ đánh giá lại" (D-29) | 'cancelled' đã huỷ (không đánh giá lại,
--                bản mới không đạt, hết hạn đánh giá lại)
--   coupon_id    mã được tặng (gift) hoặc mã của dòng ví trước khi nâng cấp (upgrade); wallet_id: dòng ví liên quan
--   amount       giá trị quy ra tiền của lần tặng / phần tăng thêm khi nâng cấp, để xét mức trần của nhân viên (0: chỉ gia hạn)
--   new_value, new_max_discount, new_ends_at: mức mới của lần nâng cấp (áp ngay, hoặc giữ chờ khi status = 'pending')
--   origin / origin_id  nơi bấm "Tặng mã": review | contact | incident | customer
--   review_id    đánh giá theo đơn mà quà đang chờ (khi là quà đánh giá lại)
CREATE TABLE IF NOT EXISTS coupon_gifts (
  id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  kind             ENUM('gift','upgrade') NOT NULL,
  status           ENUM('done','pending','cancelled') NOT NULL DEFAULT 'done',
  coupon_id        INT UNSIGNED NULL,
  wallet_id        INT UNSIGNED NULL,
  amount           INT UNSIGNED NOT NULL DEFAULT 0,
  new_value        INT UNSIGNED NULL,
  new_max_discount INT UNSIGNED NULL,
  new_ends_at      DATETIME NULL,
  reason           VARCHAR(255) NOT NULL,
  origin           VARCHAR(20) NOT NULL DEFAULT 'customer',
  origin_id        INT UNSIGNED NULL,
  review_id        INT UNSIGNED NULL,
  notify_email     TINYINT(1) NOT NULL DEFAULT 0,
  staff_id         INT UNSIGNED NULL,
  staff_role       VARCHAR(20) NULL,
  created_at       DATETIME NOT NULL,
  resolved_at      DATETIME NULL,
  resolve_note     VARCHAR(255) NULL,
  FOREIGN KEY (user_id)   REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (coupon_id) REFERENCES coupons(id) ON DELETE SET NULL,
  FOREIGN KEY (staff_id)  REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_coupon_gifts_user (user_id, kind, created_at),
  INDEX idx_coupon_gifts_staff (staff_id, created_at),
  INDEX idx_coupon_gifts_review (review_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
