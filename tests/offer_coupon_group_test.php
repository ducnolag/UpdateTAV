<?php
// Gộp mã để trình bày không làm mất mã hoặc điều kiện, và không ảnh hưởng nơi khác dùng danh sách mã.
define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) require $file;
    }
});
function money(int $value): string { return number_format($value, 0, ',', '.') . 'đ'; }

class CouponGroupRepository extends \App\Repositories\Promotion\OfferRepository
{
    public function publicCouponsRunning(string $now): array
    {
        return array_map(static function (array $data): \App\Models\Coupon {
            return \App\Models\Coupon::fromRow($data + [
                'description' => '', 'type' => 'percent', 'value' => 10, 'min_order' => 0,
                'per_user_limit' => 1, 'used_count' => 0, 'new_customer_only' => 0,
                'starts_at' => '2026-01-01 00:00:00', 'ends_at' => '2029-01-01 23:59:59', 'is_active' => 1,
            ]);
        }, [['id' => 1, 'code' => 'MA1'], ['id' => 2, 'code' => 'MA2', 'min_order' => 50000]]);
    }

    public function promotionsRunning(string $now): array
    {
        $list = [];
        foreach ([1 => 'Mì', 2 => 'Trà'] as $id => $name) {
            $promotion = \App\Models\Promotion::fromRow([
                'id' => $id, 'name' => 'Ưu đãi', 'type' => 'category_discount', 'discount_percent' => $id * 10,
                'target_category_id' => $id, 'target_category_name' => $name,
                'starts_at' => '2026-01-01 00:00:00', 'ends_at' => '2029-01-01 23:59:59', 'is_active' => 1,
            ]);
            $list[] = ['promotion' => $promotion, 'targetSlug' => 'danh-muc-' . $id, 'triggerSlug' => null];
        }
        return $list;
    }
}

$service = new \App\Services\Promotion\OfferService(new CouponGroupRepository());
$groups = new ReflectionProperty($service, 'displayGroups');
$groups->setValue($service, ['coupon' => [1 => 1, 2 => 1]]);
$images = new ReflectionProperty($service, 'images');
$images->setValue($service, []);
$cards = $service->coupons(true);
if (count($cards) !== 1 || array_column($cards[0]['members'], 'code') !== ['MA1', 'MA2'] || strpos(implode(' ', $cards[0]['members'][1]['conditions']), '50.000') === false) {
    throw new RuntimeException('Nhóm mã không giữ đủ mã và điều kiện riêng.');
}
if (count($service->coupons()) !== 2) throw new RuntimeException('Danh sách mã dùng ngoài trang giới thiệu bị gộp.');
$groups->setValue($service, ['coupon' => [1 => 3, 2 => 3]]);
if (count($service->coupons(true)) !== 2) throw new RuntimeException('Mã bị ẩn khi mã gốc không hiển thị.');
$groups->setValue($service, ['promotion' => [1 => 1, 2 => 1]]);
$cards = $service->promotions(true);
if (count($cards) !== 1 || count($cards[0]['members']) !== 2 || strpos($cards[0]['members'][1]['summary'], '20%') === false || $cards[0]['members'][1]['links'][0]['url'] !== '/san-pham/danh-muc/danh-muc-2') {
    throw new RuntimeException('Nhóm khuyến mãi không giữ nội dung và đường dẫn riêng.');
}
if (count($service->promotions()) !== 2) throw new RuntimeException('Danh sách khuyến mãi dùng ngoài trang giới thiệu bị gộp.');
$groups->setValue($service, ['promotion' => [1 => 3, 2 => 3]]);
if (count($service->promotions(true)) !== 2) throw new RuntimeException('Khuyến mãi bị ẩn khi mục gốc không hiển thị.');
echo "Kiểm thử nhóm mã giảm giá và khuyến mãi thành công.\n";
