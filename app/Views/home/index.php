<?php
/**
 * Trang chủ.
 * @var App\Models\Banner[]  $slides
 * @var App\Models\Product[] $bestSellers
 * @var array<int, true>     $withOptions  id món có nhóm lựa chọn
 * @var array                $menu         CatalogService::categoryCovers()
 * @var App\Models\Post[]    $news
 * @var array                $coupons      OfferService::coupons()
 * @var array                $promotions   OfferService::promotions()
 * @var App\Models\DeliveryZone[] $zones
 * @var array                $shop         shop_info()
 */
use App\Core\View;

$hours = $shop['open'] . ' – ' . $shop['close'];
$zoneNames = array_map(static function ($z) { return $z->name; }, $zones);
$deliveryTime = theme('home.order_band.delivery_time');   // '' = ẩn dòng thời gian giao
$shopPhoto    = theme_img('home.shop_band.photo');

// Ảnh trình chiếu đầu tiên là phần tử lớn nhất màn hình đầu (LCP): tải trước, ưu tiên cao
$heroSizes = '(min-width: 1100px) 1100px, 100vw';
if ($slides) {
    page_meta(['preload' => [['href' => $slides[0]->imageUrl, 'srcset' => img_srcset($slides[0]->imageUrl), 'sizes' => $heroSizes]]]);
}

$restaurant = [
    '@context'      => 'https://schema.org',
    '@type'         => 'Restaurant',
    'name'          => $shop['name'],
    'url'           => app_url('/'),
    'image'         => absolute_url(theme_img('home.shop_band.photo', 1200)),
    'logo'          => absolute_url(theme_img('brand.logo')),
    'servesCuisine' => ['Mì cay', 'Mì trộn', 'Đồ ăn vặt'],
    'hasMenu'       => app_url('/san-pham'),
    'acceptsReservations' => false,
    'openingHoursSpecification' => [[
        '@type'     => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        'opens'     => str_pad($shop['open'], 5, '0', STR_PAD_LEFT),
        'closes'    => str_pad($shop['close'], 5, '0', STR_PAD_LEFT),
    ]],
    'areaServed'    => array_map(static function ($n) { return ['@type' => 'AdministrativeArea', 'name' => $n . ', Hà Nội']; }, $zoneNames),
];
if ($shop['address'] !== '') {
    $restaurant['address'] = ['@type' => 'PostalAddress', 'streetAddress' => $shop['address'], 'addressLocality' => 'Hà Nội', 'addressCountry' => 'VN'];
}
if ($shop['phone'] !== '') {
    $restaurant['telephone'] = $shop['phone'];
}
page_meta([
    'title'       => $shop['name'],
    'description' => 'Mì cay 8 cấp độ, mì trộn, đồ ăn vặt và đồ uống. Đặt món trên web, giao ' . implode(', ', $zoneNames) . ', mở ' . $hours . ' hằng ngày.',
    'css'         => ['/css/slider.css', '/css/home.css'],
    'js'          => ['/js/home.js'],
    'jsonld'      => [$restaurant],
]);
?>
<section class="hero" aria-labelledby="heroTitle">
  <?php if ($slides): ?>
    <div class="slider" data-slider aria-roledescription="băng chuyền" aria-label="Chương trình của tiệm">
      <div class="slider__frame">
        <div class="slider__track" data-track>
          <?php foreach ($slides as $i => $slide): ?>
            <div class="slider__slide" role="group" aria-roledescription="trang chiếu" aria-label="<?= e(($i + 1) . ' / ' . count($slides) . ': ' . $slide->title) ?>">
              <?php $pic = img($slide->imageUrl, $slide->title, ['sizes' => $heroSizes, 'priority' => $i === 0, 'class' => 'slider__img']); ?>
              <?php if ($slide->link !== ''): ?>
                <a href="<?= e($slide->link) ?>"<?= $slide->isExternal() ? ' target="_blank" rel="noopener"' : '' ?>><?= $pic ?></a>
              <?php else: ?>
                <?= $pic ?>
              <?php endif ?>
            </div>
          <?php endforeach ?>
        </div>
        <?php if (count($slides) > 1): ?>
          <button type="button" class="slider__btn slider__btn--prev" data-prev aria-label="Trang chiếu trước"><?= icon('chevron-left') ?></button>
          <button type="button" class="slider__btn slider__btn--next" data-next aria-label="Trang chiếu sau"><?= icon('chevron-right') ?></button>
          <div class="slider__controls">
            <div class="slider__dots" role="group" aria-label="Chọn trang chiếu">
              <?php foreach ($slides as $i => $slide): ?>
                <button type="button" class="slider__dot" data-dot="<?= $i ?>" aria-label="Trang chiếu <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
              <?php endforeach ?>
            </div>
            <button type="button" class="slider__pause" data-pause aria-label="Tạm dừng tự chuyển"><?= icon('pause') ?></button>
          </div>
        <?php endif ?>
      </div>
    </div>
  <?php endif ?>

  <?php
  $orderFacts = array_filter([
      ($shop['isOpen'] ? 'Đang nhận đơn' : 'Đang đóng cửa') . ', mở ' . $hours,
      $zoneNames ? 'Giao ' . implode(', ', $zoneNames) : '',
      $deliveryTime,
  ], static function (string $v): bool { return $v !== ''; });
  ?>
  <div class="order-band">
    <div class="wrap order-band__inner">
      <div class="order-band__copy">
        <h1 class="order-band__title" id="heroTitle"><?= e(theme('home.order_band.title')) ?></h1>
        <?php if ($orderFacts): ?>
          <p class="order-band__meta"><?= e(implode(' · ', $orderFacts)) ?></p>
        <?php endif ?>
      </div>
      <a class="btn btn--dark btn--lg order-band__cta" href="/san-pham"><?= e(theme('home.order_band.cta')) ?></a>
    </div>
  </div>
</section>

<?php if ($menu): ?>
<section class="section" aria-labelledby="catTitle">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h2" id="catTitle"><?= e(theme('home.menu.title')) ?></h2>
      <a class="link-arrow" href="/san-pham">Xem cả thực đơn</a>
    </div>
    <ul class="cats">
      <?php foreach ($menu as $item): ?>
        <li>
          <a class="cat" href="<?= e($item['category']->url()) ?>">
            <span class="cat__img"><?= img($item['image'], '', ['sizes' => '(min-width: 1240px) 232px, (min-width: 640px) 19vw, 44vw']) ?></span>
            <span class="cat__name"><?= e($item['category']->name) ?></span>
          </a>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
<?php endif ?>

<?php if ($bestSellers): ?>
<section class="section section--alt" aria-labelledby="bestTitle">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h2" id="bestTitle"><?= e(theme('home.best.title')) ?></h2>
      <a class="link-arrow only-desktop" href="/san-pham?sap-xep=ban-chay">Xem thêm</a>
    </div>
    <div class="p-grid">
      <?php foreach ($bestSellers as $p): ?>
        <?php View::partial('partials/product_card', ['p' => $p, 'hasOptions' => isset($withOptions[$p->id])]) ?>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<section class="pick-band" aria-labelledby="pickTitle">
  <div class="wrap pick-band__inner">
    <div class="pick-band__text">
      <h2 class="pick-band__title" id="pickTitle"><?= e(theme('home.picker.title')) ?></h2>
      <p><?= e(theme('home.picker.text')) ?></p>
      <button type="button" class="btn btn--lg pick-band__btn" data-picker><?= e(theme('home.picker.button')) ?></button>
    </div>
    <div class="pick-band__photos" aria-hidden="true">
      <?php foreach (array_slice($menu, 0, 3) as $item): ?>
        <?= img($item['image'], '', ['sizes' => '(min-width: 1024px) 220px, 30vw']) ?>
      <?php endforeach ?>
    </div>
  </div>
</section>

<?php if ($coupons || $promotions): ?>
<section class="section" aria-labelledby="dealTitle">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h2" id="dealTitle"><?= e(theme('home.deals.title')) ?></h2>
      <a class="link-arrow" href="/khuyen-mai">Tất cả ưu đãi</a>
    </div>
    <?php if ($coupons): ?>
    <div class="deals scroller">
      <?php foreach (array_slice($coupons, 0, 4) as $coupon): ?>
        <div class="ticket">
          <?php [$stubSmall, $stubBig] = coupon_stub($coupon['title']); ?>
          <div class="ticket__value"><small><?= e($stubSmall) ?></small><?= e($stubBig) ?></div>
          <div class="ticket__body">
            <p class="ticket__title"><?= e($coupon['title']) ?></p>
            <p class="ticket__cond"><?= e($coupon['conditions'][0] ?? '') ?></p>
            <div class="ticket__code">
              <code><?= e($coupon['code']) ?></code>
              <button type="button" class="btn btn--soft btn--sm" data-copy="<?= e($coupon['code']) ?>">Chép mã</button>
            </div>
          </div>
        </div>
      <?php endforeach ?>
    </div>
    <?php endif ?>
    <?php if ($promotions): ?>
    <ul class="promo-rows">
      <?php foreach ($promotions as $promo): ?>
        <li>
          <span class="promo-rows__name"><?= e($promo['name']) ?></span>
          <span class="promo-rows__what"><?= e($promo['summary']) ?></span>
          <span class="promo-rows__when"><?= $promo['window'] !== null ? e($promo['window']) : 'Cả ngày' ?><?= $promo['isNow'] ? ' · đang áp dụng' : '' ?></span>
        </li>
      <?php endforeach ?>
    </ul>
    <?php endif ?>
  </div>
</section>
<?php endif ?>

<section class="shop-band" aria-labelledby="shopTitle">
  <?php if ($shopPhoto !== ''): ?><?= img($shopPhoto, '', ['sizes' => '100vw', 'class' => 'shop-band__bg']) ?><?php endif ?>
  <div class="wrap shop-band__inner">
    <h2 class="shop-band__title" id="shopTitle"><?= e(theme('home.shop_band.title')) ?></h2>
    <p><?= e(rtrim(theme('home.shop_band.text'), '. ')) ?><?= $zones && !array_filter($zones, static function ($z) { return $z->shippingFee > 0; }) ? ', và hiện tiệm miễn phí giao ở cả ' . e(count($zones)) . ' quận' : '' ?>.</p>
    <dl class="shop-band__facts">
      <div><dt>Giờ nhận đơn</dt><dd><?= e($hours) ?><?= $shop['overnight'] ? ' sáng hôm sau' : '' ?>, cả lễ, Tết</dd></div>
      <?php if ($zoneNames): ?><div><dt>Khu vực giao</dt><dd><?= e(implode(', ', $zoneNames)) ?></dd></div><?php endif ?>
      <?php if ($shop['address'] !== ''): ?><div><dt>Địa chỉ</dt><dd><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($shop['address'])) ?>" target="_blank" rel="noopener"><?= e($shop['address']) ?></a></dd></div><?php endif ?>
    </dl>
    <div class="shop-band__actions">
      <a class="btn btn--lg" href="/gioi-thieu">Về tiệm</a>
      <?php if ($shop['phone'] !== ''): ?><a class="btn btn--lg shop-band__ghost" href="tel:<?= e($shop['phone']) ?>">Gọi <?= e($shop['phone']) ?></a><?php endif ?>
    </div>
  </div>
</section>

<?php View::partial('home/_co-folder') ?>
<?php View::partial('home/_news', ['news' => $news]) ?>
