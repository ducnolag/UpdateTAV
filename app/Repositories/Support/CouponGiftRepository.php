<?php
namespace App\Repositories\Support;

use App\Core\Database;
use App\Models\Coupon;
use App\Repositories\System\AdminRepository;

/**
 * SQL của việc tặng / nâng cấp mã giảm giá cho khách (UC-4.8) và các mã cá nhân do hệ thống phát
 * (thưởng đánh giá, quà đánh giá lại, hoàn tiền sự cố bằng mã).
 *
 * Mã cá nhân là một dòng coupons riêng cho đúng một dòng ví: points_cost = 0 (chỉ dùng khi có trong ví, không nằm trong
 * danh sách đổi điểm, không hiện ở trang ưu đãi công khai), usage_limit = 1, per_user_limit = 1.
 */
class CouponGiftRepository extends AdminRepository
{
    /** @return array{id: int, full_name: string, email: string, phone: ?string, role: string, status: string}|null */
    public function customer(int $userId, bool $lock = false): ?array
    {
        $row = Database::run(
            'SELECT id, full_name, email, phone, role, status FROM users WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''),
            [$userId]
        )->fetch();
        if (!$row) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        return $row;
    }

    /** @return Coupon[] Mẫu mã tặng: các mã đang chạy (mọi loại), không gồm mã cá nhân đã phát cho khách. */
    public function templates(string $now): array
    {
        $rows = Database::run(
            'SELECT * FROM coupons
              WHERE is_active = 1 AND starts_at <= ? AND ends_at >= ?
                AND (usage_limit IS NULL OR used_count < usage_limit)
                AND (points_cost IS NULL OR points_cost > 0)
              ORDER BY type, value, id',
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

    public function codeExists(string $code): bool
    {
        return (bool) Database::run('SELECT 1 FROM coupons WHERE code = ?', [$code])->fetchColumn();
    }

    /** Tạo một mã cá nhân. @param array $spec type, value, min_order, max_discount, description, starts_at, ends_at */
    public function createPersonalCoupon(string $code, array $spec): int
    {
        Database::run(
            'INSERT INTO coupons (code, description, type, value, min_order, max_discount, usage_limit, per_user_limit, used_count,
                                  new_customer_only, points_cost, starts_at, ends_at, is_active)
             VALUES (?, ?, ?, ?, ?, ?, 1, 1, 0, 0, 0, ?, ?, 1)',
            [
                $code, mb_substr((string) $spec['description'], 0, 255), $spec['type'], (int) $spec['value'],
                (int) ($spec['min_order'] ?? 0), $spec['max_discount'] ?? null, $spec['starts_at'], $spec['ends_at'],
            ]
        );
        return $this->lastInsertId();
    }

    public function setCouponActive(int $couponId, bool $active): void
    {
        Database::run('UPDATE coupons SET is_active = ? WHERE id = ?', [$active ? 1 : 0, $couponId]);
    }

    public function updateCouponLevel(int $couponId, int $value, ?int $maxDiscount, string $endsAt): void
    {
        Database::run('UPDATE coupons SET value = ?, max_discount = ?, ends_at = ? WHERE id = ?', [$value, $maxDiscount, $endsAt, $couponId]);
    }

    public function addToWallet(int $userId, int $couponId, string $source, ?int $giftId, ?string $note, string $now): int
    {
        Database::run(
            'INSERT INTO user_coupons (user_id, coupon_id, source, gift_id, is_personal, note, used_order_id, created_at)
             VALUES (?, ?, ?, ?, 1, ?, NULL, ?)',
            [$userId, $couponId, $source, $giftId, $note === null ? null : mb_substr($note, 0, 255), $now]
        );
        return $this->lastInsertId();
    }

    /**
     * Một dòng ví kèm mã; $lock = true thì khoá dòng ví đến hết giao dịch.
     *
     * @return array{id: int, user_id: int, coupon_id: int, source: string, is_personal: bool, used_order_id: ?int, coupon: Coupon}|null
     */
    public function walletEntry(int $walletId, bool $lock = false): ?array
    {
        $row = Database::run(
            'SELECT id, user_id, coupon_id, source, is_personal, used_order_id FROM user_coupons WHERE id = ?' . ($lock ? ' FOR UPDATE' : ''),
            [$walletId]
        )->fetch();
        if (!$row) {
            return null;
        }
        $coupon = $this->findCoupon((int) $row['coupon_id']);
        if ($coupon === null) {
            return null;
        }
        return [
            'id'            => (int) $row['id'],
            'user_id'       => (int) $row['user_id'],
            'coupon_id'     => (int) $row['coupon_id'],
            'source'        => $row['source'],
            'is_personal'   => (bool) $row['is_personal'],
            'used_order_id' => $row['used_order_id'] === null ? null : (int) $row['used_order_id'],
            'coupon'        => $coupon,
        ];
    }

    /**
     * Các mã CHƯA DÙNG, còn hạn trong ví của khách (để chọn mã cần nâng cấp).
     *
     * @return array[] id, source, is_personal, note, coupon (Coupon)
     */
    public function upgradableWallet(int $userId, string $now): array
    {
        $rows = Database::run(
            'SELECT uc.id AS wallet_id, uc.source AS wallet_source, uc.is_personal, uc.note AS wallet_note, c.*
               FROM user_coupons uc JOIN coupons c ON c.id = uc.coupon_id
              WHERE uc.user_id = ? AND uc.used_order_id IS NULL AND c.is_active = 1 AND c.ends_at >= ?
              ORDER BY c.ends_at, uc.id',
            [$userId, $now]
        )->fetchAll();
        $list = [];
        foreach ($rows as $row) {
            $list[] = [
                'id'          => (int) $row['wallet_id'],
                'source'      => $row['wallet_source'],
                'is_personal' => (bool) $row['is_personal'],
                'note'        => $row['wallet_note'],
                'coupon'      => Coupon::fromRow($row),
            ];
        }
        return $list;
    }

    public function repointWallet(int $walletId, int $couponId): void
    {
        Database::run('UPDATE user_coupons SET coupon_id = ?, is_personal = 1 WHERE id = ?', [$couponId, $walletId]);
    }

    public function markWalletUpgraded(int $walletId, string $now): void
    {
        Database::run('UPDATE user_coupons SET upgraded_at = ? WHERE id = ?', [$now, $walletId]);
    }

    // ------------------------------------------------------------------
    // Sổ tặng mã
    // ------------------------------------------------------------------

    /** @param array $data user_id, kind, status, coupon_id, wallet_id, amount, new_value, new_max_discount, new_ends_at, reason,
     *                     origin, origin_id, review_id, notify_email, staff_id, staff_role, created_at */
    public function insertGift(array $data): int
    {
        Database::run(
            'INSERT INTO coupon_gifts (user_id, kind, status, coupon_id, wallet_id, amount, new_value, new_max_discount, new_ends_at,
                                       reason, origin, origin_id, review_id, notify_email, staff_id, staff_role, created_at, resolved_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['user_id'], $data['kind'], $data['status'], $data['coupon_id'] ?? null, $data['wallet_id'] ?? null,
                (int) ($data['amount'] ?? 0), $data['new_value'] ?? null, $data['new_max_discount'] ?? null, $data['new_ends_at'] ?? null,
                mb_substr((string) $data['reason'], 0, 255), $data['origin'], $data['origin_id'] ?? null, $data['review_id'] ?? null,
                !empty($data['notify_email']) ? 1 : 0, $data['staff_id'] ?? null, $data['staff_role'] ?? null, $data['created_at'],
                $data['status'] === 'done' ? $data['created_at'] : null,
            ]
        );
        return $this->lastInsertId();
    }

    public function setGiftWallet(int $giftId, int $walletId): void
    {
        Database::run('UPDATE coupon_gifts SET wallet_id = ? WHERE id = ?', [$walletId, $giftId]);
    }

    public function resolveGift(int $giftId, string $status, ?string $note, string $now): void
    {
        Database::run(
            "UPDATE coupon_gifts SET status = ?, resolve_note = ?, resolved_at = ? WHERE id = ? AND status = 'pending'",
            [$status, $note === null ? null : mb_substr($note, 0, 255), $now, $giftId]
        );
    }

    /** @return array[] các dòng coupon_gifts đang giữ chờ của một đánh giá (khoá dòng) */
    public function pendingOfReview(int $reviewId): array
    {
        return Database::run(
            "SELECT * FROM coupon_gifts WHERE review_id = ? AND status = 'pending' ORDER BY id FOR UPDATE",
            [$reviewId]
        )->fetchAll();
    }

    /**
     * Quà đang giữ chờ của một đánh giá, để báo cho khách ở trang đơn (không khoá dòng).
     *
     * @return string[] mô tả từng món quà ("mã giảm giá (giảm 20.000đ)", "nâng cấp mã QUAXXXX (giảm 15%)")
     */
    public function pendingLabelsOfReview(int $reviewId): array
    {
        $rows = Database::run(
            "SELECT g.kind, g.new_value, g.new_max_discount, c.code, c.type, c.value, c.max_discount
               FROM coupon_gifts g LEFT JOIN coupons c ON c.id = g.coupon_id
              WHERE g.review_id = ? AND g.status = 'pending'
              ORDER BY g.id",
            [$reviewId]
        )->fetchAll();
        $labels = [];
        foreach ($rows as $row) {
            if ($row['type'] === null) {
                continue;
            }
            $max = $row['kind'] === 'upgrade' ? $row['new_max_discount'] : $row['max_discount'];
            $level = \App\Services\Support\CouponGiftService::levelText(
                $row['type'], (int) ($row['kind'] === 'upgrade' ? $row['new_value'] : $row['value']), $max === null ? null : (int) $max
            );
            $labels[] = $row['kind'] === 'upgrade' ? 'nâng cấp mã ' . $row['code'] . ' (' . $level . ')' : 'mã giảm giá (' . $level . ')';
        }
        return $labels;
    }

    /** Khách đã nhận mã tặng (kể cả mã đang giữ chờ) kể từ mốc $since chưa; nâng cấp mã không tính. */
    public function customerGiftedSince(int $userId, string $since): bool
    {
        return (bool) Database::run(
            "SELECT 1 FROM coupon_gifts WHERE user_id = ? AND kind = 'gift' AND status IN ('done', 'pending') AND created_at >= ? LIMIT 1",
            [$userId, $since]
        )->fetchColumn();
    }

    /** Số lần một nhân viên đã tặng / nâng cấp kể từ mốc $since (không tính lần đã huỷ). */
    public function staffGiftCountSince(int $staffId, string $since): int
    {
        return (int) Database::run(
            "SELECT COUNT(*) FROM coupon_gifts WHERE staff_id = ? AND status IN ('done', 'pending') AND created_at >= ?",
            [$staffId, $since]
        )->fetchColumn();
    }

    /**
     * Sổ tặng / nâng cấp mã của một khách, mới nhất trước.
     *
     * @return array[] id, kind, status, amount, reason, origin, created_at, resolved_at, resolve_note, code, staff_name
     */
    public function giftsOfCustomer(int $userId, int $limit = 30): array
    {
        return Database::run(
            'SELECT g.id, g.kind, g.status, g.amount, g.reason, g.origin, g.origin_id, g.created_at, g.resolved_at, g.resolve_note,
                    c.code, s.full_name AS staff_name
               FROM coupon_gifts g
               LEFT JOIN coupons c ON c.id = g.coupon_id
               LEFT JOIN users s ON s.id = g.staff_id
              WHERE g.user_id = ?
              ORDER BY g.id DESC
              LIMIT ?',
            [$userId, $limit]
        )->fetchAll();
    }
}
