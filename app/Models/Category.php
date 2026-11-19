<?php
namespace App\Models;

/** Danh mục sản phẩm, có thể kèm số món đang hiển thị trong danh mục. */
class Category
{
    public int $id;
    public string $name;
    public string $slug;
    public int $productCount;

    public static function fromRow(array $row): self
    {
        $c = new self();
        $c->id           = (int) $row['id'];
        $c->name         = $row['name'];
        $c->slug         = $row['slug'];
        $c->productCount = (int) ($row['product_count'] ?? 0);
        return $c;
    }

    public function url(): string
    {
        return '/san-pham/danh-muc/' . rawurlencode($this->slug);
    }
}
