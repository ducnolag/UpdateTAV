<?php use App\Core\View; ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
    <title><?= e($title ?? 'Tiệm Ăn Vặt Ngon Nhất Thế Giới') ?></title>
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
<?php View::partial('partials/popup') ?>
<script src="/js/app.js"></script>
<script type="module" src="/src/js/main.js"></script>
<script src="/src/js/popup/popup.js"></script>
</body>
</html>
