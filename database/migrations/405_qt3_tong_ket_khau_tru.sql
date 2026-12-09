-- UC-3.2 Nhập tổng kết doanh thu sàn:
--   other_deduction  khoản khấu trừ khác của sàn (bước 5c); tiền nhận = doanh thu - phí sàn - khấu trừ khác
--   updated_at       thời điểm nhập gần nhất; nhập lại (ghi đè) thì created_by và updated_at ghi theo lần nhập sau cùng (bước 7)
ALTER TABLE channel_daily_summaries
  ADD COLUMN other_deduction INT UNSIGNED NOT NULL DEFAULT 0 AFTER channel_fee,
  ADD COLUMN updated_at      DATETIME NULL AFTER created_at;
