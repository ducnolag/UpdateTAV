<?php
namespace App\Models;

/** Đối tượng sản phẩm: chỉ giữ dữ liệu và vài hàm tiện ích, không chứa SQL. */
class Product
{
    public int $id;
    public int $categoryId;
    public string $name;
    public string $slug;
    public string $description;
    public int $price;
    public ?int $priceOld;
    public ?string $imageUrl;
    public string $status;
    public int $soldCount;
    public float $ratingAvg;
    public int $ratingCount;

    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id          = (int) $row['id'];
        $p->categoryId  = (int) $row['category_id'];
        $p->name        = $row['name'];
        $p->slug        = $row['slug'];
        $p->description = (string) ($row['description'] ?? '');
        $p->price       = (int) $row['price'];
        $p->priceOld    = isset($row['price_old']) ? (int) $row['price_old'] : null;
        $p->imageUrl    = $row['image_url'] ?? null;
        $p->status      = $row['status'];
        $p->soldCount   = (int) $row['sold_count'];
        $p->ratingAvg   = (float) $row['rating_avg'];
        $p->ratingCount = (int) $row['rating_count'];
        return $p;
    }

    public function isSoldOut(): bool
    {
        return $this->status === 'sold_out';
    }

    /** Có giá cũ cao hơn giá bán thì coi là đang giảm giá. */
    public function isOnSale(): bool
    {
        return $this->priceOld !== null && $this->priceOld > $this->price;
    }

    /** Đường dẫn trang chi tiết của món. */
    public function url(): string
    {
        return '/san-pham/' . rawurlencode($this->slug);
    }
}
