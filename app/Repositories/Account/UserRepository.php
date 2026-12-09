<?php
namespace App\Repositories\Account;

use App\Core\Database;
use App\Models\User;

class UserRepository
{
    public function findById(int $id): ?User
    {
        $row = Database::run('SELECT * FROM users WHERE id = ?', [$id])->fetch();
        return $row ? User::fromRow($row) : null;
    }

    public function findByEmail(string $email): ?User
    {
        $row = Database::run('SELECT * FROM users WHERE email = ?', [$email])->fetch();
        return $row ? User::fromRow($row) : null;
    }

    /** Tìm người dùng theo tài khoản bên ngoài đã liên kết (ví dụ Google). */
    public function findByIdentity(string $provider, string $providerUid): ?User
    {
        $row = Database::run(
            'SELECT u.* FROM users u
               JOIN user_identities i ON i.user_id = u.id
              WHERE i.provider = ? AND i.provider_uid = ?',
            [$provider, $providerUid]
        )->fetch();
        return $row ? User::fromRow($row) : null;
    }

    public function create(string $fullName, string $email, ?string $phone, ?string $passwordHash, bool $verified, ?string $avatarUrl = null): int
    {
        Database::run(
            'INSERT INTO users (full_name, email, phone, password_hash, avatar_url, tier_id, email_verified_at)
             VALUES (?, ?, ?, ?, ?, (SELECT id FROM membership_tiers ORDER BY min_spent LIMIT 1), ?)',
            [$fullName, $email, $phone, $passwordHash, $avatarUrl, $verified ? date('Y-m-d H:i:s') : null]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    public function linkIdentity(int $userId, string $provider, string $providerUid): void
    {
        Database::run(
            'INSERT IGNORE INTO user_identities (user_id, provider, provider_uid) VALUES (?, ?, ?)',
            [$userId, $provider, $providerUid]
        );
    }

    public function markEmailVerified(int $id): void
    {
        Database::run('UPDATE users SET email_verified_at = NOW() WHERE id = ? AND email_verified_at IS NULL', [$id]);
    }

    public function updatePassword(int $id, ?string $passwordHash): void
    {
        Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [$passwordHash, $id]);
    }

    public function updateProfile(int $id, string $fullName, ?string $phone): void
    {
        Database::run('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$fullName, $phone, $id]);
    }

    public function setAvatarIfEmpty(int $id, ?string $avatarUrl): void
    {
        if ($avatarUrl) {
            Database::run('UPDATE users SET avatar_url = ? WHERE id = ? AND avatar_url IS NULL', [$avatarUrl, $id]);
        }
    }

    /** Tài khoản đã liên kết với nhà cung cấp đăng nhập ngoài này chưa (ví dụ 'google'). */
    public function hasIdentity(int $userId, string $provider): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM user_identities WHERE user_id = ? AND provider = ? LIMIT 1',
            [$userId, $provider]
        )->fetchColumn();
    }

    /** Tên hạng thành viên hiện tại của tài khoản; null nếu chưa xếp hạng. */
    public function tierName(int $userId): ?string
    {
        $name = Database::run(
            'SELECT t.name FROM users u JOIN membership_tiers t ON t.id = u.tier_id WHERE u.id = ?',
            [$userId]
        )->fetchColumn();
        return $name === false ? null : (string) $name;
    }

    // ---------- Khoá đăng nhập bằng mật khẩu do sai nhiều lần (UC-1.2, D-33) ----------
    // Khác users.status = 'locked' (chủ tiệm khoá cả tài khoản). Khoá này không tự hết.

    public function isPasswordLoginLocked(int $id): bool
    {
        return (bool) Database::run('SELECT login_locked_at IS NOT NULL FROM users WHERE id = ?', [$id])->fetchColumn();
    }

    /** Khoá đăng nhập bằng mật khẩu (giữ mốc khoá cũ nếu đang khoá) và đặt liên kết mở khoá mới; liên kết cũ hết hiệu lực. */
    public function lockPasswordLogin(int $id, string $unlockHash, int $ttlMinutes): void
    {
        Database::run(
            'UPDATE users
                SET login_locked_at = COALESCE(login_locked_at, NOW()),
                    login_unlock_hash = ?,
                    login_unlock_expires_at = NOW() + INTERVAL ? MINUTE
              WHERE id = ?',
            [$unlockHash, $ttlMinutes, $id]
        );
    }

    /**
     * Tìm tài khoản theo bản băm của mã trong liên kết mở khoá.
     *
     * @return array{user: User, locked: bool, expired: bool}|null null khi không có liên kết nào như vậy (sai hoặc đã dùng)
     */
    public function findByUnlockHash(string $unlockHash): ?array
    {
        $row = Database::run(
            'SELECT u.*, (u.login_unlock_expires_at IS NULL OR u.login_unlock_expires_at <= NOW()) AS unlock_expired
               FROM users u WHERE u.login_unlock_hash = ?',
            [$unlockHash]
        )->fetch();
        if (!$row) {
            return null;
        }
        return [
            'user'    => User::fromRow($row),
            'locked'  => $row['login_locked_at'] !== null,
            'expired' => (bool) $row['unlock_expired'],
        ];
    }

    /** Mở khoá đăng nhập bằng mật khẩu và huỷ liên kết mở khoá (dùng một lần). */
    public function unlockPasswordLogin(int $id): void
    {
        Database::run(
            'UPDATE users SET login_locked_at = NULL, login_unlock_hash = NULL, login_unlock_expires_at = NULL WHERE id = ?',
            [$id]
        );
    }

    /** Chạy $work trong một giao dịch CSDL; lỗi thì huỷ toàn bộ. Đang ở trong giao dịch khác thì chạy chung giao dịch đó. */
    public function transaction(callable $work)
    {
        $pdo = Database::pdo();
        if ($pdo->inTransaction()) {
            return $work();
        }
        $pdo->beginTransaction();
        try {
            $result = $work();
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
