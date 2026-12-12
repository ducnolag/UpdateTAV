<?php
// Chân trang: thông tin tiệm lấy từ cấu hình (Quản trị > Cấu hình); ô nào để trống thì không hiện
$footShop = shop_info();
$footGet  = static function (string $key): string {
    try {
        return App\Services\System\Settings::get($key);
    } catch (\Throwable $e) {
        return (string) (App\Services\System\Settings::DEFAULTS[$key] ?? '');
    }
};
$footPhone2 = $footGet('store_phone_2');
// Tổng đài 1800/1900 viết tách cho dễ đọc: 19001533 -> 1900-1533
$footPhone2Label = preg_replace('/^(1[89]00)(\d+)$/', '$1-$2', $footPhone2);
$footSocial = [
    ['social_facebook',  'Facebook',  'facebook'],
    ['social_instagram', 'Instagram', 'instagram'],
    ['social_tiktok',    'TikTok',    'tiktok'],
];
$footCategories = (new App\Services\Catalog\CatalogService())->categories();
try {
    $footPages = (new App\Services\Promotion\ContentPageService())->list();
} catch (\Throwable $e) {
    error_log('Không tải được danh sách trang thông tin: ' . $e->getMessage());
    $footPages = [];
    foreach (App\Services\Promotion\ContentPageService::PAGES as $key => $page) {
        $footPages[] = ['path' => '/' . $key, 'title' => $page['title'], 'section' => $page['section']];
    }
}
?>
<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <img src="<?= e(theme_img('brand.logo')) ?>" alt="<?= e(shop_info()['name']) ?>" <?= theme_img_attrs('brand.logo', 150, 52) ?> loading="lazy">
        <?php if (theme('footer.blurb') !== ''): ?><p><?= e(theme('footer.blurb')) ?></p><?php endif ?>
        <div class="socials">
          <?php foreach ($footSocial as [$footKey, $footLabel, $footIcon]): ?>
            <?php $footUrl = $footGet($footKey); ?>
            <?php if ($footUrl !== ''): ?>
              <a href="<?= e($footUrl) ?>" target="_blank" rel="noopener" aria-label="<?= e($footLabel) ?> của tiệm (mở tab mới)"><?= icon($footIcon) ?></a>
            <?php endif ?>
          <?php endforeach ?>
        </div>
      </div>

      <div class="footer-col">
        <h2>Thực đơn</h2>
        <ul>
          <?php foreach ($footCategories as $footCategory): ?>
            <li><a href="<?= e($footCategory->url()) ?>"><?= e($footCategory->name) ?></a></li>
          <?php endforeach ?>
          <li><a href="/khuyen-mai">Khuyến mãi</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h2>Hỗ trợ</h2>
        <ul>
          <?php foreach ($footPages as $footPage): ?><?php if ($footPage['section'] === 'guide' && empty($footPage['isHidden'])): ?><li><a href="<?= e($footPage['path']) ?>"><?= e($footPage['title']) ?></a></li><?php endif ?><?php endforeach ?>
          <li><a href="/phuong-thuc-mua-hang">Phương thức mua hàng</a></li>
          <li><a href="/tin-tuc">Tin tức</a></li>
          <li><a href="/lien-he">Liên hệ</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h2>Chính sách</h2>
        <ul>
          <?php foreach ($footPages as $footPage): ?><?php if ($footPage['section'] === 'policy' && empty($footPage['isHidden'])): ?><li><a href="<?= e($footPage['path']) ?>"><?= e($footPage['title']) ?></a></li><?php endif ?><?php endforeach ?>
        </ul>
      </div>

      <div class="footer-col footer-contact">
        <h2>Liên hệ</h2>
        <ul>
          <?php if ($footShop['address'] !== ''): ?>
            <li><span><?= e($footShop['address']) ?></span></li>
          <?php endif ?>
          <li><span>Mở <?= e($footShop['open']) ?> – <?= e($footShop['close']) ?> hằng ngày</span></li>
          <?php if ($footShop['phone'] !== ''): ?>
            <li><a href="tel:<?= e($footShop['phone']) ?>"><?= e($footShop['phone']) ?></a></li>
          <?php endif ?>
          <?php if ($footPhone2 !== ''): ?>
            <li><a href="tel:<?= e($footPhone2) ?>"><?= e($footPhone2Label) ?></a></li>
          <?php endif ?>
          <?php if ($footShop['email'] !== ''): ?>
            <li><a href="mailto:<?= e($footShop['email']) ?>"><?= e($footShop['email']) ?></a></li>
          <?php endif ?>
        </ul>
      </div>
    </div>

    <div class="footer-legal">
      <span>© <?= e(date('Y')) ?> <?= e(shop_info()['name']) ?></span>
    </div>
  </div>
</footer>
