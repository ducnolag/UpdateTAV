<?php
namespace App\Models;

/**
 * Một khoản hoàn tiền trong sổ hoàn tiền dùng chung của UC-2.16 và UC-4.10 (bảng refunds, D-86).
 * Khoản được GIỮ (chiếm hạn mức hoàn của đơn) trước khi chi; chỉ thành "Đã hoàn" khi xác nhận chi thành công.
 */
class Refund
{
    public const STATUS_HELD      = 'held';
    public const STATUS_RECONCILE = 'reconcile';
    public const STATUS_REFUNDED  = 'refunded';
    public const STATUS_RELEASED  = 'released';

    public const STATUS_LABELS = [
        self::STATUS_HELD      => 'Đang giữ, chờ chi',
        self::STATUS_RECONCILE => 'Chờ đối soát',
        self::STATUS_REFUNDED  => 'Đã hoàn',
        self::STATUS_RELEASED  => 'Đã huỷ khoản giữ',
    ];

    /** Hình thức hoàn. Ba hình thức đầu là của UC-2.16; 'points' / 'coupon' do mô-đun sự cố (UC-4.10) dùng; 'legacy': dữ liệu cũ. */
    public const METHOD_LABELS = [
        'bank'   => 'Chuyển khoản ngân hàng',
        'momo'   => 'MoMo',
        'cash'   => 'Tiền mặt',
        'points' => 'Hoàn bằng điểm',
        'coupon' => 'Hoàn bằng mã giảm giá',
        'legacy' => 'Không ghi (dữ liệu cũ)',
    ];

    public const SOURCE_ORDER    = 'order';
    public const SOURCE_INCIDENT = 'incident';

    public int $id;
    public string $code;
    public int $orderId;
    public string $source;
    public ?int $sourceId;
    public int $amount;
    public string $method;
    public string $status;
    public ?string $note;
    public ?string $reference;
    public ?int $createdBy;
    public string $createdAt;
    public ?int $resolvedBy;
    public ?string $resolvedAt;
    // Chỉ có khi câu truy vấn JOIN thêm (trang quản trị)
    public ?string $createdByName = null;
    public ?string $resolvedByName = null;
    public ?string $orderCode = null;

    public static function fromRow(array $row): self
    {
        $r = new self();
        $r->id             = (int) $row['id'];
        $r->code           = $row['code'];
        $r->orderId        = (int) $row['order_id'];
        $r->source         = $row['source'];
        $r->sourceId       = isset($row['source_id']) ? (int) $row['source_id'] : null;
        $r->amount         = (int) $row['amount'];
        $r->method         = $row['method'];
        $r->status         = $row['status'];
        $r->note           = $row['note'];
        $r->reference      = $row['reference'];
        $r->createdBy      = isset($row['created_by']) ? (int) $row['created_by'] : null;
        $r->createdAt      = $row['created_at'];
        $r->resolvedBy     = isset($row['resolved_by']) ? (int) $row['resolved_by'] : null;
        $r->resolvedAt     = $row['resolved_at'];
        $r->createdByName  = $row['created_by_name'] ?? null;
        $r->resolvedByName = $row['resolved_by_name'] ?? null;
        $r->orderCode      = $row['order_code'] ?? null;
        return $r;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function methodLabel(): string
    {
        return self::METHOD_LABELS[$this->method] ?? $this->method;
    }

    /** Khoản còn chiếm hạn mức hoàn của đơn mà chưa có kết quả: đang giữ hoặc chờ đối soát. */
    public function isOpen(): bool
    {
        return $this->status === self::STATUS_HELD || $this->status === self::STATUS_RECONCILE;
    }

    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }
}
