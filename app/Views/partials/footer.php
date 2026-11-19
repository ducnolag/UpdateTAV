<?php
/**
 * Footer + nút trợ giúp nổi. Bản tĩnh cho các trang cũ nằm ở public/src/components/footer.html
 * (sinh từ file này bằng: php bin/build-legacy-footer.php), nên ở đây không in gì phụ thuộc phiên đăng nhập.
 */
$shop    = shop_info();
$address = $shop['address'] !== '' ? $shop['address'] : '68 Ngõ Trung Tiền, P. Khâm Thiên, Q. Đống Đa, Hà Nội';
$hours   = $shop['open'] . ' – ' . $shop['close'] . ($shop['overnight'] ? ' sáng' : '');
?>
<footer class="site-footer">
  <div class="site-wrap">
    <div class="site-footer__grid">
      <div>
        <a class="site-footer__logo" href="/">Tiệm Ăn Vặt Ngon Nhất Thế Giới</a>
        <p class="site-footer__hours">
          Mở <?= e($hours) ?>
          <small>Tất cả các ngày trong tuần, kể cả ngày lễ và Tết.</small>
        </p>
      </div>

      <div>
        <h2>Ghé tiệm</h2>
        <ul class="site-footer__list">
          <li><?= icon('map-pin') ?> <p><?= e($address) ?></p></li>
          <li><?= icon('phone') ?> <a href="tel:<?= e($shop['phone']) ?>"><?= e($shop['phone']) ?></a></li>
          <li><?= icon('phone') ?> <a href="tel:19001533">Tổng đài 1900-1533</a></li>
          <li><?= icon('mail') ?> <a href="mailto:<?= e($shop['email']) ?>"><?= e($shop['email']) ?></a></li>
        </ul>
      </div>

      <div>
        <h2>Chính sách</h2>
        <ul class="site-footer__list">
          <li><a href="/page/Policy/payment-policy.html">Thanh toán khi đặt hàng</a></li>
          <li><a href="/page/Policy/shipping-policy.html">Giao hàng</a></li>
          <li><a href="/page/Policy/privacy-policy.html">Bảo mật thông tin</a></li>
          <li><a href="/page/Policy/product-policy.html">Sản phẩm</a></li>
          <li><a href="/page/Policy/return-policy.html">Đổi trả</a></li>
        </ul>
      </div>

      <div>
        <h2>Hướng dẫn</h2>
        <ul class="site-footer__list">
          <li><a href="/page/Guide/order-guide.html">Mua hàng</a></li>
          <li><a href="/page/Guide/cancel-guide.html">Huỷ đơn</a></li>
          <li><a href="/page/lienhe/lienhe.html">Liên hệ</a></li>
        </ul>
        <div class="site-footer__social">
          <a href="https://www.facebook.com/profile.php?id=61584098903755" aria-label="Facebook của tiệm" rel="noopener"><?= icon('facebook') ?></a>
          <a href="https://www.instagram.com/tiem_an_vat_ngon_nhat_the_gioi/" aria-label="Instagram của tiệm" rel="noopener"><?= icon('instagram') ?></a>
          <a href="https://www.tiktok.com/@tiemanvatntg?lang=en" aria-label="TikTok của tiệm" rel="noopener"><?= icon('tiktok') ?></a>
        </div>
      </div>
    </div>

    <p class="site-footer__legal">© <?= e(date('Y')) ?> Tiệm Ăn Vặt Ngon Nhất Thế Giới</p>
  </div>
</footer>

<!-- Không có JS: nút là liên kết sang trang Liên hệ; có JS thì site.js mở bảng trợ giúp bên dưới -->
<a class="site-help-btn" href="/page/lienhe/lienhe.html" role="button" aria-expanded="false" aria-controls="site-help" data-help-open>
  <?= icon('message-circle') ?> <span>Trợ giúp</span>
</a>
<div class="site-help" id="site-help" role="dialog" aria-labelledby="site-help-title" hidden>
  <button type="button" class="site-iconbtn site-help__close" aria-label="Đóng trợ giúp" data-help-close><?= icon('x') ?></button>
  <h2 id="site-help-title">Tiệm giúp gì được bạn</h2>
  <p>Tiệm nhận đơn <?= e($hours) ?>, giao trong các quận Đống Đa, Hoàn Kiếm và Hai Bà Trưng.</p>
  <ul class="site-help__list">
    <li><a href="tel:<?= e($shop['phone']) ?>"><?= icon('phone') ?> Gọi tiệm <?= e($shop['phone']) ?></a></li>
    <li><a href="https://www.facebook.com/messages/t/888891197636534" target="_blank" rel="noopener"><?= icon('messenger') ?> Nhắn tin qua Messenger</a></li>
    <li><button type="button" data-pick-open><?= icon('dices') ?> Hôm nay ăn gì? Chọn giúp tôi</button></li>
    <li><a href="/page/promotion/promotion.html"><?= icon('receipt') ?> Mã giảm giá đang có</a></li>
    <li><a href="/page/Guide/order-guide.html"><?= icon('info') ?> Hướng dẫn mua hàng</a></li>
    <li><a href="/page/Policy/shipping-policy.html"><?= icon('bike') ?> Chính sách giao hàng</a></li>
  </ul>
</div>
