<?php
namespace App\Repositories\System;

use App\Core\Database;

/** Mọi câu lệnh SQL của hàng chờ gửi thư (bảng mail_queue, UC-2.8 và UC-2.12). */
class MailQueueRepository
{
    /**
     * Xếp một thư vào hàng chờ. Có $dedupeKey thì mỗi khoá chỉ xếp được một lần.
     *
     * @return int|null id dòng mới; null nếu khoá chống trùng đã có (thư này đã được xếp trước đó)
     */
    public function insert(string $type, ?string $dedupeKey, ?int $orderId, string $payload, string $now): ?int
    {
        $stmt = Database::run(
            'INSERT INTO mail_queue (type, dedupe_key, order_id, payload, created_at) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE id = id',
            [$type, $dedupeKey, $orderId, $payload, $now]
        );
        return $stmt->rowCount() === 1 ? (int) Database::pdo()->lastInsertId() : null;
    }

    /** @return int[] id các thư đang chờ gửi, cũ trước */
    public function pendingIds(int $limit): array
    {
        return array_map('intval', Database::run(
            "SELECT id FROM mail_queue WHERE status = 'pending' ORDER BY id LIMIT ?",
            [$limit]
        )->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Nhận một thư để gửi: chỉ một tiến trình nhận được (thư đang chờ -> đang gửi).
     *
     * @return array|null dòng thư (id, type, order_id, payload) hoặc null nếu tiến trình khác đã nhận
     */
    public function claim(int $id): ?array
    {
        $claimed = Database::run(
            "UPDATE mail_queue SET status = 'sending', attempts = attempts + 1 WHERE id = ? AND status = 'pending'",
            [$id]
        )->rowCount() === 1;
        if (!$claimed) {
            return null;
        }
        $row = Database::run('SELECT id, type, order_id, payload FROM mail_queue WHERE id = ?', [$id])->fetch();
        return $row ?: null;
    }

    /** Ghi kết quả gửi: 'sent' | 'failed' | 'skipped' (kèm lý do với hai trạng thái sau). */
    public function finish(int $id, string $status, ?string $error, string $now): void
    {
        Database::run(
            'UPDATE mail_queue SET status = ?, last_error = ?, processed_at = ? WHERE id = ?',
            [$status, $error === null ? null : mb_substr($error, 0, 500), $now, $id]
        );
    }

    public function countByStatus(string $status): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM mail_queue WHERE status = ?', [$status])->fetchColumn();
    }

    /**
     * Email và tuỳ chọn nhận email trạng thái của tài khoản khách gắn với đơn.
     *
     * @return array{email: string, order_status_email: bool}|null null: đơn không gắn tài khoản (đơn tại quầy / đơn sàn)
     */
    public function recipientOfOrder(int $orderId): ?array
    {
        $row = Database::run(
            'SELECT u.email, u.order_status_email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?',
            [$orderId]
        )->fetch();
        if (!$row) {
            return null;
        }
        return ['email' => trim((string) $row['email']), 'order_status_email' => (int) $row['order_status_email'] === 1];
    }

    /** Tài khoản có đang nhận email báo đổi trạng thái đơn không (mặc định có; không tìm thấy tài khoản thì coi như có). */
    public function orderStatusEmailOf(int $userId): bool
    {
        $value = Database::run('SELECT order_status_email FROM users WHERE id = ?', [$userId])->fetchColumn();
        return $value === false || (int) $value === 1;
    }

    /** Khách bật / tắt email báo đổi trạng thái đơn (UC-2.12). */
    public function setOrderStatusEmail(int $userId, bool $enabled): void
    {
        Database::run('UPDATE users SET order_status_email = ? WHERE id = ?', [$enabled ? 1 : 0, $userId]);
    }
}
