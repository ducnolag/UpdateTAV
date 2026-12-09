-- UC-2.5, UC-2.15: giao dịch tiền vào chưa khớp ghi thêm đơn mà hệ thống nhận ra (nếu có) và lý do không tự khớp,
-- để nhân viên đối soát ở trang Giao dịch chưa khớp.
--   order_id  đơn tìm được theo nội dung chuyển khoản / mã tham chiếu (NULL: không nhận ra đơn nào)
--   mismatch  'no_order' không tìm ra đơn | 'underpaid' thiếu tiền | 'late' tiền về sau hạn | 'cancelled' đơn đã huỷ
--             | 'not_pending' đơn không còn chờ tiền | 'amount' số tiền cổng báo không khớp đơn
ALTER TABLE bank_transactions
  ADD COLUMN order_id INT UNSIGNED NULL AFTER payment_id,
  ADD COLUMN mismatch VARCHAR(20) NULL AFTER order_id,
  ADD INDEX idx_bank_txn_order (order_id);
