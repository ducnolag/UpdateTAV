<?php
namespace App\Services\Payment;

use App\Models\Order;

/** Thanh toán khi nhận hàng: không có bước thanh toán trực tuyến, luôn dùng được. */
class CodPayment implements PaymentMethod
{
    public function code(): string
    {
        return 'cod';
    }

    public function title(): string
    {
        return 'Thanh toán khi nhận hàng (COD)';
    }

    public function description(): string
    {
        return 'Trả tiền mặt cho tiệm lúc nhận món';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function onOrderCreated(int $orderId, string $orderCode, int $amount, string $now): void
    {
        // Không cần tạo yêu cầu thanh toán: tiền thu lúc giao hàng
    }

    public function nextUrl(Order $order): string
    {
        return $order->url();
    }
}
