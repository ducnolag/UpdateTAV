<?php
// Thông tin cửa hàng lấy từ cấu hình (Quản trị > Cấu hình); ô nào để trống thì không hiện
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
    ['social_facebook',  'Facebook',  'fa-facebook-f'],
    ['social_instagram', 'Instagram', 'fa-instagram'],
    ['social_tiktok',    'TikTok',    'fa-tiktok'],
];
?>
<footer class="footer">
  <div class="footer_container">
    <div class="footer_grid">
      <!-- Cột 1: Logo + Liên hệ -->
      <div class="footer_col box1">
        <a class="footer_logo" href="/" aria-label="Trang chủ">
          <img src="/assets/logo.svg" alt="Tiệm Ăn Vặt Ngon Nhất Thế Giới">
        </a>
        <ul class="footer_contact">
          <?php if ($footShop['address'] !== ''): ?>
          <li>
            <i class="fa-solid fa-location-dot"></i>
            <span><?= e($footShop['address']) ?></span>
          </li>
          <?php endif ?>
          <?php if ($footShop['phone'] !== ''): ?>
          <li>
            <i class="fa-solid fa-phone"></i>
            <a href="tel:<?= e($footShop['phone']) ?>"><?= e($footShop['phone']) ?></a>
          </li>
          <?php endif ?>
          <?php if ($footPhone2 !== ''): ?>
          <li>
            <i class="fa-solid fa-headset"></i>
            <a href="tel:<?= e($footPhone2) ?>"><?= e($footPhone2Label) ?></a>
          </li>
          <?php endif ?>

          <?php if ($footShop['email'] !== ''): ?>
          <li>
            <i class="fa-solid fa-envelope"></i>
            <a href="mailto:<?= e($footShop['email']) ?>"><?= e($footShop['email']) ?></a>
          </li>
          <?php endif ?>
        </ul>
      </div>


      <!-- Cột 2: Giờ mở cửa -->
      <div class="footer_col box2">
        <span class="footer_title">Giờ mở cửa</span>
        <p class="footer_text">
          Từ <?= e($footShop['open']) ?> - <?= e($footShop['close']) ?><?= $footShop['overnight'] ? ' (sáng hôm sau)' : '' ?> tất cả các ngày trong tuần (bao gồm cả các ngày lễ, ngày Tết).
        </p>
      </div>

      <!-- Cột 3: Chính sách (desktop list / mobile dropdown) -->
      <div class="footer_col box3">
        <button class="footer_acc" type="button" aria-expanded="false" aria-controls="ft-policy">
          <span class="footer_title">Chính sách</span>
          <span class="footer_acc-ico" aria-hidden="true">+</span>
        </button>

        <div id="ft-policy" class="footer_panel">
          <ul class="footer_list">
            <li><a href="/chinh-sach/thanh-toan">Chính sách thanh toán khi đặt hàng</a></li>
            <li><a href="/chinh-sach/giao-hang">Chính sách giao hàng</a></li>
            <li><a href="/chinh-sach/bao-mat">Chính sách bảo mật thông tin</a></li>
            <li><a href="/chinh-sach/san-pham">Chính sách về sản phẩm</a></li>
            <li><a href="/chinh-sach/doi-tra">Chính sách đổi trả</a></li>
          </ul>
        </div>
      </div>

      <!-- Cột 4: Kết nối + Hướng dẫn -->
      <div class="footer_col box4">
        <div class="hd1">
          <span class="footer_title">Kết nối với chúng tôi</span>

          <div class="footer_social">
            <?php foreach ($footSocial as [$footKey, $footLabel, $footIcon]): ?>
              <?php $footUrl = $footGet($footKey); ?>
              <?php if ($footUrl !== ''): ?>
                <a class="footer_social-btn" href="<?= e($footUrl) ?>" target="_blank" rel="noopener" aria-label="<?= e($footLabel) ?>">
                  <i class="fa-brands <?= e($footIcon) ?>"></i>
                </a>
              <?php endif ?>
            <?php endforeach ?>
          </div>
        </div>
        <div class="hd2">
            <button class="footer_acc footer_acc--mt" type="button" aria-expanded="false" aria-controls="ft-more">
              <span class="footer_title">Hướng dẫn</span>
              <span class="footer_acc-ico" aria-hidden="true">+</span>
            </button>

            <div id="ft-more" class="footer_panel">
              <ul class="footer_list">
                <li><a href="/lien-he">Liên hệ</a></li>
                <li><a href="/huong-dan/mua-hang">Hướng dẫn mua hàng</a></li>
                <li><a href="/huong-dan/huy-don">Hướng dẫn hủy đơn</a></li>
              </ul>
            </div>
          </div>
        </div>
    </div>

    <div class="footer_bottom">
      © 2022 <strong>Tiệm Ăn Vặt Ngon Nhất Thế Giới</strong>
    </div>
  </div>
</footer>
