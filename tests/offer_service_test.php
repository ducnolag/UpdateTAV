<?php
// Kiểm thử gộp ưu đãi hiển thị bằng repository giả, không dùng CSDL.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use App\Models\Promotion;
use App\Repositories\Promotion\OfferImageRepository;
use App\Repositories\Promotion\OfferRepository;
use App\Services\Promotion\OfferService;

class OfferTestRepository extends OfferRepository
{
    public array $rows = [];

    public function promotionsRunning(string $now): array
    {
        return $this->rows;
    }
}

$promotion = static function (string $end, string $trigger, int $id = 1): Promotion {
    return Promotion::fromRow([
        'id' => $id, 'name' => 'Mua món giảm nước', 'type' => 'buy_x_discount_y', 'discount_percent' => 10,
        'target_category_id' => 2, 'trigger_category_id' => 3, 'starts_at' => '2026-01-01 00:00:00',
        'ends_at' => $end, 'is_active' => 1, 'target_category_name' => 'Nước', 'trigger_category_name' => $trigger,
    ]);
};
$row = static fn (Promotion $p, string $slug): array => ['promotion' => $p, 'targetSlug' => 'nuoc', 'triggerSlug' => $slug];
$repo = new OfferTestRepository();
// Ảnh và nhóm hiển thị ưu đãi: bản giả, không đọc CSDL
$images = new class extends OfferImageRepository {
    public function all(): array { return []; }
    public function displayGroups(): array { return []; }
};
$service = new OfferService($repo, $images);
$repo->rows = [
    $row($promotion('2027-01-01 00:00:00', 'Mì cay', 1), 'mi-cay'),
    $row($promotion('2027-01-01 00:00:00', 'Mì trộn', 1), 'mi-tron'),
    $row($promotion('2027-02-01 00:00:00', 'Ăn vặt', 2), 'an-vat'),
];
$offers = $service->promotions();
if (count($offers) !== 2 || count($offers[0]['links']) !== 3 || $offers[0]['endsAt'] !== '2027-01-01 00:00:00'
    || $offers[1]['endsAt'] !== '2027-02-01 00:00:00') {
    throw new RuntimeException('Mỗi chương trình một thẻ: các dòng cùng chương trình gộp danh mục mua kèm, chương trình khác hiển thị riêng.');
}
// Flash sale ở trang Khuyến mãi: gom theo đợt, bỏ món có giá flash không thấp hơn giá thường
class OfferFlashTestService extends \App\Services\Promotion\FlashSaleService
{
    public function __construct() {}
    public function runningList(): array
    {
        $base = ['flash_sale_id' => 7, 'sale_name' => 'Giờ vàng', 'starts_at' => '2026-01-01 10:00:00', 'ends_at' => '2099-01-01 12:00:00',
                 'quantity' => 10, 'remaining' => 4, 'per_customer_limit' => 2, 'product_slug' => 'mi-cay', 'product_image' => null];
        return [
            $base + ['product_name' => 'Mì cay', 'flash_price' => 25000, 'product_price' => 35000],
            $base + ['product_name' => 'Mì đắt hơn', 'flash_price' => 40000, 'product_price' => 35000],
        ];
    }
    public function upcoming(): array
    {
        return [[
            'flash_sale_id' => 8, 'sale_name' => 'Tối nay', 'starts_at' => '2099-01-01 18:00:00', 'ends_at' => '2099-01-01 20:00:00',
            'quantity' => 30, 'remaining' => 30, 'per_customer_limit' => null, 'product_slug' => 'tra-sua', 'product_image' => null,
            'product_name' => 'Trà sữa', 'flash_price' => 15000, 'product_price' => 20000,
        ]];
    }
}
$flash = $service->flashSales(new OfferFlashTestService());
if (count($flash['running']) !== 1 || count($flash['running'][0]['items']) !== 1
    || $flash['running'][0]['items'][0]['percent'] !== 28 || $flash['running'][0]['items'][0]['remaining'] !== 4
    || $flash['running'][0]['items'][0]['url'] !== '/san-pham/mi-cay'
    || count($flash['upcoming']) !== 1 || $flash['upcoming'][0]['items'][0]['remaining'] !== 30) {
    throw new RuntimeException('Trang Khuyến mãi phải liệt kê đúng đợt flash đang chạy và sắp chạy.');
}

echo "Kiểm thử hiển thị ưu đãi thành công.\n";
