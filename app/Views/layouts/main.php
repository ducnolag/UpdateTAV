<?php
use App\Core\View;

// Thẻ Open Graph: Facebook/Zalo đọc để hiện tiêu đề, mô tả, ảnh khi khách chia sẻ link
$meta        = page_meta();
$siteName    = 'Tiệm Ăn Vặt Ngon Nhất Thế Giới';
$pageTitle   = $title ?? $siteName;
$description = (string) ($meta['description'] ?? 'Đồ ăn vặt ngon, giao nhanh tận nơi. Đặt món online, thanh toán khi nhận hàng hoặc chuyển khoản VietQR.');
$ogImage     = (string) ($meta['og_image'] ?? '/assets/logo.svg');
if ($ogImage !== '' && $ogImage[0] === '/') {
    $ogImage = app_url($ogImage);
}
$canonical   = app_url(strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/');
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:type" content="<?= e((string) ($meta['og_type'] ?? 'website')) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <link rel="icon" type="image/x-icon" href="/assets/logo.svg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@12/swiper-bundle.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/src/css/main.css">
</head>
<body>
<?php View::partial('partials/header') ?>
<?= $content ?>
<?php View::partial('partials/chatbot') ?>
<?php View::partial('partials/footer') ?>
<script src="/js/app.js"></script>
<script type="module" src="/src/js/main.js"></script>
<script src="/src/js/popup/popup.js"></script>
</body>
</html>
