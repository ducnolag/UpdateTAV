<?php
namespace App\Models;

/** Mã giảm giá do khách nhập (bảng coupons). */
class Coupon
{
    public const TYPES = [
        'percent'       => 'Giảm theo %',
        'fixed'         => 'Giảm số tiền cố định',
        'free_shipping' => 'Miễn phí giao hàng',
    ];

    public int $id;
    public string $code;
    public string $description;
    public string $type;
    /** % (percent), số tiền (fixed) hoặc mức phí ship được miễn tối đa (free_shipping). */
    public int $value;
    public int $minOrder;
    public ?int $maxDiscount;
    public ?int $usageLimit;
    public int $perUserLimit;
    public int $usedCount;
    public bool $newCustomerOnly;
    public ?int $pointsCost;
    public string $startsAt;
    public string $endsAt;
    public bool $isActive;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id              = (int) $row['id'];
        $c->code            = $row['code'];
        $c->description     = (string) ($row['description'] ?? '');
        $c->type            = $row['type'];
        $c->value           = (int) $row['value'];
        $c->minOrder        = (int) $row['min_order'];
        $c->maxDiscount     = isset($row['max_discount']) ? (int) $row['max_discount'] : null;
        $c->usageLimit      = isset($row['usage_limit']) ? (int) $row['usage_limit'] : null;
        $c->perUserLimit    = (int) $row['per_user_limit'];
        $c->usedCount       = (int) $row['used_count'];
        $c->newCustomerOnly = (bool) $row['new_customer_only'];
        $c->pointsCost      = isset($row['points_cost']) ? (int) $row['points_cost'] : null;
        $c->startsAt        = $row['starts_at'];
        $c->endsAt          = $row['ends_at'];
        $c->isActive        = (bool) $row['is_active'];
        return $c;
    }

    /** Trạng thái tại thời điểm $now ('Y-m-d H:i:s'): off | upcoming | expired | exhausted | running. */
    public function state(string $now): string
    {
        if (!$this->isActive) {
            return 'off';
        }
        if ($now < $this->startsAt) {
            return 'upcoming';
        }
        if ($now > $this->endsAt) {
            return 'expired';
        }
        if ($this->usageLimit !== null && $this->usedCount >= $this->usageLimit) {
            return 'exhausted';
        }
        return 'running';
    }

    /** Mô tả ngắn mức giảm để hiện trong bảng. */
    public function valueLabel(): string
    {
        if ($this->type === 'percent') {
            return 'Giảm ' . $this->value . '%'
                . ($this->maxDiscount !== null ? ' (tối đa ' . money($this->maxDiscount) . ')' : '');
        }
        if ($this->type === 'fixed') {
            return 'Giảm ' . money($this->value);
        }
        return 'Miễn ship tới ' . money($this->value);
    }
}
