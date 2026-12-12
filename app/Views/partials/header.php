<?php
/**
 * Thanh trên cùng (trái: điện thoại, email lấy từ cấu hình; phải: Đăng nhập / Đăng ký hoặc tài khoản) + header (logo, menu có mega menu thực đơn, tìm kiếm,
 * tài khoản, giỏ hàng) + dải "Tiệm đang nghỉ" khi ngoài giờ nhận đơn + menu điện thoại. Trạng thái đăng nhập và số món trong giỏ do PHP in sẵn.
 * Giữ nguyên: .cart-count (App.setCartCount), form #logoutForm có csrf (App.csrfToken dùng làm dự phòng).
 *
 * @var string $path
 * @var int    $cartCount
 */
use App\Core\Auth;

$shop    = shop_info();
$menuCatalog    = new App\Services\Catalog\CatalogService();
$menuCategories = $menuCatalog->categories();
$menuCovers     = [];   // ảnh bìa theo id danh mục (ảnh chủ tiệm đặt, chưa có thì ảnh món bán chạy) cho mega menu
foreach ($menuCatalog->categoryCovers() as $cover) { $menuCovers[$cover['category']->id] = $cover['image']; }
$menuTags = (new App\Services\Catalog\ProductTagService())->filterable();
$menuIds = [];
foreach ($menuCategories as $item) { $menuIds[$item->id] = true; }
$menuChildren = [];
foreach ($menuCategories as $item) {
    $parent = $item->parentId !== null && isset($menuIds[$item->parentId]) ? $item->parentId : 0;
    $menuChildren[$parent][] = $item;
}
$renderMenuTree = static function (int $parent, array $seen = []) use (&$renderMenuTree, $menuChildren): void {
    foreach ($menuChildren[$parent] ?? [] as $item) {
        if (isset($seen[$item->id])) { continue; }
        $branch = $seen;
        $branch[$item->id] = true;
        echo '<li class="menu-tree__item">';
        if (!empty($menuChildren[$item->id])) {
            echo '<details class="menu-tree__branch"><summary><span>' . e($item->name) . '</span></summary>';
            echo '<ul class="menu-tree__children"><li><a href="' . e($item->url()) . '">Tất cả ' . e($item->name) . '</a></li>';
            $renderMenuTree($item->id, $branch);
            echo '</ul></details>';
        } else {
            echo '<a href="' . e($item->url()) . '">' . e($item->name) . '</a>';
        }
        echo '</li>';
    }
};
$user    = Auth::check() ? (new App\Repositories\Account\UserRepository())->findById((int) Auth::id()) : null;
// Tài khoản nội bộ (chủ tiệm, nhân viên, nhân viên kho, người giao hàng) có lối vào khu làm việc của mình
$isStaff   = $user !== null && $user->isInternal();
$staffHome = $isStaff ? App\Models\User::homePath($user->role) : '/admin';
$staffText = $isStaff && $user->role === App\Models\User::ROLE_SHIPPER ? 'Giao hàng' : 'Quản trị';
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
    <div class="topbar__group">
      <?php if ($shop['phone'] !== ''): ?>
        <a class="topbar__item" href="tel:<?= e($shop['phone']) ?>" aria-label="Gọi tiệm <?= e($shop['phone']) ?>"><?= icon('phone') ?><span><?= e($shop['phone']) ?></span></a>
      <?php endif ?>
      <?php if ($shop['email'] !== ''): ?>
        <a class="topbar__item from-sm" href="mailto:<?= e($shop['email']) ?>" aria-label="Gửi email cho tiệm: <?= e($shop['email']) ?>"><?= icon('mail') ?><span><?= e($shop['email']) ?></span></a>
      <?php endif ?>
    </div>
    <div class="topbar__group topbar__group--end">
      <?php if ($user !== null): ?>
        <a class="topbar__item" href="/tai-khoan" title="Tài khoản của tôi"><?= icon('user-round') ?><span class="topbar__name"><?= e($user->fullName) ?></span></a>
        <?php if ($isStaff): ?>
          <a class="topbar__item from-sm" href="<?= e($staffHome) ?>"><span><?= e($staffText) ?></span></a>
        <?php endif ?>
        <a class="topbar__item from-sm" href="/tai-khoan/don-hang"><span>Đơn hàng</span></a>
        <button type="submit" form="logoutForm" class="topbar__item"><?= icon('log-out') ?><span>Đăng xuất</span></button>
      <?php else: ?>
        <a class="topbar__item" href="/dang-nhap"><?= icon('log-in') ?><span>Đăng nhập</span></a>
        <a class="topbar__item" href="/dang-ky"><?= icon('user-plus') ?><span>Đăng ký</span></a>
      <?php endif ?>
    </div>
  </div>
</div>

<header class="site-header" id="siteHeader">
  <div class="wrap site-header__inner">
    <button type="button" class="icon-btn only-mobile" data-open="mnav" aria-controls="mnav" aria-expanded="false" aria-label="Mở menu">
      <?= icon('menu', 'ico--lg') ?>
    </button>

    <a class="logo" href="/" aria-label="<?= e($shop['name']) ?> - Trang chủ">
      <img src="<?= e(theme_img('brand.logo')) ?>" alt="" <?= theme_img_attrs('brand.logo', 203, 70) ?>>
    </a>

    <nav class="nav" aria-label="Menu chính">
      <div class="nav__item" data-mega>
        <a class="nav__link<?= $menuCurrent ? ' is-current' : '' ?>" href="/san-pham"<?= $path === '/san-pham' ? ' aria-current="page"' : '' ?>>
          Thực đơn
        </a>
        <div class="mega" id="megaMenu">
          <p class="menu-tree__label">Danh mục</p>
          <div class="mega__grid">
            <?php foreach ($menuChildren[0] ?? [] as $top): ?>
              <div class="mega__cat">
                <a class="mega__cover" href="<?= e($top->url()) ?>">
                  <?= img($menuCovers[$top->id] ?? null, '', ['sizes' => '130px', 'width' => 130, 'height' => 130]) ?>
                  <span><?= e($top->name) ?></span>
                </a>
                <?php if (!empty($menuChildren[$top->id])): ?>
                  <ul class="mega__sub">
                    <?php foreach ($menuChildren[$top->id] as $child): ?><li><a href="<?= e($child->url()) ?>"><?= e($child->name) ?></a></li><?php endforeach ?>
                  </ul>
                <?php endif ?>
              </div>
            <?php endforeach ?>
          </div>
          <?php if ($menuTags): ?>
            <div class="mega__tags"><p class="menu-tree__label">Nhãn món</p><div class="menu-tree__tags">
              <?php foreach ($menuTags as $menuTag): ?><a href="/san-pham?nhan=<?= e($menuTag['slug']) ?>"><?= e($menuTag['name']) ?></a><?php endforeach ?>
            </div></div>
          <?php endif ?>
          <div class="mega__foot">
            <a class="link-arrow" href="/san-pham">Xem cả thực đơn</a>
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
            <a href="/tai-khoan">Hồ sơ</a>
            <a href="/tai-khoan/don-hang">Đơn hàng của tôi</a>
            <a href="/tai-khoan/diem">Điểm &amp; ưu đãi</a>
            <a href="/tai-khoan/dia-chi">Sổ địa chỉ</a>
            <?php if ($isStaff): ?><a href="<?= e($staffHome) ?>"><?= e($staffText) ?></a><?php endif ?>
            <hr>
            <button type="submit" form="logoutForm">Đăng xuất</button>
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

<?php if (!$shop['isOpen']): ?>
<!-- Ngoài giờ nhận đơn: khách vẫn xem và thêm món vào giỏ, chỉ chưa đặt được (máy chủ chặn ở bước thanh toán) -->
<div class="closed-strip" role="status">
  <div class="wrap closed-strip__inner"><?= icon('clock') ?><span><strong>Tiệm đang nghỉ.</strong> Mở lại lúc <?= e($shop['open']) ?>.</span></div>
</div>
<?php endif ?>

<form id="logoutForm" method="post" action="/dang-xuat" hidden><?= csrf_field() ?></form>

<!-- Menu điện thoại -->
<div class="panel panel--left" id="mnav" role="dialog" aria-modal="true" aria-label="Menu" tabindex="-1">
  <div class="panel__head">
    <a class="panel__logo" href="/" aria-label="Về trang chủ"><img src="<?= e(theme_img('brand.logo_small')) ?>" alt="<?= e($shop['name']) ?>" <?= theme_img_attrs('brand.logo_small', 110, 38) ?>></a>
    <button type="button" class="icon-btn" data-close aria-label="Đóng menu"><?= icon('x', 'ico--lg') ?></button>
  </div>
  <div class="panel__body">
    <ul class="mnav__links">
      <li><a href="/"<?= $path === '/' ? ' aria-current="page"' : '' ?>>Trang chủ</a></li>
      <?php if ($menuCategories): ?>
        <li class="mnav__group<?= $menuCurrent ? ' is-open' : '' ?>">
          <button type="button" class="mnav__trigger<?= $menuCurrent ? ' is-current' : '' ?>" data-mnav-toggle aria-expanded="<?= $menuCurrent ? 'true' : 'false' ?>" aria-controls="mnavMenuSub">
            <span>Thực đơn</span>
            <?= icon('chevron-down', 'mnav__chev') ?>
          </button>
          <div class="mnav__sub-wrap" id="mnavMenuSub"<?= $menuCurrent ? '' : ' aria-hidden="true" inert' ?>>
            <ul class="mnav__sub">
              <li><a href="/san-pham"<?= $path === '/san-pham' ? ' aria-current="page"' : '' ?>>Tất cả thực đơn</a></li>
            </ul>
            <ul class="menu-tree menu-tree--mobile"><?php $renderMenuTree(0) ?></ul>
            <?php if ($menuTags): ?>
              <p class="mnav__label">Nhãn món</p>
              <div class="menu-tree__tags"><?php foreach ($menuTags as $menuTag): ?><a href="/san-pham?nhan=<?= e($menuTag['slug']) ?>"><?= e($menuTag['name']) ?></a><?php endforeach ?></div>
            <?php endif ?>
          </div>
        </li>
      <?php else: ?>
        <li><a href="/san-pham"<?= $menuCurrent ? ' aria-current="page"' : '' ?>>Thực đơn</a></li>
      <?php endif ?>
      <li><a href="/khuyen-mai"<?= $isCurrent('/khuyen-mai') ? ' aria-current="page"' : '' ?>>Khuyến mãi</a></li>
      <li><button type="button" data-picker>Hôm nay ăn gì?</button></li>
      <?php if ($user !== null): ?>
        <li><a href="/tai-khoan/don-hang"<?= $isCurrent('/tai-khoan/don-hang') ? ' aria-current="page"' : '' ?>>Đơn hàng của tôi</a></li>
        <li><a href="/tai-khoan"<?= $path === '/tai-khoan' ? ' aria-current="page"' : '' ?>>Tài khoản</a></li>
      <?php else: ?>
        <li><a href="/dang-nhap"<?= $isCurrent('/dang-nhap') ? ' aria-current="page"' : '' ?>>Đăng nhập / Đăng ký</a></li>
      <?php endif ?>
      <li><a href="/tin-tuc"<?= $isCurrent('/tin-tuc') ? ' aria-current="page"' : '' ?>>Tin tức</a></li>
      <li><a href="/gioi-thieu"<?= $isCurrent('/gioi-thieu') ? ' aria-current="page"' : '' ?>>Giới thiệu</a></li>
      <li><a href="/phuong-thuc-mua-hang"<?= $isCurrent('/phuong-thuc-mua-hang') ? ' aria-current="page"' : '' ?>>Phương thức mua hàng</a></li>
      <li><a href="/lien-he"<?= $isCurrent('/lien-he') ? ' aria-current="page"' : '' ?>>Liên hệ</a></li>
      <?php if ($user !== null): ?>
        <li><button type="submit" form="logoutForm">Đăng xuất</button></li>
      <?php endif ?>
    </ul>
    <div class="mnav__meta">
      <span>Nhận đơn <?= e($hours) ?></span>
      <?php if ($shop['phone'] !== ''): ?><span>Hotline <a href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a></span><?php endif ?>
    </div>
  </div>
</div>
