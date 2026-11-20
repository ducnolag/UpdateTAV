<?php
// Kết thúc trang chính sách / hướng dẫn: hộp liên hệ hỗ trợ (số điện thoại lấy từ cấu hình).
$docShop = shop_info();
?>
    <aside class="help-box">
      <?= icon('headset', 'ico--lg') ?>
      <div>
        <p class="help-box__title">Cần hỏi thêm?</p>
        <p>Gọi tiệm<?= $docShop['phone'] !== '' ? ' <a href="tel:' . e($docShop['phone']) . '">' . e($docShop['phone']) . '</a>' : '' ?> (mở <?= e($docShop['open']) ?> – <?= e($docShop['close']) ?>), hoặc gửi tin nhắn ở trang <a href="/lien-he">Liên hệ</a>.</p>
      </div>
    </aside>
  </article>
</div>
