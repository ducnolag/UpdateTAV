<?php
namespace App\Services\Support;

use App\Core\ValidationException;
use App\Models\Coupon;
use App\Models\MembershipTier;
use App\Repositories\Support\LoyaltyRepository;

/**
 * Điểm thưởng của khách: xem số dư, hạng và tiến độ lên hạng, sổ điểm, đổi điểm lấy mã giảm giá.
 * Điểm được cộng khi đơn hoàn tất (OrderService); ở đây chỉ có phần trừ điểm khi đổi mã.
 * Mã đổi được là mã có coupons.points_cost > 0 do chủ tiệm tạo; mã đã đổi nằm trong ví (user_coupons)
 * và PricingService chỉ cho dùng mã đó khi ví còn mã chưa dùng.
 */
class LoyaltyService
{
    public const HISTORY_PER_PAGE = 20;

    private LoyaltyRepository $repo;

    public function __construct(?LoyaltyRepository $repo = null)
    {
        $this->repo = $repo ?? new LoyaltyRepository();
    }

    /**
     * Dữ liệu trang /tai-khoan/diem.
     *
     * @return array{points: int, totalSpent: int, tier: ?MembershipTier, nextTier: ?MembershipTier, progress: int,
     *               toNext: int, history: array[], historyTotal: int, page: int, pages: int,
     *               redeemable: Coupon[], wallet: array[], ownedCounts: array<int, int>, now: string}
     */
    public function page(int $userId, int $page): array
    {
        $member = $this->repo->member($userId) ?? ['points' => 0, 'total_spent' => 0, 'tier_id' => null];
        $tiers  = $this->repo->tiers();

        $tier = null;
        $next = null;
        foreach ($tiers as $t) {
            if ($t->id === $member['tier_id']) {
                $tier = $t;
            }
        }
        foreach ($tiers as $t) {
            if ($t->minSpent > $member['total_spent'] && ($tier === null || $t->minSpent > $tier->minSpent)) {
                $next = $t;
                break;
            }
        }
        // Tiến độ tính từ mốc của hạng hiện tại tới mốc của hạng kế tiếp
        $base     = $tier !== null ? $tier->minSpent : 0;
        $progress = 100;
        $toNext   = 0;
        if ($next !== null) {
            $span     = max(1, $next->minSpent - $base);
            $progress = (int) max(0, min(100, floor(($member['total_spent'] - $base) * 100 / $span)));
            $toNext   = max(0, $next->minSpent - $member['total_spent']);
        }

        $total = $this->repo->historyCount($userId);
        $pages = max(1, (int) ceil($total / self::HISTORY_PER_PAGE));
        $page  = max(1, min($page, $pages));

        $wallet = $this->repo->wallet($userId);
        $owned  = [];
        foreach ($wallet as $entry) {
            $owned[$entry['coupon']->id] = ($owned[$entry['coupon']->id] ?? 0) + 1;
        }
        $now = date('Y-m-d H:i:s');

        return [
            'points'       => $member['points'],
            'totalSpent'   => $member['total_spent'],
            'tier'         => $tier,
            'nextTier'     => $next,
            'progress'     => $progress,
            'toNext'       => $toNext,
            'history'      => $this->repo->history($userId, self::HISTORY_PER_PAGE, ($page - 1) * self::HISTORY_PER_PAGE),
            'historyTotal' => $total,
            'page'         => $page,
            'pages'        => $pages,
            'redeemable'   => $this->repo->redeemableCoupons($now),
            'wallet'       => $wallet,
            'ownedCounts'  => $owned,
            'now'          => $now,
        ];
    }

    /**
     * Đổi điểm lấy một mã: trừ điểm (không bao giờ quá số dư), ghi sổ điểm (số âm) và thêm mã vào ví - trong một giao dịch.
     * Khách không giữ được nhiều mã hơn số lượt mỗi khách được dùng mã đó (per_user_limit).
     *
     * @throws ValidationException
     */
    public function redeem(int $userId, int $couponId): Coupon
    {
        try {
            return $this->repo->transaction(function () use ($userId, $couponId): Coupon {
                // Khoá người dùng TRƯỚC mọi lần đọc: hai lần bấm đổi cùng lúc chạy lần lượt và lần sau thấy số dư mới
                $this->repo->lockUser($userId);

                $now    = date('Y-m-d H:i:s');
                $coupon = $couponId > 0 ? $this->repo->findCoupon($couponId) : null;
                if ($coupon === null || $coupon->pointsCost === null || $coupon->pointsCost <= 0) {
                    throw new ValidationException('Mã này không đổi được bằng điểm.');
                }
                if ($coupon->state($now) !== 'running') {
                    throw new ValidationException('Mã ' . $coupon->code . ' hiện không còn mở đổi điểm.');
                }
                if ($this->repo->walletCount($userId, $coupon->id) >= $coupon->perUserLimit) {
                    throw new ValidationException(
                        'Bạn đã đổi mã ' . $coupon->code . ' đủ ' . $coupon->perUserLimit . ' lần (mỗi khách dùng được tối đa '
                        . $coupon->perUserLimit . ' lần).'
                    );
                }
                if (!$this->repo->deductPoints($userId, $coupon->pointsCost)) {
                    throw new ValidationException(
                        'Bạn chưa đủ điểm: mã ' . $coupon->code . ' cần ' . number_format($coupon->pointsCost, 0, ',', '.') . ' điểm.'
                    );
                }
                $this->repo->addPointTransaction($userId, -$coupon->pointsCost, 'Đổi điểm lấy mã ' . $coupon->code, $now);
                $this->repo->addToWallet($userId, $coupon->id, $now);
                return $coupon;
            });
        } catch (\PDOException $e) {
            if (in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true)) {
                throw new ValidationException('Hệ thống đang bận, vui lòng bấm đổi lại.');
            }
            throw $e;
        }
    }
}
