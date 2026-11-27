<?php
namespace App\Models;

/** Một đơn hàng. Các khoản tiền là số đã chốt lúc đặt, không tính lại khi giá món thay đổi. */
class Order
{
    public const STATUS_LABELS = [
        'pending'   => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'preparing' => 'Đang chuẩn bị',
        'shipping'  => 'Đang giao',
        'failed'    => 'Giao thất bại',
        'completed' => 'Hoàn tất',
        'cancelled' => 'Đã huỷ',
    ];
    public const PAYMENT_METHOD_LABELS = [
        'cod'     => 'Thanh toán khi nhận hàng (COD)',
        'bank_qr' => 'Chuyển khoản ngân hàng (VietQR)',
        'vnpay'   => 'VNPAY',
        'cash'    => 'Tiền mặt',
        'channel' => 'Thanh toán qua sàn',
    ];
    public const PAYMENT_STATUS_LABELS = [
        'unpaid'   => 'Chưa thanh toán',
        'paid'     => 'Đã thanh toán',
        'refunded' => 'Đã hoàn tiền',
    ];

    public int $id;
    public string $code;
    public int $channelId = 0;
    /** Mã đơn trên sàn (chỉ với đơn sàn được ghi chi tiết). */
    public ?string $externalCode = null;
    public ?int $userId;
    /** Nhân viên tạo đơn (bán tại quầy) hoặc xử lý đơn. */
    public ?int $staffId = null;
    /** Nhân viên giao hàng được phân công. */
    public ?int $shipperId = null;
    /** Lý do giao thất bại (người giao nhập). */
    public ?string $failedReason = null;
    public string $fulfillment;
    public ?string $receiverName;
    public ?string $phone;
    public ?string $address;
    public ?int $zoneId;
    public ?string $zoneName = null;
    public ?string $note;
    public int $subtotal;
    public int $promotionDiscount;
    public int $couponDiscount;
    public int $shippingFee;
    public int $shippingDiscount;
    /** Phí sàn thu của tiệm (chỉ với đơn sàn). */
    public int $channelFee = 0;
    public int $total;
    public ?int $couponId;
    public ?string $couponCode = null;
    public int $pointsEarned;
    public string $paymentMethod;
    public string $paymentStatus;
    public string $status;
    public ?string $cancelReason;
    public string $createdAt;
    /** Các trường dưới đây chỉ có khi câu truy vấn JOIN thêm bảng (trang quản trị). */
    public ?string $channelCode = null;
    public ?string $channelName = null;
    public ?string $staffName = null;
    public ?string $shipperName = null;
    public ?string $customerName = null;
    public ?string $customerEmail = null;

    public static function fromRow(array $row): self
    {
        $o = new self();
        $o->id                = (int) $row['id'];
        $o->code              = $row['code'];
        $o->channelId         = (int) ($row['channel_id'] ?? 0);
        $o->externalCode      = $row['external_code'] ?? null;
        $o->userId            = isset($row['user_id']) ? (int) $row['user_id'] : null;
        $o->staffId           = isset($row['staff_id']) ? (int) $row['staff_id'] : null;
        $o->shipperId         = isset($row['shipper_id']) ? (int) $row['shipper_id'] : null;
        $o->failedReason      = $row['failed_reason'] ?? null;
        $o->shipperName       = $row['shipper_name'] ?? null;
        $o->fulfillment       = $row['fulfillment'];
        $o->receiverName      = $row['receiver_name'];
        $o->phone             = $row['phone'];
        $o->address           = $row['address'];
        $o->zoneId            = isset($row['zone_id']) ? (int) $row['zone_id'] : null;
        $o->zoneName          = $row['zone_name'] ?? null;
        $o->note              = $row['note'];
        $o->subtotal          = (int) $row['subtotal'];
        $o->promotionDiscount = (int) $row['promotion_discount'];
        $o->couponDiscount    = (int) $row['coupon_discount'];
        $o->shippingFee       = (int) $row['shipping_fee'];
        $o->shippingDiscount  = (int) $row['shipping_discount'];
        $o->channelFee        = (int) ($row['channel_fee'] ?? 0);
        $o->total             = (int) $row['total'];
        $o->couponId          = isset($row['coupon_id']) ? (int) $row['coupon_id'] : null;
        $o->couponCode        = $row['coupon_code'] ?? null;
        $o->pointsEarned      = (int) $row['points_earned'];
        $o->paymentMethod     = $row['payment_method'];
        $o->paymentStatus     = $row['payment_status'];
        $o->status            = $row['status'];
        $o->cancelReason      = $row['cancel_reason'];
        $o->createdAt         = $row['created_at'];
        $o->channelCode       = $row['channel_code'] ?? null;
        $o->channelName       = $row['channel_name'] ?? null;
        $o->staffName         = $row['staff_name'] ?? null;
        $o->customerName      = $row['customer_name'] ?? null;
        $o->customerEmail     = $row['customer_email'] ?? null;
        return $o;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function paymentMethodLabel(): string
    {
        return self::PAYMENT_METHOD_LABELS[$this->paymentMethod] ?? $this->paymentMethod;
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUS_LABELS[$this->paymentStatus] ?? $this->paymentStatus;
    }

    public function isPaid(): bool
    {
        return $this->paymentStatus === 'paid';
    }

    public function isRefunded(): bool
    {
        return $this->paymentStatus === 'refunded';
    }

    /** Tổng các khoản giảm trên tiền hàng (khuyến mãi tự động + mã giảm giá). */
    public function discountTotal(): int
    {
        return $this->promotionDiscount + $this->couponDiscount;
    }

    public function isDelivery(): bool
    {
        return $this->fulfillment === 'delivery';
    }

    /** Địa chỉ đầy đủ để hiển thị: "số nhà, ngõ..., quận". */
    public function fullAddress(): string
    {
        return implode(', ', array_filter([$this->address, $this->zoneName]));
    }

    public function url(): string
    {
        return '/don-hang/' . rawurlencode($this->code);
    }
}
