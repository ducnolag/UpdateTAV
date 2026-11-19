<?php
/**
 * Phần <head> chung của layout chính và layout tài khoản.
 * Tiêu đề, mô tả, ảnh chia sẻ, css/js riêng của trang do view khai báo bằng page_meta([...]).
 *
 * @var string|null $title      tiêu đề controller truyền vào (dùng khi view không đặt)
 * @var bool        $needsLegacyIcons  trang còn dùng thẻ <i class="fa-..."> (các trang chưa chuyển sang bộ icon SVG)
 */
$meta     = page_meta();
$siteName = 'Tiệm Ăn Vặt Ngon Nhất Thế Giới';

$pageTitle = (string) ($meta['title'] ?? $title ?? $siteName);
if (mb_strpos($pageTitle, 'Tiệm Ăn Vặt') === false) {
    $pageTitle .= ' | Tiệm Ăn Vặt Ngon Nhất Thế Giới';
}
$description = (string) ($meta['description']
    ?? 'Mì cay, mì trộn, đồ ăn vặt và đồ uống của Tiệm Ăn Vặt Ngon Nhất Thế Giới. Giao tận nơi tại Đống Đa, Hoàn Kiếm, Hai Bà Trưng (Hà Nội).');

// URL chuẩn: bỏ mọi tham số trừ khi view tự đặt (trang danh sách giữ lại số trang)
$path      = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$canonical = app_url((string) ($meta['canonical'] ?? $path));
$image     = (string) ($meta['image'] ?? '/assets/product/micay/1.png');
$imageUrl  = preg_match('#^https?://#', $image) ? $image : app_url($image);
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if (!empty($meta['noindex'])): ?>
<meta name="robots" content="noindex, nofollow">
<?php endif ?>
<link rel="canonical" href="<?= e($canonical) ?>">
<meta name="theme-color" content="#231a12">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:locale" content="vi_VN">
<meta property="og:type" content="<?= e($meta['ogType'] ?? 'website') ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($imageUrl) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($description) ?>">
<meta name="twitter:image" content="<?= e($imageUrl) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('/assets/logo.svg')) ?>">
<!-- Phông chữ nằm cùng máy chủ; tải sớm 2 file vì chữ tiếng Việt luôn cần cả hai -->
<link rel="preload" href="/assets/fonts/bricolage-grotesque-latin.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/bricolage-grotesque-vietnamese.woff2" as="font" type="font/woff2" crossorigin>
<?php foreach ($meta['preload'] as $preloadImage): ?>
<link rel="preload" as="image" href="<?= e($preloadImage) ?>" fetchpriority="high">
<?php endforeach ?>
<link rel="stylesheet" href="<?= e(asset('/css/shell.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/css/app.css')) ?>">
<?php foreach (array_unique($meta['css']) as $stylesheet): ?>
<link rel="stylesheet" href="<?= e(asset($stylesheet)) ?>">
<?php endforeach ?>
<?php if (!empty($needsLegacyIcons)): ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
<?php endif ?>
<?php foreach ($meta['jsonld'] as $jsonld): ?>
<script type="application/ld+json"><?= json_encode($jsonld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php endforeach ?>
<script src="<?= e(asset('/js/app.js')) ?>" defer></script>
<script src="<?= e(asset('/js/site.js')) ?>" defer></script>
<?php foreach (array_unique($meta['js']) as $script): ?>
<script src="<?= e(asset($script)) ?>" defer></script>
<?php endforeach ?>
