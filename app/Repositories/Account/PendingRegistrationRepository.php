<?php
namespace App\Repositories\Account;

use App\Core\Database;

/**
 * SQL cho bảng pending_registrations: yêu cầu đăng ký chờ kích hoạt (UC-1.1, D-48).
 * Mỗi thư kích hoạt đã gửi là một dòng; dòng mới nhất còn hiệu lực của một email là liên kết đang dùng được.
 * Mọi mốc thời gian so bằng đồng hồ của CSDL (NOW()).
 */
class PendingRegistrationRepository
{
    private const COLUMNS = 'p.*, (p.expires_at <= NOW()) AS is_expired';

    /** Lưu yêu cầu mới; các liên kết cũ còn hiệu lực của email này hết hiệu lực. Trả về id dòng mới. */
    public function create(string $email, string $fullName, string $phone, string $passwordHash, string $tokenHash, int $ttlHours): int
    {
        Database::run(
            'UPDATE pending_registrations SET cancelled_at = NOW() WHERE email = ? AND used_at IS NULL AND cancelled_at IS NULL',
            [$email]
        );
        Database::run(
            'INSERT INTO pending_registrations (email, full_name, phone, password_hash, token_hash, expires_at)
             VALUES (?, ?, ?, ?, ?, NOW() + INTERVAL ? HOUR)',
            [$email, $fullName, $phone, $passwordHash, $tokenHash, $ttlHours]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    public function findByTokenHash(string $tokenHash): ?array
    {
        $row = Database::run(
            'SELECT ' . self::COLUMNS . ' FROM pending_registrations p WHERE p.token_hash = ?',
            [$tokenHash]
        )->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $row = Database::run('SELECT ' . self::COLUMNS . ' FROM pending_registrations p WHERE p.id = ?', [$id])->fetch();
        return $row ?: null;
    }

    /** Yêu cầu mới nhất của một email (thông tin khách đã nhập ở lần đăng ký gần nhất). */
    public function latestByEmail(string $email): ?array
    {
        $row = Database::run(
            'SELECT ' . self::COLUMNS . ' FROM pending_registrations p WHERE p.email = ? ORDER BY p.id DESC LIMIT 1',
            [$email]
        )->fetch();
        return $row ?: null;
    }

    /** Số thư kích hoạt đã gửi cho email trong $minutes phút gần nhất. */
    public function countByEmail(string $email, int $minutes): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM pending_registrations WHERE email = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [$email, $minutes]
        )->fetchColumn();
    }

    /** Số giây từ lần gửi thư kích hoạt gần nhất cho email; null nếu chưa gửi lần nào. */
    public function secondsSinceLast(string $email): ?int
    {
        $v = Database::run(
            'SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM pending_registrations WHERE email = ?',
            [$email]
        )->fetchColumn();
        return $v === null ? null : (int) $v;
    }

    /** Đánh dấu liên kết đã dùng và huỷ mọi yêu cầu khác còn hiệu lực của email đó. */
    public function markUsed(int $id, string $email): void
    {
        Database::run('UPDATE pending_registrations SET used_at = NOW() WHERE id = ?', [$id]);
        $this->cancelByEmail($email);
    }

    /** Huỷ mọi yêu cầu còn hiệu lực của một email (khi email đó đã có tài khoản). */
    public function cancelByEmail(string $email): void
    {
        Database::run(
            'UPDATE pending_registrations SET cancelled_at = NOW() WHERE email = ? AND used_at IS NULL AND cancelled_at IS NULL',
            [$email]
        );
    }
}
