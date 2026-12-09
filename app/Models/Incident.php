<?php
namespace App\Models;

/** Ticket sự cố của một đơn (bảng incidents) - UC-4.10. */
class Incident
{
    public const TYPE_DELIVERY_FAILED = 'delivery_failed';
    public const TYPE_WRONG_MISSING   = 'wrong_missing';
    public const TYPE_DEFECTIVE       = 'defective';
    public const TYPE_ORPHAN_PAYMENT  = 'orphan_payment';
    public const TYPE_COD_MISMATCH    = 'cod_mismatch';

    /** Loại sự cố (D-24, D-42); 'cod_mismatch' do hệ thống tự mở khi người giao nộp tiền COD lệch. */
    public const TYPES = [
        self::TYPE_DELIVERY_FAILED => 'Giao thất bại / khách bom hàng',
        self::TYPE_WRONG_MISSING   => 'Sai / thiếu món',
        self::TYPE_DEFECTIVE       => 'Món lỗi / khách trả hàng',
        self::TYPE_ORPHAN_PAYMENT  => 'Tiền về cho đơn đã huỷ',
        self::TYPE_COD_MISMATCH    => 'Lệch tiền COD người giao nộp',
    ];

    /** Loại nhân viên được chọn khi tạo ticket bằng tay (loại còn lại chỉ hệ thống tự mở). */
    public const MANUAL_TYPES = [
        self::TYPE_DELIVERY_FAILED, self::TYPE_WRONG_MISSING, self::TYPE_DEFECTIVE, self::TYPE_ORPHAN_PAYMENT,
    ];

    public const SOURCES = [
        'contact' => 'Tin liên hệ',
        'phone'   => 'Điện thoại',
        'counter' => 'Tại quầy',
        'staff'   => 'Nhân viên phát hiện',
        'system'  => 'Hệ thống tự mở',
    ];

    public const STATUS_NEW        = 'new';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_AWAITING   = 'awaiting_transfer';
    public const STATUS_RESOLVED   = 'resolved';
    public const STATUS_REJECTED   = 'rejected';

    public const STATUSES = [
        self::STATUS_NEW        => 'Mới',
        self::STATUS_PROCESSING => 'Đang xử lý',
        self::STATUS_AWAITING   => 'Chờ chuyển tiền',
        self::STATUS_RESOLVED   => 'Đã giải quyết',
        self::STATUS_REJECTED   => 'Từ chối',
    ];

    public const FAULTS = [
        'customer' => 'Khách',
        'shop'     => 'Tiệm',
        'shipper'  => 'Người giao',
        'platform' => 'Sàn',
        'unknown'  => 'Chưa xác định',
    ];

    public const ACTIONS = [
        'redelivery'  => 'Giao lại đơn',
        'replacement' => 'Giao bù món',
    ];

    public int $id;
    public string $code;
    public ?int $orderId;
    public ?int $userId;
    public ?string $contactName;
    public ?string $contactPhone;
    public ?string $contactEmail;
    public string $type;
    public string $source;
    public string $description;
    public string $status;
    public ?string $cause;
    public ?string $fault;
    public string $pendingAction;
    public ?string $conclusion;
    public ?string $rejectReason;
    public ?int $contactId;
    public ?int $bankTransactionId;
    public ?int $codHandoverId;
    public ?int $createdBy;
    public string $createdAt;
    public ?string $verifiedAt;
    public ?string $closedAt;
    public string $updatedAt;

    /** Các trường nối thêm. */
    public ?string $orderCode = null;
    public ?string $orderStatus = null;
    public ?string $userName = null;
    public ?string $userEmail = null;
    public ?string $userPhone = null;
    public ?string $creatorName = null;
    public ?string $verifierName = null;
    public ?string $closerName = null;

    public static function fromRow(array $row): self
    {
        $int = static function ($v): ?int { return $v === null ? null : (int) $v; };
        $i = new self();
        $i->id                = (int) $row['id'];
        $i->code              = $row['code'];
        $i->orderId           = $int($row['order_id']);
        $i->userId            = $int($row['user_id']);
        $i->contactName       = $row['contact_name'];
        $i->contactPhone      = $row['contact_phone'];
        $i->contactEmail      = $row['contact_email'];
        $i->type              = $row['type'];
        $i->source            = $row['source'];
        $i->description       = $row['description'];
        $i->status            = $row['status'];
        $i->cause             = $row['cause'];
        $i->fault             = $row['fault'];
        $i->pendingAction     = $row['pending_action'];
        $i->conclusion        = $row['conclusion'];
        $i->rejectReason      = $row['reject_reason'];
        $i->contactId         = $int($row['contact_id']);
        $i->bankTransactionId = $int($row['bank_transaction_id']);
        $i->codHandoverId     = $int($row['cod_handover_id']);
        $i->createdBy         = $int($row['created_by']);
        $i->createdAt         = $row['created_at'];
        $i->verifiedAt        = $row['verified_at'];
        $i->closedAt          = $row['closed_at'];
        $i->updatedAt         = $row['updated_at'];

        $i->orderCode    = $row['order_code'] ?? null;
        $i->orderStatus  = $row['order_status'] ?? null;
        $i->userName     = $row['user_name'] ?? null;
        $i->userEmail    = $row['user_email'] ?? null;
        $i->userPhone    = $row['user_phone'] ?? null;
        $i->creatorName  = $row['creator_name'] ?? null;
        $i->verifierName = $row['verifier_name'] ?? null;
        $i->closerName   = $row['closer_name'] ?? null;
        return $i;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function sourceLabel(): string
    {
        return self::SOURCES[$this->source] ?? $this->source;
    }

    public function faultLabel(): string
    {
        return $this->fault === null ? '' : (self::FAULTS[$this->fault] ?? $this->fault);
    }

    /** Ticket còn mở (chưa "Đã giải quyết" / "Từ chối"); đóng rồi không mở lại. */
    public function isOpen(): bool
    {
        return !in_array($this->status, [self::STATUS_RESOLVED, self::STATUS_REJECTED], true);
    }

    /** Tên để gọi khách: tài khoản nếu có, không thì tên liên hệ ghi trên ticket. */
    public function customerName(): string
    {
        return (string) ($this->userName ?? $this->contactName ?? '');
    }

    /** Lớp màu của nhãn trạng thái (dùng chung cho trang quản trị và trang khách). */
    public function statusTone(): string
    {
        switch ($this->status) {
            case self::STATUS_RESOLVED: return 'ok';
            case self::STATUS_REJECTED: return 'muted';
            case self::STATUS_AWAITING: return 'warn';
            default:                    return 'info';
        }
    }
}
