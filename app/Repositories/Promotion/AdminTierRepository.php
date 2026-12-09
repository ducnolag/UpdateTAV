<?php
namespace App\Repositories\Promotion;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\MembershipTier;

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
     * Xếp lại hạng cho mọi tài khoản theo tổng chi tiêu: hạng cao nhất có mức tối thiểu không vượt quá số đã chi.
     * Gọi sau khi thêm/sửa/xoá hạng để không ai còn đứng ở hạng sai.
     */
    public function reassignAllUsers(): void
    {
        Database::run(
            'UPDATE users u
                SET u.tier_id = (SELECT t.id FROM membership_tiers t
                                  WHERE t.min_spent <= u.total_spent
                                  ORDER BY t.min_spent DESC, t.id LIMIT 1)'
        );
    }
}
