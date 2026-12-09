<?php
namespace App\Repositories\Support;

use App\Core\Database;
use App\Repositories\System\AdminRepository;

/** SQL của lịch sử email chăm sóc khách hàng (bảng customer_emails) - UC-4.7. */
class CustomerMailRepository extends AdminRepository
{
    /** Cột dùng để lọc lịch sử theo từng trang (liên hệ, đơn, khách, sự cố). */
    private const HISTORY_COLUMNS = ['contact' => 'contact_id', 'order' => 'order_id', 'customer' => 'user_id', 'incident' => 'incident_id'];

    /**
     * @param array $data source, source_id, contact_id, order_id, user_id, incident_id, to_email, to_name, subject, body,
     *                    status ('sent' | 'draft'), error, staff_id, created_at, sent_at
     */
    public function insert(array $data): int
    {
        Database::run(
            'INSERT INTO customer_emails (source, source_id, contact_id, order_id, user_id, incident_id, to_email, to_name, subject, body,
                                          status, error, staff_id, created_at, sent_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['source'], (int) $data['source_id'], $data['contact_id'] ?? null, $data['order_id'] ?? null, $data['user_id'] ?? null,
                $data['incident_id'] ?? null, mb_substr((string) $data['to_email'], 0, 150), mb_substr((string) ($data['to_name'] ?? ''), 0, 100),
                mb_substr((string) $data['subject'], 0, 150), (string) $data['body'], $data['status'],
                isset($data['error']) ? mb_substr((string) $data['error'], 0, 500) : null, $data['staff_id'] ?? null,
                $data['created_at'], $data['sent_at'] ?? null,
            ]
        );
        return $this->lastInsertId();
    }

    /** Ghi lại kết quả gửi của một thư nháp được gửi lại (nội dung có thể đã sửa). */
    public function update(int $id, string $subject, string $body, string $status, ?string $error, int $staffId, ?string $sentAt): void
    {
        Database::run(
            'UPDATE customer_emails SET subject = ?, body = ?, status = ?, error = ?, staff_id = ?, sent_at = ? WHERE id = ?',
            [mb_substr($subject, 0, 150), $body, $status, $error === null ? null : mb_substr($error, 0, 500), $staffId, $sentAt, $id]
        );
    }

    public function find(int $id): ?array
    {
        $row = Database::run('SELECT * FROM customer_emails WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    /** Số thư một người đã gửi thành công kể từ mốc $since (giới hạn mỗi người mỗi giờ). */
    public function sentCountSince(int $staffId, string $since): int
    {
        return (int) Database::run(
            "SELECT COUNT(*) FROM customer_emails WHERE staff_id = ? AND status = 'sent' AND sent_at >= ?",
            [$staffId, $since]
        )->fetchColumn();
    }

    /**
     * Lịch sử thư của một tin liên hệ / đơn / khách / sự cố, mới nhất trước.
     *
     * @param string $kind 'contact' | 'order' | 'customer' | 'incident'
     * @return array[] id, source, source_id, to_email, subject, body, status, error, created_at, sent_at, staff_name
     */
    public function history(string $kind, int $id, int $limit = 30): array
    {
        $column = self::HISTORY_COLUMNS[$kind] ?? null;
        if ($column === null || $id <= 0) {
            return [];
        }
        return Database::run(
            "SELECT m.id, m.source, m.source_id, m.to_email, m.to_name, m.subject, m.body, m.status, m.error, m.created_at, m.sent_at,
                    u.full_name AS staff_name
               FROM customer_emails m LEFT JOIN users u ON u.id = m.staff_id
              WHERE m.$column = ?
              ORDER BY m.id DESC
              LIMIT ?",
            [$id, $limit]
        )->fetchAll();
    }

    // ------------------------------------------------------------------
    // Người nhận: chỉ lấy email có sẵn trong hệ thống
    // ------------------------------------------------------------------

    /** @return array{id: int, full_name: string, email: ?string, phone: ?string, role: string}|null */
    public function user(int $id): ?array
    {
        $row = Database::run('SELECT id, full_name, email, phone, role FROM users WHERE id = ?', [$id])->fetch();
        if (!$row) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        return $row;
    }

    /** @return array{id: int, code: string, user_id: ?int, receiver_name: ?string, phone: ?string}|null */
    public function order(int $id): ?array
    {
        $row = Database::run('SELECT id, code, user_id, receiver_name, phone FROM orders WHERE id = ?', [$id])->fetch();
        if (!$row) {
            return null;
        }
        $row['id']      = (int) $row['id'];
        $row['user_id'] = $row['user_id'] === null ? null : (int) $row['user_id'];
        return $row;
    }

    /** @return array{id: int, order_id: int, user_id: int, order_code: string}|null */
    public function review(int $id): ?array
    {
        $row = Database::run(
            'SELECT r.id, r.order_id, r.user_id, o.code AS order_code FROM order_reviews r JOIN orders o ON o.id = r.order_id WHERE r.id = ?',
            [$id]
        )->fetch();
        return $row
            ? ['id' => (int) $row['id'], 'order_id' => (int) $row['order_id'], 'user_id' => (int) $row['user_id'], 'order_code' => $row['order_code']]
            : null;
    }

    /** @return array|null id, code, order_id, user_id, contact_name, contact_phone, contact_email, order_code */
    public function incident(int $id): ?array
    {
        $row = Database::run(
            'SELECT i.id, i.code, i.order_id, i.user_id, i.contact_name, i.contact_phone, i.contact_email, o.code AS order_code
               FROM incidents i LEFT JOIN orders o ON o.id = i.order_id WHERE i.id = ?',
            [$id]
        )->fetch();
        if (!$row) {
            return null;
        }
        $row['id']       = (int) $row['id'];
        $row['order_id'] = $row['order_id'] === null ? null : (int) $row['order_id'];
        $row['user_id']  = $row['user_id'] === null ? null : (int) $row['user_id'];
        return $row;
    }
}
