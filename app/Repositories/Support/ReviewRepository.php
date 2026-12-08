<?php
namespace App\Repositories\Support;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Review;

/**
 * Mọi câu lệnh SQL liên quan đến đánh giá sản phẩm: hiển thị ở trang món, điều kiện được đánh giá,
 * ghi đánh giá kèm tính lại điểm trung bình của món, và danh sách quản trị.
 */
class ReviewRepository extends AdminRepository
{
    /** Thứ tự sắp xếp được phép ở trang quản trị. */
    private const ADMIN_ORDERS = [
        'newest' => 'r.id DESC',
        'oldest' => 'r.id ASC',
        'low'    => 'r.rating ASC, r.id DESC',
        'high'   => 'r.rating DESC, r.id DESC',
    ];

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

    // ------------------------------------------------------------------
    // Điều kiện được đánh giá
    // ------------------------------------------------------------------

    /**
     * Các đơn ĐÃ HOÀN TẤT của khách có món này mà khách chưa đánh giá món đó, mới nhất trước.
     *
     * @return array[] id, code, created_at
     */
    public function reviewableOrders(int $userId, int $productId): array
    {
        return Database::run(
            "SELECT DISTINCT o.id, o.code, o.created_at
               FROM orders o JOIN order_items i ON i.order_id = o.id
              WHERE o.user_id = ? AND i.product_id = ? AND o.status = 'completed'
                AND NOT EXISTS (SELECT 1 FROM reviews r
                                 WHERE r.order_id = o.id AND r.product_id = i.product_id AND r.user_id = o.user_id)
              ORDER BY o.id DESC",
            [$userId, $productId]
        )->fetchAll();
    }

    /** @return array<string, int> trạng thái đơn => số đơn của khách có món này (để nói lý do chưa được đánh giá). */
    public function orderStatusesWithProduct(int $userId, int $productId): array
    {
        $rows = Database::run(
            'SELECT o.status, COUNT(DISTINCT o.id)
               FROM orders o JOIN order_items i ON i.order_id = o.id
              WHERE o.user_id = ? AND i.product_id = ?
              GROUP BY o.status',
            [$userId, $productId]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    /**
     * Id các món trong một đơn hoàn tất của khách mà khách còn đánh giá được (món chưa bị xoá/ẩn, chưa đánh giá).
     *
     * @return int[]
     */
    public function reviewableProductIdsOfOrder(int $orderId, int $userId): array
    {
        return array_map('intval', Database::run(
            "SELECT DISTINCT i.product_id
               FROM orders o
               JOIN order_items i ON i.order_id = o.id
               JOIN products p ON p.id = i.product_id AND p.status <> 'hidden'
              WHERE o.id = ? AND o.user_id = ? AND o.status = 'completed'
                AND NOT EXISTS (SELECT 1 FROM reviews r
                                 WHERE r.order_id = o.id AND r.product_id = i.product_id AND r.user_id = o.user_id)",
            [$orderId, $userId]
        )->fetchAll(\PDO::FETCH_COLUMN));
    }

    // ------------------------------------------------------------------
    // Ghi đánh giá
    // ------------------------------------------------------------------

    /**
     * Khoá dòng đơn đến hết giao dịch (khoá đơn trước - cùng thứ tự với lúc đổi trạng thái đơn).
     *
     * @return array{id: int, user_id: ?int, status: string, code: string}|null
     */
    public function lockOrder(int $orderId): ?array
    {
        $row = Database::run('SELECT id, user_id, status, code FROM orders WHERE id = ? FOR UPDATE', [$orderId])->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id'      => (int) $row['id'],
            'user_id' => $row['user_id'] === null ? null : (int) $row['user_id'],
            'status'  => $row['status'],
            'code'    => $row['code'],
        ];
    }

    /** Khoá dòng món (sau khi đã khoá đơn): hai đánh giá cùng món chạy lần lượt thay vì cùng giữ khoá đọc rồi kẹt chéo. */
    public function lockProduct(int $productId): void
    {
        Database::run('SELECT id FROM products WHERE id = ? FOR UPDATE', [$productId]);
    }

    public function orderContainsProduct(int $orderId, int $productId): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM order_items WHERE order_id = ? AND product_id = ? LIMIT 1',
            [$orderId, $productId]
        )->fetchColumn();
    }

    /** Thêm đánh giá; trả về null nếu khách đã đánh giá món này cho đơn này (khoá duy nhất uq_review). */
    public function insert(int $productId, int $userId, int $orderId, int $rating, ?string $comment, string $now): ?int
    {
        try {
            Database::run(
                'INSERT INTO reviews (product_id, user_id, order_id, rating, comment, is_visible, created_at)
                 VALUES (?, ?, ?, ?, ?, 1, ?)',
                [$productId, $userId, $orderId, $rating, $comment, $now]
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return null;
            }
            throw $e;
        }
        return $this->lastInsertId();
    }

    /** Tính lại điểm trung bình và số lượt đánh giá của món từ các đánh giá đang hiển thị. */
    public function recomputeProductRating(int $productId): void
    {
        Database::run(
            'UPDATE products
                SET rating_avg   = COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM reviews r WHERE r.product_id = ? AND r.is_visible = 1), 0),
                    rating_count = (SELECT COUNT(*) FROM reviews r2 WHERE r2.product_id = ? AND r2.is_visible = 1)
              WHERE id = ?',
            [$productId, $productId, $productId]
        );
    }

    // ------------------------------------------------------------------
    // Quản trị
    // ------------------------------------------------------------------

    /**
     * @param array $filter keyword (tên món / tên khách / mã đơn), rating (1-5), visible ('1' | '0'), sort (khoá ADMIN_ORDERS)
     * @return Review[]
     */
    public function search(array $filter, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($filter);
        $orderBy = self::ADMIN_ORDERS[$filter['sort'] ?? 'newest'] ?? self::ADMIN_ORDERS['newest'];
        $rows = Database::run(
            "SELECT r.*, u.full_name AS user_name, u.email AS user_email, u.avatar_url AS user_avatar_url,
                    p.name AS product_name, p.slug AS product_slug, o.code AS order_code
               FROM reviews r
               JOIN users u ON u.id = r.user_id
               JOIN products p ON p.id = r.product_id
               JOIN orders o ON o.id = r.order_id
              WHERE $where
              ORDER BY $orderBy
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([Review::class, 'fromRow'], $rows);
    }

    public function count(array $filter): int
    {
        [$where, $params] = $this->filter($filter);
        return (int) Database::run(
            "SELECT COUNT(*) FROM reviews r
               JOIN users u ON u.id = r.user_id
               JOIN products p ON p.id = r.product_id
               JOIN orders o ON o.id = r.order_id
              WHERE $where",
            $params
        )->fetchColumn();
    }

    /** @return array{id: int, product_id: int, is_visible: bool, product_name: string}|null đọc và khoá dòng đánh giá */
    public function findForUpdate(int $id): ?array
    {
        $row = Database::run(
            'SELECT r.id, r.product_id, r.is_visible, p.name AS product_name
               FROM reviews r JOIN products p ON p.id = r.product_id
              WHERE r.id = ? FOR UPDATE',
            [$id]
        )->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id'           => (int) $row['id'],
            'product_id'   => (int) $row['product_id'],
            'is_visible'   => (bool) $row['is_visible'],
            'product_name' => $row['product_name'],
        ];
    }

    public function setVisible(int $id, bool $visible): void
    {
        Database::run('UPDATE reviews SET is_visible = ? WHERE id = ?', [$visible ? 1 : 0, $id]);
    }

    /** @return array{0: string, 1: array} */
    private function filter(array $filter): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if (!empty($filter['rating'])) {
            $where[]  = 'r.rating = ?';
            $params[] = (int) $filter['rating'];
        }
        if (($filter['visible'] ?? '') === '1' || ($filter['visible'] ?? '') === '0') {
            $where[]  = 'r.is_visible = ?';
            $params[] = (int) $filter['visible'];
        }
        $keyword = (string) ($filter['keyword'] ?? '');
        if ($keyword !== '') {
            $where[] = '(p.name LIKE ? OR u.full_name LIKE ? OR o.code LIKE ? OR r.comment LIKE ?)';
            $like    = $this->likePattern($keyword);
            array_push($params, $like, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }
}
