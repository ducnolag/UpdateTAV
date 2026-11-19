<?php
namespace App\Repositories;

use App\Core\Database;

/** SQL cho các bảng bảo mật: lần đăng nhập sai, mã OTP, yêu cầu đặt lại mật khẩu. */
class AuthTokenRepository
{
    // ---------- Lần đăng nhập sai ----------
    public function recordFailedLogin(string $email, string $ip): void
    {
        Database::run('INSERT INTO login_attempts (email, ip) VALUES (?, ?)', [$email, $ip]);
    }

    public function countFailedByEmail(string $email, int $minutes): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [$email, $minutes]
        )->fetchColumn();
    }

    public function countFailedByIp(string $ip, int $minutes): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [$ip, $minutes]
        )->fetchColumn();
    }

    public function clearFailedLogins(string $email): void
    {
        Database::run('DELETE FROM login_attempts WHERE email = ?', [$email]);
    }

    // ---------- Mã OTP ----------
    public function createLoginCode(string $email, string $codeHash, int $ttlMinutes): void
    {
        // Mã mới thay thế mọi mã cũ còn hiệu lực của email này
        Database::run('UPDATE login_codes SET used_at = NOW() WHERE email = ? AND used_at IS NULL', [$email]);
        Database::run(
            'INSERT INTO login_codes (email, code_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)',
            [$email, $codeHash, $ttlMinutes]
        );
    }

    public function activeLoginCode(string $email): ?array
    {
        $row = Database::run(
            'SELECT * FROM login_codes
              WHERE email = ? AND used_at IS NULL AND expires_at > NOW()
              ORDER BY id DESC LIMIT 1',
            [$email]
        )->fetch();
        return $row ?: null;
    }

    public function increaseCodeAttempts(int $id): void
    {
        Database::run('UPDATE login_codes SET attempts = attempts + 1 WHERE id = ?', [$id]);
    }

    public function markCodeUsed(int $id): void
    {
        Database::run('UPDATE login_codes SET used_at = NOW() WHERE id = ?', [$id]);
    }

    public function countCodesSent(string $email, int $minutes): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM login_codes WHERE email = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [$email, $minutes]
        )->fetchColumn();
    }

    public function secondsSinceLastCode(string $email): ?int
    {
        $v = Database::run(
            'SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM login_codes WHERE email = ?',
            [$email]
        )->fetchColumn();
        return $v === null ? null : (int) $v;
    }

    // ---------- Đặt lại mật khẩu ----------
    public function createPasswordReset(int $userId, string $tokenHash, int $ttlMinutes): void
    {
        Database::run('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
        Database::run(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)',
            [$userId, $tokenHash, $ttlMinutes]
        );
    }

    public function activePasswordReset(string $tokenHash): ?array
    {
        $row = Database::run(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()',
            [$tokenHash]
        )->fetch();
        return $row ?: null;
    }

    public function markPasswordResetUsed(int $id): void
    {
        Database::run('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [$id]);
    }

    public function countPasswordResets(int $userId, int $minutes): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND expires_at > NOW() + INTERVAL 30 MINUTE - INTERVAL ? MINUTE',
            [$userId, $minutes]
        )->fetchColumn();
    }
}
