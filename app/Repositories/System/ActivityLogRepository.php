<?php
namespace App\Repositories\System;

use App\Core\Database;
use App\Models\ActivityLogEntry;

/** Mọi câu lệnh SQL của nhật ký thao tác (bảng activity_logs). */
class ActivityLogRepository extends AdminRepository
{
    public function insert(?int $userId, string $action, ?string $entity, ?int $entityId, ?string $detail, ?string $ip): void
    {
        Database::run(
            'INSERT INTO activity_logs (user_id, action, entity, entity_id, detail, ip) VALUES (?, ?, ?, ?, ?, ?)',
            [$userId, $action, $entity, $entityId, $detail, $ip]
        );
    }

    /**
     * Một trang nhật ký, mới nhất trước.
     * @param string|null $from 'Y-m-d' ngày đầu, $to 'Y-m-d' ngày cuối (tính cả ngày)
     * @return ActivityLogEntry[]
     */
    public function search(?int $userId, ?string $from, ?string $to, int $limit, int $offset): array
    {
        [$where, $params] = $this->filter($userId, $from, $to);
        $rows = Database::run(
            "SELECT l.*, u.full_name AS user_name
               FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id
              WHERE $where
              ORDER BY l.id DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();

        return array_map([ActivityLogEntry::class, 'fromRow'], $rows);
    }

    public function count(?int $userId, ?string $from, ?string $to): int
    {
        [$where, $params] = $this->filter($userId, $from, $to);
        return (int) Database::run("SELECT COUNT(*) FROM activity_logs l WHERE $where", $params)->fetchColumn();
    }

    /** @return array<int, string> id => họ tên của những người có thể xuất hiện trong nhật ký (tài khoản nội bộ, xem User::INTERNAL_ROLES). */
    public function actors(): array
    {
        return Database::run(
            "SELECT id, full_name FROM users
              WHERE role IN ('staff', 'warehouse', 'shipper', 'owner') OR id IN (SELECT DISTINCT user_id FROM activity_logs WHERE user_id IS NOT NULL)
              ORDER BY full_name"
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    private function filter(?int $userId, ?string $from, ?string $to): array
    {
        $where  = ['1 = 1'];
        $params = [];
        if ($userId !== null) {
            $where[]  = 'l.user_id = ?';
            $params[] = $userId;
        }
        if ($from !== null) {
            $where[]  = 'l.created_at >= ?';
            $params[] = $from . ' 00:00:00';
        }
        if ($to !== null) {
            $where[]  = 'l.created_at <= ?';
            $params[] = $to . ' 23:59:59';
        }
        return [implode(' AND ', $where), $params];
    }
}
