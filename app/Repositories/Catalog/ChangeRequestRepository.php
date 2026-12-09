<?php
namespace App\Repositories\Catalog;

use App\Core\Database;
use App\Repositories\System\AdminRepository;

/**
 * SQL của hàng chờ duyệt thay đổi kho (bảng change_requests, UC-5.9): mỗi thay đổi kho do nhân viên kho lập là một dòng,
 * chủ tiệm duyệt hoặc từ chối đúng một lần.
 */
class ChangeRequestRepository extends AdminRepository
{
    /**
     * @param string      $type    'stock_request' | 'purchase' | 'stock_count' | 'supplier' | 'ingredient' | 'recipe'
     * @param string      $action  'create' | 'update' | 'delete'
     * @param array|null  $payload dữ liệu trước / sau của thay đổi kho nền (lưu dạng JSON)
     */
    public function insert(string $type, string $action, ?int $refId, string $summary, ?array $payload, ?int $requestedBy, string $now): int
    {
        Database::run(
            'INSERT INTO change_requests (type, action, ref_id, summary, payload, requested_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $type, $action, $refId, mb_substr($summary, 0, 255),
                $payload === null ? null : json_encode($payload, JSON_UNESCAPED_UNICODE),
                $requestedBy, $now,
            ]
        );
        return $this->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $row = Database::run($this->select() . ' WHERE c.id = ?', [$id])->fetch();
        return $row ? $this->decode($row) : null;
    }

    /** Đọc và khoá dòng yêu cầu: hai lần bấm duyệt cùng lúc thì lần sau thấy trạng thái đã đổi. */
    public function lock(int $id): ?array
    {
        $row = Database::run('SELECT * FROM change_requests WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ? $this->decode($row) : null;
    }

    /** @return array[] Mọi yêu cầu đang chờ duyệt, cũ nhất trước, kèm tên người lập. */
    public function pending(): array
    {
        $rows = Database::run($this->select() . " WHERE c.status = 'pending' ORDER BY c.id")->fetchAll();
        return array_map([$this, 'decode'], $rows);
    }

    public function pendingCount(): int
    {
        return (int) Database::run("SELECT COUNT(*) FROM change_requests WHERE status = 'pending'")->fetchColumn();
    }

    /** @return array[] Các yêu cầu đã duyệt / từ chối gần đây nhất. */
    public function recentDecided(int $limit): array
    {
        $rows = Database::run($this->select() . " WHERE c.status <> 'pending' ORDER BY c.decided_at DESC, c.id DESC LIMIT ?", [$limit])->fetchAll();
        return array_map([$this, 'decode'], $rows);
    }

    /** @return array[] Yêu cầu do một người lập, mới nhất trước. */
    public function ofRequester(int $userId, int $limit, int $offset): array
    {
        $rows = Database::run(
            $this->select() . ' WHERE c.requested_by = ? ORDER BY c.id DESC LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        )->fetchAll();
        return array_map([$this, 'decode'], $rows);
    }

    public function countOfRequester(int $userId): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM change_requests WHERE requested_by = ?', [$userId])->fetchColumn();
    }

    /** Số yêu cầu của người lập đã có kết quả (duyệt / từ chối) mà họ chưa xem. */
    public function unseenResultCount(int $userId): int
    {
        return (int) Database::run(
            "SELECT COUNT(*) FROM change_requests WHERE requested_by = ? AND status <> 'pending' AND seen_at IS NULL",
            [$userId]
        )->fetchColumn();
    }

    public function markSeen(int $userId, string $now): void
    {
        Database::run(
            "UPDATE change_requests SET seen_at = ? WHERE requested_by = ? AND status <> 'pending' AND seen_at IS NULL",
            [$now, $userId]
        );
    }

    /** @param string $status 'approved' | 'rejected' */
    public function decide(int $id, string $status, int $deciderId, string $now, ?string $reason): void
    {
        Database::run(
            'UPDATE change_requests SET status = ?, decided_by = ?, decided_at = ?, reject_reason = ? WHERE id = ?',
            [$status, $deciderId, $now, $reason, $id]
        );
    }

    /** Yêu cầu chờ duyệt gắn với một chứng từ (phiếu nhập, phiếu kiểm kho, yêu cầu nhập hàng); null nếu không có. */
    public function pendingIdOf(string $type, int $refId): ?int
    {
        $id = Database::run(
            "SELECT id FROM change_requests WHERE type = ? AND ref_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1",
            [$type, $refId]
        )->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private function select(): string
    {
        return 'SELECT c.*, u.full_name AS requester_name, d.full_name AS decider_name
                  FROM change_requests c
                  LEFT JOIN users u ON u.id = c.requested_by
                  LEFT JOIN users d ON d.id = c.decided_by';
    }

    private function decode(array $row): array
    {
        $payload        = $row['payload'] === null ? null : json_decode($row['payload'], true);
        $row['payload'] = is_array($payload) ? $payload : [];
        $row['id']      = (int) $row['id'];
        $row['ref_id']  = $row['ref_id'] === null ? null : (int) $row['ref_id'];
        return $row;
    }
}
