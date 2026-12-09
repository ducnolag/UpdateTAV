<?php
namespace App\Repositories\Support;

use App\Core\Database;
use App\Models\Incident;
use App\Models\Refund;
use App\Repositories\System\AdminRepository;

/** SQL của sổ sự cố (incidents, incident_events) - UC-4.10. */
class IncidentRepository extends AdminRepository
{
    private const SELECT = 'SELECT i.*, o.code AS order_code, o.status AS order_status,
                    u.full_name AS user_name, u.email AS user_email, u.phone AS user_phone,
                    c.full_name AS creator_name, v.full_name AS verifier_name, z.full_name AS closer_name
               FROM incidents i
               LEFT JOIN orders o ON o.id = i.order_id
               LEFT JOIN users u ON u.id = i.user_id
               LEFT JOIN users c ON c.id = i.created_by
               LEFT JOIN users v ON v.id = i.verified_by
               LEFT JOIN users z ON z.id = i.closed_by';

    /** Cột được phép cập nhật qua update(). */
    private const UPDATABLE = [
        'status', 'cause', 'fault', 'pending_action', 'conclusion', 'reject_reason', 'verified_by', 'verified_at',
        'closed_by', 'closed_at', 'contact_name', 'contact_phone', 'contact_email',
    ];

    /**
     * Tạo ticket; mã ticket (SC + 6 chữ số) sinh theo id. Trả về null khi khoá chống trùng đã có (hệ thống báo lặp cùng sự kiện).
     *
     * @param array $data order_id, user_id, contact_name, contact_phone, contact_email, type, source, description, contact_id,
     *                    bank_transaction_id, cod_handover_id, dedupe_key, created_by, created_at
     */
    public function insert(array $data): ?int
    {
        try {
            Database::run(
                'INSERT INTO incidents (code, order_id, user_id, contact_name, contact_phone, contact_email, type, source, description,
                                        status, contact_id, bank_transaction_id, cod_handover_id, dedupe_key, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'new\', ?, ?, ?, ?, ?, ?, ?)',
                [
                    'TMP' . bin2hex(random_bytes(8)), $data['order_id'] ?? null, $data['user_id'] ?? null, $data['contact_name'] ?? null,
                    $data['contact_phone'] ?? null, $data['contact_email'] ?? null, $data['type'], $data['source'], $data['description'],
                    $data['contact_id'] ?? null, $data['bank_transaction_id'] ?? null, $data['cod_handover_id'] ?? null,
                    $data['dedupe_key'] ?? null, $data['created_by'] ?? null, $data['created_at'], $data['created_at'],
                ]
            );
        } catch (\PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) === 1062 && !empty($data['dedupe_key'])) {
                return null;
            }
            throw $e;
        }
        $id = $this->lastInsertId();
        Database::run('UPDATE incidents SET code = ? WHERE id = ?', ['SC' . str_pad((string) $id, 6, '0', STR_PAD_LEFT), $id]);
        return $id;
    }

    public function find(int $id, bool $lock = false): ?Incident
    {
        if ($lock) {
            Database::run('SELECT id FROM incidents WHERE id = ? FOR UPDATE', [$id]);
        }
        $row = Database::run(self::SELECT . ' WHERE i.id = ?', [$id])->fetch();
        return $row ? Incident::fromRow($row) : null;
    }

    public function findByDedupe(string $key): ?Incident
    {
        $row = Database::run(self::SELECT . ' WHERE i.dedupe_key = ?', [$key])->fetch();
        return $row ? Incident::fromRow($row) : null;
    }

    /** Ticket ĐANG MỞ cùng đơn, cùng loại (để ghi tiếp thay vì tạo trùng - D-83). */
    public function findOpenByOrderType(int $orderId, string $type): ?Incident
    {
        $row = Database::run(
            self::SELECT . " WHERE i.order_id = ? AND i.type = ? AND i.status IN ('new', 'processing', 'awaiting_transfer') ORDER BY i.id DESC LIMIT 1",
            [$orderId, $type]
        )->fetch();
        return $row ? Incident::fromRow($row) : null;
    }

    /** @return Incident[] các ticket đang mở của một đơn (mọi loại) */
    public function openOfOrder(int $orderId): array
    {
        $rows = Database::run(
            self::SELECT . " WHERE i.order_id = ? AND i.status IN ('new', 'processing', 'awaiting_transfer') ORDER BY i.id",
            [$orderId]
        )->fetchAll();
        return array_map([Incident::class, 'fromRow'], $rows);
    }

    /** @return Incident[] mọi ticket của một đơn, mới nhất trước */
    public function ofOrder(int $orderId): array
    {
        $rows = Database::run(self::SELECT . ' WHERE i.order_id = ? ORDER BY i.id DESC', [$orderId])->fetchAll();
        return array_map([Incident::class, 'fromRow'], $rows);
    }

    /** @return Incident[] ticket của một khách có tài khoản ("Sự cố của tôi"), mới nhất trước */
    public function ofUser(int $userId, int $limit = 100): array
    {
        $rows = Database::run(self::SELECT . ' WHERE i.user_id = ? ORDER BY i.id DESC LIMIT ?', [$userId, $limit])->fetchAll();
        return array_map([Incident::class, 'fromRow'], $rows);
    }

    /** @param array $fields cột => giá trị (chỉ các cột trong UPDATABLE) */
    public function update(int $id, array $fields, string $now): void
    {
        $sets   = ['updated_at = ?'];
        $params = [$now];
        foreach ($fields as $column => $value) {
            if (in_array($column, self::UPDATABLE, true)) {
                $sets[]   = $column . ' = ?';
                $params[] = $value;
            }
        }
        $params[] = $id;
        Database::run('UPDATE incidents SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    }

    public function addEvent(int $incidentId, string $type, string $note, bool $isPublic, ?int $actorId, string $now): void
    {
        Database::run(
            'INSERT INTO incident_events (incident_id, type, note, is_public, actor_id, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$incidentId, $type, mb_substr($note, 0, 1000), $isPublic ? 1 : 0, $actorId, $now]
        );
    }

    /** @return array[] diễn biến của ticket, cũ trước: type, note, is_public, created_at, actor_name, actor_role */
    public function eventsOf(int $incidentId, bool $publicOnly = false): array
    {
        return Database::run(
            'SELECT e.type, e.note, e.is_public, e.created_at, u.full_name AS actor_name, u.role AS actor_role
               FROM incident_events e LEFT JOIN users u ON u.id = e.actor_id
              WHERE e.incident_id = ?' . ($publicOnly ? ' AND e.is_public = 1' : '') . '
              ORDER BY e.id',
            [$incidentId]
        )->fetchAll();
    }

    /** @return Refund[] các khoản hoàn lập từ ticket này, cũ trước */
    public function refundsOf(int $incidentId): array
    {
        $rows = Database::run(
            "SELECT r.*, c.full_name AS created_by_name, s.full_name AS resolved_by_name
               FROM refunds r
               LEFT JOIN users c ON c.id = r.created_by
               LEFT JOIN users s ON s.id = r.resolved_by
              WHERE r.source = 'incident' AND r.source_id = ?
              ORDER BY r.id",
            [$incidentId]
        )->fetchAll();
        return array_map([Refund::class, 'fromRow'], $rows);
    }

    /** Số khoản hoàn của ticket còn chưa có kết quả (đang giữ, chờ đối soát). */
    public function openRefundCount(int $incidentId): int
    {
        return (int) Database::run(
            "SELECT COUNT(*) FROM refunds WHERE source = 'incident' AND source_id = ? AND status IN ('held', 'reconcile')",
            [$incidentId]
        )->fetchColumn();
    }

    // ------------------------------------------------------------------
    // Danh sách quản trị
    // ------------------------------------------------------------------

    /**
     * @param array $filter state ('open' | '' | khoá Incident::STATUSES), type, keyword
     * @return Incident[] ticket mới nhất trước
     */
    public function search(array $filter, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($filter);
        $rows = Database::run(
            self::SELECT . " WHERE $where ORDER BY i.id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([Incident::class, 'fromRow'], $rows);
    }

    public function count(array $filter): int
    {
        [$where, $params] = $this->filter($filter);
        return (int) Database::run(
            "SELECT COUNT(*) FROM incidents i LEFT JOIN orders o ON o.id = i.order_id LEFT JOIN users u ON u.id = i.user_id WHERE $where",
            $params
        )->fetchColumn();
    }

    public function openCount(): int
    {
        return (int) Database::run("SELECT COUNT(*) FROM incidents WHERE status IN ('new', 'processing', 'awaiting_transfer')")->fetchColumn();
    }

    public function newCount(): int
    {
        return (int) Database::run("SELECT COUNT(*) FROM incidents WHERE status = 'new'")->fetchColumn();
    }

    private function filter(array $filter): array
    {
        $where  = ['1 = 1'];
        $params = [];
        $state  = (string) ($filter['state'] ?? '');
        if ($state === 'open') {
            $where[] = "i.status IN ('new', 'processing', 'awaiting_transfer')";
        } elseif ($state !== '') {
            $where[]  = 'i.status = ?';
            $params[] = $state;
        }
        if (($filter['type'] ?? '') !== '') {
            $where[]  = 'i.type = ?';
            $params[] = $filter['type'];
        }
        $keyword = (string) ($filter['keyword'] ?? '');
        if ($keyword !== '') {
            $like    = $this->likePattern($keyword);
            $where[] = '(i.code LIKE ? OR o.code LIKE ? OR u.full_name LIKE ? OR i.contact_name LIKE ? OR i.contact_phone LIKE ? OR i.description LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }

    // ------------------------------------------------------------------
    // Dữ liệu liên quan
    // ------------------------------------------------------------------

    /**
     * Tóm tắt một đơn cho ticket.
     *
     * @return array{id: int, code: string, status: string, user_id: ?int, receiver_name: ?string, phone: ?string, total: int,
     *               payment_method: string, payment_status: string, channel_name: ?string, channel_type: ?string,
     *               redelivery_count: int, failure_reason: ?string}|null
     */
    public function orderBrief(int $orderId): ?array
    {
        $row = Database::run(
            'SELECT o.id, o.code, o.status, o.user_id, o.receiver_name, o.phone, o.total, o.payment_method, o.payment_status,
                    o.redelivery_count, o.failure_reason, c.name AS channel_name, c.type AS channel_type
               FROM orders o LEFT JOIN sales_channels c ON c.id = o.channel_id
              WHERE o.id = ?',
            [$orderId]
        )->fetch();
        if (!$row) {
            return null;
        }
        $row['id']               = (int) $row['id'];
        $row['user_id']          = $row['user_id'] === null ? null : (int) $row['user_id'];
        $row['total']            = (int) $row['total'];
        $row['redelivery_count'] = (int) $row['redelivery_count'];
        return $row;
    }

    public function orderIdByCode(string $code): ?int
    {
        $id = Database::run('SELECT id FROM orders WHERE code = ?', [$code])->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** @return array{id: int, amount: int, content: ?string, provider: string, received_at: string}|null */
    public function bankTransaction(int $id): ?array
    {
        $row = Database::run('SELECT id, amount, content, provider, received_at FROM bank_transactions WHERE id = ?', [$id])->fetch();
        if (!$row) {
            return null;
        }
        $row['id']     = (int) $row['id'];
        $row['amount'] = (int) $row['amount'];
        return $row;
    }

    /** @return array{id: int, full_name: string, role: string}|null */
    public function userBrief(int $userId): ?array
    {
        $row = Database::run('SELECT id, full_name, role FROM users WHERE id = ?', [$userId])->fetch();
        return $row ? ['id' => (int) $row['id'], 'full_name' => $row['full_name'], 'role' => $row['role']] : null;
    }

    /** @return int[] id các tài khoản nội bộ đang hoạt động thuộc các vai trò cho trước (để gửi thông báo nội bộ) */
    public function staffIds(array $roles): array
    {
        if (!$roles) {
            return [];
        }
        return array_map('intval', Database::run(
            'SELECT id FROM users WHERE role IN (' . $this->placeholders($roles) . ") AND status = 'active'",
            array_values($roles)
        )->fetchAll(\PDO::FETCH_COLUMN));
    }
}
