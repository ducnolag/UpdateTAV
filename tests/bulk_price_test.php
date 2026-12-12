<?php
// Kiểm thử phát hiện giá cũ bị sửa sau khi xem trước, không cần CSDL.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) { require $file; }
    }
});

require dirname(__DIR__) . '/app/helpers.php';
// Nhật ký thao tác giả: kiểm thử không được ghi vào CSDL thật.
eval('namespace App\\Services\\System; class ActivityLog { public static array $entries = []; '
    . 'public static function record(string $action, ?string $entity = null, ?int $entityId = null, ?string $detail = null): void '
    . '{ self::$entries[] = $detail; } }');

use App\Core\ValidationException;
use App\Repositories\Catalog\AdminProductRepository;
use App\Services\Catalog\AdminPriceService;

class BulkPriceTestRepository extends AdminProductRepository
{
    public int $oldPrice = 22000;
    public bool $updated = false;
    public array $extra = [];
    public array $written = [];

    public function pricesInCategory(?int $categoryId, bool $lock): array
    {
        return array_merge(
            [['id' => 1, 'sku' => 'MC001', 'name' => 'Món thử', 'category_name' => 'Thực đơn', 'price' => 20000, 'price_old' => $this->oldPrice]],
            $this->extra
        );
    }
    public function transaction(callable $work) { return $work(); }
    public function updatePrice(int $id, int $price, ?int $priceOld): void { $this->updated = true; $this->written[$id] = $price; }
}

$repo = new BulkPriceTestRepository();
$service = new AdminPriceService($repo);
$input = ['category_id' => '', 'mode' => 'fixed', 'direction' => 'up', 'amount' => '5000', 'rounding' => '0'];
$preview = $service->preview($input);
// Cả hai giá gạch ngang 22.000 và 23.000 đều sẽ bị xoá vì thấp hơn giá bán mới 25.000.
// Tuy nhiên, thay đổi này vẫn phải làm bản xem trước hết hiệu lực.
$repo->oldPrice = 23000;
try {
    $service->apply($input, $preview['token']);
    throw new RuntimeException('Không được áp dụng khi giá gạch ngang đã thay đổi.');
} catch (ValidationException $e) {
    if (strpos($e->getMessage(), 'đã thay đổi sau khi xem trước') === false || $repo->updated) {
        throw new RuntimeException('Phải báo xem lại và không cập nhật giá.');
    }
}

// Chọn tay: chỉ món còn tích được đổi giá; món chưa chọn đổi giá sau lúc xem không làm hỏng lần áp dụng.
$repo = new BulkPriceTestRepository();
$repo->extra = [['id' => 2, 'sku' => 'MC002', 'name' => 'Món hai', 'category_name' => 'Thực đơn', 'price' => 30000, 'price_old' => null]];
$service = new AdminPriceService($repo);
$preview = $service->preview($input);
if ($preview['changed'] !== 2 || $preview['droppedPriceOld'] !== 1 || $preview['rows'][0]['sku'] !== 'MC001') {
    throw new RuntimeException('Bảng xem trước phải đếm đúng món đổi giá, món bỏ giá gạch ngang và có mã món.');
}
$pick2 = $preview['rows'][1]['pick'];
$repo->oldPrice = 23000; // món 1 (không chọn) đổi giá gạch ngang sau lúc xem trước
if ($service->apply($input, $preview['token'], [$pick2]) !== 1 || array_keys($repo->written) !== [2] || $repo->written[2] !== 35000) {
    throw new RuntimeException('Chỉ món đã chọn được đổi giá.');
}
try {
    $service->apply($input, $preview['token'], []);
    throw new RuntimeException('Không chọn món nào phải bị từ chối.');
} catch (ValidationException $e) {
    if (strpos($e->getMessage(), 'Chưa chọn món nào') === false) { throw $e; }
}

// Món ra giá ≤ 0: vẫn có bảng xem trước, dòng đó mang lý do; áp dụng bị từ chối.
$repo = new BulkPriceTestRepository();
$repo->extra = [['id' => 3, 'sku' => null, 'name' => 'Trà đá', 'category_name' => 'Nước', 'price' => 3000, 'price_old' => null]];
$service = new AdminPriceService($repo);
$down = ['category_id' => '', 'mode' => 'fixed', 'direction' => 'down', 'amount' => '5000', 'rounding' => '0'];
$preview = $service->preview($down);
if ($preview['invalid'] !== 1 || $preview['rows'][1]['error'] === null || $preview['rows'][1]['changed']) {
    throw new RuntimeException('Dòng ra giá ≤ 0 phải được đánh dấu lỗi trong bảng xem trước.');
}
try {
    $service->apply($down, $preview['token'], [$preview['rows'][0]['pick']]);
    throw new RuntimeException('Có món ra giá ≤ 0 thì không được áp dụng.');
} catch (ValidationException $e) {
    if (strpos($e->getMessage(), 'Không thể áp dụng') === false || $repo->updated) { throw $e; }
}
echo "Kiểm thử xem trước giá hàng loạt thành công.\n";
