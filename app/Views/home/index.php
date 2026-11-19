<?php
/**
 * Trang chủ: món thật của tiệm lên trước, rồi thực đơn theo nhóm, món bán chạy, nơi và giờ tiệm giao.
 *
 * @var App\Models\Product[] $bestSellers  món bán chạy, xếp theo số phần đã bán
 * @var array<int, array{category: App\Models\Category, cover: App\Models\Product|null}> $menu
 */
$shop  = shop_info();
$hours = $shop['open'] . ' – ' . $shop['close'] . ($shop['overnight'] ? ' sáng' : '');
$hero  = $bestSellers[0] ?? null;
$heroImage = $hero !== null && $hero->imageUrl ? $hero->imageUrl : null;

$totalDishes = 0;
foreach ($menu as $entry) {
    $totalDishes += $entry['category']->productCount;
}

page_meta([
    'title'       => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới: mì cay, mì trộn, đồ ăn vặt giao tận nơi ở Hà Nội',
    'description' => 'Mì cay, mì trộn, đồ ăn vặt và đồ uống nấu khi bạn đặt. Giao trong 30–45 phút tại Đống Đa, Hoàn Kiếm, Hai Bà Trưng, nhận đơn ' . $hours . ' mỗi ngày.',
    'canonical'   => '/',
    'css'         => ['/css/home.css'],
    'preload'     => $heroImage ? [$heroImage] : [],
    'image'       => $heroImage ?? '/assets/product/micay/1.png',
    // Dữ liệu có cấu trúc cho máy tìm kiếm: chỉ gồm thông tin thật của tiệm, không có điểm đánh giá
    'jsonld'      => [[
        '@context'   => 'https://schema.org',
        '@type'      => 'Restaurant',
        'name'       => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
        'url'        => app_url('/'),
        'image'      => app_url($heroImage ?? '/assets/product/micay/1.png'),
        'logo'       => app_url('/assets/logo.svg'),
        'telephone'  => $shop['phone'],
        'email'      => $shop['email'],
        'servesCuisine' => ['Mì cay', 'Mì trộn', 'Đồ ăn vặt'],
        'address'    => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => '68 Ngõ Trung Tiền, P. Khâm Thiên',
            'addressLocality' => 'Đống Đa',
            'addressRegion'   => 'Hà Nội',
            'addressCountry'  => 'VN',
        ],
        'areaServed' => ['Đống Đa, Hà Nội', 'Hoàn Kiếm, Hà Nội', 'Hai Bà Trưng, Hà Nội'],
        'openingHoursSpecification' => [[
            '@type'     => 'OpeningHoursSpecification',
            'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            'opens'     => str_pad($shop['open'], 5, '0', STR_PAD_LEFT),
            'closes'    => str_pad($shop['close'], 5, '0', STR_PAD_LEFT),
        ]],
        'hasMenu' => app_url('/san-pham'),
        'sameAs'  => [
            'https://www.facebook.com/profile.php?id=61584098903755',
            'https://www.instagram.com/tiem_an_vat_ngon_nhat_the_gioi/',
            'https://www.tiktok.com/@tiemanvatntg',
        ],
    ]],
]);
?>

<!-- 1. Mở đầu: nền đúng màu nền ảnh món, nên đĩa mì như đặt thẳng lên trang -->
<section class="hero" aria-labelledby="hero-title">
  <div class="wrap hero__in">
    <div class="hero__text enter">
      <p class="lamp" data-open="<?= $shop['isOpen'] ? '1' : '0' ?>">
        <?= $shop['isOpen'] ? 'Đang mở, nhận đơn đến ' . e($shop['close']) : 'Đã nghỉ, mở lại lúc ' . e($shop['open']) ?>
      </p>
      <h1 class="display" id="hero-title">Mì cay, mì trộn giao tận nơi đến <?= e($shop['close']) ?> sáng</h1>
      <p class="lead">Món nấu khi bạn đặt, giao trong 30–45 phút quanh Đống Đa, Hoàn Kiếm và Hai Bà Trưng. Đặt trên web rẻ hơn 10% so với ShopeeFood và GrabFood.</p>
      <div class="btn-row">
        <a class="btn btn--primary" href="/san-pham">Xem thực đơn <?= icon('arrow-right') ?></a>
        <a class="btn" href="/san-pham" data-pick-open><?= icon('dices') ?> Chọn giúp tôi một món</a>
      </div>
    </div>

    <?php if ($hero !== null && $heroImage): ?>
      <a class="hero__dish" href="<?= e($hero->url()) ?>">
        <img src="<?= e($heroImage) ?>" alt="<?= e($hero->name) ?>" width="640" height="640" fetchpriority="high" decoding="async">
        <span class="hero__tag">
          <span class="hero__tag-top">Bán chạy nhất</span>
          <span class="hero__tag-name"><?= e($hero->name) ?></span>
          <span class="price"><?= e(money($hero->price)) ?></span>
        </span>
      </a>
    <?php endif ?>
  </div>
</section>

<!-- 2. Thực đơn theo nhóm: hai nhóm mì to, các nhóm còn lại nhỏ hơn -->
<?php if ($menu): ?>
<section class="section" aria-labelledby="menu-title">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h1" id="menu-title">Thực đơn</h2>
      <a class="link link-arrow" href="/san-pham">Xem cả <?= e($totalDishes) ?> món <?= icon('arrow-right') ?></a>
    </div>
    <ul class="cats">
      <?php foreach ($menu as $entry): ?>
        <?php $c = $entry['category']; $cover = $entry['cover']; ?>
        <li class="cats__item">
          <a class="cats__link" href="<?= e($c->url()) ?>">
            <span class="cats__name"><?= e($c->name) ?></span>
            <span class="cats__count"><?= e($c->productCount) ?> món</span>
            <?php if ($cover !== null && $cover->imageUrl): ?>
              <img class="no-mark" src="<?= e($cover->imageUrl) ?>" alt="" width="640" height="640" loading="lazy" decoding="async">
            <?php endif ?>
          </a>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
<?php endif ?>

<!-- 3. Món bán chạy: lấy từ CSDL, số thứ tự là thứ hạng theo số phần đã bán -->
<?php if ($bestSellers): ?>
<section class="section section--flush" aria-labelledby="best-title">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h1" id="best-title">Bán chạy nhất</h2>
      <p class="text-2">Xếp theo số phần tiệm đã bán</p>
    </div>
    <ol class="pgrid ranked">
      <?php foreach ($bestSellers as $i => $p): ?>
        <?php $off = discount_percent($p->price, $p->priceOld); ?>
        <li class="pcard<?= $p->isSoldOut() ? ' is-sold-out' : '' ?>">
          <div class="pcard__photo">
            <img src="<?= e($p->imageUrl ?: '/assets/logo.svg') ?>" alt="" width="640" height="640" loading="lazy" decoding="async">
            <span class="ranked__no" aria-hidden="true"><?= e($i + 1) ?></span>
            <?php if ($p->isSoldOut()): ?>
              <span class="pcard__tags"><span class="tag">Tạm hết</span></span>
            <?php elseif ($off > 0): ?>
              <span class="pcard__tags"><span class="tag tag--sale">−<?= e($off) ?>%</span></span>
            <?php endif ?>
          </div>
          <h3 class="pcard__name"><a href="<?= e($p->url()) ?>"><?= e($p->name) ?></a></h3>
          <p class="pcard__meta">
            <span class="price"><?= e(money($p->price)) ?></span>
            <?php if ($p->isOnSale()): ?>
              <span class="price-old"><span class="sr-only">Giá cũ </span><?= e(money($p->priceOld)) ?></span>
            <?php endif ?>
          </p>
        </li>
      <?php endforeach ?>
    </ol>
  </div>
</section>
<?php endif ?>

<!-- 4. Giao hàng: dải tối duy nhất của trang, tên ba quận đặt chữ lớn -->
<section class="ship" aria-labelledby="ship-title">
  <div class="wrap ship__in">
    <div>
      <h2 class="h2" id="ship-title">Tiệm giao trong <span class="nowrap">30–45 phút</span>, tại ba quận</h2>
      <p class="ship__areas">Đống Đa<br>Hoàn Kiếm<br>Hai Bà Trưng</p>
    </div>
    <dl class="ship__facts">
      <div>
        <dt><?= icon('clock') ?> Giờ nhận đơn</dt>
        <dd><?= e($hours) ?>, tất cả các ngày trong tuần, kể cả ngày lễ và Tết.</dd>
      </div>
      <div>
        <dt><?= icon('bike') ?> Khu vực giao</dt>
        <dd>Trong bán kính dưới 5 km để món còn nóng khi đến tay bạn. Phí giao tính theo từng khu vực và hiện rõ ở bước thanh toán.</dd>
      </div>
      <div>
        <dt><?= icon('package') ?> Đóng gói</dt>
        <dd>Đồ nóng được giữ nhiệt, đồ uống để đá riêng.</dd>
      </div>
      <div>
        <dt><?= icon('store') ?> Ở quận khác</dt>
        <dd>Bạn đặt trước rồi ghé lấy tại tiệm: 68 Ngõ Trung Tiền, Khâm Thiên, Đống Đa.</dd>
      </div>
    </dl>
    <a class="link link-arrow ship__more" href="/page/Policy/shipping-policy.html">Xem chính sách giao hàng <?= icon('arrow-right') ?></a>
  </div>
</section>

<?php \App\Core\View::partial('home/_co-folder') ?>
