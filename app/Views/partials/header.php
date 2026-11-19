<?php
/**
 * Header của mọi trang. Các trang tĩnh cũ cũng nạp file này qua /src/components/header.htm,
 * nên mọi thứ header cần (danh mục, số món trong giỏ, trạng thái đăng nhập) đều tự lấy ở đây.
 */
use App\Core\Auth;

$shop     = shop_info();
$path     = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$loggedIn = Auth::check();
$isStaff  = in_array(Auth::role(), ['staff', 'owner'], true);

// Danh mục chưa có món nào thì không đưa lên menu
$menuCategories = array_filter(
    (new \App\Services\CatalogService())->categories(),
    static function ($c) { return $c->productCount > 0; }
);
$cartCount = (new \App\Services\CartService())->count();

$navLinks = [
    ['/san-pham', 'Thực đơn'],
    ['/page/promotion/promotion.html', 'Khuyến mãi'],
    ['/page/news/news.html', 'Tin tức'],
    ['/page/about/about.html', 'Giới thiệu'],
    ['/page/ptmh/phuongthucmuahang.html', 'Cách mua hàng'],
    ['/page/lienhe/lienhe.html', 'Liên hệ'],
];
$isCurrent = static function (string $href) use ($path): bool {
    return $href === '/san-pham' ? strncmp($path, '/san-pham', 9) === 0 : $path === $href;
};

$lampText = $shop['isOpen']
    ? 'Đang mở, nhận đơn đến ' . $shop['close']
    : 'Đã nghỉ, mở lại lúc ' . $shop['open'];
?>
<a class="site-skip" href="#main">Đến nội dung chính</a>

<header class="site-header">
  <div class="site-top">
    <div class="site-wrap site-top__in">
      <div class="site-top__group">
        <span class="site-lamp" data-open="<?= $shop['isOpen'] ? '1' : '0' ?>"><?= e($lampText) ?></span>
        <a class="site-top__desk" href="tel:<?= e($shop['phone']) ?>"><?= icon('phone') ?> <?= e($shop['phone']) ?></a>
        <a class="site-top__desk" href="mailto:<?= e($shop['email']) ?>"><?= icon('mail') ?> <?= e($shop['email']) ?></a>
      </div>

      <div class="site-top__group">
        <?php if ($loggedIn): ?>
          <?php if ($isStaff): ?>
            <a class="site-top__desk" href="/admin"><?= icon('gauge') ?> Quản trị</a>
          <?php endif ?>
          <a href="/tai-khoan"><?= icon('user') ?> Tài khoản</a>
          <!-- Không có JS: nút này gửi thẳng form đăng xuất; có JS thì site.js hỏi lại trước khi gửi -->
          <button type="submit" form="logoutForm" class="site-top__desk" data-logout><?= icon('log-out') ?> Đăng xuất</button>
        <?php else: ?>
          <a href="/dang-nhap"><?= icon('log-in') ?> Đăng nhập</a>
          <a class="site-top__desk" href="/dang-ky"><?= icon('user-plus') ?> Đăng ký</a>
        <?php endif ?>
      </div>
    </div>
  </div>

  <div class="site-wrap site-bar">
    <a class="site-iconbtn site-bar__menu" href="#site-menu" role="button" aria-label="Mở menu"
       aria-controls="site-menu" aria-expanded="false" data-drawer-open><?= icon('menu') ?></a>

    <a class="site-logo" href="/" aria-label="Tiệm Ăn Vặt Ngon Nhất Thế Giới, về trang chủ">
      <img src="<?= e(asset('/assets/logo.svg')) ?>" alt="" width="162" height="56">
    </a>

    <nav class="site-nav" aria-label="Menu chính">
      <ul class="site-nav__list">
        <?php foreach ($navLinks as [$href, $label]): ?>
          <li class="site-nav__item">
            <a class="site-nav__link" href="<?= e($href) ?>"<?= $isCurrent($href) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php if ($href === '/san-pham' && $menuCategories): ?>
              <button type="button" class="site-nav__more" aria-expanded="false" aria-controls="site-mega"
                      aria-label="Danh mục món" data-mega><?= icon('chevron-down') ?></button>
              <div class="site-mega" id="site-mega">
                <div class="site-mega__grid">
                  <?php foreach ($menuCategories as $megaCategory): ?>
                    <a class="site-mega__link" href="<?= e($megaCategory->url()) ?>">
                      <?= e($megaCategory->name) ?> <span><?= e($megaCategory->productCount) ?> món</span>
                    </a>
                  <?php endforeach ?>
                  <a class="site-mega__link site-mega__all" href="/san-pham">Xem cả thực đơn <?= icon('arrow-right') ?></a>
                </div>
              </div>
            <?php endif ?>
          </li>
        <?php endforeach ?>
      </ul>
    </nav>

    <form class="site-search" action="/san-pham" method="get" role="search">
      <label class="site-sr" for="site-q">Tìm món</label>
      <input type="search" id="site-q" name="q" placeholder="Tìm món" maxlength="100" required>
      <button type="submit" aria-label="Tìm"><?= icon('search') ?></button>
    </form>

    <a class="site-iconbtn site-bar__find" href="/san-pham#tim-mon" aria-label="Tìm món"><?= icon('search') ?></a>

    <!-- Số món do PHP in sẵn (giỏ nằm trên server); JS cập nhật qua App.setCartCount() khi giỏ thay đổi -->
    <a class="site-iconbtn site-cart" href="/gio-hang" aria-label="Giỏ hàng">
      <?= icon('shopping-bag') ?>
      <span class="cart-count"><?= e($cartCount) ?></span>
    </a>
  </div>
</header>

<!-- Menu trên điện thoại -->
<div class="site-drawer" id="site-menu" role="dialog" aria-modal="true" aria-label="Menu">
  <a class="site-drawer__shade" href="#" tabindex="-1" aria-hidden="true" data-drawer-close></a>
  <div class="site-drawer__panel">
    <div class="site-drawer__head">
      <img src="<?= e(asset('/assets/logo.svg')) ?>" alt="" width="104" height="36">
      <a class="site-iconbtn" href="#" role="button" aria-label="Đóng menu" data-drawer-close><?= icon('x') ?></a>
    </div>

    <form class="site-drawer__search" action="/san-pham" method="get" role="search">
      <label class="site-sr" for="site-q-m">Tìm món</label>
      <input type="search" id="site-q-m" name="q" placeholder="Tìm món" maxlength="100" required>
      <button type="submit" aria-label="Tìm"><?= icon('search') ?></button>
    </form>

    <p class="site-drawer__label">Thực đơn</p>
    <ul class="site-drawer__list site-drawer__cats">
      <?php foreach ($menuCategories as $megaCategory): ?>
        <li><a href="<?= e($megaCategory->url()) ?>"><?= e($megaCategory->name) ?> <span><?= e($megaCategory->productCount) ?> món</span></a></li>
      <?php endforeach ?>
    </ul>

    <p class="site-drawer__label">Tiệm</p>
    <ul class="site-drawer__list">
      <?php foreach ($navLinks as [$href, $label]): ?>
        <?php if ($href === '/san-pham') { $label = 'Tất cả món'; } ?>
        <li><a href="<?= e($href) ?>"<?= $isCurrent($href) ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
      <?php endforeach ?>
    </ul>

    <p class="site-drawer__label">Tài khoản</p>
    <ul class="site-drawer__list">
      <?php if ($loggedIn): ?>
        <li><a href="/tai-khoan">Tài khoản của tôi</a></li>
        <li><a href="/tai-khoan/don-hang">Đơn hàng</a></li>
        <?php if ($isStaff): ?>
          <li><a href="/admin">Quản trị</a></li>
        <?php endif ?>
        <li><button type="submit" form="logoutForm" data-logout>Đăng xuất</button></li>
      <?php else: ?>
        <li><a href="/dang-nhap">Đăng nhập</a></li>
        <li><a href="/dang-ky">Đăng ký</a></li>
      <?php endif ?>
    </ul>

    <div class="site-drawer__foot">
      <span class="site-lamp" data-open="<?= $shop['isOpen'] ? '1' : '0' ?>"><?= e($lampText) ?></span>
      <a href="tel:<?= e($shop['phone']) ?>"><?= icon('phone') ?> Gọi tiệm <?= e($shop['phone']) ?></a>
    </div>
  </div>
</div>

<form id="logoutForm" method="post" action="/dang-xuat" hidden><?= csrf_field() ?></form>
