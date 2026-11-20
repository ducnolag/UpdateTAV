<?php
/**
 * Trang Giới thiệu. Ảnh đều là ảnh của tiệm trong public/uploads (trang cũ dùng ảnh liên kết từ website khác).
 * @var array $covers CatalogService::categoryCovers()
 * @var array $shop   shop_info()
 */
use App\Core\View;

// Lời giới thiệu ngắn cho từng danh mục, theo slug
$blurbs = [
    'micay'  => '8 cấp độ cay từ cấp 0 đến cấp 7, nước dùng hầm xương, hải sản tươi.',
    'mitron' => 'Sốt trộn đủ vị mặn, ngọt, chua, cay; món khách quay lại gọi nhiều nhất.',
    'anvat'  => 'Viên chiên, xiên que, gà giòn, khoai... nóng giòn, chấm tương.',
    'ankem'  => 'Trứng, xúc xích, chả, topping thêm cho tô mì đầy đặn.',
    'douong' => 'Trà trái cây, soda, nước ngọt; đồ uống giao đi luôn tách đá riêng.',
];
page_meta([
    'title'       => 'Giới thiệu',
    'description' => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới: bốn người bạn mê ẩm thực đường phố, bán mì cay, mì trộn và đồ ăn vặt ở Đống Đa, Hà Nội.',
    'css'         => ['/css/content.css', '/css/home.css'],
    'image'       => '/uploads/home/feature/feature1-1200.webp',
]);
?>
<section class="about-hero">
  <div class="wrap about-hero__grid">
    <div class="about-hero__text">
      <?php View::partial('partials/breadcrumb', ['items' => [['name' => 'Giới thiệu']]]) ?>
      <h1 class="h1">Tiệm Ăn Vặt Ngon Nhất Thế Giới</h1>
      <p class="lead">Cái tên nghe hơi “to”, nhưng với tiệm đó là lời tự nhắc mỗi ngày: món nào trao tay khách cũng phải là một niềm vui trọn vẹn.</p>
      <div class="about-hero__actions">
        <a class="btn btn--lg" href="/san-pham">Xem thực đơn</a>
        <a class="btn btn--ghost btn--lg" href="/lien-he">Liên hệ tiệm</a>
      </div>
    </div>
    <div class="about-hero__photo">
      <?= img('/uploads/pages/ptmh/mi_tron.jpg', 'Đĩa mì trộn thập cẩm với tôm, xúc xích, trứng cút và rau củ', ['sizes' => '(min-width: 1024px) 560px, 100vw', 'priority' => true]) ?>
    </div>
  </div>
</section>

<?php View::partial('home/_co-folder') ?>

<section class="section section--cream" aria-labelledby="placeTitle">
  <div class="wrap about-place">
    <div>
      <h2 class="h2" id="placeTitle">Ghé tiệm ăn tại chỗ</h2>
      <p class="lead">Quầy bếp mở, biển hiệu Mì Trộn và chữ neon “Ăn vặt” trên tường. Bạn ghé ăn tại chỗ, hoặc đặt trên web để tiệm giao tận nơi.</p>
      <ul class="about-facts">
        <li><?= icon('clock') ?> Mở <?= e($shop['open']) ?> – <?= e($shop['close']) ?> mỗi ngày, kể cả lễ, Tết</li>
        <?php if ($shop['address'] !== ''): ?><li><?= icon('map-pin') ?> <?= e($shop['address']) ?></li><?php endif ?>
      </ul>
    </div>
    <div class="about-place__photos">
      <?= img('/uploads/home/feature/feature1.png', 'Ảnh ghép bên trong tiệm: quầy, biển hiệu, logo và khách', ['sizes' => '(min-width: 1024px) 620px, 100vw']) ?>
    </div>
  </div>
</section>

<?php if ($covers): ?>
<section class="section" aria-labelledby="menuTitle">
  <div class="wrap">
    <div class="section__head">
      <h2 class="h2" id="menuTitle">Tiệm bán gì</h2>
      <a class="link-arrow" href="/san-pham">Cả thực đơn <?= icon('arrow-right', 'ico--sm') ?></a>
    </div>
    <ul class="about-menu">
      <?php foreach ($covers as $cover): ?>
        <li>
          <a class="about-menu__item" href="<?= e($cover['category']->url()) ?>">
            <?= img($cover['image'], '', ['sizes' => '120px', 'width' => 120, 'height' => 120]) ?>
            <span>
              <strong><?= e($cover['category']->name) ?></strong>
              <span class="muted"><?= e($blurbs[$cover['category']->slug] ?? ($cover['category']->productCount . ' món')) ?></span>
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
    <h2 class="h2" id="valuesTitle">Ba điều tiệm giữ</h2>
    <ol class="values">
      <li><h3>Nguyên liệu rõ nguồn</h3><p>Không dùng nguyên liệu trôi nổi. Rau phải tươi, thịt phải sạch, có nguồn gốc xuất xứ.</p></li>
      <li><h3>Thực đơn luôn mới</h3><p>Tiệm thử món mới theo khẩu vị của khách để thực đơn không bị nhàm.</p></li>
      <li><h3>Phục vụ tận tâm</h3><p>Khách hài lòng là thước đo của tiệm. Có gì chưa ổn, tiệm sửa ngay.</p></li>
    </ol>
    <p class="about-more">Đọc thêm <a class="link" href="/chinh-sach/san-pham">chính sách về sản phẩm</a> và <a class="link" href="/chinh-sach/giao-hang">cách tiệm giao hàng</a>.</p>
  </div>
</section>
