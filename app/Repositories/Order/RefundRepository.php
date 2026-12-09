<?php
namespace App\Repositories\Order;

use App\Core\Database;
use App\Models\Refund;

/**
 * Mọi câu lệnh SQL của sổ hoàn tiền (bảng refunds), dùng chung cho UC-2.16 (hoàn tiền đơn đã huỷ) và UC-4.10 (sự cố) - D-86.
 * Thống kê (UC-7.5, D-89) lấy tổng đã hoàn bằng refundedOfCompletedOrders().
 */
class RefundRepository
{
    private const SELECT = 'SELECT r.*, o.code AS order_code, cu.full_name AS created_by_name, ru.full_name AS resolved_by_name
                              FROM refunds r
                              JOIN orders o ON o.id = r.order_id
                              LEFT JOIN users cu ON cu.id = r.created_by
                              LEFT JOIN users ru ON ru.id = r.resolved_by';

    /**
     * Thêm một khoản hoàn ở trạng thái $status ('held': giữ trước khi chi; 'refunded': hình thức ghi thành công ngay).
     * Trả về id, hoặc null nếu mã khoản hoàn đã tồn tại (nơi gọi sinh mã khác rồi thử lại).
     */
    public function insert(
        string $code, int $orderId, string $source, ?int $sourceId, int $amount, string $method, string $status,
        ?string $note, ?int $createdBy, string $now
    ): ?int {
        $resolved = $status === Refund::STATUS_REFUNDED;
        try {
            Database::run(
                'INSERT INTO refunds (code, order_id, source, source_id, amount, method, status, note, created_by, created_at, resolved_by, resolved_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $orderId, $source, $sourceId, $amount, $method, $status, $note, $createdBy, $now,
                 $resolved ? $createdBy : null, $resolved ? $now : null]
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {     // trùng mã khoản hoàn
                return null;
            }
            throw $e;
        }
        return (int) Database::pdo()->lastInsertId();
    }

    public function find(int $id): ?Refund
    {
        $row = Database::run(self::SELECT . ' WHERE r.id = ?', [$id])->fetch();
        return $row ? Refund::fromRow($row) : null;
    }

    /** Đọc và khoá một khoản hoàn đến hết giao dịch (nơi gọi đã khoá đơn trước). */
    public function findForUpdate(int $id): ?Refund
    {
        $row = Database::run('SELECT * FROM refunds WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ? Refund::fromRow($row) : null;
    }

    /** @return Refund[] Mọi khoản hoàn của đơn, cũ trước, kèm tên người lập và người xác nhận kết quả. */
    public function ofOrder(int $orderId): array
    {
        $rows = Database::run(self::SELECT . ' WHERE r.order_id = ? ORDER BY r.id', [$orderId])->fetchAll();
        return array_map([Refund::class, 'fromRow'], $rows);
    }

    /**
     * Tổng đã hoàn và tổng đang giữ (gồm chờ đối soát) của một đơn.
     *
     * @return array{refunded: int, held: int}
     */
    public function totalsOfOrder(int $orderId): array
    {
        $row = Database::run(
            "SELECT COALESCE(SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0 END), 0) AS refunded,
                    COALESCE(SUM(CASE WHEN status IN ('held', 'reconcile') THEN amount ELSE 0 END), 0) AS held
               FROM refunds WHERE order_id = ?",
            [$orderId]
        )->fetch();
        return ['refunded' => (int) $row['refunded'], 'held' => (int) $row['held']];
    }

    /** Tổng tiền ĐÃ hoàn (đã xác nhận chi thành công) của một đơn; không gồm khoản đang giữ / chờ đối soát. */
    public function refundedOfOrder(int $orderId): int
    {
        return $this->totalsOfOrder($orderId)['refunded'];
    }

    /**
     * Tổng tiền ĐÃ hoàn theo từng đơn.
     *
     * @param int[] $orderIds
     * @return array<int, int> id đơn => tổng đã hoàn (đơn chưa hoàn gì thì không có trong mảng)
     */
    public function refundedByOrders(array $orderIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $orderIds)));
        if (!$ids) {
            return [];
        }
        $rows = Database::run(
            "SELECT order_id, SUM(amount) AS refunded FROM refunds
              WHERE status = 'refunded' AND order_id IN (" . implode(',', array_fill(0, count($ids), '?')) . ')
              GROUP BY order_id',
            $ids
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['order_id']] = (int) $row['refunded'];
        }
        return $map;
    }

    /**
     * Tổng tiền ĐÃ hoàn của nhóm đơn HOÀN TẤT đặt trong khoảng ngày [from, to] (ngày tính theo lúc đặt đơn) - dùng cho
     * thống kê doanh thu sau hoàn (UC-7.5, D-89). Không gồm khoản đang giữ / chờ đối soát và khoản hoàn của đơn đã huỷ.
     *
     * @param string   $from      'Y-m-d'
     * @param string   $to        'Y-m-d'
     * @param int|null $channelId chỉ tính đơn của một kênh bán (null: mọi kênh)
     */
    public function refundedOfCompletedOrders(string $from, string $to, ?int $channelId = null): int
    {
        $sql    = "SELECT COALESCE(SUM(r.amount), 0)
                     FROM refunds r JOIN orders o ON o.id = r.order_id
                    WHERE r.status = 'refunded' AND o.status = 'completed'
                      AND o.created_at >= ? AND o.created_at < DATE_ADD(?, INTERVAL 1 DAY)";
        $params = [$from . ' 00:00:00', $to];
        if ($channelId !== null) {
            $sql     .= ' AND o.channel_id = ?';
            $params[] = $channelId;
        }
        return (int) Database::run($sql, $params)->fetchColumn();
    }

    /**
     * Chuyển trạng thái một khoản hoàn, chỉ khi khoản đang ở một trong các trạng thái $from (chống ghi sổ hai lần).
     *
     * @param string[] $from
     * @return bool false nếu khoản không còn ở trạng thái cho phép
     */
    public function transition(int $id, array $from, string $to, ?int $resolvedBy, string $now, ?string $reference): bool
    {
        $marks = implode(',', array_fill(0, count($from), '?'));
        return Database::run(
            "UPDATE refunds
                SET status = ?, resolved_by = ?, resolved_at = ?, reference = COALESCE(?, reference)
              WHERE id = ? AND status IN ($marks)",
            array_merge([$to, $resolvedBy, $now, $reference, $id], $from)
        )->rowCount() === 1;
    }

    // ------------------------------------------------------------------
    // Sổ hoàn tiền (danh sách ở trang quản trị)
    // ------------------------------------------------------------------

    /**
     * @param string|null $status một trạng thái của Refund::STATUS_LABELS, 'open' (đang giữ + chờ đối soát), null: tất cả
     * @return Refund[] mới nhất trước
     */
    public function search(?string $status, int $limit, int $offset): array
    {
        [$where, $params] = $this->statusFilter($status);
        $params[] = $limit;
        $params[] = $offset;
        $rows = Database::run(self::SELECT . $where . ' ORDER BY r.id DESC LIMIT ? OFFSET ?', $params)->fetchAll();
        return array_map([Refund::class, 'fromRow'], $rows);
    }

    public function count(?string $status): int
    {
        [$where, $params] = $this->statusFilter($status);
        return (int) Database::run('SELECT COUNT(*) FROM refunds r' . $where, $params)->fetchColumn();
    }

    /** Số khoản hoàn đang giữ hoặc chờ đối soát (huy hiệu ở menu "Sổ hoàn tiền"). */
    public function openCount(): int
    {
        return $this->count('open');
    }

    /** @return array{0: string, 1: array} mệnh đề WHERE và tham số */
    private function statusFilter(?string $status): array
    {
        if ($status === 'open') {
            return [" WHERE r.status IN ('held', 'reconcile')", []];
        }
        if ($status !== null && isset(Refund::STATUS_LABELS[$status])) {
            return [' WHERE r.status = ?', [$status]];
        }
        return ['', []];
    }
}
