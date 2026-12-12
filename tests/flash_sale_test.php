<?php
// Kiểm thử tính giá và giới hạn flash sale bằng repository giả, không đặt đơn thật.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use App\Core\ValidationException;
use App\Models\CartLine;
use App\Repositories\Promotion\FlashSaleRepository;
use App\Services\Promotion\FlashSaleService;
use App\Services\Promotion\AdminFlashSaleService;

class FlashSaleTestRepository extends FlashSaleRepository
{
    public array $item;
    public int $bought = 0;
    public int $held = 0;
    public bool $running = true;
    public array $ended = [];

    public function runningItems(string $at): array { return $this->running ? [1 => $this->item] : []; }
    public function endedItems(array $productIds, string $since, string $now): array { return $this->ended; }
    public function boughtByUser(int $userId, array $itemIds): array { return [10 => $this->bought]; }
    public function lockItems(array $itemIds): array { return [10 => $this->item]; }
    public function hold(int $itemId, int $quantity): bool { $this->held += $quantity; return true; }
}

$repo = new FlashSaleTestRepository();
$repo->item = [
    'id' => 10, 'product_id' => 1, 'flash_price' => 15000, 'remaining' => 2, 'per_customer_limit' => 3,
    'starts_at' => '2020-01-01 00:00:00', 'ends_at' => '2099-01-01 00:00:00', 'sale_name' => 'Giờ vàng',
];
$service = new FlashSaleService($repo);
$line = static function (int $quantity): CartLine {
    $line = new CartLine();
    $line->productId = 1;
    $line->name = 'Món thử';
    $line->basePrice = 20000;
    $line->unitPrice = 23000; // gồm 3.000đ phụ thu
    $line->quantity = $quantity;
    return $line;
};
$check = static function (bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
};

$item = $line(1);
$service->applyToLines([$item], 1);
$check($item->unitPrice === 18000 && $item->flashItemId === 10, 'Giá flash phải giữ phụ thu lựa chọn.');
$check($service->hold([$item], 1) === [1 => 10] && $repo->held === 1, 'Phải giữ đúng một suất.');

FlashSaleService::resetCache();
$repo->bought = 3;
$item = $line(1);
$service->applyToLines([$item], 1);
$check($item->unitPrice === 23000 && $item->flashItemId === null && strpos($item->flashNote ?? '', 'đã mua đủ') !== false,
    'Khách đã mua đủ phải thấy giá thường và lý do.');

FlashSaleService::resetCache();
$repo->bought = 0;
$item = $line(3);
$service->applyToLines([$item], 1);
$check(strpos($item->flashNote ?? '', 'Chỉ còn 2 suất') !== false, 'Giỏ phải báo số suất còn lại.');
try {
    $service->hold([$item], 1);
    throw new RuntimeException('Không được giữ quá số suất còn lại.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'Chỉ còn 2 suất') !== false, 'Lỗi phải nêu số suất còn lại.');
}

$validate = new ReflectionMethod(AdminFlashSaleService::class, 'validate');
$validate->setAccessible(true);
$admin = new AdminFlashSaleService($repo);
try {
    $validate->invoke($admin, [
        'name' => 'Đợt thử', 'starts_at' => '2026-01-01 00:00:00', 'ends_at' => '2099-01-01 00:00:00',
        'items' => [
            ['product_id' => '1', 'flash_price' => '15000', 'quantity' => '2', 'limit' => ''],
            ['product_id' => '', 'flash_price' => '12000', 'quantity' => '', 'limit' => ''],
        ],
    ]);
    throw new RuntimeException('Không được âm thầm bỏ dòng đã nhập giá nhưng chưa chọn món.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'Dòng món thứ 2') !== false, 'Phải báo đúng dòng chưa chọn món.');
}

if (!function_exists('money')) {
    function money(int $amount): string { return number_format($amount, 0, ',', '.') . '₫'; }
}

// Đợt vẫn chạy nhưng hết suất: dòng tính giá thường kèm lý do; lúc đặt vẫn báo "vừa hết suất", không tự đổi giá
FlashSaleService::resetCache();
$repo->item['remaining'] = 0;
$item = $line(1);
$service->applyToLines([$item], 1);
$check($item->flashItemId === null && $item->unitPrice === 23000 && $item->flashNote === FlashSaleService::SOLD_OUT_NOTE,
    'Hết suất phải ghi chú dòng tính giá thường.');
try {
    $service->assertStillFlash([$item], [1 => 10]);
    throw new RuntimeException('Khách đã thấy giá flash mà hết suất thì phải bị báo khi đặt.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'vừa hết suất giá flash') !== false, 'Lỗi phải nêu món vừa hết suất.');
}
$repo->item['remaining'] = 2;

// Đã mua đủ giới hạn: lúc đặt không bị chặn
FlashSaleService::resetCache();
$repo->bought = 3;
$item = $line(1);
$service->applyToLines([$item], 1);
$service->assertStillFlash([$item], [1 => 10]);
$repo->bought = 0;

// Khách vãng lai đặt vượt giới hạn mỗi khách
FlashSaleService::resetCache();
$repo->item['remaining'] = 10;
$item = $line(4);
$service->applyToLines([$item], null);
$check($item->flashNote === 'Mỗi khách chỉ mua tối đa 3 suất giá flash; phần vượt sẽ bị từ chối khi đặt.', 'Khách vãng lai phải thấy giới hạn mỗi khách.');
$repo->item['remaining'] = 2;

// Đợt vừa kết thúc: dòng về giá thường kèm lý do; lúc đặt báo "vừa kết thúc"
FlashSaleService::resetCache();
$repo->running = false;
$repo->ended = [1 => ['flash_price' => 15000, 'sale_name' => 'Giờ vàng', 'ends_at' => '2026-01-01 00:00:00']];
$item = $line(1);
$service->applyToLines([$item], 1);
$check($item->flashItemId === null && $item->flashNote === FlashSaleService::ENDED_NOTE, 'Đợt vừa kết thúc phải ghi chú dòng.');
try {
    $service->assertStillFlash([$item], [1 => 10]);
    throw new RuntimeException('Đợt vừa kết thúc thì phải báo khi đặt.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'vừa kết thúc') !== false, 'Lỗi phải nêu giá flash vừa kết thúc.');
}
$repo->running = true;
$repo->ended = [];
FlashSaleService::resetCache();

// Chữ đếm ngược
$check(FlashSaleService::startCountdownText(4800) === 'bắt đầu sau 01:20:00', 'Sai chữ đếm ngược tới giờ bắt đầu.');
$check(FlashSaleService::countdownText(90061) === 'kết thúc sau 1 ngày 01:01:01', 'Sai chữ đếm ngược tới giờ kết thúc.');
$check(AdminFlashSaleService::timeLeftText(['state' => 'ended', 'starts_at' => '2020-01-01', 'ends_at' => '2020-01-02'], time()) === '',
    'Đợt đã kết thúc không có chữ đếm ngược.');

// Sửa đợt chưa bắt đầu với giờ kết thúc trước giờ bắt đầu: gợi ý xoá hoặc dời giờ bắt đầu
class FlashSaleUpcomingRepository extends FlashSaleTestRepository
{
    public function findSale(int $id, bool $forUpdate = false): ?array
    {
        return ['id' => $id, 'name' => 'Đợt sau', 'starts_at' => '2099-01-01 00:00:00', 'ends_at' => '2099-01-02 00:00:00'];
    }
}
try {
    (new AdminFlashSaleService(new FlashSaleUpcomingRepository()))->update(5, [
        'name' => 'Đợt sau', 'starts_at' => '2099-01-01 10:00', 'ends_at' => '2099-01-01 09:00',
        'items' => [['product_id' => '1', 'flash_price' => '15000', 'quantity' => '2', 'limit' => '']],
    ]);
    throw new RuntimeException('Giờ kết thúc trước giờ bắt đầu phải bị chặn.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'Giờ kết thúc phải sau giờ bắt đầu.') === 0 && strpos($e->getMessage(), 'Xoá') !== false,
        'Đợt chưa bắt đầu phải được gợi ý xoá đợt hoặc dời giờ bắt đầu.');
}

echo "Kiểm thử flash sale thành công.\n";
