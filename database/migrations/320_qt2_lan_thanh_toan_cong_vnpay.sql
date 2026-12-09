-- UC-2.5, UC-2.7: một lần yêu cầu thanh toán (bảng payments) có thêm trạng thái "Thất bại" (cổng VNPAY báo không thành công)
-- và các cột của cổng thanh toán.
--   received_amount       số tiền thực nhận đã xác minh (khách chuyển dư thì lớn hơn amount); NULL: chưa nhận
--   gateway_attempts      số lần đã tạo yêu cầu gửi sang cổng VNPAY cho dòng này (mỗi lần một mã tham chiếu vnp_TxnRef riêng)
--   gateway_requested_at  lần gần nhất chuyển khách sang cổng
--   gateway_txn_no        mã giao dịch phía cổng (vnp_TransactionNo) khi đã trả
--   gateway_code          mã kết quả cổng trả về (vnp_ResponseCode)
--   failure_reason        lý do thất bại hiển thị cho khách ("Thanh toán chưa thành công: ...")
ALTER TABLE payments
  MODIFY status ENUM('pending','paid','expired','refunded','failed') NOT NULL DEFAULT 'pending',
  ADD COLUMN received_amount      INT UNSIGNED NULL AFTER amount,
  ADD COLUMN gateway_attempts     SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER refund_note,
  ADD COLUMN gateway_requested_at DATETIME NULL AFTER gateway_attempts,
  ADD COLUMN gateway_txn_no       VARCHAR(50) NULL AFTER gateway_requested_at,
  ADD COLUMN gateway_code         VARCHAR(10) NULL AFTER gateway_txn_no,
  ADD COLUMN failure_reason       VARCHAR(255) NULL AFTER gateway_code;
