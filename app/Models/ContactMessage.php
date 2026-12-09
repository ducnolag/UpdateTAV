<?php
namespace App\Models;

/** Tin nhắn khách gửi từ trang Liên hệ (bảng contacts) - UC-4.4, UC-4.6. */
class ContactMessage
{
    public const STATUSES = [
        'new'     => 'Mới',
        'handled' => 'Đã xử lý',
    ];

    public int $id;
    /** Tài khoản của người gửi nếu đã đăng nhập lúc gửi (để quán nối với đơn). */
    public ?int $userId;
    public string $name;
    public string $email;
    public ?string $phone;
    /** Mã đơn liên quan khách ghi (không bắt buộc). */
    public ?string $orderCode;
    public string $message;
    public string $status;
    public ?int $handledBy;
    public ?string $handledAt;
    public string $createdAt;
    /** Tên người đã xử lý (chỉ có ở trang chi tiết). */
    public ?string $handlerName = null;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id          = (int) $row['id'];
        $c->userId      = isset($row['user_id']) ? (int) $row['user_id'] : null;
        $c->name        = $row['name'];
        $c->email       = $row['email'];
        $c->phone       = isset($row['phone']) && $row['phone'] !== '' ? $row['phone'] : null;
        $c->orderCode   = isset($row['order_code']) && $row['order_code'] !== '' ? $row['order_code'] : null;
        $c->message     = $row['message'];
        $c->status      = $row['status'];
        $c->handledBy   = isset($row['handled_by']) ? (int) $row['handled_by'] : null;
        $c->handledAt   = $row['handled_at'] ?? null;
        $c->createdAt   = $row['created_at'];
        $c->handlerName = $row['handler_name'] ?? null;
        return $c;
    }

    /** Mã tin để khách và tiệm cùng nhắc tới (in trong email xác nhận). */
    public static function codeOf(int $id): string
    {
        return 'LH-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
    }

    public function code(): string
    {
        return self::codeOf($this->id);
    }

    public function isNew(): bool
    {
        return $this->status === 'new';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
