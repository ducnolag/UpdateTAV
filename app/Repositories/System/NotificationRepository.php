<?php
namespace App\Repositories\System;

use App\Core\Database;

/** Truy vấn bảng notifications (thông báo nội bộ, xem App\Services\System\Notifier). Mọi câu đọc / sửa đều kèm id người nhận. */
class NotificationRepository extends AdminRepository
{
    public function insert(int $userId, string $type, string $title, string $body, ?string $link, string $now): int
    {
        Database::run(
            'INSERT INTO notifications (user_id, type, title, body, link, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $type, $title, $body, $link, $now]
        );
        return $this->lastInsertId();
    }

    public function userExists(int $userId): bool
    {
        return (bool) Database::run('SELECT 1 FROM users WHERE id = ?', [$userId])->fetchColumn();
    }

    public function unreadCount(int $userId): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL',
            [$userId]
        )->fetchColumn();
    }

    /** @return array[] id, type, title, body, link, read_at, created_at - mới nhất trước */
    public function latest(int $userId, int $limit): array
    {
        return Database::run(
            'SELECT id, type, title, body, link, read_at, created_at
               FROM notifications
              WHERE user_id = ?
              ORDER BY id DESC
              LIMIT ?',
            [$userId, $limit]
        )->fetchAll();
    }

    /** Một thông báo CỦA người nhận này; null nếu không có hoặc là thông báo của người khác. */
    public function findOf(int $id, int $userId): ?array
    {
        $row = Database::run(
            'SELECT id, type, title, body, link, read_at, created_at FROM notifications WHERE id = ? AND user_id = ?',
            [$id, $userId]
        )->fetch();
        return $row ?: null;
    }

    public function markRead(int $id, int $userId, string $now): void
    {
        Database::run(
            'UPDATE notifications SET read_at = ? WHERE id = ? AND user_id = ? AND read_at IS NULL',
            [$now, $id, $userId]
        );
    }

    /** Đánh dấu đã đọc mọi thông báo của người nhận; $type khác null thì chỉ loại đó. @return int số dòng vừa đổi */
    public function markAllRead(int $userId, string $now, ?string $type = null): int
    {
        $sql    = 'UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL';
        $params = [$now, $userId];
        if ($type !== null) {
            $sql     .= ' AND type = ?';
            $params[] = $type;
        }
        return Database::run($sql, $params)->rowCount();
    }

    /** Chỉ giữ $keep thông báo mới nhất của người nhận, xoá các thông báo cũ hơn. */
    public function prune(int $userId, int $keep): void
    {
        // id của thông báo thứ $keep + 1 tính từ mới nhất: từ đó trở về trước là thừa
        $cutoff = Database::run(
            'SELECT id FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 1 OFFSET ?',
            [$userId, $keep]
        )->fetchColumn();
        if ($cutoff !== false) {
            Database::run('DELETE FROM notifications WHERE user_id = ? AND id <= ?', [$userId, (int) $cutoff]);
        }
    }
}
