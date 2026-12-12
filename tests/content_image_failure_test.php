<?php
// Kiểm thử dọn ảnh vừa tải khi lưu banner / bài viết thất bại; không ghi hoặc xoá ảnh thật.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) === 0) {
        $file = dirname(__DIR__) . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) { require $file; }
    }
});

use App\Models\Banner;
use App\Repositories\Promotion\BannerRepository;
use App\Repositories\Support\PostRepository;
use App\Services\Promotion\BannerService;
use App\Services\Shared\ImageStorage;
use App\Services\Support\AdminPostService;

class FailureTestImages extends ImageStorage
{
    public array $deleted = [];
    public function store(array $file, string $folder, array $rules = []): array { return ['url' => '/uploads/new.jpg', 'public_id' => 'new-id']; }
    public function delete(?string $url, ?string $publicId = null): void { $this->deleted[] = [$url, $publicId]; }
}
class FailureTestBannerRepository extends BannerRepository
{
    public function insert(array $data): int { throw new RuntimeException('insert failed'); }
    public function update(int $id, array $data): void { throw new RuntimeException('update failed'); }
    public function find(int $id): ?Banner
    {
        return Banner::fromRow(['id' => 1, 'type' => 'slide', 'image_url' => '/uploads/old.jpg', 'sort_order' => 0, 'is_active' => 1]);
    }
}
class FailureTestPostRepository extends PostRepository
{
    public function slugExists(string $slug, ?int $exceptId = null): bool { return false; }
    public function insert(array $data): int { throw new RuntimeException('insert failed'); }
}

$images = new FailureTestImages();
$upload = ['error' => UPLOAD_ERR_OK];
$banner = new BannerService(new FailureTestBannerRepository(), $images);
$input = ['type' => 'slide', 'title' => 'Tin mới', 'link' => '/tin-tuc', 'sort_order' => '0', 'is_active' => '1'];
$expectFailure = static function (callable $work, string $expected): void {
    try { $work(); } catch (RuntimeException $e) {
        if ($e->getMessage() === $expected) { return; }
        throw $e;
    }
    throw new RuntimeException('Phải chuyển lỗi lưu dữ liệu về nơi gọi.');
};
$expectFailure(static fn () => $banner->create($input, $upload), 'insert failed');
$expectFailure(static fn () => $banner->update(1, $input, $upload), 'update failed');
$expectFailure(static fn () => $banner->update(1, $input, null), 'update failed');

$post = new AdminPostService(new FailureTestPostRepository(), $images);
$postInput = ['title' => 'Bài viết thử', 'category' => 'Tin tức', 'excerpt' => '', 'content' => 'Nội dung bài viết thử.', 'slug' => 'bai-viet-thu'];
$expectFailure(static fn () => $post->create($postInput, $upload), 'insert failed');
if ($images->deleted !== array_fill(0, 3, ['/uploads/new.jpg', 'new-id'])) {
    throw new RuntimeException('Chỉ được dọn ảnh vừa tải khi lưu thất bại; không xoá ảnh cũ.');
}
echo "Kiểm thử ảnh khi lưu thất bại thành công.\n";
