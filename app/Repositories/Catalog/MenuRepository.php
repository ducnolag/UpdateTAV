<?php
namespace App\Repositories\Catalog;

use App\Core\Database;
use App\Models\Product;

/** Đọc thực đơn rút gọn cho các tiện ích phía trình duyệt (gợi ý món ngẫu nhiên, danh sách món). */
class MenuRepository
{
    /** Một món đang bán (không ẩn, không tạm hết) chọn ngẫu nhiên; $categoryId gồm cả danh mục con. */
    public function randomAvailable(?int $categoryId): ?Product
    {
        $where  = "p.status = 'available' AND c.is_active = 1";
        $params = [];
        if ($categoryId !== null) {
            $where   .= ' AND (p.category_id = ? OR c.parent_id = ?)';
            $params[] = $categoryId;
            $params[] = $categoryId;
        }
        $row = Database::run(
            "SELECT p.* FROM products p JOIN categories c ON c.id = p.category_id
              WHERE $where ORDER BY RAND() LIMIT 1",
            $params
        )->fetch();
        return $row ? Product::fromRow($row) : null;
    }

    /** @return Product[] Mọi món đang hiển thị, theo thứ tự danh mục rồi bán chạy. */
    public function visibleProducts(): array
    {
        $rows = Database::run(
            "SELECT p.* FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.status <> 'hidden' AND c.is_active = 1
              ORDER BY c.sort_order, c.id, p.sold_count DESC, p.id"
        )->fetchAll();
        return array_map([Product::class, 'fromRow'], $rows);
    }
}
