<?php
namespace App\Services\Support;

use App\Core\ValidationException;
use App\Models\Coupon;
use App\Models\MembershipTier;
use App\Repositories\Support\LoyaltyRepository;
use App\Services\System\Settings;

/**
 * Điểm thưởng của khách (UC-4.3): xem số dư, hạng và tiến độ lên hạng, sổ điểm, đổi điểm lấy mã giảm giá.
 * Điểm chỉ có từ thưởng đánh giá được duyệt (ReviewService), đơn tại quầy gắn tài khoản (CounterPointsService, QT-3)
 * và hoàn tiền sự cố bằng điểm (IncidentService); đơn web hoàn tất KHÔNG tự cộng điểm (D-09).
 * Mã đổi được là mã có coupons.points_cost > 0 do chủ tiệm tạo; mã đã đổi / được tặng nằm trong ví (user_coupons)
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
     *               redeemable: Coupon[], remainingUses: array<int, ?int>, hasActiveOrder: bool,
     *               wallet: array[], ownedCounts: array<int, int>, pendingGifts: array[], now: string}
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
            // Số lần đổi chỉ đếm mã khách tự đổi bằng điểm; mã được tặng / hoàn không chiếm lượt đổi
            if ($entry['source'] === 'redeem') {
                $owned[$entry['coupon']->id] = ($owned[$entry['coupon']->id] ?? 0) + 1;
            }
        }
        $now        = date('Y-m-d H:i:s');
        $redeemable = $this->repo->redeemableCoupons($now);
        $copies     = $this->repo->unusedWalletCopiesOf(array_map(static function (Coupon $c): int {
            return $c->id;
        }, $redeemable));
        $remaining  = [];
        foreach ($redeemable as $coupon) {
            $remaining[$coupon->id] = self::remainingUses($coupon, $copies[$coupon->id] ?? 0);
        }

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
            'redeemable'   => $redeemable,
            // Lượt còn đổi được của từng mã (null: không giới hạn) và khách đã có đơn chưa huỷ (mã chỉ khách mới)
            'remainingUses'  => $remaining,
            'hasActiveOrder' => $this->repo->hasActiveOrder($userId),
            'wallet'       => $wallet,
            'ownedCounts'  => $owned,
            'pendingGifts' => $this->repo->pendingGifts($userId),
            'now'          => $now,
        ];
    }

    /**
     * Số lượt của mã còn đổi được bằng điểm: tổng lượt trừ lượt đã dùng trừ các bản còn nằm trong ví khách
     * (mỗi bản trong ví sẽ lấy một lượt khi khách đặt đơn). null: mã không giới hạn tổng lượt.
     */
    public static function remainingUses(Coupon $coupon, int $unusedCopies): ?int
    {
        if ($coupon->usageLimit === null) {
            return null;
        }
        return max(0, $coupon->usageLimit - $coupon->usedCount - $unusedCopies);
    }

    /**
     * Số điểm thưởng của một đánh giá được duyệt theo cách tính chủ tiệm chọn (D-10): số điểm cố định mỗi đánh giá,
     * hoặc theo số tiền khách thực trả của đơn (mặc định 10.000đ = 1 điểm). Dùng chung khoá cấu hình với điểm đơn quầy.
     */
    public static function rewardPointsFor(int $paidAmount): int
    {
        if (Settings::bool('loyalty_fixed_mode')) {
            return max(0, Settings::int('loyalty_fixed_points'));
        }
        return intdiv(max(0, $paidAmount), max(1, Settings::int('loyalty_spend_per_point')));
    }

    /** Câu mô tả cách tính điểm thưởng để in cho khách. */
    public static function rewardRuleText(): string
    {
        if (Settings::bool('loyalty_fixed_mode')) {
            return 'mỗi đánh giá được duyệt nhận ' . number_format(max(0, Settings::int('loyalty_fixed_points')), 0, ',', '.') . ' điểm';
        }
        return 'cứ ' . money(max(1, Settings::int('loyalty_spend_per_point'))) . ' khách thực trả của đơn được 1 điểm';
    }

    /**
     * Cộng điểm cho khách và ghi sổ điểm (thưởng đánh giá, quà đánh giá lại, hoàn tiền sự cố bằng điểm).
     * Gọi trong giao dịch của nghiệp vụ đang chạy; $orderId là đơn liên quan để sổ điểm ghi rõ điểm của đơn nào.
     */
    public function award(int $userId, int $points, string $reason, ?int $orderId = null): void
    {
        if ($userId <= 0 || $points <= 0) {
            return;
        }
        $this->repo->transaction(function () use ($userId, $points, $reason, $orderId): void {
            $this->repo->addPoints($userId, $points);
            $this->repo->addPointTransaction($userId, $points, $reason, date('Y-m-d H:i:s'), $orderId);
        });
    }

    /**
     * Đổi điểm lấy một mã: trừ điểm (không bao giờ quá số dư), ghi sổ điểm (số âm) và thêm mã vào ví - trong một giao dịch.
     * Thứ tự kiểm tra theo đặc tả UC-4.3 bước 6: mã còn chạy (kể cả còn lượt sau khi trừ các bản đang nằm trong ví)
     * -> khách được dùng mã (mã chỉ khách mới) -> đủ điểm -> chưa đổi quá số lần (per_user_limit).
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
                // Khoá dòng mã (sau dòng khách): hai khách tranh lượt cuối chạy lần lượt
                $coupon = $couponId > 0 ? $this->repo->lockCoupon($couponId) : null;
                if ($coupon === null || $coupon->pointsCost === null || $coupon->pointsCost <= 0) {
                    throw new ValidationException('Mã này không đổi được bằng điểm.');
                }
                $closed = 'Mã ' . $coupon->code . ' hiện không còn mở đổi điểm.';
                $state  = $coupon->state($now);
                if ($state !== 'running') {
                    $why = [
                        'off'       => ' Tiệm đang tạm ngưng mã này.',
                        'upcoming'  => ' Mã mở đổi từ ' . date('H:i d/m/Y', strtotime($coupon->startsAt)) . '.',
                        'expired'   => ' Mã đã hết hạn lúc ' . date('H:i d/m/Y', strtotime($coupon->endsAt)) . '.',
                        'exhausted' => ' Mã đã hết lượt sử dụng.',
                    ];
                    throw new ValidationException($closed . ($why[$state] ?? '') . ' Điểm của bạn được giữ nguyên.');
                }
                // Tổng lượt phải đủ cho cả các bản khách đã đổi còn nằm trong ví, nếu không khách đổi xong vẫn không dùng được
                if (self::remainingUses($coupon, $this->repo->unusedWalletCopies($coupon->id)) === 0) {
                    throw new ValidationException(
                        $closed . ' Mã đã hết lượt: ' . number_format((int) $coupon->usageLimit, 0, ',', '.')
                        . ' lượt đã được dùng hoặc đang nằm trong ví khách khác. Điểm của bạn được giữ nguyên.'
                    );
                }
                if ($coupon->newCustomerOnly && $this->repo->hasActiveOrder($userId)) {
                    throw new ValidationException(
                        'Mã ' . $coupon->code . ' chỉ dành cho khách chưa có đơn hàng nào (không tính đơn đã huỷ). '
                        . 'Tài khoản của bạn đã có đơn nên không đổi được mã này; điểm được giữ nguyên.'
                    );
                }
                $shortOfPoints = 'Bạn chưa đủ điểm: mã ' . $coupon->code . ' cần '
                    . number_format($coupon->pointsCost, 0, ',', '.') . ' điểm.';
                if ($this->repo->pointsOf($userId) < $coupon->pointsCost) {
                    throw new ValidationException($shortOfPoints);
                }
                if ($this->repo->walletCount($userId, $coupon->id) >= $coupon->perUserLimit) {
                    throw new ValidationException(
                        'Bạn đã đổi mã ' . $coupon->code . ' đủ ' . $coupon->perUserLimit . ' lần (mỗi khách dùng được tối đa '
                        . $coupon->perUserLimit . ' lần).'
                    );
                }
                if (!$this->repo->deductPoints($userId, $coupon->pointsCost)) {
                    throw new ValidationException($shortOfPoints);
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
