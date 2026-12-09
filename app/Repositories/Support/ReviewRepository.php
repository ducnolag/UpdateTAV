<?php
namespace App\Repositories\Support;

use App\Core\Database;
use App\Models\OrderReview;
use App\Models\Review;
use App\Repositories\System\AdminRepository;

/**
 * Mọi câu lệnh SQL của đánh giá (UC-4.1, UC-4.2, UC-4.9).
 *
 * Hai bảng:
 * - order_reviews: đánh giá của khách cho CẢ ĐƠN (mỗi đơn một dòng), trạng thái duyệt, việc liên hệ khách, thưởng.
 * - reviews: bản chiếu của đánh giá xuống từng món còn bán của đơn; trang món và điểm trung bình của món đọc từ đây.
 *   Bản chiếu chỉ tồn tại khi đánh giá đang hiện (is_visible = 1); ẩn / chờ xem lại / khách xoá thì gỡ bản chiếu.
 */
class ReviewRepository extends AdminRepository
{
    /** Thứ tự sắp xếp được phép ở trang quản trị. */
    private const ADMIN_ORDERS = [
        'newest' => 'r.submitted_at DESC, r.id DESC',
        'oldest' => 'r.submitted_at ASC, r.id ASC',
        'low'    => 'r.rating ASC, r.id DESC',
        'high'   => 'r.rating DESC, r.id DESC',
    ];

    private const ADMIN_SELECT = "SELECT r.*, o.code AS order_code, o.total AS order_total,
                    u.full_name AS user_name, u.email AS user_email, u.phone AS user_phone,
                    m.full_name AS moderator_name, h.full_name AS handler_name,
                    (SELECT COUNT(*) FROM coupon_gifts g WHERE g.review_id = r.id AND g.status = 'pending') AS pending_gifts
               FROM order_reviews r
               JOIN orders o ON o.id = r.order_id
               JOIN users u ON u.id = r.user_id
               LEFT JOIN users m ON m.id = r.moderated_by
               LEFT JOIN users h ON h.id = r.handled_by";

    // ------------------------------------------------------------------
    // Trang món
    // ------------------------------------------------------------------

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

    /**
     * Các đơn website của khách có món này: để trang món chỉ khách sang đúng trang đơn mà đánh giá.
     *
     * @return array[] id, code, status, completed_at, review_id, review_deleted_at, first_submitted_at - mới nhất trước
     */
    public function webOrdersWithProduct(int $userId, int $productId): array
    {
        return Database::run(
            "SELECT o.id, o.code, o.status,
                    (SELECT MIN(h.created_at) FROM order_status_history h WHERE h.order_id = o.id AND h.status = 'completed') AS completed_at,
                    r.id AS review_id, r.deleted_at AS review_deleted_at, r.first_submitted_at
               FROM orders o
               JOIN sales_channels c ON c.id = o.channel_id AND c.code = 'web'
               LEFT JOIN order_reviews r ON r.order_id = o.id
              WHERE o.user_id = ?
                AND EXISTS (SELECT 1 FROM order_items i WHERE i.order_id = o.id AND i.product_id = ?)
              ORDER BY o.id DESC
              LIMIT 30",
            [$userId, $productId]
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Đơn và các món nhận đánh giá
    // ------------------------------------------------------------------

    /**
     * Thông tin đơn để xét điều kiện đánh giá; $lock = true thì khoá dòng đơn đến hết giao dịch
     * (khoá đơn trước rồi mới ghi đánh giá - cùng thứ tự khoá với lúc đổi trạng thái đơn).
     *
     * @return array{id: int, user_id: ?int, status: string, code: string, total: int, points_earned: int,
     *               channel_code: ?string, completed_at: ?string}|null
     */
    public function orderInfo(int $orderId, bool $lock = false): ?array
    {
        $row = Database::run(
            'SELECT o.id, o.user_id, o.status, o.code, o.total, o.points_earned, o.updated_at,
                    (SELECT c.code FROM sales_channels c WHERE c.id = o.channel_id) AS channel_code,
                    (SELECT MIN(h.created_at) FROM order_status_history h WHERE h.order_id = o.id AND h.status = \'completed\') AS completed_at
               FROM orders o WHERE o.id = ?' . ($lock ? ' FOR UPDATE' : ''),
            [$orderId]
        )->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id'            => (int) $row['id'],
            'user_id'       => $row['user_id'] === null ? null : (int) $row['user_id'],
            'status'        => $row['status'],
            'code'          => $row['code'],
            'total'         => (int) $row['total'],
            'points_earned' => (int) $row['points_earned'],
            'channel_code'  => $row['channel_code'],
            // Đơn cũ thiếu dòng lịch sử "completed" thì lấy lần cập nhật cuối của đơn làm mốc hoàn tất
            'completed_at'  => $row['status'] === 'completed' ? ($row['completed_at'] ?? $row['updated_at']) : null,
        ];
    }

    /**
     * Các món còn bán của đơn sẽ nhận đánh giá (món đã ẩn / đã xoá, món sàn chưa ghép thì bỏ qua).
     *
     * @return array[] id, name, slug
     */
    public function reviewProductsOfOrder(int $orderId): array
    {
        return Database::run(
            "SELECT DISTINCT p.id, p.name, p.slug
               FROM order_items i
               JOIN products p ON p.id = i.product_id AND p.status <> 'hidden'
              WHERE i.order_id = ? AND i.product_id IS NOT NULL
              ORDER BY p.id",
            [$orderId]
        )->fetchAll();
    }

    /** Tổng tiền đã hoàn xong của đơn (để tính điểm thưởng trên số khách thực trả). */
    public function refundedOfOrder(int $orderId): int
    {
        return (int) Database::run(
            "SELECT COALESCE(SUM(amount), 0) FROM refunds WHERE order_id = ? AND status = 'refunded'",
            [$orderId]
        )->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Đánh giá của đơn
    // ------------------------------------------------------------------

    public function findByOrder(int $orderId, bool $lock = false): ?OrderReview
    {
        $row = Database::run('SELECT * FROM order_reviews WHERE order_id = ?' . ($lock ? ' FOR UPDATE' : ''), [$orderId])->fetch();
        return $row ? OrderReview::fromRow($row) : null;
    }

    public function find(int $id, bool $lock = false): ?OrderReview
    {
        if ($lock) {
            $row = Database::run('SELECT * FROM order_reviews WHERE id = ? FOR UPDATE', [$id])->fetch();
            return $row ? OrderReview::fromRow($row) : null;
        }
        $row = Database::run(self::ADMIN_SELECT . ' WHERE r.id = ?', [$id])->fetch();
        return $row ? OrderReview::fromRow($row) : null;
    }

    /** Đánh giá đầu tiên của đơn; trả về null nếu đơn đã có dòng đánh giá (khoá duy nhất theo đơn). */
    public function insert(int $orderId, int $userId, int $rating, ?string $comment, string $status, array $banned,
        string $handleStatus, string $now): ?int
    {
        try {
            Database::run(
                'INSERT INTO order_reviews (order_id, user_id, rating, comment, status, banned_words, handle_status,
                                            is_rereview, edit_count, first_submitted_at, submitted_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0, ?, ?)',
                [$orderId, $userId, $rating, $comment, $status, $banned ? mb_substr(implode(', ', $banned), 0, 255) : null, $handleStatus, $now, $now]
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return null;
            }
            throw $e;
        }
        return $this->lastInsertId();
    }

    /**
     * Ghi bản mới của đánh giá (khách sửa, hoặc gửi lại sau khi xoá): mốc first_submitted_at giữ nguyên (D-74).
     * Lý do ẩn và người duyệt của bản cũ được xoá vì bản mới đi qua tự duyệt lại.
     */
    public function saveNewVersion(int $id, int $rating, ?string $comment, string $status, array $banned, string $now): void
    {
        Database::run(
            'UPDATE order_reviews
                SET rating = ?, comment = ?, status = ?, banned_words = ?, hidden_reason = NULL, moderated_by = NULL,
                    moderated_at = NULL, is_rereview = 1, edit_count = edit_count + 1, submitted_at = ?,
                    deleted_at = NULL, deleted_by = NULL
              WHERE id = ?',
            [$rating, $comment, $status, $banned ? mb_substr(implode(', ', $banned), 0, 255) : null, $now, $id]
        );
    }

    public function markDeleted(int $id, int $actorId, string $now): void
    {
        Database::run('UPDATE order_reviews SET deleted_at = ?, deleted_by = ? WHERE id = ?', [$now, $actorId, $id]);
    }

    /** Nhân viên cho hiện / giữ ẩn / ẩn: đổi trạng thái kèm lý do và người làm. */
    public function setModeration(int $id, string $status, ?string $reason, int $actorId, string $now): void
    {
        Database::run(
            'UPDATE order_reviews SET status = ?, hidden_reason = ?, moderated_by = ?, moderated_at = ? WHERE id = ?',
            [$status, $reason, $actorId, $now, $id]
        );
    }

    /**
     * Cập nhật việc liên hệ khách của một đánh giá 1-2 sao.
     *
     * @param array $fields các cột trong: handle_status, handle_result, handle_note, contact_attempts, last_contact_at,
     *                      handled_by, handle_closed_at
     */
    public function setHandle(int $id, array $fields): void
    {
        $allowed = ['handle_status', 'handle_result', 'handle_note', 'contact_attempts', 'last_contact_at', 'handled_by', 'handle_closed_at'];
        $sets    = [];
        $params  = [];
        foreach ($fields as $column => $value) {
            if (in_array($column, $allowed, true)) {
                $sets[]   = $column . ' = ?';
                $params[] = $value;
            }
        }
        if (!$sets) {
            return;
        }
        $params[] = $id;
        Database::run('UPDATE order_reviews SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    public function markRewarded(int $id, int $points, string $now): void
    {
        Database::run('UPDATE order_reviews SET rewarded_points = ?, rewarded_at = ? WHERE id = ?', [$points, $now, $id]);
    }

    public function addHistory(int $reviewId, string $action, ?int $rating, ?string $comment, ?string $note, ?int $actorId, string $now): void
    {
        Database::run(
            'INSERT INTO order_review_history (review_id, action, rating, comment, note, actor_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$reviewId, $action, $rating, $comment, $note === null ? null : mb_substr($note, 0, 500), $actorId, $now]
        );
    }

    /** @return array[] dấu vết của một đánh giá, cũ trước: action, rating, comment, note, created_at, actor_name, actor_role */
    public function historyOf(int $reviewId): array
    {
        return Database::run(
            'SELECT h.action, h.rating, h.comment, h.note, h.created_at, u.full_name AS actor_name, u.role AS actor_role
               FROM order_review_history h LEFT JOIN users u ON u.id = h.actor_id
              WHERE h.review_id = ?
              ORDER BY h.id',
            [$reviewId]
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Bản chiếu xuống từng món
    // ------------------------------------------------------------------

    /** @return int[] id các món đang có bản chiếu của đánh giá này */
    public function projectedProductIds(int $reviewId): array
    {
        return array_map('intval', Database::run(
            'SELECT product_id FROM reviews WHERE order_review_id = ?',
            [$reviewId]
        )->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function deleteProjections(int $reviewId): void
    {
        Database::run('DELETE FROM reviews WHERE order_review_id = ?', [$reviewId]);
    }

    public function insertProjection(int $reviewId, int $productId, int $userId, int $orderId, int $rating, ?string $comment, string $now): void
    {
        // Đánh giá kiểu cũ (theo từng món) của cùng đơn nếu còn thì được thay bằng bản chiếu của đánh giá đơn
        Database::run(
            'INSERT INTO reviews (product_id, user_id, order_id, order_review_id, rating, comment, is_visible, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE order_review_id = VALUES(order_review_id), rating = VALUES(rating), comment = VALUES(comment),
                                     is_visible = 1, created_at = VALUES(created_at)',
            [$productId, $userId, $orderId, $reviewId, $rating, $comment, $now]
        );
    }

    /** Khoá các dòng món theo thứ tự id tăng dần (tránh kẹt chéo khi hai đánh giá có chung món). */
    public function lockProducts(array $productIds): void
    {
        $productIds = array_values(array_unique(array_map('intval', $productIds)));
        if (!$productIds) {
            return;
        }
        sort($productIds);
        Database::run(
            'SELECT id FROM products WHERE id IN (' . $this->placeholders($productIds) . ') ORDER BY id FOR UPDATE',
            $productIds
        );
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
     * @param array $filter view (queue | all), reason (banned | low | ''), rating (1-5), keyword, sort
     * @return OrderReview[]
     */
    public function search(array $filter, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($filter);
        $orderBy = self::ADMIN_ORDERS[$filter['sort'] ?? 'newest'] ?? self::ADMIN_ORDERS['newest'];
        $rows = Database::run(
            self::ADMIN_SELECT . " WHERE $where ORDER BY $orderBy LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([OrderReview::class, 'fromRow'], $rows);
    }

    public function count(array $filter): int
    {
        [$where, $params] = $this->filter($filter);
        return (int) Database::run(
            "SELECT COUNT(*) FROM order_reviews r
               JOIN orders o ON o.id = r.order_id
               JOIN users u ON u.id = r.user_id
              WHERE $where",
            $params
        )->fetchColumn();
    }

    /** Số đánh giá đang nằm trong "Danh sách cần xử lý" (huy hiệu ở menu quản trị). */
    public function queueCount(): int
    {
        return $this->count(['view' => 'queue']);
    }

    /**
     * Các đánh giá đã quá hạn đánh giá lại mà còn việc "khách đồng ý đánh giá lại" đang mở hoặc còn quà giữ chờ (D-75).
     *
     * @return int[] id đánh giá
     */
    public function expiredRereviewIds(string $firstSubmittedBefore): array
    {
        return array_map('intval', Database::run(
            "SELECT r.id FROM order_reviews r
              WHERE r.first_submitted_at < ?
                AND (r.handle_status = 'agreed'
                     OR EXISTS (SELECT 1 FROM coupon_gifts g WHERE g.review_id = r.id AND g.status = 'pending'))
              ORDER BY r.id LIMIT 200",
            [$firstSubmittedBefore]
        )->fetchAll(\PDO::FETCH_COLUMN));
    }

    /** Tên các món của một đơn (để nhân viên biết đánh giá nói về món nào). @return array<int, string[]> id đơn => tên món */
    public function itemNamesOfOrders(array $orderIds): array
    {
        $orderIds = array_values(array_unique(array_map('intval', $orderIds)));
        if (!$orderIds) {
            return [];
        }
        $rows = Database::run(
            'SELECT order_id, product_name FROM order_items WHERE order_id IN (' . $this->placeholders($orderIds) . ') ORDER BY id',
            $orderIds
        )->fetchAll();
        $names = [];
        foreach ($rows as $row) {
            $names[(int) $row['order_id']][] = $row['product_name'];
        }
        return $names;
    }

    /** @return array{0: string, 1: array} */
    private function filter(array $filter): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if (($filter['view'] ?? 'queue') === 'queue') {
            $where[] = "r.deleted_at IS NULL AND (r.status = 'pending' OR r.handle_status IN ('open', 'agreed'))";
        }
        $reason = (string) ($filter['reason'] ?? '');
        if ($reason === 'banned') {
            $where[] = "r.deleted_at IS NULL AND (r.status = 'pending' OR (r.status = 'hidden' AND r.banned_words IS NOT NULL))";
        } elseif ($reason === 'low') {
            $where[] = 'r.rating <= 2';
        }
        if (!empty($filter['rating'])) {
            $where[]  = 'r.rating = ?';
            $params[] = (int) $filter['rating'];
        }
        $state = (string) ($filter['state'] ?? '');
        if ($state === 'visible' || $state === 'pending' || $state === 'hidden') {
            $where[]  = 'r.deleted_at IS NULL AND r.status = ?';
            $params[] = $state;
        } elseif ($state === 'deleted') {
            $where[] = 'r.deleted_at IS NOT NULL';
        }
        $keyword = (string) ($filter['keyword'] ?? '');
        if ($keyword !== '') {
            $where[] = '(u.full_name LIKE ? OR o.code LIKE ? OR r.comment LIKE ?
                         OR EXISTS (SELECT 1 FROM order_items i WHERE i.order_id = r.order_id AND i.product_name LIKE ?))';
            $like    = $this->likePattern($keyword);
            array_push($params, $like, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }
}
