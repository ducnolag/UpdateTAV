<?php
namespace App\Services\Promotion;

use App\Models\Coupon;
use App\Models\Promotion;
use App\Repositories\Promotion\OfferRepository;
use App\Repositories\Promotion\OfferImageRepository;

/**
 * Ưu đãi đang chạy, diễn đạt cho khách đọc: dùng ở trang Khuyến mãi và trợ lý trả lời tự động.
 * Chỉ đọc từ CSDL (bảng coupons, promotions) nên luôn khớp với cách tính tiền lúc đặt hàng.
 */
class OfferService
{
    private OfferRepository $repo;
    private ?OfferImageRepository $imageRepo = null;
    private ?array $images = null;
    private ?array $displayGroups = null;

    private function displayOffers(string $type, array $offers): array
    {
        $this->displayGroups ??= $this->imageRepo()->displayGroups();
        $groups = $this->displayGroups[$type] ?? [];
        $visible = array_fill_keys(array_map(static fn (array $offer): int => (int) $offer['id'], $offers), true);
        return array_values(array_filter($offers, static function (array $offer) use ($groups, $visible): bool {
            $id = (int) $offer['id'];
            $root = $groups[$id] ?? $id;
            return $id === $root || !isset($visible[$root]);
        }));
    }

    private function image(string $type, int $id): ?string
    {
        $this->images ??= $this->imageRepo()->all();
        return $this->images[$type][$id] ?? null;
    }

    /** @param OfferImageRepository|null $imageRepo ảnh và nhóm hiển thị ưu đãi; truyền bản giả khi kiểm thử không có CSDL */
    public function __construct(?OfferRepository $repo = null, ?OfferImageRepository $imageRepo = null)
    {
        $this->repo      = $repo ?? new OfferRepository();
        $this->imageRepo = $imageRepo;
    }

    private function imageRepo(): OfferImageRepository
    {
        return $this->imageRepo ??= new OfferImageRepository();
    }

    /**
     * Mã giảm giá công khai đang dùng được.
     *
     * @return array<int, array{code: string, title: string, description: string, conditions: string[], image: ?string, endsAt: string}>
     */
    public function coupons(bool $groupForDisplay = false): array
    {
        $list = [];
        foreach ($this->repo->publicCouponsRunning($this->now()) as $coupon) {
            $list[] = [
                'id'          => $coupon->id,
                'code'        => $coupon->code,
                'title'       => $coupon->valueLabel(),
                'description' => $coupon->description,
                'conditions'  => $this->couponConditions($coupon),
                'image'       => $this->image('coupon', $coupon->id) ?? OfferImageService::defaultUrl('coupon', $coupon->code),
                'endsAt'      => $coupon->endsAt,
            ];
        }
        if (!$groupForDisplay) return $list;
        $this->displayGroups ??= $this->imageRepo()->displayGroups();
        $groups = $this->displayGroups['coupon'] ?? [];
        $byId = [];
        foreach ($list as $coupon) $byId[$coupon['id']] = $coupon;
        $result = [];
        foreach ($list as $coupon) {
            $id = $coupon['id'];
            $root = $groups[$id] ?? $id;
            if ($root !== $id && isset($byId[$root])) continue;
            $coupon['members'] = [$coupon];
            if ($root === $id) {
                foreach ($list as $other) {
                    if ($other['id'] !== $id && ($groups[$other['id']] ?? null) === $id) $coupon['members'][] = $other;
                }
            }
            $result[] = $coupon;
        }
        return $result;
    }

    /**
     * Chương trình tự áp dụng đang trong thời hạn. Mỗi chương trình có thẻ và ảnh riêng.
     *
     * @return array<int, array{name: string, summary: string, window: ?string, isNow: bool, endsAt: string,
     *                          links: array<int, array{label: string, url: string}>, image: ?string}>
     */
    public function promotions(bool $groupForDisplay = false): array
    {
        $now    = $this->now();
        $time   = substr($now, 11, 8);
        $groups = [];
        foreach ($this->repo->promotionsRunning($now) as $row) {
            /** @var Promotion $p */
            $p   = $row['promotion'];
            $key = (string) $p->id;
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
                'id'      => $p->id,
                'name'    => $p->name,
                'summary' => $summary,
                'window'  => $window,
                'isNow'   => $this->inDailyWindow($p, $time),
                'endsAt'  => $p->endsAt,
                'links'   => $links,
                'image'   => $this->image('promotion', $p->id) ?? OfferImageService::defaultUrl('promotion', $p->type . ':' . $group['targetSlug']),
            ];
        }
        if (!$groupForDisplay) return $list;
        $this->displayGroups ??= $this->imageRepo()->displayGroups();
        $displayGroups = $this->displayGroups['promotion'] ?? [];
        $byId = [];
        foreach ($list as $promotion) $byId[$promotion['id']] = $promotion;
        $result = [];
        foreach ($list as $promotion) {
            $id = $promotion['id'];
            $root = $displayGroups[$id] ?? $id;
            if ($root !== $id && isset($byId[$root])) continue;
            $promotion['members'] = [$promotion];
            if ($root === $id) {
                foreach ($list as $other) {
                    if ($other['id'] !== $id && ($displayGroups[$other['id']] ?? null) === $id) $promotion['members'][] = $other;
                }
            }
            $result[] = $promotion;
        }
        return $result;
    }

    /**
     * Đợt flash sale đang chạy và sắp chạy, gom theo đợt, cho trang Khuyến mãi (UC-6.6 bước 3, UC-6.4 bước 3).
     * Món đang chạy chỉ liệt kê khi giá flash còn thấp hơn giá thường; món hết suất vẫn hiện kèm chữ "Hết suất".
     * Đọc lỗi thì trả rỗng: trang Khuyến mãi không được hỏng vì phần flash sale.
     *
     * @return array{running: array<int, array>, upcoming: array<int, array>} mỗi đợt: id, name, starts_at, ends_at,
     *         starts_ts, ends_ts, items (name, url, image, price, regular_price, percent, remaining, limit)
     */
    public function flashSales(?FlashSaleService $flash = null): array
    {
        $flash = $flash ?? new FlashSaleService();
        try {
            return [
                'running'  => $this->displayOffers('flash', $this->groupFlash($flash->runningList(), true)),
                'upcoming' => $this->displayOffers('flash', $this->groupFlash($flash->upcoming(), false)),
            ];
        } catch (\Throwable $e) {
            error_log('[flash-sale] Không đọc được đợt cho trang Khuyến mãi: ' . $e->getMessage());
            return ['running' => [], 'upcoming' => []];
        }
    }

    /** @param array<int, array> $items món của đợt kèm thông tin món (FlashSaleRepository::itemsWithProduct()) */
    private function groupFlash(array $items, bool $running): array
    {
        $sales = [];
        foreach ($items as $item) {
            $regular = (int) $item['product_price'];
            $price   = (int) $item['flash_price'];
            if ($price <= 0 || $price >= $regular) {
                continue;       // giá thường đã hạ thấp hơn giá flash: món bán giá thường, không quảng cáo
            }
            $id = (int) $item['flash_sale_id'];
            if (!isset($sales[$id])) {
                $sales[$id] = [
                    'id'        => $id,
                    'name'      => (string) $item['sale_name'],
                    'image'     => $this->image('flash', $id),
                    'starts_at' => (string) $item['starts_at'],
                    'ends_at'   => (string) $item['ends_at'],
                    'starts_ts' => (int) strtotime((string) $item['starts_at']),
                    'ends_ts'   => (int) strtotime((string) $item['ends_at']),
                    'items'     => [],
                ];
            }
            $sales[$id]['items'][] = [
                'name'          => (string) $item['product_name'],
                'url'           => '/san-pham/' . rawurlencode((string) $item['product_slug']),
                'image'         => $item['product_image'] ?? null,
                'price'         => $price,
                'regular_price' => $regular,
                'percent'       => (int) floor(($regular - $price) * 100 / $regular),
                'remaining'     => $running ? (int) $item['remaining'] : (int) $item['quantity'],
                'limit'         => $item['per_customer_limit'],
            ];
        }
        return array_values($sales);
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
