<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\Product;

/** Mọi câu lệnh SQL liên quan đến sản phẩm nằm ở đây. */
class ProductRepository
{
    /** @return Product[] Các món bán chạy nhất đang hiển thị. */
    public function bestSellers(int $limit): array
    {
        $rows = Database::run(
            "SELECT * FROM products
              WHERE status <> 'hidden'
              ORDER BY sold_count DESC, id
              LIMIT ?",
            [$limit]
        )->fetchAll();

        return array_map([Product::class, 'fromRow'], $rows);
    }

    /**
     * Toàn bộ món đang hiển thị kèm mã danh mục và các lựa chọn.
     * Chỉ dùng cho JSON tương thích với các trang tĩnh cũ (CompatController).
     */
    public function allWithOptionsForLegacyJson(): array
    {
        $products = Database::run(
            "SELECT p.*, c.slug AS category_slug
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.status <> 'hidden'
              ORDER BY c.sort_order, p.id"
        )->fetchAll();

        $rows = Database::run(
            "SELECT o.product_id, o.name AS option_name, ch.name AS choice_name
               FROM product_options o JOIN product_option_choices ch ON ch.option_id = o.id
              ORDER BY o.id, ch.id"
        )->fetchAll();

        $options = [];
        foreach ($rows as $r) {
            $options[$r['product_id']][$r['option_name']][] = $r['choice_name'];
        }
        foreach ($products as &$p) {
            $p['options'] = $options[$p['id']] ?? [];
        }
        return $products;
    }
}
