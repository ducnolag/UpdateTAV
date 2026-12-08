<?php
namespace App\Repositories\Account;

use App\Core\Database;

/** SQL cho các bảng bảo mật: lần đăng nhập sai và mã đặt lại mật khẩu. */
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

    // ---------- Mã đặt lại mật khẩu (6 số, gửi qua email) ----------
    public function createResetCode(int $userId, string $codeHash, int $ttlMinutes): void
    {
        // Mã mới thay thế mọi mã cũ còn hiệu lực của người dùng này
        Database::run('UPDATE password_reset_codes SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$userId]);
        Database::run(
            'INSERT INTO password_reset_codes (user_id, code_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)',
            [$userId, $codeHash, $ttlMinutes]
        );
    }

    public function activeResetCode(int $userId): ?array
    {
        $row = Database::run(
            'SELECT * FROM password_reset_codes
              WHERE user_id = ? AND used_at IS NULL AND expires_at > NOW()
              ORDER BY id DESC LIMIT 1',
            [$userId]
        )->fetch();
        return $row ?: null;
    }

    public function increaseResetAttempts(int $id): void
    {
        Database::run('UPDATE password_reset_codes SET attempts = attempts + 1 WHERE id = ?', [$id]);
    }

    public function markResetCodeUsed(int $id): void
    {
        Database::run('UPDATE password_reset_codes SET used_at = NOW() WHERE id = ?', [$id]);
    }

    public function countResetCodes(int $userId, int $minutes): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM password_reset_codes WHERE user_id = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [$userId, $minutes]
        )->fetchColumn();
    }

    public function secondsSinceLastResetCode(int $userId): ?int
    {
        $v = Database::run(
            'SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM password_reset_codes WHERE user_id = ?',
            [$userId]
        )->fetchColumn();
        return $v === null ? null : (int) $v;
    }
}
