<?php
namespace App\Repositories\Order;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Order;
use App\Models\Payment;

/**
 * SQL của màn hình Đơn hàng trong trang quản trị: danh sách có bộ lọc, chi tiết kèm tên kênh/nhân viên/khách,
 * số liệu báo đơn mới và các giao dịch ngân hàng chưa khớp. Việc ghi (đổi trạng thái, thanh toán) nằm ở
 * OrderRepository/PaymentRepository và chỉ được gọi qua OrderService/PaymentService.
 */
class AdminOrderRepository extends AdminRepository
{
    /** Yêu cầu chuyển khoản mới nhất của đơn (một đơn có thể có nhiều yêu cầu, chỉ xét yêu cầu sau cùng). */
    private const LATEST_PAYMENT_JOIN = 'LEFT JOIN payments p
                                           ON p.id = (SELECT MAX(p2.id) FROM payments p2 WHERE p2.order_id = o.id)';

    /** Đơn đang chờ nhân viên kiểm tra tiền: còn "Chờ xác nhận" và khách đã bấm "Tôi đã chuyển khoản". */
    private const AWAITING = "(o.status = 'pending' AND p.status = 'pending' AND p.customer_notified_at IS NOT NULL)";

    // ------------------------------------------------------------------
    // Danh sách
    // ------------------------------------------------------------------

    /**
     * Một trang đơn hàng. Thứ tự cố định: đơn "Giao thất bại" ở đầu danh sách (UC-2.19), rồi đơn khách đã báo chuyển khoản
     * (việc cần làm ngay), rồi mới nhất trước. Đơn kèm tên người giao của quán (nếu có).
     *
     * @param array $filter xem filter()
     * @return array<int, array{order: Order, notified_at: ?string, payment_state: ?string}>
     */
    public function search(array $filter, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($filter, true);
        $rows = Database::run(
            'SELECT o.*, ch.code AS channel_code, ch.name AS channel_name, st.full_name AS staff_name,
                    sh.full_name AS shipper_name, sh.phone AS shipper_phone,
                    p.customer_notified_at AS notified_at, p.status AS payment_state,
                    ' . self::AWAITING . " AS awaiting, (o.status = 'failed') AS delivery_failed
               FROM orders o
               JOIN sales_channels ch ON ch.id = o.channel_id
               LEFT JOIN users st ON st.id = o.staff_id
               LEFT JOIN users sh ON sh.id = o.shipper_id
               " . self::LATEST_PAYMENT_JOIN . "
              WHERE $where
              ORDER BY delivery_failed DESC, awaiting DESC, o.id DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'order'         => Order::fromRow($row),
                'notified_at'   => (int) $row['awaiting'] === 1 ? $row['notified_at'] : null,
                'payment_state' => $row['payment_state'],
            ];
        }
        return $list;
    }

    public function count(array $filter): int
    {
        [$where, $params] = $this->filter($filter, true);
        return (int) Database::run(
            'SELECT COUNT(*) FROM orders o ' . self::LATEST_PAYMENT_JOIN . " WHERE $where",
            $params
        )->fetchColumn();
    }

    /**
     * Số đơn theo từng trạng thái, áp mọi bộ lọc trừ chính bộ lọc trạng thái (để in số trên các thẻ trạng thái).
     *
     * @return array<string, int>
     */
    public function statusCounts(array $filter): array
    {
        [$where, $params] = $this->filter($filter, false);
        $rows = Database::run(
            'SELECT o.status, COUNT(*) FROM orders o ' . self::LATEST_PAYMENT_JOIN . " WHERE $where GROUP BY o.status",
            $params
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    /**
     * @param array $filter status, channel_id, payment_method, payment_status, from ('Y-m-d'), to ('Y-m-d'), keyword,
     *                      awaiting (bool: chỉ đơn khách đã báo chuyển khoản) - khoá nào null/rỗng thì bỏ qua
     * @return array{0: string, 1: array}
     */
    private function filter(array $filter, bool $withStatus): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($withStatus && !empty($filter['status'])) {
            $where[]  = 'o.status = ?';
            $params[] = $filter['status'];
        }
        if (!empty($filter['channel_id'])) {
            $where[]  = 'o.channel_id = ?';
            $params[] = $filter['channel_id'];
        }
        if (!empty($filter['payment_method'])) {
            $where[]  = 'o.payment_method = ?';
            $params[] = $filter['payment_method'];
        }
        if (!empty($filter['payment_status'])) {
            $where[]  = 'o.payment_status = ?';
            $params[] = $filter['payment_status'];
        }
        if (!empty($filter['from'])) {
            $where[]  = 'o.created_at >= ?';
            $params[] = $filter['from'] . ' 00:00:00';
        }
        if (!empty($filter['to'])) {
            $where[]  = 'o.created_at < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $filter['to'];
        }
        if (!empty($filter['awaiting'])) {
            $where[] = self::AWAITING;
        }
        $keyword = (string) ($filter['keyword'] ?? '');
        if ($keyword !== '') {
            $where[] = '(o.code LIKE ? OR o.phone LIKE ? OR o.receiver_name LIKE ? OR o.external_code LIKE ?)';
            $like    = $this->likePattern($keyword);
            array_push($params, $like, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }

    // ------------------------------------------------------------------
    // Một đơn
    // ------------------------------------------------------------------

    /** Đơn kèm tên khu vực, mã giảm giá, kênh bán, nhân viên, tài khoản khách và người giao của quán. */
    public function find(int $id): ?Order
    {
        $row = Database::run(
            'SELECT o.*, z.name AS zone_name, c.code AS coupon_code, ch.code AS channel_code, ch.name AS channel_name,
                    st.full_name AS staff_name, cu.full_name AS customer_name, cu.email AS customer_email,
                    sh.full_name AS shipper_name, sh.phone AS shipper_phone
               FROM orders o
               JOIN sales_channels ch ON ch.id = o.channel_id
               LEFT JOIN delivery_zones z ON z.id = o.zone_id
               LEFT JOIN coupons c ON c.id = o.coupon_id
               LEFT JOIN users st ON st.id = o.staff_id
               LEFT JOIN users cu ON cu.id = o.user_id
               LEFT JOIN users sh ON sh.id = o.shipper_id
              WHERE o.id = ?',
            [$id]
        )->fetch();
        return $row ? Order::fromRow($row) : null;
    }

    /** Tìm đơn theo mã đơn (nhân viên gõ mã để gắn giao dịch ngân hàng). */
    public function idByCode(string $code): ?int
    {
        $id = Database::run('SELECT id FROM orders WHERE code = ?', [$code])->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** Yêu cầu chuyển khoản mới nhất của đơn kèm tên nhân viên đã xác nhận. */
    public function latestPayment(int $orderId): ?Payment
    {
        $row = Database::run(
            'SELECT p.*, u.full_name AS confirmed_by_name
               FROM payments p LEFT JOIN users u ON u.id = p.confirmed_by
              WHERE p.order_id = ? ORDER BY p.id DESC LIMIT 1',
            [$orderId]
        )->fetch();
        return $row ? Payment::fromRow($row) : null;
    }

    /** @return array[] Lịch sử trạng thái kèm tên người thực hiện: status, note, created_at, actor_name, actor_role. */
    public function history(int $orderId): array
    {
        return Database::run(
            'SELECT h.status, h.note, h.created_at, u.full_name AS actor_name, u.role AS actor_role
               FROM order_status_history h LEFT JOIN users u ON u.id = h.changed_by
              WHERE h.order_id = ? ORDER BY h.id',
            [$orderId]
        )->fetchAll();
    }

    /** @return array[] Giao dịch ngân hàng đã khớp với các yêu cầu thanh toán của đơn: amount, content, received_at, provider. */
    public function bankTransactionsOfOrder(int $orderId): array
    {
        return Database::run(
            'SELECT b.amount, b.content, b.received_at, b.provider
               FROM bank_transactions b JOIN payments p ON p.id = b.payment_id
              WHERE p.order_id = ? ORDER BY b.id',
            [$orderId]
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Báo đơn mới
    // ------------------------------------------------------------------

    /**
     * Số liệu cho huy hiệu ở menu và thanh "Đơn mới" (một câu truy vấn, gọi theo chu kỳ của tham số admin_order_pulse_seconds).
     *
     * @return array{pending: int, notified: int, latest_id: int, failed: int, platform_cancel_id: int, platform_cancel_code: string}
     *         pending: đơn đang "Chờ xác nhận"; notified: đơn khách đã báo chuyển khoản, chờ kiểm tra tiền;
     *         latest_id: id lớn nhất trong các đơn TỰ VỀ: đơn khách đặt trên website và đơn sàn nhận tự động (UC-3.3).
     *                    Đơn nhân viên nhập tại quầy hay ghi tay đơn sàn không tính là "đơn mới", kể cả khi đơn quầy có gắn tài khoản khách (UC-3.1);
     *         failed: đơn đang "Giao thất bại" chờ nhân viên xử lý (UC-2.19);
     *         platform_cancel_id / platform_cancel_code: lần sàn báo huỷ đơn gần nhất (id dòng platform_order_events và mã đơn),
     *                    để trang quản trị báo nhân viên dừng làm món (UC-3.3); 0 / '' khi chưa có
     */
    public function pulse(): array
    {
        $row = Database::run(
            "SELECT (SELECT COUNT(*) FROM orders WHERE status = 'pending') AS pending,
                    (SELECT COUNT(*) FROM orders o " . self::LATEST_PAYMENT_JOIN . ' WHERE ' . self::AWAITING . ") AS notified,
                    GREATEST(
                        (SELECT COALESCE(MAX(o.id), 0) FROM orders o JOIN sales_channels c ON c.id = o.channel_id WHERE c.code = 'web'),
                        (SELECT COALESCE(MAX(id), 0) FROM orders WHERE via_api = 1)
                    ) AS latest_id,
                    (SELECT COUNT(*) FROM orders WHERE status = 'failed') AS failed,
                    (SELECT COALESCE(MAX(id), 0) FROM platform_order_events WHERE direction = 'in' AND type = 'cancelled') AS platform_cancel_id,
                    (SELECT o.code FROM platform_order_events e JOIN orders o ON o.id = e.order_id
                      WHERE e.direction = 'in' AND e.type = 'cancelled' ORDER BY e.id DESC LIMIT 1) AS platform_cancel_code"
        )->fetch();
        return [
            'pending'              => (int) $row['pending'],
            'notified'             => (int) $row['notified'],
            'latest_id'            => (int) $row['latest_id'],
            'failed'               => (int) $row['failed'],
            'platform_cancel_id'   => (int) $row['platform_cancel_id'],
            'platform_cancel_code' => (string) ($row['platform_cancel_code'] ?? ''),
        ];
    }

    // ------------------------------------------------------------------
    // Giao dịch ngân hàng chưa khớp
    // ------------------------------------------------------------------

    /** @return array[] Giao dịch tiền vào chưa gắn với yêu cầu thanh toán nào, mới nhất trước. */
    public function unmatchedTransactions(int $limit, int $offset): array
    {
        return Database::run(
            'SELECT id, provider, provider_txn_id, amount, content, received_at
               FROM bank_transactions WHERE payment_id IS NULL
              ORDER BY received_at DESC, id DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        )->fetchAll();
    }

    public function countUnmatchedTransactions(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM bank_transactions WHERE payment_id IS NULL')->fetchColumn();
    }

    /** @return array|null id, amount, content, received_at, payment_id */
    public function findTransaction(int $id): ?array
    {
        $row = Database::run(
            'SELECT id, amount, content, received_at, payment_id FROM bank_transactions WHERE id = ?',
            [$id]
        )->fetch();
        return $row ?: null;
    }

    /**
     * Các đơn đang chờ tiền chuyển khoản (để nhân viên chọn khi gắn giao dịch), đơn khách đã báo lên trước.
     *
     * @return array[] id, code, receiver_name, phone, amount, transfer_content, customer_notified_at, created_at
     */
    public function ordersAwaitingTransfer(): array
    {
        return Database::run(
            "SELECT o.id, o.code, o.receiver_name, o.phone, o.created_at, p.amount, p.transfer_content, p.customer_notified_at
               FROM orders o JOIN payments p ON p.order_id = o.id AND p.status = 'pending'
              WHERE o.status <> 'cancelled'
              ORDER BY (p.customer_notified_at IS NULL), o.id DESC
              LIMIT 100"
        )->fetchAll();
    }

    /** @return \App\Models\SalesChannel[] Mọi kênh bán (cho bộ lọc danh sách đơn). */
    public function channels(): array
    {
        $rows = Database::run('SELECT * FROM sales_channels ORDER BY id')->fetchAll();
        return array_map([\App\Models\SalesChannel::class, 'fromRow'], $rows);
    }
}
