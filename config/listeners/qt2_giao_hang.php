<?php
// Listener của cụm xử lý đơn và giao hàng QT-2 (UC-2.14, UC-2.17 - UC-2.20).
// Danh sách sự kiện, dữ liệu kèm theo và thời điểm phát: docblock đầu app/Core/Events.php.

use App\Core\Events;
use App\Models\Order;
use App\Repositories\Order\DeliveryRepository;

// Giữ sổ phân công giao hàng (delivery_assignments) khớp với trạng thái đơn, dù bước chuyển do ai bấm
// (người giao ở trang Giao hàng, nhân viên ở trang quản trị, khách tự huỷ, hệ thống tự huỷ):
//   -> "Đang giao":  ghi thời điểm lấy hàng vào dòng phân công đang mở;
//   -> "Hoàn tất":   đóng dòng đang mở với kết quả "đã giao";
//   -> "Đã huỷ":     đóng dòng đang mở với kết quả "đã huỷ".
// "Giao thất bại" và đổi người giao do DeliveryService tự đóng dòng (cần lý do / người mới).
// Chạy trong giao dịch của thao tác đổi trạng thái; đơn không có dòng phân công nào đang mở thì không có gì thay đổi.
Events::listen('order.status_changed', static function (array $payload): void {
    $to = $payload['to'] ?? '';
    if (!in_array($to, [Order::STATUS_SHIPPING, Order::STATUS_COMPLETED, Order::STATUS_CANCELLED], true)) {
        return;
    }
    $repo = new DeliveryRepository();
    $now  = date('Y-m-d H:i:s');
    if ($to === Order::STATUS_SHIPPING) {
        $repo->markPickedUp((int) $payload['order_id'], $now);
    } else {
        $repo->closeAssignment((int) $payload['order_id'], $to === Order::STATUS_COMPLETED ? 'delivered' : 'cancelled', $now);
    }
});
