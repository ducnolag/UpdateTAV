<?php
namespace App\Models;

/** Danh mục sản phẩm, có thể kèm số món đang hiển thị trong danh mục. */
class Category
{
    public int $id;
    public string $name;
    public string $slug;
    public int $productCount;
    // Các trường dưới chỉ trang quản trị dùng; câu truy vấn không lấy thì giữ giá trị mặc định
    public ?int $parentId = null;
    public ?string $imageUrl = null;
    public int $sortOrder = 0;
    public bool $isActive = true;
    /** Số danh mục con trực tiếp. */
    public int $childCount = 0;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id           = (int) $row['id'];
        $c->name         = $row['name'];
        $c->slug         = $row['slug'];
        $c->productCount = (int) ($row['product_count'] ?? 0);
        $c->parentId     = isset($row['parent_id']) ? (int) $row['parent_id'] : null;
        $c->imageUrl     = $row['image_url'] ?? null;
        $c->sortOrder    = (int) ($row['sort_order'] ?? 0);
        $c->isActive     = (bool) ($row['is_active'] ?? true);
        $c->childCount   = (int) ($row['child_count'] ?? 0);
        return $c;
    }

    public function url(): string
    {
        return '/san-pham/danh-muc/' . rawurlencode($this->slug);
    }
}
