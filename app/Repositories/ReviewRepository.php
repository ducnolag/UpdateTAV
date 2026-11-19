<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\Review;

/** Mọi câu lệnh SQL liên quan đến đánh giá sản phẩm. */
class ReviewRepository
{
    /** @return Review[] Các đánh giá đang hiển thị của một món, mới nhất trước. */
    public function visibleOfProduct(int $productId, int $limit): array
    {
        $rows = Database::run(
            "SELECT r.id, r.rating, r.comment, r.created_at,
                    u.full_name AS user_name, u.avatar_url AS user_avatar_url
               FROM reviews r JOIN users u ON u.id = r.user_id
              WHERE r.product_id = ? AND r.is_visible = 1
              ORDER BY r.created_at DESC, r.id DESC
              LIMIT ?",
            [$productId, $limit]
        )->fetchAll();

        return array_map([Review::class, 'fromRow'], $rows);
    }

    /** @return array<int, int> Số đánh giá đang hiển thị theo từng mức sao: [5 => 12, 4 => 3, ...]. */
    public function ratingCountsOfProduct(int $productId): array
    {
        $rows = Database::run(
            'SELECT rating, COUNT(*) AS total FROM reviews
              WHERE product_id = ? AND is_visible = 1
              GROUP BY rating',
            [$productId]
        )->fetchAll();

        $counts = [];
        foreach ($rows as $r) {
            $counts[(int) $r['rating']] = (int) $r['total'];
        }
        return $counts;
    }
}
