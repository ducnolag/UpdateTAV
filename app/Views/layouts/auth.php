<?php
use App\Core\View;

/** Bố cục trang đăng nhập, đăng ký, quên mật khẩu: bên trái là ảnh món của tiệm, bên phải là form. */
page_meta(['css' => ['/css/auth.css'], 'noindex' => true]);
$authCovers = (new App\Services\Catalog\CatalogService())->categoryCovers();
$authPhoto  = theme_img('auth.side.photo');   // chủ tiệm đặt ảnh riêng thì thay cho 4 ảnh danh mục
$authText   = theme('auth.side.text');
$shopName   = shop_info()['name'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<?php View::partial('partials/head', ['title' => $title ?? 'Tài khoản']) ?>
</head>
<body class="auth-body" data-transactional>
<a class="skip-link" href="#main">Bỏ qua, đến nội dung chính</a>
<div class="auth-shell">
  <aside class="auth-side">
    <a class="auth-side__logo" href="/" aria-label="<?= e($shopName) ?> - Trang chủ"><img src="<?= e(theme_img('brand.logo')) ?>" alt="" <?= theme_img_attrs('brand.logo', 180, 62) ?>></a>
    <?php if ($authPhoto !== ''): ?>
      <div class="auth-side__photo" aria-hidden="true"><?= img($authPhoto, '', ['sizes' => '420px', 'width' => 420, 'height' => 420]) ?></div>
    <?php else: ?>
    <div class="auth-side__photos" aria-hidden="true">
      <?php foreach (array_slice($authCovers, 0, 4) as $cover): ?>
        <?= img($cover['image'], '', ['sizes' => '200px', 'width' => 200, 'height' => 200]) ?>
      <?php endforeach ?>
    </div>
    <?php endif ?>
    <?php if ($authText !== ''): ?>
    <p class="auth-side__text"><?= e($authText) ?></p>
    <?php endif ?>
  </aside>
  <main class="auth-main" id="main" tabindex="-1">
    <div class="auth-top">
      <a class="auth-logo" href="/"><img src="<?= e(theme_img('brand.logo_small')) ?>" alt="<?= e($shopName) ?>" <?= theme_img_attrs('brand.logo_small', 130, 45) ?>></a>
      <a class="link-arrow auth-back" href="/">Về trang chủ</a>
    </div>
<?= $content ?>
  </main>
</div>
<script src="<?= e(asset('/js/auth.js')) ?>" defer></script>
</body>
</html>
