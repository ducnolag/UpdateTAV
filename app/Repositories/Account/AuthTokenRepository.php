<?php
namespace App\Repositories\Account;

use App\Core\Database;

/**
 * SQL cho các bảng bảo mật: lần đăng nhập sai (login_attempts) và mã đặt lại mật khẩu (password_reset_codes).
 * Mọi mốc thời gian so bằng đồng hồ của CSDL (NOW()).
 */
class AuthTokenRepository
{
    // ---------- Lần đăng nhập sai ----------
    public function recordFailedLogin(string $email, string $ip): void
    {
        Database::run('INSERT INTO login_attempts (email, ip) VALUES (?, ?)', [$email, $ip]);
    }

    /**
     * Số lần sai LIÊN TIẾP của một email: mọi dòng còn lại của email đó, vì các dòng bị xoá mỗi khi đăng nhập đúng,
     * mở khoá, đặt lại mật khẩu hoặc tạo tài khoản. Không giới hạn thời gian (khoá theo email không tự hết, D-33).
     */
    public function countFailedByEmail(string $email): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM login_attempts WHERE email = ?', [$email])->fetchColumn();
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

    /**
     * Ghi một yêu cầu gửi mã cho email; mọi mã cũ còn hiệu lực của email đó bị huỷ.
     * $userId null / $codeHash rỗng: email không có tài khoản hoặc tài khoản bị chủ tiệm khoá (không có mã nào khớp được),
     * vẫn ghi để giới hạn gửi và các câu báo lỗi mã giống hệt email có tài khoản (không lộ email, D-46).
     */
    public function createResetCode(string $email, ?int $userId, string $codeHash, int $ttlMinutes): void
    {
        Database::run('UPDATE password_reset_codes SET used_at = NOW() WHERE email = ? AND used_at IS NULL', [$email]);
        Database::run(
            'INSERT INTO password_reset_codes (user_id, email, code_hash, expires_at) VALUES (?, ?, ?, NOW() + INTERVAL ? MINUTE)',
            [$userId, $email, $codeHash, $ttlMinutes]
        );
    }

    /** Yêu cầu mã mới nhất của email, kèm cột is_expired (đã quá hạn theo đồng hồ CSDL). */
    public function latestResetCode(string $email): ?array
    {
        $row = Database::run(
            'SELECT c.*, (c.expires_at <= NOW()) AS is_expired
               FROM password_reset_codes c
              WHERE c.email = ?
              ORDER BY c.id DESC LIMIT 1',
            [$email]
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

    /** Số lần yêu cầu mã của email trong $minutes phút gần nhất. */
    public function countResetCodes(string $email, int $minutes): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM password_reset_codes WHERE email = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [$email, $minutes]
        )->fetchColumn();
    }

    /** Số phút nữa thì lần yêu cầu cũ nhất trong $minutes phút gần nhất rời khỏi cửa sổ đếm (để báo "thử lại sau n phút"). */
    public function minutesUntilResetQuotaFrees(string $email, int $minutes): int
    {
        $v = Database::run(
            'SELECT TIMESTAMPDIFF(SECOND, NOW(), MIN(created_at) + INTERVAL ? MINUTE)
               FROM password_reset_codes WHERE email = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [$minutes, $email, $minutes]
        )->fetchColumn();
        return $v === null ? 0 : max(1, (int) ceil((int) $v / 60));
    }

    /** Số giây từ lần yêu cầu mã gần nhất của email; null nếu chưa yêu cầu lần nào. */
    public function secondsSinceLastResetCode(string $email): ?int
    {
        $v = Database::run(
            'SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM password_reset_codes WHERE email = ?',
            [$email]
        )->fetchColumn();
        return $v === null ? null : (int) $v;
    }
}
