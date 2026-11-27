<?php
namespace App\Services\Payment;

use App\Models\Order;

/**
 * Một phương thức thanh toán khách chọn được ở bước đặt hàng.
 *
 * Đây là điểm áp dụng TÍNH ĐA HÌNH: CheckoutService và CheckoutController chỉ làm việc với interface này,
 * không cần biết đang là COD, chuyển khoản VietQR hay cổng VNPAY. Mỗi lớp cài đặt tự quyết định:
 *  - có đang dùng được không (tiệm đã cấu hình đủ chưa),
 *  - cần làm gì ngay sau khi đơn được tạo (tạo yêu cầu thanh toán hay không),
 *  - đưa khách tới đâu sau khi đặt (trang đơn hàng, hay cổng thanh toán bên ngoài).
 * Thêm phương thức mới (MoMo, ZaloPay...) chỉ cần viết thêm một lớp và khai báo trong PaymentMethods.
 */
interface PaymentMethod
{
    /** Mã lưu trong orders.payment_method: 'cod', 'bank_qr', 'vnpay'. */
    public function code(): string;

    public function title(): string;

    public function description(): string;

    /** Tiệm đã cấu hình đủ để nhận thanh toán bằng cách này chưa. */
    public function isAvailable(): bool;

    /**
     * Chạy NGAY TRONG giao dịch tạo đơn, sau khi đã ghi đơn và chi tiết đơn.
     * Ném ValidationException để huỷ toàn bộ việc đặt hàng (không có gì được ghi).
     */
    public function onOrderCreated(int $orderId, string $orderCode, int $amount, string $now): void;

    /** Đường dẫn đưa khách tới sau khi đặt hàng thành công. */
    public function nextUrl(Order $order): string;
}
