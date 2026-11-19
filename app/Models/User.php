<?php
namespace App\Models;

class User
{
    public int $id;
    public string $fullName;
    public string $email;
    public ?string $phone;
    public ?string $passwordHash;
    public ?string $avatarUrl;
    public string $role;
    public string $status;
    public int $points;
    public int $totalSpent;
    public bool $emailVerified;

    public static function fromRow(array $row): self
    {
        $u = new self();
        $u->id            = (int) $row['id'];
        $u->fullName      = $row['full_name'];
        $u->email         = $row['email'];
        $u->phone         = $row['phone'];
        $u->passwordHash  = $row['password_hash'];
        $u->avatarUrl     = $row['avatar_url'];
        $u->role          = $row['role'];
        $u->status        = $row['status'];
        $u->points        = (int) $row['points'];
        $u->totalSpent    = (int) $row['total_spent'];
        $u->emailVerified = $row['email_verified_at'] !== null;
        return $u;
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    public function hasPassword(): bool
    {
        return $this->passwordHash !== null;
    }
}
