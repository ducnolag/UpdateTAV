<?php
/**
 * Thanh trên cùng (giờ mở cửa, khu vực giao, hotline) + header (logo, menu có mega menu thực đơn, tìm kiếm,
 * tài khoản, giỏ hàng) + menu điện thoại. Trạng thái đăng nhập và số món trong giỏ do PHP in sẵn.
 * Giữ nguyên: .cart-count (App.setCartCount), form #logoutForm có csrf (App.csrfToken dùng làm dự phòng).
 *
 * @var string $path
 * @var int    $cartCount
 */
use App\Core\Auth;

$shop    = shop_info();
$covers  = (new App\Services\CatalogService())->categoryCovers();
$user    = Auth::check() ? (new App\Repositories\UserRepository())->findById((int) Auth::id()) : null;
$isStaff = in_array(Auth::role(), ['staff', 'owner'], true);
$zones   = [];
try {
    foreach ((new App\Repositories\PricingRepository())->activeZones() as $zone) {
        $zones[] = $zone->name;
    }
} catch (\Throwable $e) {
    error_log('Không đọc được khu vực giao: ' . $e->getMessage());
}
$hours = $shop['open'] . ' – ' . $shop['close'];

// Mục menu chính: [đường dẫn, nhãn, tiền tố để đánh dấu trang hiện tại]
$navItems = [
    ['/khuyen-mai', 'Khuyến mãi'],
    ['/tin-tuc', 'Tin tức'],
    ['/gioi-thieu', 'Giới thiệu'],
    ['/lien-he', 'Liên hệ'],
];
$isCurrent = static function (string $href) use ($path): bool {
    return $path === $href || strncmp($path, $href . '/', strlen($href) + 1) === 0;
};
$menuCurrent = $isCurrent('/san-pham');
?>
<div class="topbar">
  <div class="wrap topbar__inner">
    <span class="topbar__item">
      <span class="status-dot<?= $shop['isOpen'] ? '' : ' is-closed' ?>" aria-hidden="true"></span>
      <?php if ($shop['isOpen']): ?>
        <span><strong>Đang nhận đơn</strong> · mở <?= e($hours) ?></span>
      <?php else: ?>
        <span><strong>Đang đóng cửa</strong> · nhận đơn từ <?= e($shop['open']) ?></span>
      <?php endif ?>
    </span>
    <?php if ($zones): ?>
      <span class="topbar__item"><?= icon('bike') ?> Giao <?= e(implode(', ', $zones)) ?></span>
    <?php endif ?>
    <div class="topbar__end">
      <?php if ($shop['phone'] !== ''): ?>
        <a class="topbar__item" href="tel:<?= e($shop['phone']) ?>"><?= icon('phone') ?> <?= e($shop['phone']) ?></a>
      <?php endif ?>
      <?php if ($isStaff): ?>
        <a class="topbar__item" href="/admin">Quản trị</a>
      <?php endif ?>
    </div>
  </div>
</div>

<header class="site-header" id="siteHeader">
  <div class="wrap site-header__inner">
    <button type="button" class="icon-btn only-mobile" data-open="mnav" aria-controls="mnav" aria-expanded="false" aria-label="Mở menu">
      <?= icon('menu', 'ico--lg') ?>
    </button>

    <a class="logo" href="/" aria-label="Tiệm Ăn Vặt Ngon Nhất Thế Giới - Trang chủ">
      <img src="/assets/logo.svg" alt="" width="203" height="70">
    </a>

    <nav class="nav" aria-label="Menu chính">
      <div class="nav__item" data-mega>
        <a class="nav__link<?= $menuCurrent ? ' is-current' : '' ?>" href="/san-pham"<?= $path === '/san-pham' ? ' aria-current="page"' : '' ?>>
          Thực đơn <?= icon('chevron-down') ?>
        </a>
        <div class="mega" id="megaMenu">
          <div class="mega__grid">
            <?php foreach ($covers as $cover): ?>
              <a class="mega__cat" href="<?= e($cover['category']->url()) ?>">
                <?= img($cover['image'], '', ['sizes' => '88px', 'width' => 88, 'height' => 88]) ?>
                <span><?= e($cover['category']->name) ?></span>
              </a>
            <?php endforeach ?>
          </div>
          <div class="mega__foot">
            <span class="muted">Mở <?= e($hours) ?> hằng ngày</span>
            <a class="link-arrow" href="/san-pham">Xem cả thực đơn <?= icon('arrow-right', 'ico--sm') ?></a>
          </div>
        </div>
      </div>
      <?php foreach ($navItems as [$href, $label]): ?>
        <a class="nav__link<?= $isCurrent($href) ? ' is-current' : '' ?>" href="<?= e($href) ?>"<?= $path === $href ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach ?>
    </nav>

    <form class="header-search" action="/san-pham" method="get" role="search">
      <label class="sr-only" for="headerSearch">Tìm món</label>
      <input class="input" id="headerSearch" type="search" name="q" placeholder="Tìm mì cay, gà rán, trà..." maxlength="100"
             value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>" autocomplete="off" enterkeyhint="search">
      <button class="icon-btn" type="submit" aria-label="Tìm"><?= icon('search') ?></button>
    </form>

    <div class="header-actions">
      <button type="button" class="icon-btn only-mobile" data-toggle-search aria-controls="mobileSearch" aria-expanded="false" aria-label="Tìm món">
        <?= icon('search') ?>
      </button>

      <?php if ($user !== null): ?>
        <div class="account-menu" data-menu>
          <button type="button" class="icon-btn" aria-haspopup="true" aria-expanded="false" aria-controls="accountPanel" aria-label="Tài khoản của tôi">
            <?= icon('user-round') ?>
          </button>
          <div class="account-menu__panel" id="accountPanel" hidden>
            <p class="account-menu__name">Xin chào<strong><?= e($user->fullName) ?></strong></p>
            <a href="/tai-khoan"><?= icon('user') ?> Hồ sơ</a>
            <a href="/tai-khoan/don-hang"><?= icon('receipt') ?> Đơn hàng của tôi</a>
            <a href="/tai-khoan/diem"><?= icon('gift') ?> Điểm &amp; ưu đãi</a>
            <a href="/tai-khoan/dia-chi"><?= icon('map-pin') ?> Sổ địa chỉ</a>
            <?php if ($isStaff): ?><a href="/admin"><?= icon('store') ?> Quản trị</a><?php endif ?>
            <hr>
            <button type="submit" form="logoutForm"><?= icon('log-out') ?> Đăng xuất</button>
          </div>
        </div>
      <?php else: ?>
        <a class="icon-btn" href="/dang-nhap" aria-label="Đăng nhập"><?= icon('user-round') ?></a>
      <?php endif ?>

      <a class="cart-btn" href="/gio-hang" data-open="miniCart" aria-label="Giỏ hàng, <?= e($cartCount) ?> món">
        <?= icon('shopping-bag') ?>
        <span class="cart-btn__label">Giỏ hàng</span>
        <span class="cart-count" aria-hidden="true"><?= e($cartCount) ?></span>
      </a>
    </div>
  </div>
  <div class="mobile-search" id="mobileSearch" hidden>
    <form class="wrap" action="/san-pham" method="get" role="search">
      <label class="sr-only" for="mobileSearchInput">Tìm món</label>
      <input class="input" id="mobileSearchInput" type="search" name="q" placeholder="Tìm mì cay, gà rán, trà..." maxlength="100" enterkeyhint="search">
      <button class="btn btn--sm" type="submit">Tìm</button>
    </form>
  </div>
</header>

<form id="logoutForm" method="post" action="/dang-xuat" hidden><?= csrf_field() ?></form>

<!-- Menu điện thoại -->
<div class="panel panel--left" id="mnav" role="dialog" aria-modal="true" aria-label="Menu" tabindex="-1">
  <div class="panel__head">
    <img class="panel__logo" src="/assets/logo.svg" alt="Tiệm Ăn Vặt Ngon Nhất Thế Giới" width="110" height="38">
    <button type="button" class="icon-btn" data-close aria-label="Đóng menu"><?= icon('x', 'ico--lg') ?></button>
  </div>
  <div class="panel__body">
    <p class="label mnav__label">Thực đơn</p>
    <div class="mnav__cats">
      <?php foreach ($covers as $cover): ?>
        <a class="mnav__cat" href="<?= e($cover['category']->url()) ?>">
          <?= img($cover['image'], '', ['sizes' => '64px', 'width' => 64, 'height' => 64]) ?>
          <?= e($cover['category']->name) ?>
        </a>
      <?php endforeach ?>
      <a class="mnav__cat" href="/san-pham"><span class="mnav__all"><?= icon('utensils-crossed', 'ico--lg') ?></span>Tất cả món</a>
    </div>
    <ul class="mnav__links">
      <li><a href="/khuyen-mai"<?= $isCurrent('/khuyen-mai') ? ' aria-current="page"' : '' ?>><?= icon('ticket') ?> Khuyến mãi</a></li>
      <li><button type="button" data-picker><?= icon('dices') ?> Hôm nay ăn gì?</button></li>
      <?php if ($user !== null): ?>
        <li><a href="/tai-khoan/don-hang"><?= icon('receipt') ?> Đơn hàng của tôi</a></li>
        <li><a href="/tai-khoan"><?= icon('user-round') ?> Tài khoản</a></li>
      <?php else: ?>
        <li><a href="/dang-nhap"><?= icon('log-in') ?> Đăng nhập / Đăng ký</a></li>
      <?php endif ?>
      <li><a href="/tin-tuc"<?= $isCurrent('/tin-tuc') ? ' aria-current="page"' : '' ?>><?= icon('newspaper') ?> Tin tức</a></li>
      <li><a href="/gioi-thieu"<?= $isCurrent('/gioi-thieu') ? ' aria-current="page"' : '' ?>><?= icon('store') ?> Giới thiệu</a></li>
      <li><a href="/phuong-thuc-mua-hang"><?= icon('shopping-cart') ?> Phương thức mua hàng</a></li>
      <li><a href="/lien-he"<?= $isCurrent('/lien-he') ? ' aria-current="page"' : '' ?>><?= icon('mail') ?> Liên hệ</a></li>
      <?php if ($user !== null): ?>
        <li><button type="submit" form="logoutForm"><?= icon('log-out') ?> Đăng xuất</button></li>
      <?php endif ?>
    </ul>
    <div class="mnav__meta">
      <span><span class="status-dot status-dot--inline<?= $shop['isOpen'] ? '' : ' is-closed' ?>" aria-hidden="true"></span><?= $shop['isOpen'] ? 'Đang nhận đơn' : 'Đang đóng cửa' ?> · mở <?= e($hours) ?></span>
      <?php if ($zones): ?><span>Giao <?= e(implode(', ', $zones)) ?></span><?php endif ?>
      <?php if ($shop['phone'] !== ''): ?><span>Hotline <a href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a></span><?php endif ?>
    </div>
  </div>
</div>
