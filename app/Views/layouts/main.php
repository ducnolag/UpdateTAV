<?php
use App\Core\View;

/** Bố cục chung của trang khách. Nội dung trang ($content) đã được dựng trước nên page_meta() đã có dữ liệu của trang. */
$meta = page_meta();
$cart = new App\Services\Order\CartService();
$cartCount = $cart->count();
$cartSubtotal = $cartCount > 0 ? $cart->subtotal() : 0;
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
// Trang đang mua hàng hoặc đăng nhập: không hiện thanh giỏ dưới đáy, thông báo đơn gần đây, popup
$transactional = (bool) preg_match('#^/(gio-hang|thanh-toan|don-hang|dang-nhap|dang-ky|quen-mat-khau)(/|$)#', $path);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<?php View::partial('partials/head', ['title' => $title ?? null]) ?>
</head>
<body class="<?= e($meta['bodyClass'] ?? '') ?><?= $cartCount > 0 && !$transactional ? ' has-cartbar' : '' ?>"
      data-cart-count="<?= e($cartCount) ?>" data-placeholder="<?= e(theme_img('brand.placeholder')) ?>"<?= $transactional ? ' data-transactional' : '' ?>>
<a class="skip-link" href="#main">Bỏ qua, đến nội dung chính</a>
<?php View::partial('partials/header', ['path' => $path, 'cartCount' => $cartCount]) ?>
<main id="main" tabindex="-1">
<?= $content ?>
</main>
<?php View::partial('partials/footer') ?>
<?php View::partial('partials/shell', [
    'cartCount'     => $cartCount,
    'cartSubtotal'  => $cartSubtotal,
    'transactional' => $transactional,
]) ?>
<?php if (!$transactional) View::partial('partials/popup') ?>
<script src="<?= e(asset('/js/app.js')) ?>" defer></script>
<script src="<?= e(asset('/js/site.js')) ?>" defer></script>
<?php foreach ($meta['js'] as $js): ?>
<script src="<?= e(strncmp($js, 'http', 4) === 0 ? $js : asset($js)) ?>" defer></script>
<?php endforeach ?>
</body>
</html>
