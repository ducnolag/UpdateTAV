<?php
// Chân trang: thông tin tiệm lấy từ cấu hình (Quản trị > Cấu hình); ô nào để trống thì không hiện
$footShop = shop_info();
$footGet  = static function (string $key): string {
    try {
        return App\Services\Settings::get($key);
    } catch (\Throwable $e) {
        return (string) (App\Services\Settings::DEFAULTS[$key] ?? '');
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
$footCategories = (new App\Services\CatalogService())->categories();
?>
<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div class="footer-brand">
        <img src="/assets/logo.svg" alt="Tiệm Ăn Vặt Ngon Nhất Thế Giới" width="150" height="52" loading="lazy">
        <p>Mì cay 8 cấp độ, mì trộn, đồ ăn vặt và đồ uống. Đặt trên web, tiệm giao tận nơi hoặc bạn ghé tiệm lấy.</p>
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
          <li><a href="/huong-dan/mua-hang">Hướng dẫn mua hàng</a></li>
          <li><a href="/huong-dan/huy-don">Hướng dẫn hủy đơn</a></li>
          <li><a href="/phuong-thuc-mua-hang">Phương thức mua hàng</a></li>
          <li><a href="/tin-tuc">Tin tức</a></li>
          <li><a href="/lien-he">Liên hệ</a></li>
        </ul>
      </div>

      <div class="footer-col">
        <h2>Chính sách</h2>
        <ul>
          <li><a href="/chinh-sach/thanh-toan">Thanh toán</a></li>
          <li><a href="/chinh-sach/giao-hang">Giao hàng</a></li>
          <li><a href="/chinh-sach/doi-tra">Đổi trả</a></li>
          <li><a href="/chinh-sach/san-pham">Về sản phẩm</a></li>
          <li><a href="/chinh-sach/bao-mat">Bảo mật thông tin</a></li>
        </ul>
      </div>

      <div class="footer-col footer-contact">
        <h2>Liên hệ</h2>
        <ul>
          <?php if ($footShop['address'] !== ''): ?>
            <li><?= icon('map-pin') ?><span><?= e($footShop['address']) ?></span></li>
          <?php endif ?>
          <li><?= icon('clock') ?><span>Mở <?= e($footShop['open']) ?> – <?= e($footShop['close']) ?><?= $footShop['overnight'] ? ' sáng hôm sau' : '' ?>, tất cả các ngày kể cả lễ, Tết</span></li>
          <?php if ($footShop['phone'] !== ''): ?>
            <li><?= icon('phone') ?><a href="tel:<?= e($footShop['phone']) ?>"><?= e($footShop['phone']) ?></a></li>
          <?php endif ?>
          <?php if ($footPhone2 !== ''): ?>
            <li><?= icon('headset') ?><a href="tel:<?= e($footPhone2) ?>"><?= e($footPhone2Label) ?></a></li>
          <?php endif ?>
          <?php if ($footShop['email'] !== ''): ?>
            <li><?= icon('mail') ?><a href="mailto:<?= e($footShop['email']) ?>"><?= e($footShop['email']) ?></a></li>
          <?php endif ?>
        </ul>
      </div>
    </div>

    <div class="footer-legal">
      <span>© <?= e(date('Y')) ?> Tiệm Ăn Vặt Ngon Nhất Thế Giới</span>
      <span><a href="/chinh-sach/bao-mat">Bảo mật thông tin</a> · <a href="/chinh-sach/doi-tra">Đổi trả</a></span>
    </div>
  </div>
</footer>
