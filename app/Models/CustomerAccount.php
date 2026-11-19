<?php
namespace App\Models;

/** Tài khoản khách hàng nhìn từ trang quản trị: thông tin liên hệ, điểm, chi tiêu, hạng. */
class CustomerAccount
{
    public int $id;
    public string $fullName;
    public string $email;
    public ?string $phone;
    public string $status;
    public int $points;
    public int $totalSpent;
    public ?string $tierName;
    public bool $emailVerified;
    public bool $hasPassword;
    public string $createdAt;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id            = (int) $row['id'];
        $c->fullName      = $row['full_name'];
        $c->email         = $row['email'];
        $c->phone         = $row['phone'] ?? null;
        $c->status        = $row['status'];
        $c->points        = (int) $row['points'];
        $c->totalSpent    = (int) $row['total_spent'];
        $c->tierName      = $row['tier_name'] ?? null;
        $c->emailVerified = ($row['email_verified_at'] ?? null) !== null;
        $c->hasPassword   = ($row['password_hash'] ?? null) !== null;
        $c->createdAt     = $row['created_at'];
        return $c;
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }
}
