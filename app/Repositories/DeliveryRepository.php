<?php
namespace App\Repositories;

use App\Core\Database;
use App\Models\Order;

/** SQL của phần giao hàng: danh sách người giao, đơn được phân công, tiền COD chờ bàn giao. */
class DeliveryRepository
{
    /** @return array<int, string> Nhân viên giao hàng đang hoạt động: id => họ tên. */
    public function activeShippers(): array
    {
        $rows = Database::run(
            "SELECT id, full_name FROM users WHERE role = 'shipper' AND status = 'active' ORDER BY full_name"
        )->fetchAll();
        return array_column($rows, 'full_name', 'id');
    }

    public function isActiveShipper(int $userId): bool
    {
        return (bool) Database::run(
            "SELECT 1 FROM users WHERE id = ? AND role = 'shipper' AND status = 'active'",
            [$userId]
        )->fetchColumn();
    }

    /**
     * Đơn của một người giao: đang chờ lấy hàng / đang giao (việc cần làm) và các đơn đã xong trong ngày.
     *
     * @return Order[]
     */
    public function ordersOfShipper(int $shipperId, bool $active): array
    {
        $where = $active
            ? "o.status IN ('confirmed','preparing','shipping')"
            : "o.status IN ('completed','failed','cancelled') AND o.updated_at >= CURDATE()";
        $rows = Database::run(
            "SELECT o.*, z.name AS zone_name
               FROM orders o
               LEFT JOIN delivery_zones z ON z.id = o.zone_id
              WHERE o.shipper_id = ? AND $where
              ORDER BY FIELD(o.status, 'shipping', 'preparing', 'confirmed'), o.created_at",
            [$shipperId]
        )->fetchAll();
        return array_map([Order::class, 'fromRow'], $rows);
    }

    /** Số tiền COD người giao đang giữ (đã thu, chưa nộp về quầy). */
    public function cashHeldBy(int $shipperId): int
    {
        return (int) Database::run(
            'SELECT COALESCE(SUM(amount), 0) FROM cod_handovers WHERE shipper_id = ? AND handed_over_at IS NULL',
            [$shipperId]
        )->fetchColumn();
    }

    /**
     * Các khoản COD đã thu, chưa bàn giao (hoặc đã bàn giao trong $days ngày gần đây), kèm mã đơn và tên người giao.
     *
     * @return array[] id, order_id, code, shipper_id, shipper_name, amount, collected_at, handed_over_at, receiver_name
     */
    public function handovers(bool $pending, int $days = 7): array
    {
        $where = $pending ? 'h.handed_over_at IS NULL' : 'h.handed_over_at >= NOW() - INTERVAL ? DAY';
        return Database::run(
            "SELECT h.*, o.code, sh.full_name AS shipper_name, rc.full_name AS receiver_name
               FROM cod_handovers h
               JOIN orders o ON o.id = h.order_id
               LEFT JOIN users sh ON sh.id = h.shipper_id
               LEFT JOIN users rc ON rc.id = h.received_by
              WHERE $where
              ORDER BY " . ($pending ? 'sh.full_name, h.collected_at' : 'h.handed_over_at DESC'),
            $pending ? [] : [$days]
        )->fetchAll();
    }

    /**
     * Quầy xác nhận đã nhận tiền bàn giao. Chỉ cập nhật dòng còn chưa bàn giao:
     * hai nhân viên bấm cùng lúc thì chỉ một người thành công (chống xác nhận hai lần).
     */
    public function confirmHandover(int $handoverId, int $staffId, string $now): bool
    {
        return Database::run(
            'UPDATE cod_handovers SET handed_over_at = ?, received_by = ? WHERE id = ? AND handed_over_at IS NULL',
            [$now, $staffId, $handoverId]
        )->rowCount() === 1;
    }

    /** @return array{count: int, amount: int} tổng tiền COD người giao còn giữ */
    public function pendingTotals(): array
    {
        $row = Database::run(
            'SELECT COUNT(*) AS count, COALESCE(SUM(amount), 0) AS amount FROM cod_handovers WHERE handed_over_at IS NULL'
        )->fetch();
        return ['count' => (int) $row['count'], 'amount' => (int) $row['amount']];
    }

    public function findHandover(int $id): ?array
    {
        $row = Database::run(
            'SELECT h.*, o.code FROM cod_handovers h JOIN orders o ON o.id = h.order_id WHERE h.id = ?',
            [$id]
        )->fetch();
        return $row ?: null;
    }
}
