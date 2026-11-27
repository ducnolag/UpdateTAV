<?php
namespace App\Services\Payment;

use App\Core\ValidationException;
use App\Services\PaymentService;

/** Danh sách các phương thức thanh toán của website (theo thứ tự hiển thị ở trang thanh toán). */
class PaymentMethods
{
    /** @var PaymentMethod[] theo mã */
    private array $methods = [];

    public function __construct(PaymentService $payments)
    {
        foreach ([new CodPayment(), new BankQrPayment($payments), new VnpayPayment($payments)] as $method) {
            $this->methods[$method->code()] = $method;
        }
    }

    /** @return PaymentMethod[] các phương thức đang dùng được, theo mã */
    public function available(): array
    {
        return array_filter($this->methods, static function (PaymentMethod $m): bool {
            return $m->isAvailable();
        });
    }

    /** @throws ValidationException khi mã không tồn tại hoặc phương thức đang tắt */
    public function get(string $code): PaymentMethod
    {
        $method = $this->methods[$code] ?? null;
        if ($method === null || !$method->isAvailable()) {
            throw new ValidationException('Vui lòng chọn phương thức thanh toán.');
        }
        return $method;
    }
}
