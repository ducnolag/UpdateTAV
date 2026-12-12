<?php
// Kiểm thử xem trước CSV bằng repository giả, không kết nối hay thay đổi CSDL.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use App\Core\ValidationException;
use App\Repositories\Catalog\PriceImportRepository;
use App\Services\Catalog\PriceImportService;
use App\Services\System\Settings;

class PriceImportTestRepository extends PriceImportRepository
{
    public array $last = [];

    public function pricesBySku(array $skus): array
    {
        return ['MC001' => ['id' => 1, 'sku' => 'MC001', 'name' => 'Món thử', 'price' => 20000, 'price_old' => null]];
    }

    public function insert(string $fileName, int $rowCount, int $changedCount, int $errorCount, string $rowsJson, ?int $createdBy, string $now): int
    {
        $this->last = ['rows' => json_decode($rowsJson, true), 'errors' => $errorCount, 'changed' => $changedCount];
        return 1;
    }
}

$cache = new ReflectionProperty(Settings::class, 'cache');
$cache->setAccessible(true);
$cache->setValue(null, ['price_import_max_kb' => '1024']);
$repo = new PriceImportTestRepository();
$service = new PriceImportService($repo);
$header = "Mã món,Tên món,Giá hiện tại,Giá mới\n";

$check = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$service->previewContent($header . "mc001,Món thử,20000,25000\n", 'test.csv', 1);
$check($repo->last['errors'] === 0 && $repo->last['changed'] === 1, 'Dòng hợp lệ phải được xem trước.');

$service->previewContent($header . "MC001,Món thử,20000,25000,không mong muốn\n", 'test.csv', 1);
$check($repo->last['errors'] === 1 && $repo->last['changed'] === 0, 'Cột thừa có dữ liệu phải báo lỗi.');

$service->previewContent($header . "MC001,Món thử,20000\n", 'test.csv', 1);
$check($repo->last['errors'] === 1, 'Dòng thiếu cột phải báo lỗi.');

$service->previewContent($header . "MC001,Món thử,20000,25000,\n", 'test.csv', 1);
$check($repo->last['errors'] === 0, 'Cột trống cuối dòng do Excel thêm phải được chấp nhận.');

$service->previewContent($header . "MC001,Món thử,20000,25000\nmc001,Món thử,20000,26000\n", 'test.csv', 1);
$check($repo->last['errors'] === 1, 'Mã trùng không phân biệt hoa thường phải báo lỗi.');

try {
    $service->previewContent("Sai tiêu đề\nMC001,Món thử,20000,25000\n", 'test.csv', 1);
    throw new RuntimeException('File sai tiêu đề phải bị từ chối.');
} catch (ValidationException $e) {
    $check(strpos($e->getMessage(), 'File không đúng mẫu. Sai tiêu đề cột') === 0
        && strpos($e->getMessage(), '"Mã món", "Tên món", "Giá hiện tại", "Giá mới"') !== false, 'Thông báo file sai phải giữ câu mẫu và nêu các cột cần có.');
}

$expectWrong = static function (string $content, string $reason) use ($service, $check): void {
    try {
        $service->previewContent($content, 'test.csv', 1);
        throw new RuntimeException('File sai phải bị từ chối: ' . $reason);
    } catch (ValidationException $e) {
        $check(strpos($e->getMessage(), 'File không đúng mẫu. ') === 0 && strpos($e->getMessage(), $reason) !== false,
            'Thiếu lý do "' . $reason . '": ' . $e->getMessage());
    }
};
$expectWrong($header, 'không có dòng dữ liệu');
$expectWrong("\xFF\xFEM\x00", 'UTF-8');
$expectWrong('', 'File rỗng');
$expectWrong(str_repeat('x', 1024 * 1024 + 1), 'quá dung lượng');

echo "Kiểm thử CSV thành công.\n";
