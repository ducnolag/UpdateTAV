<?php
namespace App\Models;

/** Ảnh trình chiếu ở trang chủ hoặc ảnh popup quảng cáo (bảng banners). */
class Banner
{
    public const TYPES = [
        'slide' => 'Ảnh trình chiếu trang chủ',
        'popup' => 'Popup quảng cáo',
    ];

    public int $id;
    public string $type;
    public string $title;
    public string $imageUrl;
    /** Đường dẫn nội bộ ("/khuyen-mai") hoặc URL https; rỗng: ảnh không bấm được. */
    public string $link;
    public int $sortOrder;
    public bool $isActive;

    public static function fromRow(array $row): self
    {
        $b = new self();
        $b->id        = (int) $row['id'];
        $b->type      = $row['type'];
        $b->title     = (string) ($row['title'] ?? '');
        $b->imageUrl  = $row['image_url'];
        $b->link      = (string) ($row['link'] ?? '');
        $b->sortOrder = (int) $row['sort_order'];
        $b->isActive  = (bool) $row['is_active'];
        return $b;
    }

    /** Liên kết ra website khác thì mở ở thẻ mới. */
    public function isExternal(): bool
    {
        return strncmp($this->link, 'https://', 8) === 0;
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
