<?php
namespace App\Repositories\Promotion;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\MembershipTier;
use App\Models\User;

/** SQL quản lý hạng thành viên (bảng membership_tiers). */
class AdminTierRepository extends AdminRepository
{
    /** @return MembershipTier[] Từ hạng thấp tới hạng cao, kèm số khách đang ở mỗi hạng. */
    public function all(): array
    {
        $rows = Database::run(
            "SELECT t.*, (SELECT COUNT(*) FROM users u WHERE u.tier_id = t.id AND u.role = 'customer') AS member_count
               FROM membership_tiers t
              ORDER BY t.min_spent, t.id"
        )->fetchAll();

        return array_map([MembershipTier::class, 'fromRow'], $rows);
    }

    public function find(int $id): ?MembershipTier
    {
        $row = Database::run('SELECT * FROM membership_tiers WHERE id = ?', [$id])->fetch();
        return $row ? MembershipTier::fromRow($row) : null;
    }

    /** Đã có hạng khác dùng đúng mức chi tiêu này chưa (hai hạng cùng mức thì không biết xếp khách vào hạng nào). */
    public function minSpentExists(int $minSpent, ?int $exceptId = null): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM membership_tiers WHERE min_spent = ? AND id <> ? LIMIT 1',
            [$minSpent, $exceptId ?? 0]
        )->fetchColumn();
    }

    public function insert(string $name, int $minSpent, int $discountPercent, ?int $maxDiscount): int
    {
        Database::run(
            'INSERT INTO membership_tiers (name, min_spent, discount_percent, max_discount) VALUES (?, ?, ?, ?)',
            [$name, $minSpent, $discountPercent, $maxDiscount]
        );
        return $this->lastInsertId();
    }

    public function update(int $id, string $name, int $minSpent, int $discountPercent, ?int $maxDiscount): void
    {
        Database::run(
            'UPDATE membership_tiers SET name = ?, min_spent = ?, discount_percent = ?, max_discount = ? WHERE id = ?',
            [$name, $minSpent, $discountPercent, $maxDiscount, $id]
        );
    }

    public function delete(int $id): void
    {
        Database::run('DELETE FROM membership_tiers WHERE id = ?', [$id]);
    }

    /**
     * Xếp lại hạng cho mọi KHÁCH HÀNG theo tổng chi tiêu: hạng cao nhất có mức tối thiểu không vượt quá số đã chi (UC-6.3).
     * Gọi sau khi thêm/sửa/xoá hạng để không khách nào còn đứng ở hạng sai. Tài khoản nội bộ (chủ tiệm, nhân viên,
     * nhân viên kho, người giao hàng) không phải khách nên không được xếp hạng lại.
     *
     * @return int số khách được đổi hạng (đếm trước khi cập nhật, trong cùng giao dịch đang khoá bảng hạng)
     */
    public function reassignCustomers(): int
    {
        $target  = '(SELECT t.id FROM membership_tiers t
                      WHERE t.min_spent <= u.total_spent
                      ORDER BY t.min_spent DESC, t.id LIMIT 1)';
        $changed = (int) Database::run(
            "SELECT COUNT(*) FROM users u WHERE u.role = ? AND NOT (u.tier_id <=> $target)",
            [User::ROLE_CUSTOMER]
        )->fetchColumn();
        Database::run("UPDATE users u SET u.tier_id = $target WHERE u.role = ?", [User::ROLE_CUSTOMER]);
        return $changed;
    }

    /** Số tài khoản khách hàng (để báo "Lưu sẽ xếp lại hạng cho toàn bộ N khách"). */
    public function countCustomers(): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM users WHERE role = ?', [User::ROLE_CUSTOMER])->fetchColumn();
    }

    /** Khoá các dòng hạng trong giao dịch đang mở, để hai người lưu cùng lúc không tạo ra hai hạng cùng mức chi tiêu. */
    public function lockAll(): void
    {
        Database::run('SELECT id FROM membership_tiers ORDER BY id FOR UPDATE')->fetchAll();
    }
}
