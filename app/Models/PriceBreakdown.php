<?php
namespace App\Models;

/**
 * Kết quả tính tiền của một giỏ hàng: từng khoản kèm nhãn để hiển thị và các con số để lưu vào đơn.
 * Do PricingService tạo ra; trang thanh toán (xem trước) và lúc đặt hàng dùng cùng một kết quả.
 */
class PriceBreakdown
{
    /** Tổng tiền hàng trước mọi ưu đãi. */
    public int $subtotal = 0;
    /** Phần của $subtotal thuộc các dòng giá flash (UC-6.4): không hưởng khuyến mãi tự động, ưu đãi hạng, mã giảm giá (D-18). */
    public int $flashSubtotal = 0;
    /** @var array<int, array{label: string, amount: int}> Từng chương trình tự động đang được áp dụng. */
    public array $promotionRows = [];
    /** Tổng giảm của các chương trình tự động (chưa gồm ưu đãi hạng thành viên). */
    public int $autoPromotionDiscount = 0;
    public ?string $tierLabel = null;
    public int $tierDiscount = 0;
    /** Mã giảm giá hợp lệ đang áp dụng. */
    public ?Coupon $coupon = null;
    /** Mã khách đã nhập (kể cả khi không áp dụng được). */
    public ?string $couponCode = null;
    /** Lý do mã không áp dụng được; null nếu không nhập mã hoặc mã hợp lệ. */
    public ?string $couponError = null;
    /** Mã không áp dụng được vì đã hết tổng lượt dùng (lúc đặt hàng báo "vừa hết lượt sử dụng", UC-6.2). */
    public bool $couponExhausted = false;
    public int $couponDiscount = 0;
    /** Khu vực giao hàng dùng để tính phí; null: đến lấy hoặc chưa chọn khu vực hợp lệ. */
    public ?DeliveryZone $zone = null;
    public int $shippingFee = 0;
    public int $shippingDiscount = 0;

    /** Giá trị lưu vào orders.promotion_discount: chương trình tự động + ưu đãi hạng thành viên. */
    public function promotionDiscount(): int
    {
        return $this->autoPromotionDiscount + $this->tierDiscount;
    }

    /** Tiền hàng sau chương trình tự động và ưu đãi hạng - mốc so với "đơn tối thiểu" của mã. */
    public function merchandiseAfterPromotions(): int
    {
        return max(0, $this->subtotal - $this->promotionDiscount());
    }

    /**
     * Tiền hàng mà mã giảm giá được tính lên: như merchandiseAfterPromotions() nhưng không gồm các dòng giá flash (D-18).
     * Đơn không có dòng flash thì hai con số bằng nhau.
     */
    public function couponBase(): int
    {
        return max(0, $this->subtotal - $this->flashSubtotal - $this->promotionDiscount());
    }

    public function total(): int
    {
        return max(0, $this->subtotal - $this->promotionDiscount() - $this->couponDiscount
            + $this->shippingFee - $this->shippingDiscount);
    }

    /**
     * Các dòng của bảng tóm tắt theo đúng thứ tự tính; amount âm là khoản giảm.
     *
     * @return array<int, array{kind: string, label: string, amount: int}>
     */
    public function rows(bool $delivery = true): array
    {
        $rows = [['kind' => 'subtotal', 'label' => 'Tạm tính', 'amount' => $this->subtotal]];
        foreach ($this->promotionRows as $row) {
            $rows[] = ['kind' => 'discount', 'label' => $row['label'], 'amount' => -$row['amount']];
        }
        if ($this->tierDiscount > 0) {
            $rows[] = ['kind' => 'discount', 'label' => (string) $this->tierLabel, 'amount' => -$this->tierDiscount];
        }
        if ($this->coupon !== null && $this->couponDiscount > 0) {
            $rows[] = ['kind' => 'discount', 'label' => 'Mã ' . $this->coupon->code, 'amount' => -$this->couponDiscount];
        }
        if ($delivery) {
            $rows[] = ['kind' => 'shipping', 'label' => 'Phí giao hàng', 'amount' => $this->shippingFee];
            if ($this->coupon !== null && $this->shippingDiscount > 0) {
                $rows[] = [
                    'kind'   => 'discount',
                    'label'  => 'Mã ' . $this->coupon->code . ' (giảm phí giao hàng)',
                    'amount' => -$this->shippingDiscount,
                ];
            }
        }
        $rows[] = ['kind' => 'total', 'label' => 'Tổng cộng', 'amount' => $this->total()];
        return $rows;
    }
}
