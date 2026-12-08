<?php
// Đưa ảnh nội dung đang nằm trong public/uploads/ lên Cloudinary khi triển khai lên máy chủ thật.
//
// Quét mọi ảnh còn là đường dẫn cục bộ "/uploads/...": products.image_url, categories.image_url, banners.image_url,
// posts.thumbnail_url và cấu hình payment_qr_image (ảnh mã QR nhận tiền). Mỗi file chỉ tải lên một lần dù nhiều dòng dùng chung.
// Thành công thì ghi secure_url vào cột ảnh (và products.image_public_id). File trong public/uploads/ được giữ nguyên.
//
//   php bin/media-cloudinary.php            -> chạy thử (mặc định): chỉ in ra những gì sẽ làm, không tải, không ghi CSDL
//   php bin/media-cloudinary.php --apply    -> tải lên và cập nhật CSDL (cần CLOUDINARY_* trong .env)
//
// Chưa khai CLOUDINARY_CLOUD_NAME / CLOUDINARY_API_KEY / CLOUDINARY_API_SECRET thì chỉ in kế hoạch và thoát mã 0.
// Ảnh chèn trong nội dung bài viết (posts.content) không được xử lý - sửa tay nếu có.

if (PHP_SAPI !== 'cli') {
    exit("Chỉ chạy bằng dòng lệnh.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Repositories\Shared\MediaRepository;
use App\Services\Shared\ImageStorage;
use App\Services\System\Settings;

$apply      = in_array('--apply', array_slice($argv, 1), true);
$storage    = new ImageStorage();
$configured = $storage->driver() === 'cloudinary';
$repo       = new MediaRepository();
$publicDir  = BASE_PATH . '/public';

// ----- Lập kế hoạch: mọi ảnh cục bộ cần chuyển -----
$plan = [];     // mỗi phần tử: target, id, url, folder
foreach (MediaRepository::TARGETS as $target => [, , , $folder]) {
    foreach ($repo->localImages($target) as $row) {
        $plan[] = ['target' => $target, 'id' => (int) $row['id'], 'url' => (string) $row['url'], 'folder' => $folder];
    }
}
$qr = Settings::get('payment_qr_image');
if (strncmp($qr, '/uploads/', 9) === 0) {
    $plan[] = ['target' => 'settings', 'id' => 0, 'url' => $qr, 'folder' => 'payment'];
}

// Đường dẫn /uploads/... -> file thật; chặn ".." để không đọc ra ngoài public/uploads
$fileOf = static function (string $url) use ($publicDir): ?string {
    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || strpos($path, '..') !== false || strncmp($path, '/uploads/', 9) !== 0) {
        return null;
    }
    $file = $publicDir . rawurldecode($path);
    return is_file($file) ? $file : null;
};

$mode = !$configured ? 'CHƯA CẤU HÌNH CLOUDINARY - chỉ in kế hoạch' : ($apply ? 'THỰC HIỆN (--apply)' : 'CHẠY THỬ (thêm --apply để thực hiện)');
echo "Chuyển ảnh /uploads/ sang Cloudinary - $mode\n";
echo str_repeat('-', 72) . "\n";

$missing = 0;
$files   = [];
foreach ($plan as $item) {
    $file = $fileOf($item['url']);
    if ($file === null) {
        $missing++;
    } else {
        $files[$item['url']] = true;
    }
    printf("%-11s #%-5s %s%s\n", $item['target'], $item['id'] ?: '-', $item['url'], $file === null ? '  [THIẾU FILE - bỏ qua]' : '');
}
echo str_repeat('-', 72) . "\n";
printf("%d chỗ dùng ảnh cục bộ, %d file khác nhau sẽ tải lên, %d chỗ thiếu file.\n", count($plan), count($files), $missing);

if (!$configured) {
    echo "Khai CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY, CLOUDINARY_API_SECRET trong .env rồi chạy lại với --apply.\n";
    exit(0);
}
if (!$apply) {
    echo "Chưa thay đổi gì. Chạy lại với --apply để tải lên và cập nhật CSDL.\n";
    exit(0);
}

// ----- Thực hiện -----
$uploaded = [];     // url cục bộ => ['url' => secure_url, 'public_id' => ...]
$done = $failed = $skipped = 0;
foreach ($plan as $item) {
    $file = $fileOf($item['url']);
    if ($file === null) {
        $skipped++;
        continue;
    }
    try {
        if (!isset($uploaded[$item['url']])) {
            $uploaded[$item['url']] = $storage->uploadExistingFile($file, $item['folder']);
        }
        $result = $uploaded[$item['url']];
        if ($item['target'] === 'settings') {
            if (Settings::get('payment_qr_image') === $item['url']) {
                Settings::set('payment_qr_image', $result['url']);
            }
        } elseif (!$repo->updateImage($item['target'], $item['id'], $item['url'], $result['url'], $result['public_id'])) {
            echo "  {$item['target']} #{$item['id']}: ảnh đã bị đổi trong lúc chạy, giữ nguyên.\n";
            $skipped++;
            continue;
        }
        $done++;
        echo "  OK  {$item['target']} #{$item['id']} -> {$result['url']}\n";
    } catch (\Throwable $e) {
        $failed++;
        echo "  LỖI {$item['target']} #{$item['id']}: {$e->getMessage()}\n";
    }
}
printf("Xong: %d cập nhật, %d bỏ qua, %d lỗi. File trong public/uploads/ được giữ nguyên.\n", $done, $skipped, $failed);
exit($failed > 0 ? 1 : 0);
