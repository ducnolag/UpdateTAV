<?php
namespace App\Services\Promotion;

use App\Models\Coupon;
use App\Models\Promotion;
use App\Repositories\Promotion\OfferRepository;

/**
 * Ưu đãi đang chạy, diễn đạt cho khách đọc: dùng ở trang Khuyến mãi và trợ lý trả lời tự động.
 * Chỉ đọc từ CSDL (bảng coupons, promotions) nên luôn khớp với cách tính tiền lúc đặt hàng.
 */
class OfferService
{
    /** Ảnh minh hoạ có sẵn của các ưu đãi (ảnh trang khuyến mãi cũ), theo mã giảm giá. */
    private const COUPON_IMAGES = [
        'CHAOBANMOI' => '/uploads/promotions/1080x/1.png',
        'THITOTNHA'  => '/uploads/promotions/1080x/4.png',
        'MUC10'      => '/uploads/promotions/1080x/5.png',
        'MUC20'      => '/uploads/promotions/1080x/5.png',
        'MUC30'      => '/uploads/promotions/1080x/5.png',
    ];

    /** Ảnh của chương trình tự áp dụng, theo "loại:danh mục được giảm". */
    private const PROMOTION_IMAGES = [
        'buy_x_discount_y:douong'  => '/uploads/promotions/1080x/6.png',
        'category_discount:douong' => '/uploads/promotions/1080x/3.png',
        'category_discount:anvat'  => '/uploads/promotions/1080x/2.png',
    ];

    private OfferRepository $repo;

    public function __construct(?OfferRepository $repo = null)
    {
        $this->repo = $repo ?? new OfferRepository();
    }

    /**
     * Mã giảm giá công khai đang dùng được.
     *
     * @return array<int, array{code: string, title: string, description: string, conditions: string[], image: ?string, endsAt: string}>
     */
    public function coupons(): array
    {
        $list = [];
        foreach ($this->repo->publicCouponsRunning($this->now()) as $coupon) {
            $list[] = [
                'code'        => $coupon->code,
                'title'       => $coupon->valueLabel(),
                'description' => $coupon->description,
                'conditions'  => $this->couponConditions($coupon),
                'image'       => self::COUPON_IMAGES[$coupon->code] ?? null,
                'endsAt'      => $coupon->endsAt,
            ];
        }
        return $list;
    }

    /**
     * Chương trình tự áp dụng đang trong thời hạn. Các dòng cùng tên, cùng mức giảm, cùng danh mục được giảm
     * (ví dụ "mua mì cay" và "mua mì trộn" cùng giảm đồ uống) được gộp lại thành một chương trình.
     *
     * @return array<int, array{name: string, summary: string, window: ?string, isNow: bool, endsAt: string,
     *                          links: array<int, array{label: string, url: string}>, image: ?string}>
     */
    public function promotions(): array
    {
        $now    = $this->now();
        $time   = substr($now, 11, 8);
        $groups = [];
        foreach ($this->repo->promotionsRunning($now) as $row) {
            /** @var Promotion $p */
            $p   = $row['promotion'];
            $key = implode('|', [$p->name, $p->type, $p->discountPercent, $p->targetCategoryId, $p->dailyStart, $p->dailyEnd]);
            if (!isset($groups[$key])) {
                $groups[$key] = ['promotion' => $p, 'targetSlug' => $row['targetSlug'], 'triggers' => []];
            }
            if ($p->triggerCategoryName !== null && $row['triggerSlug'] !== null) {
                $groups[$key]['triggers'][$row['triggerSlug']] = $p->triggerCategoryName;
            }
        }

        $list = [];
        foreach ($groups as $group) {
            /** @var Promotion $p */
            $p      = $group['promotion'];
            $target = $p->targetCategoryName ?? 'món áp dụng';
            $links  = [];
            if ($p->type === 'buy_x_discount_y') {
                $summary = 'Giảm ' . $p->discountPercent . '% các món ' . $target . ' khi trong giỏ có món '
                    . implode(' hoặc ', $group['triggers']) . '.';
                foreach ($group['triggers'] as $slug => $name) {
                    $links[] = ['label' => 'Xem ' . $name, 'url' => '/san-pham/danh-muc/' . rawurlencode($slug)];
                }
            } else {
                $summary = 'Giảm ' . $p->discountPercent . '% các món ' . $target . '.';
            }
            $links[] = ['label' => 'Xem ' . $target, 'url' => '/san-pham/danh-muc/' . rawurlencode($group['targetSlug'])];

            $window = $p->hasDailyWindow() ? substr($p->dailyStart, 0, 5) . ' - ' . substr($p->dailyEnd, 0, 5) : null;
            $list[] = [
                'name'    => $p->name,
                'summary' => $summary,
                'window'  => $window,
                'isNow'   => $this->inDailyWindow($p, $time),
                'endsAt'  => $p->endsAt,
                'links'   => $links,
                'image'   => self::PROMOTION_IMAGES[$p->type . ':' . $group['targetSlug']] ?? null,
            ];
        }
        return $list;
    }

    /** @return string[] điều kiện áp dụng của mã, viết cho khách đọc */
    public function couponConditions(Coupon $coupon): array
    {
        $lines = [];
        if ($coupon->minOrder > 0) {
            $lines[] = 'Đơn hàng từ ' . money($coupon->minOrder);
        }
        if ($coupon->newCustomerOnly) {
            $lines[] = 'Chỉ dành cho khách chưa từng đặt hàng';
        }
        $lines[] = 'Mỗi tài khoản dùng tối đa ' . $coupon->perUserLimit . ' lần';
        if ($coupon->usageLimit !== null) {
            $lines[] = 'Còn ' . number_format(max(0, $coupon->usageLimit - $coupon->usedCount), 0, ',', '.') . ' lượt';
        }
        $lines[] = 'Hạn dùng đến ' . date('H:i d/m/Y', strtotime($coupon->endsAt));
        return $lines;
    }

    private function inDailyWindow(Promotion $p, string $time): bool
    {
        if (!$p->hasDailyWindow()) {
            return true;
        }
        $start = substr((string) $p->dailyStart, 0, 8);
        $end   = substr((string) $p->dailyEnd, 0, 8);
        if ($start === $end) {
            return true;
        }
        // Cùng quy tắc với PricingService: giờ kết thúc nhỏ hơn giờ bắt đầu nghĩa là qua nửa đêm, tính cả phút cuối
        return $start < $end ? ($time >= $start && $time <= $end) : ($time >= $start || $time <= $end);
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
