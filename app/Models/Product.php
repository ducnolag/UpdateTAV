<?php
namespace App\Models;

/** Đối tượng sản phẩm: chỉ giữ dữ liệu và vài hàm tiện ích, không chứa SQL. */
class Product
{
    public int $id;
    /** Mã món (SKU), ví dụ MC001; null khi câu truy vấn không lấy cột sku hoặc món chưa được điền mã. */
    public ?string $sku = null;
    public int $categoryId;
    public string $name;
    public string $slug;
    public string $description;
    public int $price;
    public ?int $priceOld;
    public ?string $imageUrl;
    public string $status;
    /** Số phần còn bán (D-14); null: không giới hạn, hoặc câu truy vấn không lấy cột portion_left. */
    public ?int $portionLeft = null;
    public int $soldCount;
    public float $ratingAvg;
    public int $ratingCount;
    public bool $isCombo = false;
    /** Mã ảnh trên Cloudinary để xoá/thay; null nếu ảnh lưu trên máy chủ. */
    public ?string $imagePublicId = null;
    /** Tên danh mục - chỉ có khi câu truy vấn JOIN bảng categories (trang quản trị). */
    public ?string $categoryName = null;

    public static function fromRow(array $row): self
    {
        $p = new self();
        $p->id          = (int) $row['id'];
        $p->sku         = $row['sku'] ?? null;
        $p->categoryId  = (int) $row['category_id'];
        $p->name        = $row['name'];
        $p->slug        = $row['slug'];
        $p->description = (string) ($row['description'] ?? '');
        $p->price       = (int) $row['price'];
        $p->priceOld    = isset($row['price_old']) ? (int) $row['price_old'] : null;
        $p->imageUrl    = $row['image_url'] ?? null;
        $p->status      = $row['status'];
        $p->portionLeft = isset($row['portion_left']) ? (int) $row['portion_left'] : null;
        $p->soldCount   = (int) $row['sold_count'];
        $p->ratingAvg   = (float) $row['rating_avg'];
        $p->ratingCount = (int) $row['rating_count'];
        $p->isCombo       = (bool) ($row['is_combo'] ?? false);
        $p->imagePublicId = $row['image_public_id'] ?? null;
        $p->categoryName  = $row['category_name'] ?? null;
        return $p;
    }

    /** Khách thấy nhưng không đặt được: món "Tạm hết", hoặc món có giới hạn số phần đã bán hết phần (D-14). */
    public function isSoldOut(): bool
    {
        return $this->status === 'sold_out' || $this->portionLeft === 0;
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
