<?php
namespace App\Repositories\System;

use App\Core\Database;

/**
 * SQL của bảng api_keys (UC-7.8, UC-7.9). Mọi mốc thời gian so bằng đồng hồ của CSDL (NOW()).
 * Bảng chỉ có bản băm của khoá; không câu lệnh nào đọc hay ghi khoá gốc.
 */
class ApiKeyRepository extends AdminRepository
{
    /** Cột trạng thái tính sẵn: expired (đã quá hạn), days_left (số ngày còn lại, làm tròn xuống; âm khi đã hết hạn). */
    private const SELECT = 'SELECT k.id, k.name, k.key_prefix, k.scope, k.created_at, k.expires_at, k.last_used_at, k.revoked_at,
                                   (k.expires_at <= NOW()) AS expired,
                                   TIMESTAMPDIFF(SECOND, NOW(), k.expires_at) AS seconds_left,
                                   u.full_name AS created_by_name
                              FROM api_keys k LEFT JOIN users u ON u.id = k.created_by';

    /** @return array[] mọi khoá, mới tạo trước */
    public function all(): array
    {
        return Database::run(self::SELECT . ' ORDER BY k.id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $row = Database::run(self::SELECT . ' WHERE k.id = ?', [$id])->fetch();
        return $row ?: null;
    }

    /** Khoá theo bản băm (UC-7.9 bước 2); null nếu không có khoá nào khớp. */
    public function findByHash(string $hash): ?array
    {
        $row = Database::run(self::SELECT . ' WHERE k.key_hash = ?', [$hash])->fetch();
        return $row ?: null;
    }

    public function insert(string $name, string $scope, string $hash, string $keyPrefix, ?int $createdBy, int $ttlDays): int
    {
        Database::run(
            'INSERT INTO api_keys (name, scope, key_hash, key_prefix, created_by, created_at, expires_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NOW() + INTERVAL ? DAY)',
            [$name, $scope, $hash, $keyPrefix, $createdBy, $ttlDays]
        );
        return $this->lastInsertId();
    }

    /** Thu hồi khoá chưa bị thu hồi; trả về false nếu khoá đã thu hồi từ trước. */
    public function revoke(int $id, ?int $revokedBy): bool
    {
        return Database::run(
            'UPDATE api_keys SET revoked_at = NOW(), revoked_by = ? WHERE id = ? AND revoked_at IS NULL',
            [$revokedBy, $id]
        )->rowCount() > 0;
    }

    /** Ghi lần dùng gần nhất của khoá (UC-7.9 bước 5). */
    public function touch(int $id): void
    {
        Database::run('UPDATE api_keys SET last_used_at = NOW() WHERE id = ?', [$id]);
    }
}
