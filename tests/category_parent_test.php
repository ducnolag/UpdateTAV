<?php
// Kiểm thử lựa chọn danh mục cha bằng repository giả, không sửa dữ liệu thật.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) { require $file; }
    }
});

use App\Core\ValidationException;
use App\Models\Category;
use App\Repositories\Catalog\AdminCategoryRepository;
use App\Services\Catalog\AdminCategoryService;

class CategoryParentTestRepository extends AdminCategoryRepository
{
    public array $categories = [];
    public function all(): array { return $this->categories; }
}

$repo = new CategoryParentTestRepository();
for ($id = 1; $id <= 55; $id++) {
    $repo->categories[] = Category::fromRow(['id' => $id, 'name' => 'Danh mục', 'slug' => 'danh-muc-' . $id, 'parent_id' => $id === 1 ? null : $id - 1]);
}
$service = new AdminCategoryService($repo);
$tree = $service->tree();
if (count($tree) !== 55 || $tree[54]['depth'] !== 54) {
    throw new RuntimeException('Cây danh mục sâu phải hiển thị đủ các cấp.');
}
$checkParent = new ReflectionMethod(AdminCategoryService::class, 'assertValidParent');
$checkParent->setAccessible(true);
$expectRejected = static function (callable $work): void {
    try {
        $work();
        throw new RuntimeException('Danh mục cha không hợp lệ cần bị từ chối.');
    } catch (ValidationException $e) {
        if (strpos($e->getMessage(), 'Không thể chọn danh mục cha') === false) { throw $e; }
    }
};

$checkParent->invoke($service, 1, $repo->categories[54]); // Chọn tổ tiên là hợp lệ.
$expectRejected(static fn () => $checkParent->invoke($service, 55, $repo->categories[0])); // Con cháu cách hơn 50 cấp.
$repo->categories[0]->parentId = 55; // Dữ liệu cũ có vòng, không được gắn danh mục mới vào vòng đó.
$expectRejected(static fn () => $checkParent->invoke($service, 55, null));
echo "Kiểm thử danh mục cha thành công.\n";
