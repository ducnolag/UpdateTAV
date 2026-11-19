<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\Category;

/** Mọi câu lệnh SQL liên quan đến danh mục sản phẩm. */
class CategoryRepository
{
    /** @return Category[] Danh mục đang bật kèm số món đang hiển thị, theo thứ tự sắp xếp. */
    public function allActiveWithProductCount(): array
    {
        $rows = Database::run(
            "SELECT c.id, c.name, c.slug, COUNT(p.id) AS product_count
               FROM categories c
               LEFT JOIN products p ON p.category_id = c.id AND p.status <> 'hidden'
              WHERE c.is_active = 1
              GROUP BY c.id, c.name, c.slug, c.sort_order
              ORDER BY c.sort_order, c.id"
        )->fetchAll();

        return array_map([Category::class, 'fromRow'], $rows);
    }
}
