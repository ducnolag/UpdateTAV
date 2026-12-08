<?php
// Sinh bản WebP thu nhỏ (320/480/800... px, chất lượng 78) cho ảnh trong public/uploads/, đặt ngay cạnh ảnh gốc:
//   public/uploads/products/micay/1.png  ->  1-320.webp, 1-480.webp, 1-800.webp
// Trang web dùng các bản này trong srcset (hàm img() trong app/helpers.php). Bản đã có và mới hơn ảnh gốc thì bỏ qua,
// nên chạy lại bao nhiêu lần cũng được. Ảnh tải lên qua trang quản trị tự được tạo bản thu nhỏ (ImageStorage).
//
//   php bin/images.php            -> xử lý products, categories, banners, posts, news, home, pages, promotions
//   php bin/images.php products   -> chỉ một thư mục

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Shared\ImageVariants;

if (!function_exists('imagewebp')) {
    fwrite(STDERR, "PHP chưa bật GD có hỗ trợ WebP.\n");
    exit(1);
}
ini_set('memory_limit', '512M');

$uploads  = BASE_PATH . '/public/uploads';
$variants = new ImageVariants($uploads);
$folders  = array_slice($argv, 1) ?: ['products', 'categories', 'banners', 'posts', 'news', 'home', 'pages', 'promotions'];

$made = $skipped = $files = 0;
$started = microtime(true);
foreach ($folders as $folder) {
    $dir = $uploads . '/' . $folder;
    if (!preg_match('/^[a-z0-9_-]+$/', $folder) || !is_dir($dir)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        $path = $file->getPathname();
        if (!preg_match('/\.(png|jpe?g|webp)$/i', $path) || ImageVariants::isVariant($path)) {
            continue;
        }
        $files++;
        $result   = $variants->generate($path);
        $made    += $result['made'];
        $skipped += $result['skipped'];
        if ($result['made'] > 0) {
            echo str_replace('\\', '/', substr($path, strlen($uploads) + 1)), ': ', $result['made'], " bản mới\n";
        }
    }
}
printf("Xong: %d ảnh gốc, %d bản WebP mới, %d bản đã có sẵn (%.1f giây).\n", $files, $made, $skipped, microtime(true) - $started);
