<?php
namespace App\Repositories\System;

use App\Core\Database;
use App\Models\CustomerAccount;
use App\Models\StaffMember;

/** SQL quản lý tài khoản ở trang quản trị: khách hàng, nhân viên và chủ tiệm. */
class AdminUserRepository extends AdminRepository
{
    // ------------------------------------------------------------------
    // Khách hàng
    // ------------------------------------------------------------------

    /** @return CustomerAccount[] Khách mới đăng ký đứng trước. */
    public function searchCustomers(string $keyword, ?string $status, int $limit, int $offset): array
    {
        [$where, $params] = $this->customerFilter($keyword, $status);
        $rows = Database::run(
            "SELECT u.*, t.name AS tier_name
               FROM users u LEFT JOIN membership_tiers t ON t.id = u.tier_id
              WHERE $where
              ORDER BY u.id DESC
              LIMIT ? OFFSET ?",
            array_merge($params, [$limit, $offset])
        )->fetchAll();

        return array_map([CustomerAccount::class, 'fromRow'], $rows);
    }

    public function countCustomers(string $keyword, ?string $status): int
    {
        [$where, $params] = $this->customerFilter($keyword, $status);
        return (int) Database::run("SELECT COUNT(*) FROM users u WHERE $where", $params)->fetchColumn();
    }

    private function customerFilter(string $keyword, ?string $status): array
    {
        $where  = ["u.role = 'customer'"];
        $params = [];
        if ($status !== null) {
            $where[]  = 'u.status = ?';
            $params[] = $status;
        }
        if ($keyword !== '') {
            $like     = $this->likePattern($keyword);
            $where[]  = '(u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        return [implode(' AND ', $where), $params];
    }

    public function findCustomer(int $id): ?CustomerAccount
    {
        $row = Database::run(
            "SELECT u.*, t.name AS tier_name
               FROM users u LEFT JOIN membership_tiers t ON t.id = u.tier_id
              WHERE u.id = ? AND u.role = 'customer'",
            [$id]
        )->fetch();

        return $row ? CustomerAccount::fromRow($row) : null;
    }

    /** @return array[] Địa chỉ nhận hàng của khách: receiver_name, phone, address_line, zone_name, is_default. */
    public function addressesOf(int $userId): array
    {
        return Database::run(
            'SELECT a.receiver_name, a.phone, a.address_line, a.is_default, z.name AS zone_name
               FROM addresses a JOIN delivery_zones z ON z.id = a.zone_id
              WHERE a.user_id = ?
              ORDER BY a.is_default DESC, a.id',
            [$userId]
        )->fetchAll();
    }

    public function countOrdersOf(int $userId): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$userId])->fetchColumn();
    }

    /** @return array[] Mã đơn, thời điểm đặt, trạng thái và tổng tiền; mới nhất trước. */
    public function ordersOf(int $userId, int $limit, int $offset): array
    {
        return Database::run(
            'SELECT code, status, total, created_at
               FROM orders
              WHERE user_id = ?
              ORDER BY created_at DESC, id DESC
              LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        )->fetchAll();
    }

    public function hasGoogleIdentity(int $userId): bool
    {
        return (bool) Database::run(
            "SELECT 1 FROM user_identities WHERE user_id = ? AND provider = 'google' LIMIT 1",
            [$userId]
        )->fetchColumn();
    }

    public function setStatus(int $id, string $status): void
    {
        Database::run('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
    }

    /** @return array<string, int> vai trò => số tài khoản */
    public function roleCounts(): array
    {
        $rows = Database::run('SELECT role, COUNT(*) FROM users GROUP BY role')->fetchAll(\PDO::FETCH_KEY_PAIR);
        return array_map('intval', $rows);
    }

    // ------------------------------------------------------------------
    // Tài khoản nội bộ: nhân viên, nhân viên kho, người giao hàng, chủ tiệm
    // ------------------------------------------------------------------

    // Danh sách vai trò phải khớp với App\Models\User::INTERNAL_ROLES
    private const STAFF_SELECT = "SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status, u.created_at,
                                         s.position, s.hourly_wage, s.hired_at
                                    FROM users u LEFT JOIN staff_profiles s ON s.user_id = u.id
                                   WHERE u.role IN ('staff', 'warehouse', 'shipper', 'owner')";

    /** @return StaffMember[] Chủ tiệm đứng trước, rồi tới các tài khoản nội bộ khác theo tên. */
    public function allStaff(): array
    {
        $rows = Database::run(self::STAFF_SELECT . " ORDER BY u.role = 'owner' DESC, u.full_name, u.id")->fetchAll();
        return array_map([StaffMember::class, 'fromRow'], $rows);
    }

    public function findStaff(int $id): ?StaffMember
    {
        $row = Database::run(self::STAFF_SELECT . ' AND u.id = ?', [$id])->fetch();
        return $row ? StaffMember::fromRow($row) : null;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1',
            [$email, $exceptId ?? 0]
        )->fetchColumn();
    }

    /** Tạo tài khoản nội bộ (một trong 4 vai trò) đã xác thực email (chủ tiệm tự tạo nên không cần gửi mã). */
    public function insertStaff(string $fullName, string $email, ?string $phone, string $passwordHash, string $role): int
    {
        Database::run(
            'INSERT INTO users (full_name, email, phone, password_hash, role, tier_id, email_verified_at)
             VALUES (?, ?, ?, ?, ?, (SELECT id FROM membership_tiers ORDER BY min_spent LIMIT 1), NOW())',
            [$fullName, $email, $phone, $passwordHash, $role]
        );
        return $this->lastInsertId();
    }

    public function updateStaff(int $id, string $fullName, string $email, ?string $phone, string $role): void
    {
        Database::run(
            'UPDATE users SET full_name = ?, email = ?, phone = ?, role = ? WHERE id = ?',
            [$fullName, $email, $phone, $role, $id]
        );
    }

    /** Tạo hoặc cập nhật hồ sơ nhân viên (mỗi tài khoản nhân viên/chủ tiệm có đúng một dòng). */
    public function saveProfile(int $userId, ?string $position, int $hourlyWage, ?string $hiredAt): void
    {
        Database::run(
            'INSERT INTO staff_profiles (user_id, position, hourly_wage, hired_at) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE position = VALUES(position), hourly_wage = VALUES(hourly_wage), hired_at = VALUES(hired_at)',
            [$userId, $position, $hourlyWage, $hiredAt]
        );
    }

    /** Chỉ tạo hồ sơ trống nếu chưa có - dùng khi nâng một tài khoản sẵn có thành chủ tiệm. */
    public function ensureProfile(int $userId, string $position): void
    {
        Database::run(
            'INSERT IGNORE INTO staff_profiles (user_id, position, hired_at) VALUES (?, ?, CURDATE())',
            [$userId, $position]
        );
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        Database::run('UPDATE users SET password_hash = ? WHERE id = ?', [$passwordHash, $id]);
    }

    /** Nâng tài khoản sẵn có thành chủ tiệm: mở khoá, coi như đã xác thực email, đặt mật khẩu mới. */
    public function promoteToOwner(int $id, string $fullName, string $passwordHash): void
    {
        Database::run(
            "UPDATE users
                SET role = 'owner', status = 'active', full_name = ?, password_hash = ?,
                    email_verified_at = COALESCE(email_verified_at, NOW())
              WHERE id = ?",
            [$fullName, $passwordHash, $id]
        );
    }

    public function deleteUser(int $id): void
    {
        Database::run('DELETE FROM users WHERE id = ?', [$id]);
    }

    /** Số chủ tiệm đang hoạt động, không tính tài khoản $exceptId. */
    public function countActiveOwners(int $exceptId = 0): int
    {
        return (int) Database::run(
            "SELECT COUNT(*) FROM users WHERE role = 'owner' AND status = 'active' AND id <> ?",
            [$exceptId]
        )->fetchColumn();
    }

    /**
     * Số dấu vết công việc tài khoản để lại (nhật ký, đơn hàng, phiếu kho, thanh toán...).
     * Khác 0 thì không xoá tài khoản để lịch sử còn biết ai đã làm.
     */
    public function countWorkHistory(int $id): int
    {
        return (int) Database::run(
            'SELECT (SELECT COUNT(*) FROM activity_logs           WHERE user_id = ?)
                  + (SELECT COUNT(*) FROM orders                  WHERE staff_id = ? OR user_id = ?)
                  + (SELECT COUNT(*) FROM order_status_history    WHERE changed_by = ?)
                  + (SELECT COUNT(*) FROM payments                WHERE confirmed_by = ?)
                  + (SELECT COUNT(*) FROM purchase_orders         WHERE staff_id = ?)
                  + (SELECT COUNT(*) FROM stock_counts            WHERE staff_id = ?)
                  + (SELECT COUNT(*) FROM stock_movements         WHERE staff_id = ?)
                  + (SELECT COUNT(*) FROM channel_daily_summaries WHERE created_by = ?)
                  + (SELECT COUNT(*) FROM posts                   WHERE author_id = ?)',
            array_fill(0, 10, $id)
        )->fetchColumn();
    }
}
