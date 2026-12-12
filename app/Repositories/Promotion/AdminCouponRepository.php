<?php
namespace App\Repositories\Promotion;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Coupon;
use App\Services\Promotion\RecurringPromotionService;

/** SQL quản lý mã giảm giá ở trang quản trị (bảng coupons). */
class AdminCouponRepository extends AdminRepository
{
    private const COLUMNS = [
        'code', 'description', 'type', 'value', 'min_order', 'max_discount', 'usage_limit', 'per_user_limit',
        'new_customer_only', 'points_cost', 'starts_at', 'ends_at', 'is_active',
    ];

    /** @return Coupon[] Mã mới tạo đứng trước. */
    public function search(string $keyword, int $limit, int $offset): array
    {
        RecurringPromotionService::rollDue();
        [$where, $params] = $this->filter($keyword);
        $rows = Database::run(
            "SELECT * FROM coupons WHERE $where ORDER BY id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();

        return array_map([Coupon::class, 'fromRow'], $rows);
    }

    public function count(string $keyword): int
    {
        [$where, $params] = $this->filter($keyword);
        return (int) Database::run("SELECT COUNT(*) FROM coupons WHERE $where", $params)->fetchColumn();
    }

    private function filter(string $keyword): array
    {
        if ($keyword === '') {
            return ['1 = 1', []];
        }
        $like = $this->likePattern($keyword);
        return ['(code LIKE ? OR description LIKE ?)', [$like, $like]];
    }

    public function find(int $id): ?Coupon
    {
        $row = Database::run('SELECT * FROM coupons WHERE id = ?', [$id])->fetch();
        return $row ? Coupon::fromRow($row) : null;
    }

    public function codeExists(string $code, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM coupons WHERE code = ? AND id <> ? LIMIT 1',
            [$code, $exceptId ?? 0]
        )->fetchColumn();
    }

    /** @param array $data các cột trong COLUMNS */
    public function insert(array $data): int
    {
        Database::run(
            'INSERT INTO coupons (' . implode(', ', self::COLUMNS) . ') VALUES (' . $this->placeholders(self::COLUMNS) . ')',
            $this->params($data)
        );
        return $this->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        Database::run(
            'UPDATE coupons SET ' . implode(' = ?, ', self::COLUMNS) . ' = ? WHERE id = ?',
            array_merge($this->params($data), [$id])
        );
    }

    public function setActive(int $id, bool $isActive): void
    {
        Database::run('UPDATE coupons SET is_active = ? WHERE id = ?', [(int) $isActive, $id]);
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM coupons WHERE id = ?', [$id]);
    }

    /**
     * Số lần mã đã gắn với dữ liệu của khách: lượt dùng, đơn hàng dùng mã, mã khách đã đổi bằng điểm.
     * Khác 0 thì không được xoá mã.
     */
    public function countReferences(int $id): int
    {
        return (int) Database::run(
            'SELECT (SELECT COUNT(*) FROM coupon_usages WHERE coupon_id = ?)
                  + (SELECT COUNT(*) FROM orders        WHERE coupon_id = ?)
                  + (SELECT COUNT(*) FROM user_coupons  WHERE coupon_id = ?)',
            [$id, $id, $id]
        )->fetchColumn();
    }

    /**
     * Trong các mã $ids, mã nào đã gắn với dữ liệu của khách (cùng điều kiện với countReferences()).
     *
     * @param int[] $ids
     * @return array<int, true> id mã => true
     */
    public function referencedIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $in   = implode(',', array_fill(0, count($ids), '?'));
        $ids  = array_values($ids);
        $rows = Database::run(
            "SELECT coupon_id FROM coupon_usages WHERE coupon_id IN ($in)
             UNION SELECT coupon_id FROM orders WHERE coupon_id IN ($in)
             UNION SELECT coupon_id FROM user_coupons WHERE coupon_id IN ($in)",
            array_merge($ids, $ids, $ids)
        )->fetchAll(\PDO::FETCH_COLUMN);
        $map = [];
        foreach ($rows as $id) {
            $map[(int) $id] = true;
        }
        return $map;
    }

    /** Số bản mã này đang nằm trong ví khách mà chưa dùng (mỗi bản sẽ lấy một lượt khi khách đặt đơn). */
    public function unusedWalletCopies(int $id): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM user_coupons WHERE coupon_id = ? AND used_order_id IS NULL',
            [$id]
        )->fetchColumn();
    }

    /** Số mã đang bật và còn trong thời gian hiệu lực. */
    public function countRunning(): int
    {
        RecurringPromotionService::rollDue();
        return (int) Database::run(
            'SELECT COUNT(*) FROM coupons WHERE is_active = 1 AND starts_at <= NOW() AND ends_at >= NOW()'
        )->fetchColumn();
    }

    private function params(array $data): array
    {
        $params = [];
        foreach (self::COLUMNS as $column) {
            $value    = $data[$column];
            $params[] = is_bool($value) ? (int) $value : $value;
        }
        return $params;
    }
}
