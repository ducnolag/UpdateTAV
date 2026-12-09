<?php
// Listener của mô-đun flash sale (UC-6.4, D-88).
// Danh sách sự kiện, dữ liệu kèm theo và thời điểm phát: docblock đầu app/Core/Events.php.

use App\Core\Events;
use App\Services\Promotion\FlashSaleService;

// Đơn bị huỷ theo bất kỳ đường nào trước khi hoàn tất (khách huỷ, tiệm huỷ, kết thúc đơn giao thất bại, tự huỷ khi quá hạn
// thanh toán): trả các suất flash đơn còn giữ. Chạy trong giao dịch huỷ đơn (dòng đơn đang bị khoá); dấu giữ trên dòng món
// được xoá ngay nên mỗi đơn chỉ trả đúng một lần. Lượt mã do OrderService trả, số phần còn bán do listener ở
// config/listeners/qt2_dat_hang.php trả: ba khoản xử lý riêng.
Events::listen('order.cancelled', static function (array $payload): void {
    (new FlashSaleService())->releaseOfOrder((int) $payload['order_id']);
});

// Đơn Hoàn tất (kể cả COD): suất flash còn giữ chuyển thành suất đã dùng, không quay lại khả dụng.
Events::listen('order.completed', static function (array $payload): void {
    (new FlashSaleService())->consumeOfOrder((int) $payload['order_id']);
});
