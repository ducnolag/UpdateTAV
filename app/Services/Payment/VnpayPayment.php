<?php
namespace App\Services\Payment;

use App\Models\Order;
use App\Services\PaymentService;

/**
 * Cổng thanh toán VNPAY (thẻ ATM nội địa, thẻ quốc tế, QR ngân hàng).
 * Sau khi đặt, khách được chuyển sang trang thanh toán của VNPAY; VNPAY báo kết quả về qua
 * IPN (máy chủ gọi máy chủ) và Return URL (trình duyệt của khách quay lại). Xem VnpayGateway.
 */
class VnpayPayment implements PaymentMethod
{
    private PaymentService $payments;
    private VnpayGateway $gateway;

    public function __construct(PaymentService $payments, ?VnpayGateway $gateway = null)
    {
        $this->payments = $payments;
        $this->gateway  = $gateway ?? new VnpayGateway();
    }

    public function code(): string
    {
        return 'vnpay';
    }

    public function title(): string
    {
        return 'Thanh toán online qua VNPAY';
    }

    public function description(): string
    {
        return 'Thẻ ATM, thẻ Visa/Master/JCB hoặc quét QR bằng app ngân hàng trên cổng VNPAY';
    }

    public function isAvailable(): bool
    {
        return $this->gateway->isConfigured();
    }

    public function onOrderCreated(int $orderId, string $orderCode, int $amount, string $now): void
    {
        $this->payments->createRequest($orderId, 'vnpay', $orderCode, $amount, $now);
    }

    /** Qua route trung gian để mỗi lần bấm "Thanh toán" đều sinh URL mới có chữ ký và thời hạn đúng. */
    public function nextUrl(Order $order): string
    {
        return '/thanh-toan/vnpay/' . rawurlencode($order->code);
    }
}
