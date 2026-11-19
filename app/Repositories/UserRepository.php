<?php
namespace App\Repositories;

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

    /** Ghi đè thông tin của tài khoản CHƯA xác thực email (người đăng ký lại bằng cùng email). */
    public function overwriteUnverified(int $id, string $fullName, ?string $phone, string $passwordHash): void
    {
        Database::run(
            'UPDATE users SET full_name = ?, phone = ?, password_hash = ? WHERE id = ? AND email_verified_at IS NULL',
            [$fullName, $phone, $passwordHash, $id]
        );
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
}
