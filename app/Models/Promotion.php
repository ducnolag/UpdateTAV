<?php
namespace App\Models;

/** Chương trình khuyến mãi tự áp dụng (bảng promotions). */
class Promotion
{
    public const TYPES = [
        'category_discount' => 'Giảm giá theo danh mục',
        'buy_x_discount_y'  => 'Mua danh mục X, giảm danh mục Y',
    ];

    public int $id;
    public string $name;
    public string $type;
    public int $discountPercent;
    public int $targetCategoryId;
    public ?int $triggerCategoryId;
    /** Khung giờ áp dụng trong ngày 'HH:MM:SS'; giờ kết thúc nhỏ hơn giờ bắt đầu nghĩa là qua nửa đêm. */
    public ?string $dailyStart;
    public ?string $dailyEnd;
    public string $startsAt;
    public string $endsAt;
    public bool $isActive;
    /** Tên danh mục - chỉ có khi câu truy vấn JOIN bảng categories. */
    public ?string $targetCategoryName = null;
    public ?string $triggerCategoryName = null;

    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id                  = (int) $row['id'];
        $p->name                = $row['name'];
        $p->type                = $row['type'];
        $p->discountPercent     = (int) $row['discount_percent'];
        $p->targetCategoryId    = (int) $row['target_category_id'];
        $p->triggerCategoryId   = isset($row['trigger_category_id']) ? (int) $row['trigger_category_id'] : null;
        $p->dailyStart          = $row['daily_start'] ?? null;
        $p->dailyEnd            = $row['daily_end'] ?? null;
        $p->startsAt            = $row['starts_at'];
        $p->endsAt              = $row['ends_at'];
        $p->isActive            = (bool) $row['is_active'];
        $p->targetCategoryName  = $row['target_category_name'] ?? null;
        $p->triggerCategoryName = $row['trigger_category_name'] ?? null;
        return $p;
    }

    public function hasDailyWindow(): bool
    {
        return $this->dailyStart !== null && $this->dailyEnd !== null;
    }

    /**
     * Giờ $time ("HH:MM:SS") có nằm trong khung giờ trong ngày không (không có khung giờ: luôn đúng).
     * Giờ kết thúc nhỏ hơn giờ bắt đầu nghĩa là khung giờ vắt qua nửa đêm (22:30 - 02:30).
     */
    public function isWithinDailyWindow(string $time): bool
    {
        if (!$this->hasDailyWindow()) {
            return true;
        }
        $start = substr((string) $this->dailyStart, 0, 8);
        $end   = substr((string) $this->dailyEnd, 0, 8);
        if ($start === $end) {
            return true;
        }
        if ($start < $end) {
            return $time >= $start && $time <= $end;
        }
        return $time >= $start || $time <= $end;
    }

    /** Trạng thái theo ngày tại thời điểm $now ('Y-m-d H:i:s'): off | upcoming | expired | running. */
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
        return 'running';
    }
}
