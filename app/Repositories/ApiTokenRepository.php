<?php
namespace App\Repositories;

use App\Core\Database;

/** Bảng api_tokens: token Bearer của Web API (chỉ lưu bản băm SHA-256). */
class ApiTokenRepository
{
    public function create(int $userId, string $name, string $tokenHash, string $expiresAt): int
    {
        Database::run(
            'INSERT INTO api_tokens (user_id, name, token_hash, expires_at) VALUES (?, ?, ?, ?)',
            [$userId, $name, $tokenHash, $expiresAt]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    /** Token còn hiệu lực (chưa thu hồi, chưa hết hạn) kèm chủ tài khoản đang hoạt động; null nếu không có. */
    public function findValid(string $tokenHash): ?array
    {
        $row = Database::run(
            "SELECT t.id, t.user_id, t.expires_at
               FROM api_tokens t
               JOIN users u ON u.id = t.user_id
              WHERE t.token_hash = ? AND t.revoked_at IS NULL AND t.expires_at > NOW() AND u.status = 'active'",
            [$tokenHash]
        )->fetch();
        return $row ?: null;
    }

    public function touch(int $id): void
    {
        Database::run('UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?', [$id]);
    }

    public function revoke(int $id): void
    {
        Database::run('UPDATE api_tokens SET revoked_at = NOW() WHERE id = ? AND revoked_at IS NULL', [$id]);
    }
}
