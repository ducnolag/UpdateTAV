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

// Ảnh trình chiếu đầu tiên là phần tử lớn nhất màn hình đầu (LCP): tải trước, ưu tiên cao
$heroSizes = '(min-width: 1024px) 860px, (min-width: 640px) 80vw, 100vw';
if ($slides) {
    page_meta(['preload' => [['href' => $slides[0]->imageUrl, 'srcset' => img_srcset($slides[0]->imageUrl), 'sizes' => $heroSizes]]]);
}

$restaurant = [
    '@context'      => 'https://schema.org',
    '@type'         => 'Restaurant',
    'name'          => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
    'url'           => app_url('/'),
    'image'         => app_url('/uploads/home/feature/feature2-1200.webp'),
    'logo'          => app_url('/assets/logo.svg'),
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
    'title'       => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
    'description' => 'Mì cay 8 cấp độ, mì trộn, đồ ăn vặt và đồ uống. Đặt món trên web, giao ' . implode(', ', $zoneNames) . ', mở ' . $hours . ' hằng ngày.',
    'css'         => ['/css/home.css'],
    'js'          => ['/js/home.js'],
    'jsonld'      => [$restaurant],
]);
?>
<section class="hero" aria-labelledby="heroTitle">
  <?php if ($slides): ?>
    <div class="slider" data-slider aria-roledescription="băng chuyền" aria-label="Chương trình của tiệm">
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
        <div class="slider__controls">
          <button type="button" class="slider__btn" data-prev aria-label="Trang chiếu trước"><?= icon('chevron-left') ?></button>
          <div class="slider__dots" role="group" aria-label="Chọn trang chiếu">
            <?php foreach ($slides as $i => $slide): ?>
              <button type="button" class="slider__dot" data-dot="<?= $i ?>" aria-label="Trang chiếu <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button>
            <?php endforeach ?>
          </div>
          <button type="button" class="slider__btn" data-next aria-label="Trang chiếu sau"><?= icon('chevron-right') ?></button>
          <button type="button" class="slider__btn" data-pause aria-label="Tạm dừng tự chuyển"><?= icon('pause') ?></button>
        </div>
      <?php endif ?>
    </div>
  <?php endif ?>

  <div class="wrap">
    <div class="order-panel">
      <div class="order-panel__text">
        <h1 class="h2" id="heroTitle">Mì cay, mì trộn và đồ ăn vặt giao tận nơi</h1>
        <p class="muted">Đặt trên web, tiệm nấu ngay và giao trong 30–45 phút.</p>
      </div>
      <ul class="order-panel__facts">
        <li>
          <?= icon('clock') ?>
          <span><strong><?= $shop['isOpen'] ? 'Đang nhận đơn' : 'Đang đóng cửa' ?></strong>Mở <?= e($hours) ?> hằng ngày</span>
        </li>
        <?php if ($zoneNames): ?>
          <li><?= icon('bike') ?><span><strong>Giao <?= e(count($zoneNames)) ?> quận</strong><?= e(implode(', ', $zoneNames)) ?></span></li>
        <?php endif ?>
      </ul>
      <a class="btn btn--lg order-panel__cta" href="/san-pham">Xem thực đơn <?= icon('arrow-right') ?></a>
    </div>
  </div>
</section>

<?php if ($menu): ?>
<section class="section section--tight" aria-labelledby="catTitle">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h3" id="catTitle">Thực đơn của Tiệm</h2>
      <a class="link-arrow" href="/san-pham">Cả thực đơn <?= icon('arrow-right', 'ico--sm') ?></a>
    </div>
    <ul class="cats">
      <?php foreach ($menu as $item): ?>
        <li>
          <a class="cat" href="<?= e($item['category']->url()) ?>">
            <span class="cat__img"><?= img($item['image'], '', ['sizes' => '(min-width: 1024px) 180px, 30vw']) ?></span>
            <span class="cat__name"><?= e($item['category']->name) ?></span>
          </a>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
<?php endif ?>

<?php if ($bestSellers): ?>
<section class="section" aria-labelledby="bestTitle">
  <div class="wrap">
    <div class="section__head">
      <div>
        <h2 class="h2" id="bestTitle">Món bán chạy</h2>
        <p>Khách đặt nhiều nhất trên web. Bấm + để thêm vào giỏ.</p>
      </div>
      <a class="link-arrow only-desktop" href="/san-pham?sap-xep=ban-chay">Xem thêm <?= icon('arrow-right', 'ico--sm') ?></a>
    </div>
    <div class="p-grid">
      <?php foreach ($bestSellers as $p): ?>
        <?php View::partial('partials/product_card', ['p' => $p, 'hasOptions' => isset($withOptions[$p->id])]) ?>
      <?php endforeach ?>
    </div>
  </div>
</section>
<?php endif ?>

<?php if ($coupons || $promotions): ?>
<section class="section section--cream" aria-labelledby="dealTitle">
  <div class="wrap">
    <div class="section__head">
      <div>
        <h2 class="h2" id="dealTitle">Ưu đãi đang chạy</h2>
        <p>Nhập mã ở bước thanh toán. Khuyến mãi tự động thì tiệm trừ sẵn.</p>
      </div>
      <a class="link-arrow" href="/khuyen-mai">Tất cả ưu đãi <?= icon('arrow-right', 'ico--sm') ?></a>
    </div>
    <?php if ($promotions): ?>
    <div class="deals deals--auto scroller">
      <?php foreach ($promotions as $promo): ?>
        <div class="deal-auto">
          <span class="badge<?= $promo['isNow'] ? '' : ' badge--muted' ?>"><?= $promo['isNow'] ? 'Đang áp dụng' : 'Sắp tới' ?></span>
          <h3 class="deal-auto__title"><?= e($promo['name']) ?></h3>
          <p class="small"><?= e($promo['summary']) ?></p>
          <p class="small muted"><?= icon('clock', 'ico--sm') ?> <?= $promo['window'] !== null ? e($promo['window']) . ' hằng ngày' : 'Cả ngày' ?></p>
        </div>
      <?php endforeach ?>
    </div>
    <?php endif ?>
    <?php if ($coupons): ?>
    <div class="deals deals--codes scroller">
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
  </div>
</section>
<?php endif ?>

<section class="section" aria-labelledby="pickTitle">
  <div class="wrap">
    <div class="pick-band">
      <div class="pick-band__photos" aria-hidden="true">
        <?php foreach (array_slice($menu, 0, 3) as $item): ?>
          <?= img($item['image'], '', ['sizes' => '160px']) ?>
        <?php endforeach ?>
      </div>
      <div class="pick-band__text">
        <h2 class="h2" id="pickTitle">Hôm nay ăn gì?</h2>
        <p>Phân vân giữa mì cay với mì trộn? Bấm một cái, tiệm chọn giúp một món đang bán, thích thì thêm luôn vào giỏ.</p>
        <button type="button" class="btn btn--lg" data-picker><?= icon('dices') ?> Chọn giúp tôi</button>
      </div>
    </div>
  </div>
</section>

<section class="section section--cream" aria-labelledby="deliveryTitle">
  <div class="wrap visit">
    <div class="visit__info">
      <h2 class="h2" id="deliveryTitle">Giao hàng và giờ mở cửa</h2>
      <dl class="visit__list">
        <div>
          <dt><?= icon('clock') ?> Giờ nhận đơn</dt>
          <dd><?= e($hours) ?><?= $shop['overnight'] ? ' (sáng hôm sau)' : '' ?>, tất cả các ngày kể cả lễ, Tết</dd>
        </div>
        <?php if ($zones): ?>
          <div>
            <dt><?= icon('bike') ?> Khu vực giao</dt>
            <dd>
              <ul class="zone-list">
                <?php foreach ($zones as $zone): ?>
                  <li><span><?= e($zone->name) ?></span><span class="num"><?= $zone->shippingFee > 0 ? e(money($zone->shippingFee)) : 'Miễn phí giao' ?></span></li>
                <?php endforeach ?>
              </ul>
              <span class="hint">Ở quận khác, bạn chọn "Đến lấy tại tiệm" khi thanh toán.</span>
            </dd>
          </div>
        <?php endif ?>
        <?php if ($shop['address'] !== ''): ?>
          <div>
            <dt><?= icon('map-pin') ?> Địa chỉ tiệm</dt>
            <dd><a class="link" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($shop['address'])) ?>" target="_blank" rel="noopener"><?= e($shop['address']) ?></a></dd>
          </div>
        <?php endif ?>
        <div>
          <dt><?= icon('package') ?> Đóng gói</dt>
          <dd>Đồ nóng trong túi giữ nhiệt, đồ uống tách đá riêng.</dd>
        </div>
      </dl>
      <?php if ($shop['phone'] !== ''): ?>
        <a class="btn btn--ghost" href="tel:<?= e($shop['phone']) ?>"><?= icon('phone') ?> Gọi tiệm <?= e($shop['phone']) ?></a>
      <?php endif ?>
    </div>
    <div class="visit__photo">
      <?= img('/uploads/home/feature/feature2.png', 'Bên trong tiệm: quầy bếp, biển hiệu Mì Trộn và khách đang gọi món', ['sizes' => '(min-width: 1024px) 600px, 100vw']) ?>
    </div>
  </div>
</section>

<?php View::partial('home/_co-folder') ?>
<?php View::partial('home/_news', ['news' => $news]) ?>
