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

    public function findCouponByCode(string $code): ?Coupon
    {
        $row = Database::run('SELECT * FROM coupons WHERE code = ?', [$code])->fetch();
        return $row ? Coupon::fromRow($row) : null;
    }

    /**
     * Ví mã của khách: mỗi mã đổi được / được tặng / được hoàn là một dòng, chưa dùng trước.
     *
     * @return array[] id, redeemed_at, used_order_id, used_order_code, source ('redeem' | 'gift' | 'refund' | 'review'),
     *                 note (lý do tặng / hoàn), upgraded_at (lúc tiệm nâng cấp mã, null nếu chưa), coupon (Coupon)
     */
    public function wallet(int $userId): array
    {
        $rows = Database::run(
            'SELECT uc.id AS wallet_id, uc.created_at AS redeemed_at, uc.used_order_id, uc.source AS wallet_source,
                    uc.note AS wallet_note, uc.upgraded_at, o.code AS used_order_code, c.*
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
                'source'          => $row['wallet_source'],
                'note'            => $row['wallet_note'],
                'upgraded_at'     => $row['upgraded_at'],
                'coupon'          => Coupon::fromRow($row),
            ];
        }
        return $list;
    }

    /**
     * Quà đánh giá lại tiệm đang giữ chờ cho khách (UC-4.8, UC-4.9): chỉ vào ví / có hiệu lực khi khách đánh giá lại đạt.
     *
     * @return array[] id, kind ('gift' | 'upgrade'), code, description, reason, created_at, order_code, deadline
     */
    public function pendingGifts(int $userId): array
    {
        return Database::run(
            "SELECT g.id, g.kind, g.reason, g.created_at, g.new_value, g.new_max_discount, c.code, c.description, c.type, c.value, c.max_discount,
                    o.code AS order_code, r.first_submitted_at
               FROM coupon_gifts g
               LEFT JOIN coupons c ON c.id = g.coupon_id
               LEFT JOIN order_reviews r ON r.id = g.review_id
               LEFT JOIN orders o ON o.id = r.order_id
              WHERE g.user_id = ? AND g.status = 'pending'
              ORDER BY g.id DESC",
            [$userId]
        )->fetchAll();
    }

    /**
     * Đọc mã và khoá dòng mã đến hết giao dịch (gọi sau lockUser()): hai khách đổi lượt cuối cùng lúc phải chạy lần lượt,
     * người sau thấy bản sao trong ví người trước.
     */
    public function lockCoupon(int $id): ?Coupon
    {
        $row = Database::run('SELECT * FROM coupons WHERE id = ? FOR UPDATE', [$id])->fetch();
        return $row ? Coupon::fromRow($row) : null;
    }

    /** Số bản mã này đang nằm trong ví khách mà chưa dùng (mỗi bản sẽ lấy một lượt khi khách đặt đơn). */
    public function unusedWalletCopies(int $couponId): int
    {
        return (int) Database::run(
            'SELECT COUNT(*) FROM user_coupons WHERE coupon_id = ? AND used_order_id IS NULL',
            [$couponId]
        )->fetchColumn();
    }

    /**
     * Số bản chưa dùng trong ví của nhiều mã cùng lúc (trang Điểm & ưu đãi).
     *
     * @param int[] $couponIds
     * @return array<int, int> id mã => số bản chưa dùng
     */
    public function unusedWalletCopiesOf(array $couponIds): array
    {
        if (!$couponIds) {
            return [];
        }
        $rows = Database::run(
            'SELECT coupon_id, COUNT(*) AS n FROM user_coupons
              WHERE used_order_id IS NULL AND coupon_id IN (' . implode(',', array_fill(0, count($couponIds), '?')) . ')
              GROUP BY coupon_id',
            array_values($couponIds)
        )->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['coupon_id']] = (int) $row['n'];
        }
        return $map;
    }

    /** Khách đã từng có đơn chưa bị huỷ (mã "chỉ khách mới" không dành cho khách này). Cùng điều kiện với PricingRepository. */
    public function hasActiveOrder(int $userId): bool
    {
        return (bool) Database::run(
            "SELECT 1 FROM orders WHERE user_id = ? AND status <> 'cancelled' LIMIT 1",
            [$userId]
        )->fetchColumn();
    }

    /** Khoá dòng người dùng đến hết giao dịch: hai lần đổi điểm cùng lúc của một khách phải chạy lần lượt. */
    public function lockUser(int $userId): void
    {
        Database::run('SELECT id FROM users WHERE id = ? FOR UPDATE', [$userId]);
    }

    /** Số điểm đang có của khách (gọi sau lockUser() để đọc số dư mới nhất). */
    public function pointsOf(int $userId): int
    {
        return (int) Database::run('SELECT points FROM users WHERE id = ?', [$userId])->fetchColumn();
    }

    /**
     * Số lần khách đã ĐỔI ĐIỂM lấy mã này (cả đã dùng và chưa dùng; mã được tặng / hoàn không tính).
     * Đọc khoá để thấy dòng vừa được giao dịch khác ghi.
     */
    public function walletCount(int $userId, int $couponId): int
    {
        return (int) Database::run(
            "SELECT COUNT(*) FROM user_coupons WHERE user_id = ? AND coupon_id = ? AND source = 'redeem' LOCK IN SHARE MODE",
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

    /** Cộng điểm vào số dư của khách (thưởng đánh giá, hoàn tiền sự cố bằng điểm). */
    public function addPoints(int $userId, int $points): void
    {
        Database::run('UPDATE users SET points = points + ? WHERE id = ?', [$points, $userId]);
    }

    /** Ghi một dòng sổ điểm; $orderId: đơn liên quan (thưởng đánh giá, hoàn tiền sự cố), null khi đổi điểm lấy mã. */
    public function addPointTransaction(int $userId, int $points, string $reason, string $now, ?int $orderId = null): void
    {
        Database::run(
            'INSERT INTO point_transactions (user_id, order_id, points, reason, created_at) VALUES (?, ?, ?, ?, ?)',
            [$userId, $orderId, $points, mb_substr($reason, 0, 150), $now]
        );
    }

    /** Ghi số điểm thưởng đã trao lên đơn (mỗi đơn nhận thưởng một lần, D-09). */
    public function setOrderPointsEarned(int $orderId, int $points): void
    {
        Database::run('UPDATE orders SET points_earned = ? WHERE id = ?', [$points, $orderId]);
    }

    /**
     * Thêm một mã vào ví.
     *
     * @param string      $source     'redeem' | 'gift' | 'refund' | 'review'
     * @param int|null    $giftId     dòng sổ tặng mã (coupon_gifts)
     * @param bool        $isPersonal dòng coupons được tạo riêng cho dòng ví này
     * @param string|null $note       lý do tặng / hoàn (khách thấy)
     */
    public function addToWallet(int $userId, int $couponId, string $now, string $source = 'redeem', ?int $giftId = null, bool $isPersonal = false, ?string $note = null): int
    {
        Database::run(
            'INSERT INTO user_coupons (user_id, coupon_id, source, gift_id, is_personal, note, used_order_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NULL, ?)',
            [$userId, $couponId, $source, $giftId, $isPersonal ? 1 : 0, $note === null ? null : mb_substr($note, 0, 255), $now]
        );
        return $this->lastInsertId();
    }
}
