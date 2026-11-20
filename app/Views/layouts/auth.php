<?php
use App\Core\View;

/** Bố cục trang đăng nhập, đăng ký, quên mật khẩu: bên trái là ảnh món của tiệm, bên phải là form. */
page_meta(['css' => ['/css/auth.css'], 'noindex' => true]);
$authCovers = (new App\Services\CatalogService())->categoryCovers();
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
    <a class="auth-side__logo" href="/" aria-label="Tiệm Ăn Vặt Ngon Nhất Thế Giới - Trang chủ"><img src="/assets/logo.svg" alt="" width="180" height="62"></a>
    <div class="auth-side__photos" aria-hidden="true">
      <?php foreach (array_slice($authCovers, 0, 4) as $cover): ?>
        <?= img($cover['image'], '', ['sizes' => '200px', 'width' => 200, 'height' => 200]) ?>
      <?php endforeach ?>
    </div>
    <p class="auth-side__text">Có tài khoản để đặt món nhanh hơn, xem lại đơn, lưu địa chỉ và tích điểm đổi mã giảm giá.</p>
  </aside>
  <main class="auth-main" id="main" tabindex="-1">
    <div class="auth-top">
      <a class="auth-logo" href="/"><img src="/assets/logo.svg" alt="Tiệm Ăn Vặt Ngon Nhất Thế Giới" width="130" height="45"></a>
      <a class="link-arrow auth-back" href="/"><?= icon('arrow-left', 'ico--sm') ?> Về trang chủ</a>
    </div>
<?= $content ?>
  </main>
</div>
<script src="<?= e(asset('/js/auth.js')) ?>" defer></script>
</body>
</html>
