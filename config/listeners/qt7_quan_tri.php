<?php
// Listener của QT-7 Quản trị hệ thống (UC-7.5 Thống kê doanh thu).
// Danh sách sự kiện, dữ liệu kèm theo và thời điểm phát: docblock đầu app/Core/Events.php.

use App\Core\Events;
use App\Repositories\System\AdminStatsRepository;

// Giá vốn món LÚC BÁN (D-69): khi đơn được đặt, ghi giá vốn một phần của từng món vào order_items.unit_cost
// (= tổng định mức x giá vốn bình quân của nguyên liệu tại lúc đó), để lãi gộp ở màn hình Thống kê không đổi
// khi giá nhập về sau thay đổi. Món chưa có định mức thì để trống; lúc đơn hoàn tất thử ghi lại một lần nữa
// cho các dòng còn trống (định mức có thể được khai báo trong lúc đơn đang xử lý).
// Chạy trong giao dịch của thao tác đặt đơn / đổi trạng thái; lỗi ở đây chỉ ghi log, không làm hỏng thao tác chính.
$snapshotItemCosts = static function (array $payload): void {
    $orderId = (int) ($payload['order_id'] ?? 0);
    if ($orderId < 1) {
        return;
    }
    try {
        (new AdminStatsRepository())->snapshotItemCosts($orderId);
    } catch (\Throwable $e) {
        error_log('Không ghi được giá vốn món lúc bán của đơn #' . $orderId . ': ' . $e->getMessage());
    }
};
Events::listen('order.placed', $snapshotItemCosts);
Events::listen('order.completed', $snapshotItemCosts);
unset($snapshotItemCosts);
