<?php
// Kiểm thử thứ tự ưu đãi và khung giờ bằng dữ liệu giả, không đặt đơn hay dùng CSDL.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) { require $file; }
    }
});
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/helpers.php';

use App\Models\CartLine;
use App\Models\Coupon;
use App\Models\MembershipTier;
use App\Models\Promotion;
use App\Repositories\Promotion\PricingRepository;
use App\Services\Promotion\PricingService;

class PromotionPricingTestRepository extends PricingRepository
{
    public array $promotions = [];
    public ?Coupon $coupon = null;
    public bool $owns = false;
    public bool $usedWallet = false;
    public function findCouponByCode(string $code): ?Coupon { return $this->coupon !== null && $this->coupon->code === $code ? $this->coupon : null; }
    public function userOwnsUnusedCoupon(int $userId, int $couponId): bool { return $this->owns; }
    public function userUsedWalletCoupon(int $userId, int $couponId): bool { return $this->usedWallet; }
    public function couponUsageCountOfUser(int $couponId, int $userId): int { return 0; }
    public function userHasActiveOrder(int $userId): bool { return false; }
    public function promotionsActiveAt(string $now): array { return $this->promotions; }
    public function categoryIdsOfProducts(array $productIds): array { return [1 => [10], 2 => [20]]; }
    public function tierOfUser(int $userId): ?MembershipTier
    {
        return MembershipTier::fromRow(['id' => 1, 'name' => 'Bạc', 'min_spent' => 0, 'discount_percent' => 10]);
    }
}

$promo = static function (int $percent, ?string $start = null, ?string $end = null): Promotion {
    return Promotion::fromRow([
        'id' => $percent, 'name' => 'Ưu đãi ' . $percent, 'type' => 'category_discount', 'discount_percent' => $percent,
        'target_category_id' => 10, 'daily_start' => $start, 'daily_end' => $end,
        'starts_at' => '2020-01-01 00:00:00', 'ends_at' => '2099-01-01 00:00:00', 'is_active' => 1,
        'target_category_name' => 'Món thử',
    ]);
};
$line = static function (int $id, int $price, bool $flash): CartLine {
    $line = new CartLine();
    $line->productId = $id;
    $line->unitPrice = $price;
    $line->flashItemId = $flash ? 99 : null;
    return $line;
};
$check = static function (bool $ok, string $message): void { if (!$ok) { throw new RuntimeException($message); } };
$repo = new PromotionPricingTestRepository();
$repo->promotions = [$promo(10), $promo(20, '22:30:00', '02:30:00')];
$service = new PricingService($repo);
$lines = [$line(1, 100000, false), $line(2, 50000, true)];

$night = $service->quote($lines, 1, 'pickup', null, null, new DateTimeImmutable('2026-12-11 23:00:00'));
$check($night->autoPromotionDiscount === 20000, 'Ban đêm phải chọn chương trình giảm cao nhất.');
$check($night->tierDiscount === 8000, 'Ưu đãi hạng phải tính sau khuyến mãi và không tính dòng flash.');

$day = $service->quote($lines, 1, 'pickup', null, null, new DateTimeImmutable('2026-12-11 12:00:00'));
$check($day->autoPromotionDiscount === 10000 && $day->tierDiscount === 9000, 'Ngoài khung giờ chỉ áp chương trình đang hợp lệ.');

// Lý do mã không dùng được (UC-6.2 bước 4): không đọc cấu hình từ CSDL, dùng độ dài mặc định
$cache = new ReflectionProperty(App\Services\System\Settings::class, 'cache');
$cache->setAccessible(true);
$cache->setValue(null, []);
$repo->promotions = [];
$repo->coupon = Coupon::fromRow([
    'id' => 5, 'code' => 'DOIDIEM', 'type' => 'fixed', 'value' => 10000, 'min_order' => 200000,
    'per_user_limit' => 1, 'used_count' => 0, 'new_customer_only' => 0, 'points_cost' => 50,
    'starts_at' => '2020-01-01 00:00:00', 'ends_at' => '2099-01-01 00:00:00', 'is_active' => 1,
]);
$at = new DateTimeImmutable('2026-12-11 12:00:00');
$msg = $service->quote($lines, 1, 'pickup', null, 'doidiem', $at)->couponError;
$check(strpos($msg, 'chưa có mã này trong ví') !== false && strpos($msg, '/tai-khoan/diem') !== false && strpos($msg, '50 điểm') !== false,
    'Mã đổi điểm chưa có trong ví phải chỉ chỗ đổi và số điểm.');
$repo->usedWallet = true;
$msg = $service->quote($lines, 1, 'pickup', null, 'DOIDIEM', $at)->couponError;
$check(strpos($msg, 'đã dùng mã DOIDIEM') !== false, 'Mã đổi điểm đã dùng phải báo khác với chưa có.');
$repo->owns = true;
$msg = $service->quote($lines, 1, 'pickup', null, 'DOIDIEM', $at)->couponError;
$check(strpos($msg, 'Mua thêm 110.000₫') !== false, 'Thiếu đơn tối thiểu phải báo số tiền cần mua thêm.');
$repo->coupon->endsAt = '2026-12-01 23:59:59';
$msg = $service->quote($lines, 1, 'pickup', null, 'DOIDIEM', $at)->couponError;
$check(strpos($msg, 'hết hạn lúc 23:59 01/12/2026') !== false, 'Mã hết hạn phải ghi ngày hết hạn.');
$msg = $service->quote($lines, 1, 'pickup', null, 'AB', $at)->couponError;
$check(strpos($msg, 'không tồn tại') !== false && strpos($msg, '3-30 ký tự') !== false, 'Mã quá ngắn phải nêu quy tắc độ dài.');
$msg = $service->quote($lines, 1, 'pickup', null, 'MA-GIAM', $at)->couponError;
$check(strpos($msg, 'không hợp lệ') !== false, 'Mã có ký tự lạ phải báo không hợp lệ.');
echo "Kiểm thử tính khuyến mãi thành công.\n";
