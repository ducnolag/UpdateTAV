<?php
/**
 * Bố cục gọn cho nhân viên giao hàng dùng trên điện thoại: không có menu cửa hàng, chỉ thanh trên cùng.
 * @var string $content
 */
$user = (new \App\Services\AuthService())->currentUser();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= e($title ?? 'Giao hàng') ?> | Tiệm Ăn Vặt</title>
    <link rel="icon" type="image/x-icon" href="/assets/logo.svg">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.1/css/all.min.css">
    <link rel="stylesheet" href="<?= e(asset('/css/delivery.css')) ?>">
</head>
<body>
<header class="dl-top">
    <a href="/giao-hang" class="dl-brand"><img src="/assets/logo.svg" alt="" width="32" height="32"> Giao hàng</a>
    <div class="dl-user">
        <span><?= e($user->fullName ?? '') ?></span>
        <form method="post" action="/dang-xuat">
            <?= csrf_field() ?>
            <button type="submit" class="dl-logout" title="Đăng xuất" aria-label="Đăng xuất"><i class="fa-solid fa-right-from-bracket"></i></button>
        </form>
    </div>
</header>
<main class="dl-main">
<?= $content ?>
</main>
</body>
</html>
