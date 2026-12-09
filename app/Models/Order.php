<?php
namespace App\Models;

/** Một đơn hàng. Các khoản tiền là số đã chốt lúc đặt, không tính lại khi giá món thay đổi. */
class Order
{
    // Trạng thái đơn (cột orders.status)
    public const STATUS_PENDING   = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_SHIPPING  = 'shipping';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    /** Giao thất bại: người giao đã đi giao nhưng không giao được. Bước chuyển tới / đi do quy trình giao hàng khai báo (UC-2.19). */
    public const STATUS_FAILED    = 'failed';

    public const STATUS_LABELS = [
        self::STATUS_PENDING   => 'Chờ xác nhận',
        self::STATUS_CONFIRMED => 'Đã xác nhận',
        self::STATUS_PREPARING => 'Đang chuẩn bị',
        self::STATUS_SHIPPING  => 'Đang giao',
        self::STATUS_COMPLETED => 'Hoàn tất',
        self::STATUS_CANCELLED => 'Đã huỷ',
        self::STATUS_FAILED    => 'Giao thất bại',
    ];
    public const PAYMENT_METHOD_LABELS = [
        'cod'     => 'Thanh toán khi nhận hàng (COD)',
        'bank_qr' => 'Chuyển khoản ngân hàng (VietQR)',
        'momo_qr' => 'Quét mã QR của tiệm (MoMo)',
        'vnpay'   => 'Thanh toán online qua VNPAY',
        'cash'    => 'Tiền mặt',
        'channel' => 'Thanh toán qua sàn',
    ];
    /** Nhãn của COD với đơn website đến lấy / tại quán: khách trả tiền tại quầy khi nhận món (UC-2.6). */
    public const COUNTER_PAYMENT_LABEL = 'Trả tại quầy';
    /** Cách nhận hàng (cột orders.fulfillment). 'dine_in': đặt trên website khi đang ở quán, lấy món tại quầy (D-11). */
    public const FULFILLMENT_LABELS = [
        'delivery' => 'Giao tận nơi',
        'pickup'   => 'Đến lấy tại tiệm',
        'dine_in'  => 'Tại quán (lấy tại quầy)',
    ];
    /** Các phương thức trả trước (có yêu cầu thanh toán trong bảng payments): chuyển khoản VietQR, ảnh mã QR của tiệm, cổng VNPAY. */
    public const TRANSFER_METHODS = ['bank_qr', 'momo_qr', 'vnpay'];
    /**
     * Trạng thái tiền của đơn (cột orders.payment_status), tính từ sổ tiền: khoản thu đã xác minh và khoản hoàn đã xác nhận.
     * "Đã hoàn toàn bộ" chỉ ghi khi tổng đã hoàn đủ số thực trả (UC-2.16); khoản hoàn nằm ở sổ hoàn tiền (bảng refunds).
     */
    public const PAYMENT_STATUS_LABELS = [
        'unpaid'         => 'Chưa thanh toán',
        'paid'           => 'Đã thanh toán',
        'partial_refund' => 'Đã hoàn một phần',
        'refunded'       => 'Đã hoàn toàn bộ',
    ];

    public int $id;
    public string $code;
    public int $channelId = 0;
    /** Mã đơn trên sàn (chỉ với đơn sàn được ghi chi tiết). */
    public ?string $externalCode = null;
    public ?int $userId;
    /** Nhân viên tạo đơn (bán tại quầy) hoặc xử lý đơn. */
    public ?int $staffId = null;
    public string $fulfillment;
    /** Số bàn của đơn "Tại quán" (khách tự nhập, có thể trống). */
    public ?string $tableNumber = null;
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
    public ?string $customerName = null;
    public ?string $customerEmail = null;
    // Giao hàng (UC-2.17 - UC-2.20). shipperName / shipperPhone chỉ có khi câu truy vấn JOIN thêm tài khoản người giao.
    /** Người giao của quán đang được phân công (null: chưa phân công, hoặc giao bằng tài xế ngoài). */
    public ?int $shipperId = null;
    public ?string $shipperName = null;
    public ?string $shipperPhone = null;
    /** Đơn giao bằng tài xế ngoài (không có tài khoản trên hệ thống). */
    public bool $externalDriver = false;
    /** Tài xế ngoài của lần giao hiện tại: mã hãng (EXTERNAL_CARRIERS), tên và số điện thoại tài xế (có thể chưa có). */
    public ?string $externalCarrier = null;
    public ?string $externalDriverName = null;
    public ?string $externalDriverPhone = null;
    /** Tổng phí thuê tài xế ngoài tiệm đã trả cho đơn (chi phí của tiệm, không nằm trong tổng tiền của khách). */
    public int $externalDriverFee = 0;
    /** Phí giao phát sinh tiệm chịu khi đơn đã thanh toán được giao lại sang khu vực phí cao hơn (UC-2.19). */
    public int $extraShippingCost = 0;
    /** Số lần đã giao lại sau khi giao thất bại. */
    public int $redeliveryCount = 0;
    /** Mã lý do của lần giao thất bại gần nhất và phần ghi rõ của người giao. */
    public ?string $failureReason = null;
    public ?string $failureNote = null;
    public ?string $deliveredAt = null;
    /** Tiền COD người giao đã thu của khách (null: không thu). */
    public ?int $codCollected = null;
    /** Tiền COD quầy nhận thẳng từ tài xế ngoài khi hoàn tất đơn (null: không có), người nhận và thời điểm nhận. */
    public ?int $codReceivedAmount = null;
    public ?int $codReceivedBy = null;
    public ?string $codReceivedAt = null;
    // Đơn nhận từ sàn tự động (UC-3.3)
    /** Đơn do sàn gửi qua API (false: đơn web, đơn quầy, đơn sàn ghi tay). */
    public bool $viaApi = false;
    /** Số dòng món của sàn chưa ghép với món của tiệm (> 0: cảnh báo để nhân viên ghép tay). */
    public int $unmappedCount = 0;
    /** Lúc nhân viên bấm "Sẵn sàng" (đã báo sàn); null: chưa báo. */
    public ?string $platformReadyAt = null;
    /** Lúc sàn báo huỷ khi đơn đã hoàn tất (không huỷ, chờ đối soát ở UC-3.2); null: không có. */
    public ?string $platformLateCancelAt = null;

    public static function fromRow(array $row): self
    {
        $o = new self();
        $o->id                = (int) $row['id'];
        $o->code              = $row['code'];
        $o->channelId         = (int) ($row['channel_id'] ?? 0);
        $o->externalCode      = $row['external_code'] ?? null;
        $o->userId            = isset($row['user_id']) ? (int) $row['user_id'] : null;
        $o->staffId           = isset($row['staff_id']) ? (int) $row['staff_id'] : null;
        $o->fulfillment       = $row['fulfillment'];
        $o->tableNumber       = $row['table_number'] ?? null;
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
        $o->shipperId         = isset($row['shipper_id']) ? (int) $row['shipper_id'] : null;
        $o->shipperName       = $row['shipper_name'] ?? null;
        $o->shipperPhone      = $row['shipper_phone'] ?? null;
        $o->externalDriver    = !empty($row['external_driver']);
        $o->externalCarrier     = $row['external_carrier'] ?? null;
        $o->externalDriverName  = $row['external_driver_name'] ?? null;
        $o->externalDriverPhone = $row['external_driver_phone'] ?? null;
        $o->externalDriverFee   = (int) ($row['external_driver_fee'] ?? 0);
        $o->extraShippingCost   = (int) ($row['extra_shipping_cost'] ?? 0);
        $o->redeliveryCount   = (int) ($row['redelivery_count'] ?? 0);
        $o->failureReason     = $row['failure_reason'] ?? null;
        $o->failureNote       = $row['failure_note'] ?? null;
        $o->deliveredAt       = $row['delivered_at'] ?? null;
        $o->codCollected      = isset($row['cod_collected']) ? (int) $row['cod_collected'] : null;
        $o->codReceivedAmount = isset($row['cod_received_amount']) ? (int) $row['cod_received_amount'] : null;
        $o->codReceivedBy     = isset($row['cod_received_by']) ? (int) $row['cod_received_by'] : null;
        $o->codReceivedAt     = $row['cod_received_at'] ?? null;
        $o->viaApi               = !empty($row['via_api']);
        $o->unmappedCount        = (int) ($row['unmapped_count'] ?? 0);
        $o->platformReadyAt      = $row['platform_ready_at'] ?? null;
        $o->platformLateCancelAt = $row['platform_late_cancel_at'] ?? null;
        return $o;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function paymentMethodLabel(): string
    {
        // COD của đơn đến lấy / tại quán là "Trả tại quầy" (UC-2.6); đơn bán tại quầy dùng 'cash' nên không đi qua đây
        if ($this->paymentMethod === 'cod' && !$this->isDelivery()) {
            return self::COUNTER_PAYMENT_LABEL;
        }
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

    /** Đơn trả trước (VietQR, ảnh mã QR của tiệm hoặc cổng VNPAY): chỉ xử lý tiếp khi tiền đã về. */
    public function isPrepaidTransfer(): bool
    {
        return in_array($this->paymentMethod, self::TRANSFER_METHODS, true);
    }

    /** Đã hoàn toàn bộ số khách thực trả. */
    public function isRefunded(): bool
    {
        return $this->paymentStatus === 'refunded';
    }

    /** Đã hoàn một phần số khách thực trả (còn phần chưa hoàn). */
    public function isPartiallyRefunded(): bool
    {
        return $this->paymentStatus === 'partial_refund';
    }

    /** Đơn đã từng có khoản thu được xác minh (kể cả khi sau đó đã hoàn một phần hay toàn bộ). */
    public function hasReceivedMoney(): bool
    {
        return $this->paymentStatus !== 'unpaid';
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

    /** Đơn đặt trên website với hình thức "Tại quán (lấy tại quầy)". */
    public function isDineIn(): bool
    {
        return $this->fulfillment === 'dine_in';
    }

    /** Nhãn cách nhận hàng; đơn tại quán có số bàn thì kèm "bàn <số>". */
    public function fulfillmentLabel(): string
    {
        $label = self::FULFILLMENT_LABELS[$this->fulfillment] ?? $this->fulfillment;
        return $this->isDineIn() && $this->tableNumber !== null && $this->tableNumber !== ''
            ? $label . ' · bàn ' . $this->tableNumber
            : $label;
    }

    /** Đơn đã có người giao: người giao của quán hoặc tài xế ngoài (UC-2.17). */
    public function hasCourier(): bool
    {
        return $this->shipperId !== null || $this->externalDriver;
    }

    /** Hãng tài xế ngoài (UC-2.17). Mã lưu ở orders.external_carrier và delivery_assignments.carrier. */
    public const EXTERNAL_CARRIERS = ['grab' => 'Grab', 'shopeefood' => 'ShopeeFood', 'be' => 'Be', 'other' => 'Khác'];

    /** Cách gọi tài xế ngoài của đơn: "Tài xế Grab"; hãng "Khác" hoặc chưa ghi hãng thì "Tài xế ngoài". */
    public function externalCarrierLabel(): string
    {
        return self::carrierLabel($this->externalCarrier);
    }

    public static function carrierLabel(?string $carrier): string
    {
        return $carrier !== null && $carrier !== 'other' && isset(self::EXTERNAL_CARRIERS[$carrier])
            ? 'Tài xế ' . self::EXTERNAL_CARRIERS[$carrier]
            : 'Tài xế ngoài';
    }

    /** Số tiền người giao phải thu của khách khi giao: đơn đã thanh toán thì 0. */
    public function amountToCollect(): int
    {
        return $this->paymentStatus === 'unpaid' ? $this->total : 0;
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
