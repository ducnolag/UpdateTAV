<?php
/**
 * Phần <head> chung của trang khách (layouts/main và layouts/auth): tiêu đề, mô tả, canonical, thẻ chia sẻ,
 * JSON-LD, phông chữ tải trước, CSS. View đặt thông tin của mình bằng page_meta([...]) trước khi layout chạy.
 *
 * @var string|null $title  tiêu đề do controller truyền (dùng khi view không đặt page_meta title)
 */
$meta     = page_meta();
$siteName = shop_info()['name'];
$path     = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

// Tiêu đề: "<trang> | <tên tiệm>"; controller cũ truyền dạng "X - Tiệm Ăn Vặt" nên bỏ phần đuôi đó
$pageTitle = $meta['title'] ?? (string) ($title ?? '');
$pageTitle = trim((string) preg_replace('/\s+[-|]\s+(Tiệm Ăn Vặt|' . preg_quote($siteName, '/') . ').*$/u', '', $pageTitle));
$tagline   = theme('brand.title_tagline');
$fullTitle = ($pageTitle === '' || $pageTitle === $siteName) ? $siteName . ($tagline !== '' ? ' - ' . $tagline : '') : $pageTitle . ' | ' . $siteName;

$description = $meta['description'] ?? theme('brand.meta_description');

// Trang riêng tư hoặc trang kết quả tìm kiếm: không cho máy tìm kiếm lập chỉ mục
$private = ['/gio-hang', '/thanh-toan', '/tai-khoan', '/don-hang', '/dang-nhap', '/dang-ky', '/quen-mat-khau'];
$noindex = !empty($meta['noindex']) || isset($_GET['q']) || http_response_code() >= 400;
foreach ($private as $prefix) {
    if ($path === $prefix || strncmp($path, $prefix . '/', strlen($prefix) + 1) === 0) {
        $noindex = true;
    }
}
$canonical = $meta['canonical'] ?? app_url($path);
$ogImage   = absolute_url($meta['image'] ?? theme_img('brand.share_image', 1200));
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if ($noindex): ?>
<meta name="robots" content="noindex, nofollow">
<?php else: ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<?php endif ?>
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<meta name="theme-color" content="#ffffff">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:locale" content="vi_VN">
<meta property="og:type" content="<?= e($meta['ogType'] ?? 'website') ?>">
<meta property="og:title" content="<?= e($pageTitle !== '' ? $pageTitle : $siteName) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= e(theme_img('brand.favicon')) ?>" type="<?= e(theme_img_type('brand.favicon')) ?>">
<!-- CSS trước, tải trước ảnh LCP và phông sau: máy chủ trả lần lượt nên CSS không phải xếp hàng sau ảnh -->
<link rel="stylesheet" href="<?= e(asset('/css/base.css')) ?>">
<?php foreach ($meta['css'] as $css): ?>
<link rel="stylesheet" href="<?= e(asset($css)) ?>">
<?php endforeach ?>
<link rel="preload" href="/assets/fonts/be-vietnam-pro-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/oswald-700.woff2" as="font" type="font/woff2" crossorigin>
<?php foreach ($meta['preload'] as $preload): ?>
<link rel="preload" as="image" href="<?= e($preload['href']) ?>"<?php if (!empty($preload['srcset'])): ?> imagesrcset="<?= e($preload['srcset']) ?>" imagesizes="<?= e($preload['sizes'] ?? '100vw') ?>"<?php endif ?> fetchpriority="high">
<?php endforeach ?>
<?php foreach ($meta['jsonld'] as $data): ?>
<script type="application/ld+json"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endforeach ?>
