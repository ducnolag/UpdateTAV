<?php
namespace App\Models;

use App\Core\Database;

class Product
{
    /** Các món bán chạy nhất đang hiển thị. */
    public static function bestSellers(int $limit = 8): array
    {
        return Database::run(
            "SELECT id, name, slug, price, price_old, image, status
               FROM products
              WHERE status <> 'hidden'
              ORDER BY sold_count DESC, id
              LIMIT ?",
            [$limit]
        )->fetchAll();
    }

    /** Toàn bộ món đang hiển thị kèm mã danh mục và các lựa chọn (dùng cho JSON tương thích). */
    public static function allWithOptions(): array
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
