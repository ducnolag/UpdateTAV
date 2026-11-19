<?php
namespace App\Models;

/** Hạng thành viên (bảng membership_tiers). */
class MembershipTier
{
    public int $id;
    public string $name;
    public int $minSpent;
    public int $discountPercent;
    public ?int $maxDiscount;
    /** Số khách đang ở hạng này - chỉ có ở trang quản trị. */
    public int $memberCount = 0;

    public static function fromRow(array $row): self
    {
        $t = new self();
        $t->id              = (int) $row['id'];
        $t->name            = $row['name'];
        $t->minSpent        = (int) $row['min_spent'];
        $t->discountPercent = (int) $row['discount_percent'];
        $t->maxDiscount     = isset($row['max_discount']) ? (int) $row['max_discount'] : null;
        $t->memberCount     = (int) ($row['member_count'] ?? 0);
        return $t;
    }

    /** Hạng nền: mọi khách mới đều thuộc hạng này nên không được xoá. */
    public function isBase(): bool
    {
        return $this->minSpent === 0;
    }
}
