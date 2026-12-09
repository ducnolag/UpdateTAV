<?php
// Listener của cụm đặt hàng và giỏ QT-2 (UC-2.3, UC-2.13).
// Danh sách sự kiện, dữ liệu kèm theo và thời điểm phát: docblock đầu app/Core/Events.php.

use App\Core\Events;
use App\Repositories\Order\PortionRepository;

// D-14, D-88: đơn bị huỷ theo bất kỳ đường nào (khách huỷ, tiệm huỷ, kết thúc đơn giao thất bại, tự huỷ khi quá hạn
// thanh toán) thì trả lại "số phần còn bán" mà các dòng món của đơn đang giữ. Chạy trong giao dịch huỷ đơn (dòng đơn đang
// bị khoá); dấu giữ trên dòng món được xoá ngay nên mỗi đơn chỉ trả đúng một lần. Lượt mã do OrderService trả, suất flash
// do listener của config/listeners/qt6_flash_sale.php trả: ba khoản xử lý riêng.
Events::listen('order.cancelled', static function (array $payload): void {
    (new PortionRepository())->releaseOfOrder((int) $payload['order_id']);
});
