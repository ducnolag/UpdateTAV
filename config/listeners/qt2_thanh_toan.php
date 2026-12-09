<?php
// Listener của cụm thanh toán, hoàn tiền và email QT-2.
// Danh sách sự kiện, dữ liệu kèm theo và thời điểm phát: docblock đầu app/Core/Events.php.

use App\Core\Events;
use App\Services\Shared\MailQueue;

// UC-2.12 bước 6: mỗi lần đơn đổi trạng thái (đã xác nhận, đang giao, hoàn tất, bị huỷ, giao thất bại) xếp một email ngắn
// vào hàng chờ. Dòng hàng chờ nằm trong giao dịch đổi trạng thái: giao dịch bị huỷ thì không có thư; thư chỉ được gửi sau khi
// trạng thái đã lưu xong (MailQueue). Khách đã tắt email trạng thái thì không xếp (trừ thư huỷ đơn); đơn tại quầy / đơn sàn
// không có email thì không xếp. Lỗi khi xếp thư chỉ ghi nhật ký, không chặn việc đổi trạng thái.
Events::listen('order.status_changed', static function (array $payload): void {
    try {
        MailQueue::pushOrderStatus((int) ($payload['order_id'] ?? 0), (string) ($payload['to'] ?? ''));
    } catch (\Throwable $e) {
        error_log('[thu] Không xếp được email trạng thái của đơn #' . (int) ($payload['order_id'] ?? 0) . ' vào hàng chờ: ' . $e->getMessage());
    }
});
