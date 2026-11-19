<?php
use App\Core\View;

/** @var string $content */
// Trang tài khoản không cần lên kết quả tìm kiếm
page_meta(['css' => ['/css/auth.css'], 'js' => ['/js/auth.js'], 'noindex' => true]);

// Ảnh một món bán chạy cho nửa bên trái; lỗi CSDL thì bỏ qua ảnh chứ không làm hỏng trang đăng nhập
$dish = null;
try {
    $dish = (new \App\Services\CatalogService())->bestSellers(1)[0] ?? null;
} catch (\Throwable $e) {
    error_log($e);
}
$shop = shop_info();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<?php View::partial('partials/head', ['title' => $title ?? 'Tài khoản', 'needsLegacyIcons' => false]) ?>
</head>
<body class="auth-body">
<a class="site-skip" href="#main">Đến nội dung chính</a>
<div class="auth">
  <aside class="auth__side" aria-label="Tiệm Ăn Vặt Ngon Nhất Thế Giới">
    <?php if ($dish !== null && $dish->imageUrl): ?>
      <img class="auth__dish" src="<?= e($dish->imageUrl) ?>" alt="<?= e($dish->name) ?>" width="640" height="640" decoding="async">
    <?php endif ?>
    <p class="auth__line">Mì cay, mì trộn, đồ ăn vặt.<br>Nhận đơn <?= e($shop['open']) ?> – <?= e($shop['close']) ?><?= $shop['overnight'] ? ' sáng' : '' ?>.</p>
  </aside>

  <main class="auth__main" id="main" tabindex="-1">
    <a class="auth__logo" href="/" aria-label="Tiệm Ăn Vặt Ngon Nhất Thế Giới, về trang chủ">
      <img src="<?= e(asset('/assets/logo.svg')) ?>" alt="" width="139" height="48">
    </a>
<?= $content ?>
  </main>
</div>
</body>
</html>
