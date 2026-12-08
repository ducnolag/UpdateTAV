<?php
namespace App\Repositories\Support;


use App\Repositories\System\AdminRepository;
use App\Core\Database;
use App\Models\Coupon;
use App\Models\MembershipTier;

/** SQL của trang "Điểm & ưu đãi": số dư điểm, sổ điểm, mã đổi bằng điểm và ví mã của khách. */
class LoyaltyRepository extends AdminRepository
{
    /** @return array{points: int, total_spent: int, tier_id: ?int}|null */
    public function member(int $userId): ?array
    {
        $row = Database::run('SELECT points, total_spent, tier_id FROM users WHERE id = ?', [$userId])->fetch();
        if (!$row) {
            return null;
        }
        return [
            'points'      => (int) $row['points'],
            'total_spent' => (int) $row['total_spent'],
            'tier_id'     => $row['tier_id'] === null ? null : (int) $row['tier_id'],
        ];
    }

    /** @return MembershipTier[] Các hạng theo mức chi tiêu tăng dần. */
    public function tiers(): array
    {
        $rows = Database::run('SELECT * FROM membership_tiers ORDER BY min_spent, id')->fetchAll();
        return array_map([MembershipTier::class, 'fromRow'], $rows);
    }

    /** @return array[] Sổ điểm, mới nhất trước: points, reason, created_at, order_code */
    public function history(int $userId, int $limit, int $offset): array
    {
        return Database::run(
            'SELECT t.points, t.reason, t.created_at, o.code AS order_code
               FROM point_transactions t LEFT JOIN orders o ON o.id = t.order_id
              WHERE t.user_id = ?
              ORDER BY t.id DESC
              LIMIT ? OFFSET ?',
            [$userId, $limit, $offset]
        )->fetchAll();
    }

    public function historyCount(int $userId): int
    {
        return (int) Database::run('SELECT COUNT(*) FROM point_transactions WHERE user_id = ?', [$userId])->fetchColumn();
    }

    /** @return Coupon[] Mã đổi bằng điểm đang mở tại $now: đang bật, trong thời hạn, chưa hết lượt. */
    public function redeemableCoupons(string $now): array
    {
        $rows = Database::run(
            'SELECT * FROM coupons
              WHERE points_cost IS NOT NULL AND points_cost > 0 AND is_active = 1
                AND starts_at <= ? AND ends_at >= ?
                AND (usage_limit IS NULL OR used_count < usage_limit)
              ORDER BY points_cost, id',
            [$now, $now]
        )->fetchAll();
        return array_map([Coupon::class, 'fromRow'], $rows);
    }

    public function findCoupon(int $id): ?Coupon
    {
        $row = Database::run('SELECT * FROM coupons WHERE id = ?', [$id])->fetch();
        return $row ? Coupon::fromRow($row) : null;
    }

    /**
     * Ví mã của khách: mỗi lần đổi là một dòng, chưa dùng trước.
     *
     * @return array[] id, created_at, used_order_id, used_order_code, coupon (Coupon)
     */
    public function wallet(int $userId): array
    {
        $rows = Database::run(
            'SELECT uc.id AS wallet_id, uc.created_at AS redeemed_at, uc.used_order_id, o.code AS used_order_code, c.*
               FROM user_coupons uc
               JOIN coupons c ON c.id = uc.coupon_id
               LEFT JOIN orders o ON o.id = uc.used_order_id
              WHERE uc.user_id = ?
              ORDER BY (uc.used_order_id IS NOT NULL), c.ends_at, uc.id DESC',
            [$userId]
        )->fetchAll();

        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id'              => (int) $row['wallet_id'],
                'redeemed_at'     => $row['redeemed_at'],
                'used_order_id'   => $row['used_order_id'] === null ? null : (int) $row['used_order_id'],
                'used_order_code' => $row['used_order_code'],
                'coupon'          => Coupon::fromRow($row),
            ];
        }
        return $list;
    }

    /** Khoá dòng người dùng đến hết giao dịch: hai lần đổi điểm cùng lúc của một khách phải chạy lần lượt. */
    public function lockUser(int $userId): void
    {
        Database::run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
    }

    /** Số lần khách đã đổi mã này (cả đã dùng và chưa dùng). Đọc khoá để thấy dòng vừa được giao dịch khác ghi. */
    public function walletCount(int $userId, int $couponId): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM user_coupons WHERE user_id = ? AND coupon_id = ? LOCK IN SHARE MODE',
            [$userId, $couponId]
        )->fetchColumn();
    }

    /** Trừ điểm nếu đủ; điều kiện nằm trong câu UPDATE nên không bao giờ trừ quá số dư. */
    public function deductPoints(int $userId, int $points): bool
    {
        return Database::run(
            'UPDATE users SET points = points - ? WHERE id = ? AND points >= ?',
            [$points, $userId, $points]
        )->rowCount() === 1;
    }

    public function addPointTransaction(int $userId, int $points, string $reason, string $now): void
    {
        Database::run(
            'INSERT INTO point_transactions (user_id, order_id, points, reason, created_at) VALUES (?, NULL, ?, ?, ?)',
            [$userId, $points, mb_substr($reason, 0, 150), $now]
        );
    }

    public function addToWallet(int $userId, int $couponId, string $now): int
    {
        Database::run(
            'INSERT INTO user_coupons (user_id, coupon_id, used_order_id, created_at) VALUES (?, ?, NULL, ?)',
            [$userId, $couponId, $now]
        );
        return $this->lastInsertId();
    }
}
