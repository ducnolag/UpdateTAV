<?php
namespace App\Models;

/** Tài khoản nhân viên/chủ tiệm kèm hồ sơ nhân viên (users + staff_profiles). */
class StaffMember
{
    public const ROLES = ['staff' => 'Nhân viên quầy', 'shipper' => 'Nhân viên giao hàng', 'owner' => 'Chủ tiệm'];

    public int $id;
    public string $fullName;
    public string $email;
    public ?string $phone;
    public string $role;
    public string $status;
    public ?string $position;
    public int $hourlyWage;
    public ?string $hiredAt;
    public string $createdAt;

    public static function fromRow(array $row): self
    {
        $s = new self();
        $s->id         = (int) $row['id'];
        $s->fullName   = $row['full_name'];
        $s->email      = $row['email'];
        $s->phone      = $row['phone'] ?? null;
        $s->role       = $row['role'];
        $s->status     = $row['status'];
        $s->position   = $row['position'] ?? null;
        $s->hourlyWage = (int) ($row['hourly_wage'] ?? 0);
        $s->hiredAt    = $row['hired_at'] ?? null;
        $s->createdAt  = $row['created_at'];
        return $s;
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }
}
