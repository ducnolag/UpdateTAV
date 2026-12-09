<?php
// Listener của QT-3 Bán tại quầy và kênh sàn (UC-3.1, UC-3.3).
// Danh sách sự kiện, dữ liệu kèm theo và thời điểm phát: docblock đầu app/Core/Events.php.

use App\Core\Events;
use App\Models\Order;
use App\Repositories\Pos\PlatformRepository;
use App\Services\Pos\CounterPointsService;
use App\Services\Pos\PlatformOrderService;

// UC-3.1 bước 9 (D-28): đơn TẠI QUẦY có gắn tài khoản khách vừa hoàn tất thì cộng điểm theo cách tính đang cấu hình và ghi sổ điểm.
// Đây là phần cộng điểm RIÊNG của đơn quầy (CounterPointsService::awardForOrder), không dựa vào đoạn cộng điểm chung của
// OrderService::onCompleted(); awardForOrder tự bỏ qua đơn website / đơn sàn / đơn không gắn tài khoản và mỗi đơn chỉ cộng một lần.
// Chạy trong giao dịch lưu đơn của OrderService::createCounterSale(): tài khoản vừa bị khoá thì ném ValidationException,
// cả đơn không được lưu và giỏ đang soạn được giữ nguyên.
Events::listen('order.completed', static function (array $payload): void {
    if (($payload['user_id'] ?? null) === null) {
        return;
    }
    (new CounterPointsService())->awardForOrder((int) $payload['order_id']);
});

// UC-3.3 bước 9: đơn sàn nhận tự động vừa được tiệm nhận (sang "Đã xác nhận" / "Đang chuẩn bị", dù bấm "Nhận đơn" hay nút
// chuyển trạng thái chung) thì báo "đã nhận" cho sàn, mỗi đơn một lần. Đơn khác không bị ảnh hưởng (kiểm tra orders.via_api).
Events::listen('order.status_changed', static function (array $payload): void {
    $to = $payload['to'] ?? '';
    if ($to !== Order::STATUS_CONFIRMED && $to !== Order::STATUS_PREPARING) {
        return;
    }
    (new PlatformOrderService())->reportAccepted((int) $payload['order_id']);
});

// UC-3.3 bước 11: đơn sàn nhận tự động hoàn tất ("Đã giao tài xế") thì ghi "Đã thanh toán" (khách trả tiền qua sàn).
// Chỉ đụng tới đơn có via_api = 1 và phương thức "Thanh toán qua sàn".
Events::listen('order.completed', static function (array $payload): void {
    (new PlatformRepository())->markPaidIfChannelOrder((int) $payload['order_id']);
});
