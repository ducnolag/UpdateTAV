<?php
namespace App\Models;

/** Tin nhắn khách gửi từ trang Liên hệ (bảng contacts). */
class ContactMessage
{
    public const STATUSES = [
        'new'     => 'Mới',
        'handled' => 'Đã xử lý',
    ];

    public int $id;
    public string $name;
    public string $email;
    public ?string $phone;
    public string $message;
    public string $status;
    public string $createdAt;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id        = (int) $row['id'];
        $c->name      = $row['name'];
        $c->email     = $row['email'];
        $c->phone     = isset($row['phone']) && $row['phone'] !== '' ? $row['phone'] : null;
        $c->message   = $row['message'];
        $c->status    = $row['status'];
        $c->createdAt = $row['created_at'];
        return $c;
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
