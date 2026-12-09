<?php
namespace App\Repositories\Order;

use App\Core\Database;
use App\Models\User;

/**
 * SQL của việc bàn giao tiền COD (UC-2.20): đơn COD người giao đã giao xong mà chưa bàn giao,
 * phiếu bàn giao (cod_handovers) và các đơn của phiếu (cod_handover_orders, mỗi đơn chỉ nằm trong một phiếu).
 */
class CodHandoverRepository
{
    /** Điều kiện của một đơn COD người giao đang giữ tiền: đã giao xong, đã thu tiền, chưa có trong phiếu nào. */
    private const PENDING = "o.status = 'completed' AND o.cod_collected IS NOT NULL
                             AND NOT EXISTS (SELECT 1 FROM cod_handover_orders h WHERE h.order_id = o.id)";

    /** Khoá dòng tài khoản người giao đến hết giao dịch: hai nhân viên cùng bấm "Đã nhận" cho một người chạy lần lượt. */
    public function lockUser(int $userId): void
    {
        Database::run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
    }

    /** @return array|null id, full_name, phone, role, status */
    public function findUser(int $id): ?array
    {
        $row = Database::run('SELECT id, full_name, phone, role, status FROM users WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    /**
     * Mọi người giao hàng (kể cả tài khoản đã khoá hoặc đã đổi vai trò mà còn giữ tiền) kèm tiền COD đang giữ,
     * người giữ nhiều tiền nhất trước.
     *
     * @return array<int, array{id: int, full_name: string, phone: ?string, status: string, held: int, orders: int}>
     */
    public function shippersWithHeld(): array
    {
        $rows = Database::run(
            'SELECT u.id, u.full_name, u.phone, u.status, COALESCE(SUM(o.cod_collected), 0) AS held, COUNT(o.id) AS orders
               FROM users u
               LEFT JOIN orders o ON o.shipper_id = u.id AND ' . self::PENDING . '
              WHERE u.role = ? OR o.id IS NOT NULL
              GROUP BY u.id, u.full_name, u.phone, u.status
              ORDER BY held DESC, u.full_name',
            [User::ROLE_SHIPPER]
        )->fetchAll();

        return array_map(static function (array $row): array {
            return [
                'id'        => (int) $row['id'],
                'full_name' => $row['full_name'],
                'phone'     => $row['phone'],
                'status'    => $row['status'],
                'held'      => (int) $row['held'],
                'orders'    => (int) $row['orders'],
            ];
        }, $rows);
    }

    /**
     * Các đơn COD người giao đã giao xong mà chưa bàn giao, theo thứ tự giao.
     *
     * @param bool $lock true: khoá các dòng đơn đến hết giao dịch (lúc ghi phiếu)
     * @return array<int, array{id: int, code: string, receiver_name: ?string, amount: int, delivered_at: ?string}> theo id đơn
     */
    public function pendingOrders(int $shipperId, bool $lock = false): array
    {
        $rows = Database::run(
            'SELECT o.id, o.code, o.receiver_name, o.cod_collected, o.delivered_at
               FROM orders o
              WHERE o.shipper_id = ? AND ' . self::PENDING . '
              ORDER BY o.delivered_at, o.id' . ($lock ? ' FOR UPDATE' : ''),
            [$shipperId]
        )->fetchAll();

        $list = [];
        foreach ($rows as $row) {
            $list[(int) $row['id']] = [
                'id'            => (int) $row['id'],
                'code'          => $row['code'],
                'receiver_name' => $row['receiver_name'],
                'amount'        => (int) $row['cod_collected'],
                'delivered_at'  => $row['delivered_at'],
            ];
        }
        return $list;
    }

    /** Tổng tiền COD một người giao đang giữ. */
    public function heldBy(int $shipperId): int
    {
        return (int) Database::run(
            'SELECT COALESCE(SUM(o.cod_collected), 0) FROM orders o WHERE o.shipper_id = ? AND ' . self::PENDING,
            [$shipperId]
        )->fetchColumn();
    }

    public function insertHandover(
        int $shipperId, ?int $receivedBy, int $expected, int $received, int $difference, ?string $note, string $now
    ): int {
        Database::run(
            'INSERT INTO cod_handovers (shipper_id, received_by, expected_amount, received_amount, difference, note, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$shipperId, $receivedBy, $expected, $received, $difference, $note, $now]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    /** Ghi một đơn vào phiếu. Trả về false nếu đơn đã nằm trong một phiếu khác (trùng khoá duy nhất order_id). */
    public function insertHandoverOrder(int $handoverId, int $orderId, int $amount): bool
    {
        try {
            Database::run(
                'INSERT INTO cod_handover_orders (handover_id, order_id, amount) VALUES (?, ?, ?)',
                [$handoverId, $orderId, $amount]
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                return false;
            }
            throw $e;
        }
        return true;
    }

    /** @return array|null phiếu kèm tên người giao và người nhận: id, shipper_id, shipper_name, received_by_name, expected_amount, received_amount, difference, note, created_at */
    public function find(int $id): ?array
    {
        $row = Database::run(
            'SELECT c.*, sh.full_name AS shipper_name, st.full_name AS received_by_name
               FROM cod_handovers c
               JOIN users sh ON sh.id = c.shipper_id
               LEFT JOIN users st ON st.id = c.received_by
              WHERE c.id = ?',
            [$id]
        )->fetch();
        return $row ?: null;
    }

    /** @return array[] các đơn của phiếu: code, receiver_name, amount, delivered_at */
    public function ordersOf(int $handoverId): array
    {
        return Database::run(
            'SELECT o.id, o.code, o.receiver_name, o.delivered_at, h.amount
               FROM cod_handover_orders h JOIN orders o ON o.id = h.order_id
              WHERE h.handover_id = ? ORDER BY o.delivered_at, o.id',
            [$handoverId]
        )->fetchAll();
    }

    /** @return array[] lịch sử bàn giao, mới nhất trước; kèm tên người giao, người nhận và số đơn của phiếu */
    public function history(?int $shipperId, int $limit, int $offset): array
    {
        [$where, $params] = $this->historyFilter($shipperId);
        return Database::run(
            "SELECT c.*, sh.full_name AS shipper_name, st.full_name AS received_by_name,
                    (SELECT COUNT(*) FROM cod_handover_orders h WHERE h.handover_id = c.id) AS orders
               FROM cod_handovers c
               JOIN users sh ON sh.id = c.shipper_id
               LEFT JOIN users st ON st.id = c.received_by
              WHERE $where
              ORDER BY c.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
    }

    public function countHistory(?int $shipperId): int
    {
        [$where, $params] = $this->historyFilter($shipperId);
        return (int) Database::run("SELECT COUNT(*) FROM cod_handovers c WHERE $where", $params)->fetchColumn();
    }

    /** @return array{0: string, 1: array} */
    private function historyFilter(?int $shipperId): array
    {
        return $shipperId === null ? ['1 = 1', []] : ['c.shipper_id = ?', [$shipperId]];
    }

    /**
     * Tiền còn treo: tiền COD các người giao đang giữ (chưa bàn giao) và tổng thiếu / thừa của các phiếu đã ghi.
     *
     * @return array{held: int, shortage: int, surplus: int}
     */
    public function outstanding(): array
    {
        $held = (int) Database::run(
            'SELECT COALESCE(SUM(o.cod_collected), 0) FROM orders o WHERE o.shipper_id IS NOT NULL AND ' . self::PENDING
        )->fetchColumn();
        $row = Database::run(
            'SELECT COALESCE(SUM(IF(difference < 0, -difference, 0)), 0) AS shortage,
                    COALESCE(SUM(IF(difference > 0, difference, 0)), 0) AS surplus
               FROM cod_handovers'
        )->fetch();
        return ['held' => $held, 'shortage' => (int) $row['shortage'], 'surplus' => (int) $row['surplus']];
    }
}
