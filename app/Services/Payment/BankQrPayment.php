<?php
namespace App\Services\Payment;

use App\Models\Order;
use App\Services\PaymentService;

/**
 * Chuyển khoản ngân hàng bằng mã QR (ảnh QR có sẵn của tiệm, hoặc VietQR sinh theo từng đơn).
 * Tiền về được webhook SePay báo và tự xác nhận, hoặc nhân viên xác nhận tay.
 */
class BankQrPayment implements PaymentMethod
{
    private PaymentService $payments;

    public function __construct(PaymentService $payments)
    {
        $this->payments = $payments;
    }

    public function code(): string
    {
        return 'bank_qr';
    }

    public function title(): string
    {
        return $this->payments->staticQrEnabled() ? 'Chuyển khoản qua mã QR' : 'Chuyển khoản ngân hàng (VietQR)';
    }

    public function description(): string
    {
        return $this->payments->staticQrEnabled()
            ? 'Quét mã QR của tiệm để chuyển khoản; tiệm xác nhận đơn khi nhận được tiền'
            : 'Quét mã VietQR bằng app ngân hàng, đơn được xác nhận tự động';
    }

    public function isAvailable(): bool
    {
        return $this->payments->bankQrEnabled();
    }

    public function onOrderCreated(int $orderId, string $orderCode, int $amount, string $now): void
    {
        $this->payments->createForOrder($orderId, $orderCode, $amount, $now);
    }

    /** Trang đơn hàng hiện mã QR và đếm ngược thời gian chờ tiền. */
    public function nextUrl(Order $order): string
    {
        return $order->url();
    }
}
