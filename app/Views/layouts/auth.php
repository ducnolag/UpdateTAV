<?php
use App\Core\View;

/** Bố cục trang đăng nhập, đăng ký, quên mật khẩu: bên trái là ảnh món của tiệm, bên phải là form. */
page_meta(['css' => ['/css/auth.css'], 'noindex' => true]);
$authCovers = (new App\Services\Catalog\CatalogService())->categoryCovers();
$authPhoto  = theme_img('auth.side.photo');   // chủ tiệm đặt ảnh riêng thì thay cho 4 ảnh danh mục
$authText   = theme('auth.side.text');
$authPerks  = array_slice(array_values(array_filter(array_map('trim', explode(';', theme('auth.side.perks'))))), 0, 4);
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
    <?php $authTiles = $authPhoto !== '' ? [] : array_slice($authCovers, 0, 5); ?>
    <div class="auth-side__inner<?= count($authTiles) >= 5 ? ' auth-side__inner--mosaic' : '' ?>">
      <a class="auth-side__logo" href="/" aria-label="<?= e($shopName) ?> - Trang chủ"><img src="<?= e(theme_img('brand.logo')) ?>" alt="" <?= theme_img_attrs('brand.logo', 180, 62) ?>></a>
      <?php if ($authPhoto !== ''): ?>
        <div class="auth-side__photo" aria-hidden="true"><?= img($authPhoto, '', ['sizes' => '(min-width: 1200px) 560px, 420px', 'width' => 560, 'height' => 420]) ?></div>
      <?php elseif ($authTiles): ?>
      <?php // Đủ 5 ảnh danh mục thì xếp 1 ảnh lớn và 4 ảnh nhỏ cho kín bề ngang; ít hơn thì xếp lưới 2 cột ?>
      <div class="auth-side__photos" aria-hidden="true">
        <?php foreach ($authTiles as $i => $cover): ?>
          <?= img($cover['image'], '', $i === 0
              ? ['sizes' => '(min-width: 1200px) 400px, 220px', 'width' => 400, 'height' => 400]
              : ['sizes' => '220px', 'width' => 220, 'height' => 220]) ?>
        <?php endforeach ?>
      </div>
      <?php endif ?>
      <?php if ($authText !== ''): ?>
      <p class="auth-side__text"><?= e($authText) ?></p>
      <?php endif ?>
      <?php if ($authPerks): ?>
      <ul class="auth-side__perks">
        <?php foreach ($authPerks as $perk): ?><li><?= icon('circle-check') ?><?= e($perk) ?></li><?php endforeach ?>
      </ul>
      <?php endif ?>
    </div>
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
