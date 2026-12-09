<?php
// Listener của QT-4 Sau bán và chăm sóc khách hàng: sổ sự cố tự mở / tự ghi theo sự kiện của mô-đun khác (UC-4.10, D-83, D-86).
// Danh sách sự kiện, dữ liệu kèm theo và thời điểm phát: docblock đầu app/Core/Events.php. QT-4 không phát sự kiện mới.
//
// Các listener ở đây chỉ GHI THÊM vào sổ sự cố, không đổi kết quả của bên phát sự kiện: lỗi khi ghi ticket được ghi vào
// storage/logs/app.log và bỏ qua, để việc ghi nhận tiền về / giao thất bại / nộp tiền COD của mô-đun kia vẫn lưu được.
// Riêng lỗi deadlock (MySQL đã huỷ cả giao dịch) thì ném tiếp cho bên phát xử lý như mọi lỗi CSDL khác.

use App\Core\Events;
use App\Repositories\Support\IncidentRepository;
use App\Services\Support\IncidentService;

$qt4Incident = static function (string $method): callable {
    return static function (array $payload) use ($method): void {
        try {
            (new IncidentRepository())->transaction(static function () use ($method, $payload): void {
                (new IncidentService())->{$method}($payload);
            });
        } catch (\Throwable $e) {
            if ($e instanceof \PDOException && (int) ($e->errorInfo[1] ?? 0) === 1213) {
                throw $e;
            }
            error_log('[qt4-incident] ' . $method . ' lỗi: ' . $e->getMessage());
        }
    };
};

// Tiền về cho đơn đã huỷ / quá hạn thanh toán (UC-2.9, UC-2.10): tự mở ticket "Tiền về cho đơn đã huỷ" để hoàn cho khách.
Events::listen('payment.orphan_transfer', $qt4Incident('onOrphanTransfer'));

// Giao thất bại (UC-2.18, UC-2.19): tự mở ticket "Giao thất bại"; đã có ticket đang mở của đơn thì ghi tiếp lần thất bại mới.
Events::listen('delivery.failed', $qt4Incident('onDeliveryFailed'));

// Nhân viên cho giao lại / kết thúc đơn giao thất bại ở trang đơn (UC-2.19): ticket ghi lại diễn biến.
// Việc ghi bom hàng vẫn ở OrderService::endFailedDelivery, ticket không ghi lần hai.
Events::listen('delivery.redelivery', $qt4Incident('onRedelivery'));
Events::listen('order.delivery_ended', $qt4Incident('onDeliveryEnded'));

// Đơn đang giao lại vừa hoàn tất: khách đã nhận món, ticket hết việc giao lại dở.
Events::listen('order.status_changed', $qt4Incident('onOrderCompleted'));

// Người giao nộp tiền COD lệch (UC-2.20): tự mở ticket để tiệm đối chiếu.
Events::listen('cod.handed_over', $qt4Incident('onCodHandedOver'));

// Khoản hoàn lập từ ticket vừa đổi trạng thái ở sổ hoàn tiền (UC-2.16): đồng bộ "Chờ chuyển tiền" <-> "Đang xử lý" và báo khách.
Events::listen('refund.changed', $qt4Incident('onRefundChanged'));

unset($qt4Incident);
