<?php
namespace App\Repositories\Promotion;

use App\Core\Database;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\MembershipTier;
use App\Models\Promotion;
use App\Services\Promotion\RecurringPromotionService;

/**
 * Mọi câu lệnh SQL phục vụ việc tính tiền: chương trình khuyến mãi, mã giảm giá,
 * hạng thành viên, khu vực giao hàng; kèm việc giữ chỗ / trả lại lượt dùng mã.
 */
class PricingRepository
{
    // ------------------------------------------------------------------
    // Chương trình tự động
    // ------------------------------------------------------------------

    /** @return Promotion[] Các chương trình đang bật và còn trong thời hạn tại $now ('Y-m-d H:i:s'). */
    public function promotionsActiveAt(string $now): array
    {
        RecurringPromotionService::rollDue();
        $rows = Database::run(
            'SELECT p.*, t.name AS target_category_name, x.name AS trigger_category_name
               FROM promotions p
               JOIN categories t ON t.id = p.target_category_id
               LEFT JOIN categories x ON x.id = p.trigger_category_id
              WHERE p.is_active = 1 AND p.starts_at <= ? AND p.ends_at >= ?
              ORDER BY p.id',
            [$now, $now]
        )->fetchAll();
        return array_map([Promotion::class, 'fromRow'], $rows);
    }

    /**
     * Danh mục của từng món, gồm cả danh mục cha (món thuộc danh mục con cũng hưởng ưu đãi của danh mục cha).
     *
     * @param int[] $productIds
     * @return array<int, int[]> [id món => [id danh mục, id danh mục cha]]
     */
    public function categoryIdsOfProducts(array $productIds): array
    {
        if (!$productIds) {
            return [];
        }
        $rows = Database::run(
            'SELECT p.id, p.category_id, c.parent_id
               FROM products p JOIN categories c ON c.id = p.category_id
              WHERE p.id IN (' . implode(',', array_fill(0, count($productIds), '?')) . ')',
            array_values($productIds)
        )->fetchAll();

        $map = [];
        foreach ($rows as $row) {
            $ids = [(int) $row['category_id']];
            if ($row['parent_id'] !== null) {
                $ids[] = (int) $row['parent_id'];
            }
            $map[(int) $row['id']] = $ids;
        }
        return $map;
    }

    // ------------------------------------------------------------------
    // Hạng thành viên
    // ------------------------------------------------------------------

    public function tierOfUser(int $userId): ?MembershipTier
    {
        $row = Database::run(
            'SELECT t.* FROM users u JOIN membership_tiers t ON t.id = u.tier_id WHERE u.id = ?',
            [$userId]
        )->fetch();
        return $row ? MembershipTier::fromRow($row) : null;
    }

    // ------------------------------------------------------------------
    // Khu vực giao hàng
    // ------------------------------------------------------------------

    /** @return DeliveryZone[] Các khu vực tiệm đang nhận giao. */
    public function activeZones(): array
    {
        $rows = Database::run('SELECT * FROM delivery_zones WHERE is_active = 1 ORDER BY id')->fetchAll();
        return array_map([DeliveryZone::class, 'fromRow'], $rows);
    }

    public function findActiveZone(int $id): ?DeliveryZone
    {
        $row = Database::run('SELECT * FROM delivery_zones WHERE id = ? AND is_active = 1', [$id])->fetch();
        return $row ? DeliveryZone::fromRow($row) : null;
    }

    // ------------------------------------------------------------------
    // Mã giảm giá
    // ------------------------------------------------------------------

    public function findCouponByCode(string $code): ?Coupon
    {
        RecurringPromotionService::rollDue();
        $row = Database::run('SELECT * FROM coupons WHERE code = ?', [$code])->fetch();
        return $row ? Coupon::fromRow($row) : null;
    }

    /**
     * Số lượt người này đang dùng mã (đơn đã huỷ thì lượt đã được trả lại nên không tính).
     * Mã có lịch lặp: chỉ đếm lượt dùng trong đợt hiện tại (từ starts_at của mã), mỗi đợt khách có đủ số lượt.
     */
    public function couponUsageCountOfUser(int $couponId, int $userId): int
    {
        return (int) Database::run(
            "SELECT COUNT(*) FROM coupon_usages u JOIN coupons c ON c.id = u.coupon_id
              WHERE u.coupon_id = ? AND u.user_id = ?
                AND (u.created_at >= c.starts_at
                     OR NOT EXISTS (SELECT 1 FROM recurring_schedules r WHERE r.target_type = 'coupon' AND r.target_id = c.id))",
            [$couponId, $userId]
        )->fetchColumn();
    }

    /** Người này có mã (đổi bằng điểm) chưa dùng trong ví không. */
    public function userOwnsUnusedCoupon(int $userId, int $couponId): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM user_coupons WHERE user_id = ? AND coupon_id = ? AND used_order_id IS NULL LIMIT 1',
            [$userId, $couponId]
        )->fetchColumn();
    }

    /** Người này đã từng có mã này trong ví và đã dùng hết (để báo "đã dùng" thay vì "chưa có trong ví"). */
    public function userUsedWalletCoupon(int $userId, int $couponId): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM user_coupons WHERE user_id = ? AND coupon_id = ? AND used_order_id IS NOT NULL LIMIT 1',
            [$userId, $couponId]
        )->fetchColumn();
    }

    /** Khách đã từng có đơn chưa bị huỷ (để xét mã "chỉ cho khách mới"). */
    public function userHasActiveOrder(int $userId): bool
    {
        return (bool) Database::run(
            "SELECT 1 FROM orders WHERE user_id = ? AND status <> 'cancelled' LIMIT 1",
            [$userId]
        )->fetchColumn();
    }

    /**
     * Giữ một lượt dùng mã. Điều kiện nằm ngay trong câu UPDATE nên hai người đặt cùng lúc
     * không thể cùng lấy lượt cuối. Trả về false nếu mã đã tắt hoặc hết lượt.
     */
    public function reserveCoupon(int $couponId): bool
    {
        return Database::run(
            'UPDATE coupons SET used_count = used_count + 1
              WHERE id = ? AND is_active = 1 AND (usage_limit IS NULL OR used_count < usage_limit)',
            [$couponId]
        )->rowCount() === 1;
    }

    public function addCouponUsage(int $couponId, int $userId, int $orderId, string $now): void
    {
        Database::run(
            'INSERT INTO coupon_usages (coupon_id, user_id, order_id, created_at) VALUES (?, ?, ?, ?)',
            [$couponId, $userId, $orderId, $now]
        );
    }

    /** Đánh dấu một mã trong ví đã dùng cho đơn này. Trả về false nếu ví không còn mã chưa dùng. */
    public function markWalletCouponUsed(int $userId, int $couponId, int $orderId): bool
    {
        return Database::run(
            'UPDATE user_coupons SET used_order_id = ?
              WHERE user_id = ? AND coupon_id = ? AND used_order_id IS NULL
              ORDER BY id LIMIT 1',
            [$orderId, $userId, $couponId]
        )->rowCount() === 1;
    }

    /**
     * Trả lại lượt dùng mã của một đơn bị huỷ / hết hạn thanh toán.
     * Chỉ giảm used_count đúng bằng số dòng coupon_usages vừa xoá, nên gọi lặp cũng không trừ hai lần.
     * Mã có lịch lặp đã sang đợt mới: lượt của đợt cũ không trừ vào số đã dùng của đợt mới.
     */
    public function releaseCouponOfOrder(int $orderId): void
    {
        $usages = Database::run(
            "SELECT u.coupon_id,
                    SUM(u.created_at >= c.starts_at
                        OR NOT EXISTS (SELECT 1 FROM recurring_schedules r WHERE r.target_type = 'coupon' AND r.target_id = c.id)) AS n
               FROM coupon_usages u JOIN coupons c ON c.id = u.coupon_id
              WHERE u.order_id = ? GROUP BY u.coupon_id",
            [$orderId]
        )->fetchAll();
        foreach ($usages as $usage) {
            if ((int) $usage['n'] === 0) {
                continue;
            }
            Database::run(
                'UPDATE coupons SET used_count = IF(used_count >= ?, used_count - ?, 0) WHERE id = ?',
                [(int) $usage['n'], (int) $usage['n'], (int) $usage['coupon_id']]
            );
        }
        Database::run('DELETE FROM coupon_usages WHERE order_id = ?', [$orderId]);
        Database::run('UPDATE user_coupons SET used_order_id = NULL WHERE used_order_id = ?', [$orderId]);
    }
}
