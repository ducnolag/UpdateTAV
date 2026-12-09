<?php
namespace App\Repositories\Order;

use App\Core\Database;
use App\Models\Order;
use App\Models\User;

/**
 * SQL của việc giao hàng (UC-2.17, UC-2.18): ca làm của người giao, phân công, sổ phân công (delivery_assignments),
 * các đơn của một người giao và tiền COD người giao đang giữ.
 * Trạng thái đơn KHÔNG đổi ở đây: mọi bước chuyển đi qua OrderService.
 */
class DeliveryRepository
{
    /** Đơn kèm tên khu vực (địa chỉ đầy đủ) cho trang Giao hàng. */
    private const SELECT = 'SELECT o.*, z.name AS zone_name FROM orders o LEFT JOIN delivery_zones z ON z.id = o.zone_id';

    /** Trạng thái của đơn người giao còn đang cầm (chưa giao xong). */
    private const HOLDING = "('preparing', 'shipping')";

    // ------------------------------------------------------------------
    // Người giao và ca làm
    // ------------------------------------------------------------------

    /** Khoá dòng tài khoản đến hết giao dịch: các thao tác trên cùng một người giao (phân công, vào ca) chạy lần lượt. */
    public function lockUser(int $userId): void
    {
        Database::run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
    }

    /** @return array|null id, full_name, phone, status của một tài khoản người giao hàng */
    public function findShipper(int $id): ?array
    {
        $row = Database::run(
            'SELECT id, full_name, phone, status FROM users WHERE id = ? AND role = ?',
            [$id, User::ROLE_SHIPPER]
        )->fetch();
        return $row ?: null;
    }

    /**
     * Người giao đang làm ca (tài khoản đang hoạt động, có ca chưa kết thúc) kèm số đơn đang cầm.
     *
     * @return array<int, array{id: int, full_name: string, phone: ?string, active_orders: int, shift_started_at: string}>
     */
    public function shippersOnShift(): array
    {
        $rows = Database::run(
            'SELECT u.id, u.full_name, u.phone, MIN(s.started_at) AS shift_started_at,
                    (SELECT COUNT(*) FROM orders o WHERE o.shipper_id = u.id AND o.status IN ' . self::HOLDING . ") AS active_orders
               FROM users u
               JOIN shipper_shifts s ON s.shipper_id = u.id AND s.ended_at IS NULL
              WHERE u.role = ? AND u.status = 'active'
              GROUP BY u.id, u.full_name, u.phone
              ORDER BY active_orders, u.full_name",
            [User::ROLE_SHIPPER]
        )->fetchAll();

        return array_map(static function (array $row): array {
            return [
                'id'               => (int) $row['id'],
                'full_name'        => $row['full_name'],
                'phone'            => $row['phone'],
                'active_orders'    => (int) $row['active_orders'],
                'shift_started_at' => $row['shift_started_at'],
            ];
        }, $rows);
    }

    /** @return string|null thời điểm bắt đầu ca đang mở của người giao; null nếu không làm ca */
    public function openShiftStart(int $shipperId): ?string
    {
        $start = Database::run(
            'SELECT started_at FROM shipper_shifts WHERE shipper_id = ? AND ended_at IS NULL ORDER BY id LIMIT 1',
            [$shipperId]
        )->fetchColumn();
        return $start === false ? null : (string) $start;
    }

    public function startShift(int $shipperId, string $now): void
    {
        Database::run('INSERT INTO shipper_shifts (shipper_id, started_at) VALUES (?, ?)', [$shipperId, $now]);
    }

    public function endShift(int $shipperId, string $now): void
    {
        Database::run('UPDATE shipper_shifts SET ended_at = ? WHERE shipper_id = ? AND ended_at IS NULL', [$now, $shipperId]);
    }

    // ------------------------------------------------------------------
    // Phân công
    // ------------------------------------------------------------------

    /** Số đơn chưa giao xong người giao đang cầm (bỏ qua đơn $exceptOrderId nếu có). */
    public function countActiveOrders(int $shipperId, int $exceptOrderId = 0): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM orders WHERE shipper_id = ? AND id <> ? AND status IN ' . self::HOLDING,
            [$shipperId, $exceptOrderId]
        )->fetchColumn();
    }

    /**
     * Ghi người giao của đơn: người giao của quán ($shipperId) hoặc tài xế ngoài ($external).
     * Thông tin tài xế ngoài cũ trên đơn (hãng, tên, số điện thoại) được xoá; tài xế ngoài mới ghi bằng setExternalDriver().
     */
    public function setCourier(int $orderId, ?int $shipperId, bool $external): void
    {
        Database::run(
            'UPDATE orders
                SET shipper_id = ?, external_driver = ?, external_carrier = NULL, external_driver_name = NULL, external_driver_phone = NULL
              WHERE id = ?',
            [$shipperId, $external ? 1 : 0, $orderId]
        );
    }

    /**
     * Thêm một dòng phân công đang mở vào sổ.
     *
     * @param array{carrier: string, name: ?string, phone: ?string, fee: ?int}|null $driver thông tin tài xế ngoài của lượt này
     */
    public function insertAssignment(int $orderId, ?int $shipperId, bool $external, ?int $assignedBy, int $attempt, string $now, ?array $driver = null): void
    {
        Database::run(
            'INSERT INTO delivery_assignments
                (order_id, shipper_id, external_driver, carrier, driver_name, driver_phone, driver_fee, assigned_by, attempt, assigned_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $orderId, $shipperId, $external ? 1 : 0,
                $driver['carrier'] ?? null, $driver['name'] ?? null, $driver['phone'] ?? null, $driver['fee'] ?? null,
                $assignedBy, $attempt, $now,
            ]
        );
    }

    // ------------------------------------------------------------------
    // Tài xế ngoài (UC-2.17)
    // ------------------------------------------------------------------

    /** Ghi hãng, tên và số điện thoại tài xế ngoài của lần giao hiện tại lên đơn (trang đơn của khách đọc ở đây). */
    public function setExternalDriver(int $orderId, string $carrier, ?string $name, ?string $phone): void
    {
        Database::run(
            'UPDATE orders SET external_carrier = ?, external_driver_name = ?, external_driver_phone = ? WHERE id = ?',
            [$carrier, $name, $phone, $orderId]
        );
    }

    /**
     * Lượt giao bằng tài xế ngoài gần nhất của đơn (lượt hiện tại khi đơn đang đi tài xế ngoài).
     *
     * @return array{id: int, carrier: ?string, driver_name: ?string, driver_phone: ?string, driver_fee: ?int}|null
     */
    public function latestExternalAssignment(int $orderId): ?array
    {
        $row = Database::run(
            'SELECT id, carrier, driver_name, driver_phone, driver_fee
               FROM delivery_assignments WHERE order_id = ? AND external_driver = 1 ORDER BY id DESC LIMIT 1',
            [$orderId]
        )->fetch();
        if (!$row) {
            return null;
        }
        return [
            'id'           => (int) $row['id'],
            'carrier'      => $row['carrier'],
            'driver_name'  => $row['driver_name'],
            'driver_phone' => $row['driver_phone'],
            'driver_fee'   => $row['driver_fee'] === null ? null : (int) $row['driver_fee'],
        ];
    }

    /** Sửa thông tin tài xế ngoài của một lượt giao trong sổ phân công. */
    public function updateAssignmentDriver(int $assignmentId, string $carrier, ?string $name, ?string $phone, ?int $fee): void
    {
        Database::run(
            'UPDATE delivery_assignments SET carrier = ?, driver_name = ?, driver_phone = ?, driver_fee = ? WHERE id = ?',
            [$carrier, $name, $phone, $fee, $assignmentId]
        );
    }

    /**
     * Tính lại tổng phí thuê tài xế ngoài của đơn từ sổ phân công: cộng phí mọi lượt, trừ lượt bị đổi người
     * trước khi lấy hàng ('replaced': tài xế chưa chạy nên không tính phí).
     */
    public function refreshExternalDriverFee(int $orderId): void
    {
        Database::run(
            "UPDATE orders
                SET external_driver_fee = (SELECT COALESCE(SUM(a.driver_fee), 0) FROM delivery_assignments a
                                            WHERE a.order_id = ? AND (a.outcome IS NULL OR a.outcome <> 'replaced'))
              WHERE id = ?",
            [$orderId, $orderId]
        );
    }

    /** Ghi thời điểm lấy hàng vào dòng phân công đang mở của đơn. */
    public function markPickedUp(int $orderId, string $now): void
    {
        Database::run(
            'UPDATE delivery_assignments SET picked_up_at = ? WHERE order_id = ? AND outcome IS NULL AND picked_up_at IS NULL',
            [$now, $orderId]
        );
    }

    /**
     * Đóng dòng phân công đang mở của đơn với kết quả $outcome ('delivered' | 'failed' | 'replaced' | 'cancelled').
     * Không có dòng đang mở thì không làm gì.
     */
    public function closeAssignment(int $orderId, string $outcome, string $now, ?string $failureReason = null, ?string $failureNote = null): void
    {
        Database::run(
            'UPDATE delivery_assignments
                SET outcome = ?, outcome_at = ?, failure_reason = ?, failure_note = ?
              WHERE order_id = ? AND outcome IS NULL',
            [$outcome, $now, $failureReason, $failureNote, $orderId]
        );
    }

    /**
     * Sổ phân công của một đơn theo thứ tự thời gian, kèm tên người giao và người phân công.
     *
     * @return array[] attempt, shipper_name, shipper_phone, external_driver, carrier, driver_name, driver_phone, driver_fee,
     *                 assigned_by_name, assigned_at, picked_up_at, outcome, outcome_at, failure_reason, failure_note
     */
    public function assignmentsOf(int $orderId): array
    {
        return Database::run(
            'SELECT a.attempt, a.external_driver, a.carrier, a.driver_name, a.driver_phone, a.driver_fee,
                    a.assigned_at, a.picked_up_at, a.outcome, a.outcome_at,
                    a.failure_reason, a.failure_note, sh.full_name AS shipper_name, sh.phone AS shipper_phone,
                    st.full_name AS assigned_by_name
               FROM delivery_assignments a
               LEFT JOIN users sh ON sh.id = a.shipper_id
               LEFT JOIN users st ON st.id = a.assigned_by
              WHERE a.order_id = ? ORDER BY a.id',
            [$orderId]
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Đơn của một người giao (trang Giao hàng)
    // ------------------------------------------------------------------

    /** @return Order[] Đơn đang được phân công cho người giao và chưa giao xong; đơn đang giao trước, rồi đơn chờ lấy hàng. */
    public function activeOrdersOf(int $shipperId): array
    {
        $rows = Database::run(
            self::SELECT . ' WHERE o.shipper_id = ? AND o.status IN ' . self::HOLDING . "
              ORDER BY (o.status = 'shipping') DESC, o.id",
            [$shipperId]
        )->fetchAll();
        return array_map([Order::class, 'fromRow'], $rows);
    }

    /** Đơn theo id, chỉ khi đang được phân công cho đúng người giao này (đơn của người khác coi như không tồn tại). */
    public function findForShipper(int $orderId, int $shipperId): ?Order
    {
        $row = Database::run(self::SELECT . ' WHERE o.id = ? AND o.shipper_id = ?', [$orderId, $shipperId])->fetch();
        return $row ? Order::fromRow($row) : null;
    }

    /** Ghi lý do của lần giao thất bại gần nhất lên đơn. */
    public function setFailure(int $orderId, string $reason, ?string $note): void
    {
        Database::run('UPDATE orders SET failure_reason = ?, failure_note = ? WHERE id = ?', [$reason, $note, $orderId]);
    }

    // ------------------------------------------------------------------
    // Tiền COD người giao đang giữ (UC-2.18 bước 6, UC-2.20)
    // ------------------------------------------------------------------

    /** Ghi số tiền COD người giao đã thu của khách vào phần đang giữ. */
    public function setCodCollected(int $orderId, int $amount): void
    {
        Database::run('UPDATE orders SET cod_collected = ? WHERE id = ?', [$amount, $orderId]);
    }

    /**
     * Ghi tiền COD quầy nhận thẳng từ tài xế ngoài lúc hoàn tất đơn: số tiền, nhân viên nhận, thời điểm.
     * Khoản này KHÔNG ghi vào cod_collected nên đơn không vào bàn giao tiền COD của người giao của quán (UC-2.20).
     */
    public function setCodReceived(int $orderId, int $amount, int $staffId, string $now): void
    {
        Database::run(
            'UPDATE orders SET cod_received_amount = ?, cod_received_by = ?, cod_received_at = ? WHERE id = ?',
            [$amount, $staffId, $now, $orderId]
        );
    }

    /** Tên một tài khoản (người nhận tiền COD từ tài xế ngoài); null nếu tài khoản đã bị xoá. */
    public function userName(int $userId): ?string
    {
        $name = Database::run('SELECT full_name FROM users WHERE id = ?', [$userId])->fetchColumn();
        return $name === false ? null : (string) $name;
    }

    /** Tổng tiền COD người giao đang giữ: các đơn đã giao xong, đã thu tiền mà chưa có trong phiếu bàn giao nào. */
    public function codHeld(int $shipperId): int
    {
        return (int) Database::run(
            "SELECT COALESCE(SUM(o.cod_collected), 0)
               FROM orders o
              WHERE o.shipper_id = ? AND o.status = 'completed' AND o.cod_collected IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM cod_handover_orders h WHERE h.order_id = o.id)",
            [$shipperId]
        )->fetchColumn();
    }
}
