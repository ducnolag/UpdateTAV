<?php
namespace App\Repositories\Support;

use App\Core\Database;
use App\Models\ContactMessage;
use App\Repositories\System\AdminRepository;

/** SQL của bảng contacts (tin nhắn từ trang Liên hệ). */
class ContactRepository extends AdminRepository
{
    public function insert(?int $userId, string $name, string $email, ?string $phone, ?string $orderCode, string $message, string $now): int
    {
        Database::run(
            "INSERT INTO contacts (user_id, name, email, phone, order_code, message, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'new', ?)",
            [$userId, $name, $email, $phone, $orderCode, $message, $now]
        );
        return $this->lastInsertId();
    }

    /** Số tin một email đã gửi kể từ mốc thời gian (chống spam theo email, D-112). */
    public function countByEmailSince(string $email, string $since): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM contacts WHERE email = ? AND created_at >= ?', [$email, $since])->fetchColumn();
    }

    /** Email này đã gửi đúng nội dung này kể từ mốc thời gian chưa (chặn gửi lặp, D-112). */
    public function hasSameMessageSince(string $email, string $message, string $since): bool
    {
        return (bool) Database::run('SELECT 1 FROM contacts WHERE email = ? AND created_at >= ? AND message = ? LIMIT 1', [$email, $since, $message])->fetchColumn();
    }

    /** @return ContactMessage[] mới nhất trước */
    public function search(?string $status, string $keyword, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($status, $keyword);
        $rows = Database::run(
            "SELECT * FROM contacts WHERE $where ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();
        return array_map([ContactMessage::class, 'fromRow'], $rows);
    }

    public function count(?string $status, string $keyword): int
    {
        [$where, $params] = $this->filter($status, $keyword);
        return (int) Database::run("SELECT COUNT(*) FROM contacts WHERE $where", $params)->fetchColumn();
    }

    private function filter(?string $status, string $keyword): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($status !== null) {
            $where[]  = 'status = ?';
            $params[] = $status;
        }
        if ($keyword !== '') {
            $like     = $this->likePattern($keyword);
            $where[]  = '(name LIKE ? OR email LIKE ? OR phone LIKE ? OR message LIKE ? OR order_code LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }
        return [implode(' AND ', $where), $params];
    }

    public function countNew(): int
    {
        return (int) Database::run("SELECT COUNT(*) FROM contacts WHERE status = 'new'")->fetchColumn();
    }

    public function find(int $id): ?ContactMessage
    {
        $row = Database::run(
            'SELECT c.*, u.full_name AS handler_name FROM contacts c LEFT JOIN users u ON u.id = c.handled_by WHERE c.id = ?',
            [$id]
        )->fetch();
        return $row ? ContactMessage::fromRow($row) : null;
    }

    /** Đổi trạng thái kèm người xử lý và thời điểm (mở lại thì xoá hai mốc này). */
    public function setStatus(int $id, string $status, ?int $handledBy, ?string $handledAt): void
    {
        Database::run('UPDATE contacts SET status = ?, handled_by = ?, handled_at = ? WHERE id = ?', [$status, $handledBy, $handledAt, $id]);
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM contacts WHERE id = ?', [$id]);
    }

    /**
     * Đơn theo mã khách ghi trong tin liên hệ (để trang chi tiết nối sang đơn).
     *
     * @return array{id: int, code: string, user_id: ?int}|null
     */
    public function orderByCode(string $code): ?array
    {
        $row = Database::run('SELECT id, code, user_id FROM orders WHERE code = ?', [$code])->fetch();
        if (!$row) {
            return null;
        }
        return ['id' => (int) $row['id'], 'code' => $row['code'], 'user_id' => $row['user_id'] === null ? null : (int) $row['user_id']];
    }

    /** Tài khoản KHÁCH theo email (để nút "Tặng mã" ở tin liên hệ điền sẵn khách). @return array{id: int, full_name: string}|null */
    public function customerByEmail(string $email): ?array
    {
        $row = Database::run("SELECT id, full_name FROM users WHERE email = ? AND role = 'customer'", [$email])->fetch();
        return $row ? ['id' => (int) $row['id'], 'full_name' => $row['full_name']] : null;
    }
}
