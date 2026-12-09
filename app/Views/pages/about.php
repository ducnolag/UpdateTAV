<?php
/**
 * Trang Giới thiệu. Ảnh đều là ảnh của tiệm trong public/uploads (trang cũ dùng ảnh liên kết từ website khác).
 * @var array $covers CatalogService::categoryCovers()
 * @var array $shop   shop_info()
 */
use App\Core\View;

// Lời giới thiệu ngắn cho từng danh mục (chủ tiệm sửa ở Quản trị > Giao diện); danh mục mới chưa có lời thì hiện số món
$blurb = static function ($category): string {
    $key = 'about.menu.blurb.' . $category->slug;
    $text = App\Services\Promotion\ThemeRegistry::has($key) ? theme($key) : '';
    return $text !== '' ? $text : $category->productCount . ' món';
};
$placePhoto = theme_img('about.place.photo');
page_meta([
    'title'       => 'Giới thiệu',
    'description' => theme('about.meta_description'),
    'css'         => ['/css/content.css', '/css/home.css'],
    'image'       => theme_img('about.place.photo', 1200),
]);
?>
<section class="about-hero">
  <div class="wrap about-hero__grid">
    <div class="about-hero__text">
      <?php View::partial('partials/breadcrumb', ['items' => [['name' => 'Giới thiệu']]]) ?>
      <h1 class="h1"><?= e(theme('about.hero.title')) ?></h1>
      <p class="lead"><?= e(theme('about.hero.lead')) ?></p>
      <div class="about-hero__actions">
        <a class="btn btn--lg" href="/san-pham">Xem thực đơn</a>
        <a class="btn btn--ghost btn--lg" href="/lien-he">Liên hệ tiệm</a>
      </div>
    </div>
    <div class="about-hero__photo">
      <?= img(theme_img('about.hero.photo'), theme('about.hero.photo_alt'), ['sizes' => '(min-width: 1024px) 560px, 100vw', 'priority' => true]) ?>
    </div>
  </div>
</section>

<?php View::partial('home/_co-folder') ?>

<section class="section section--cream" aria-labelledby="placeTitle">
  <div class="wrap about-place">
    <div>
      <h2 class="h2" id="placeTitle"><?= e(theme('about.place.title')) ?></h2>
      <p class="lead"><?= e(theme('about.place.lead')) ?></p>
      <ul class="about-facts">
        <li><?= icon('clock') ?><span>Mở <?= e($shop['open']) ?> – <?= e($shop['close']) ?> hằng ngày</span></li>
        <?php if ($shop['address'] !== ''): ?><li><?= icon('map-pin') ?><span><?= e($shop['address']) ?></span></li><?php endif ?>
      </ul>
    </div>
    <?php if ($placePhoto !== ''): ?>
    <div class="about-place__photos">
      <?= img($placePhoto, theme('about.place.photo_alt'), ['sizes' => '(min-width: 1024px) 620px, 100vw']) ?>
    </div>
    <?php endif ?>
  </div>
</section>

<?php if ($covers): ?>
<section class="section" aria-labelledby="menuTitle">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h2" id="menuTitle"><?= e(theme('about.menu.title')) ?></h2>
      <a class="link-arrow" href="/san-pham">Cả thực đơn</a>
    </div>
    <ul class="about-menu">
      <?php foreach ($covers as $cover): ?>
        <li>
          <a class="about-menu__item" href="<?= e($cover['category']->url()) ?>">
            <?= img($cover['image'], '', ['sizes' => '120px', 'width' => 120, 'height' => 120]) ?>
            <span>
              <strong><?= e($cover['category']->name) ?></strong>
              <span class="muted"><?= e($blurb($cover['category'])) ?></span>
            </span>
          </a>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
<?php endif ?>

<section class="section section--cream" aria-labelledby="valuesTitle">
  <div class="wrap">
    <h2 class="h2" id="valuesTitle"><?= e(theme('about.values.title')) ?></h2>
    <ol class="values">
      <?php foreach ([1, 2, 3] as $n): ?>
      <li><h3><?= e(theme("about.values.$n.title")) ?></h3><p><?= e(theme("about.values.$n.text")) ?></p></li>
      <?php endforeach ?>
    </ol>
    <p class="about-more">Đọc thêm <a class="link" href="/chinh-sach/san-pham">chính sách về sản phẩm</a> và <a class="link" href="/chinh-sach/giao-hang">cách tiệm giao hàng</a>.</p>
  </div>
</section>
