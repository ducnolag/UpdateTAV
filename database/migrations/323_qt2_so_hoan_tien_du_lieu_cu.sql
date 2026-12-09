-- Các đơn đã bấm "Đã hoàn tiền" theo cách cũ (hoàn toàn bộ trong một bước, ghi ở payments.status = 'refunded'):
-- chép sang sổ hoàn tiền thành một khoản "Đã hoàn" để số còn được hoàn và thống kê tính đúng. Chạy lại không chép trùng (mã duy nhất).
INSERT IGNORE INTO refunds (code, order_id, source, amount, method, status, note, created_at, resolved_at)
SELECT CONCAT('HTCU', LPAD(p.id, 6, '0')), p.order_id, 'order', p.amount, 'legacy', 'refunded', LEFT(p.refund_note, 200),
       COALESCE(p.refunded_at, p.paid_at, p.created_at), COALESCE(p.refunded_at, p.paid_at, p.created_at)
  FROM payments p
 WHERE p.status = 'refunded';
