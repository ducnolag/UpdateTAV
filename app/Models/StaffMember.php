<?php
namespace App\Models;

/** Tài khoản nội bộ (nhân viên, nhân viên kho, người giao hàng, chủ tiệm) kèm hồ sơ nhân viên (users + staff_profiles). */
class StaffMember
{
    /** 4 vai trò nội bộ chọn được ở form nhân viên (D-12); khai báo gốc ở User::INTERNAL_ROLE_LABELS. */
    public const ROLES = User::INTERNAL_ROLE_LABELS;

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
        return $this->role === User::ROLE_OWNER;
    }

    public function roleLabel(): string
    {
        return User::roleLabelOf($this->role);
    }
}
