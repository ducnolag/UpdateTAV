<?php
namespace App\Services\Catalog;

use App\Core\ValidationException;
use App\Repositories\Order\PortionRepository;
use App\Services\System\ActivityLog;

/**
 * "Số phần còn bán" của món (D-14): chủ tiệm nhập ở form sản phẩm. Để trống = không giới hạn; có số thì mỗi đơn đặt trên
 * website trừ dần (CheckoutService), đơn huỷ / quá hạn thanh toán trả lại (listener order.cancelled), về 0 thì khách thấy
 * món "Tạm hết" và không đặt được cho tới khi chủ tiệm nhập số mới. Quầy bán không trừ số này.
 */
class ProductPortionService
{
    public const MAX = 100000;

    private PortionRepository $portions;

    public function __construct(?PortionRepository $portions = null)
    {
        $this->portions = $portions ?? new PortionRepository();
    }

    /**
     * Đọc ô "Số phần còn bán" của form sản phẩm.
     *
     * @param mixed $raw giá trị ô nhập (chuỗi); rỗng hoặc không gửi: không giới hạn
     * @throws ValidationException khi không phải số nguyên trong khoảng cho phép
     */
    public static function fromForm($raw): ?int
    {
        $text = is_string($raw) ? trim($raw) : '';
        if ($text === '') {
            return null;
        }
        if (!ctype_digit($text) || strlen($text) > 6 || (int) $text > self::MAX) {
            throw new ValidationException(
                'Số phần còn bán phải là số nguyên từ 0 đến ' . number_format(self::MAX, 0, ',', '.') . ', hoặc để trống nếu không giới hạn.'
            );
        }
        return (int) $text;
    }

    /** Ghi số phần còn bán của món; có đổi thì ghi nhật ký. */
    public function save(int $productId, ?int $portionLeft, string $productName = ''): void
    {
        $before = $this->portions->portionLeftOf($productId);
        if ($before === $portionLeft) {
            return;
        }
        $this->portions->setPortionLeft($productId, $portionLeft);
        $label = static function (?int $value): string {
            return $value === null ? 'không giới hạn' : (string) $value;
        };
        ActivityLog::record('product.update', 'product', $productId,
            trim($productName . ' - số phần còn bán: ' . $label($before) . ' -> ' . $label($portionLeft), ' -'));
    }
}
