-- UC-2.3 (D-11): thêm hình thức nhận "Tại quán (lấy tại quầy)" cho đơn đặt trên website (khách quét mã QR ở quầy / bàn).
-- Chỉ thêm giá trị 'dine_in'; đơn tại quán không có chặng giao hàng như đơn 'pickup'. Nhãn: App\Models\Order::FULFILLMENT_LABELS.
ALTER TABLE orders
  MODIFY fulfillment ENUM('delivery','pickup','dine_in') NOT NULL DEFAULT 'delivery';
