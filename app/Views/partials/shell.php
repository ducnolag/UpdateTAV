<?php
/**
 * Các phần nổi dùng chung: giỏ hàng trượt, bảng chọn món (thêm nhanh), thanh giỏ dưới đáy trên điện thoại,
 * nút nổi (chat, "Hôm nay ăn gì?", gọi tiệm, Messenger, lên đầu trang), khung chat, hộp "Hôm nay ăn gì?",
 * vùng thông báo. Nội dung động do /js/site.js điền vào; không có JS thì các nút giỏ hàng vẫn là liên kết tới /gio-hang.
 *
 * @var int  $cartCount
 * @var int  $cartSubtotal
 * @var bool $transactional  trang giỏ hàng/thanh toán/đơn hàng/đăng nhập
 */
$shop = shop_info();
$messenger = theme('widgets.messenger_url');   // '' = chủ tiệm tắt nút Messenger
$chatSubtitle = theme('widgets.chat_subtitle');
$categories = (new App\Services\Catalog\CatalogService())->categories();
?>
<div class="scrim" id="scrim" hidden></div>

<!-- Giỏ hàng trượt -->
<div class="panel panel--right mini-cart" id="miniCart" role="dialog" aria-modal="true" aria-labelledby="miniCartTitle" tabindex="-1">
  <div class="panel__head">
    <h2 class="panel__title" id="miniCartTitle">Giỏ hàng</h2>
    <button type="button" class="icon-btn" data-close aria-label="Đóng giỏ hàng"><?= icon('x', 'ico--lg') ?></button>
  </div>
  <div class="panel__body" id="miniCartBody">
    <div class="sheet-skeleton" aria-hidden="true"><i></i><i></i><i></i></div>
  </div>
  <div class="panel__foot" id="miniCartFoot" hidden>
    <div class="sum-row"><span>Tạm tính</span><strong class="price num" id="miniCartSubtotal"></strong></div>
    <p class="hint mini-cart__hint">Phí giao và mã giảm giá tính ở bước thanh toán.</p>
    <?php $orderBlock = App\Services\Order\CheckoutService::orderingBlock(); // QT-2: ngoài giờ nhận đơn hoặc chủ tiệm tắt kênh web ?>
    <?php if ($orderBlock !== null): ?>
      <!-- Chưa đặt hàng được: nút không có href, lớp is-closed giữ dạng khoá kể cả khi site.js gỡ is-disabled -->
      <a class="btn btn--block btn--lg is-disabled is-closed" id="miniCartCheckout" role="link" aria-disabled="true">Thanh toán</a>
      <p class="closed-note"><?= icon('clock') ?><span><?= e($orderBlock['note']) ?></span></p>
    <?php else: ?>
      <a class="btn btn--block btn--lg" href="/thanh-toan" id="miniCartCheckout">Thanh toán</a>
    <?php endif ?>
    <a class="btn btn--ghost btn--block mini-cart__second" href="/gio-hang">Xem giỏ hàng</a>
  </div>
</div>

<!-- Bảng chọn món: điền từ GET /api/mon/{id} -->
<div class="panel panel--sheet" id="quickAdd" role="dialog" aria-modal="true" aria-labelledby="quickAddTitle" tabindex="-1">
  <div class="panel__head">
    <h2 class="panel__title" id="quickAddTitle">Chọn món</h2>
    <button type="button" class="icon-btn" data-close aria-label="Đóng"><?= icon('x', 'ico--lg') ?></button>
  </div>
  <form id="quickAddForm" class="panel__body" method="post" action="/gio-hang/them" novalidate>
    <div class="sheet-skeleton" aria-hidden="true"><i></i><i></i><i></i></div>
  </form>
  <div class="panel__foot qa__foot">
    <div class="stepper stepper--lg" data-stepper>
      <button type="button" data-step="-1" aria-label="Bớt một phần"><?= icon('minus') ?></button>
      <input type="number" form="quickAddForm" name="quantity" value="1" min="1" max="50" inputmode="numeric" aria-label="Số lượng">
      <button type="button" data-step="1" aria-label="Thêm một phần"><?= icon('plus') ?></button>
    </div>
    <button type="submit" form="quickAddForm" class="btn btn--lg" id="quickAddSubmit">Thêm vào giỏ</button>
  </div>
</div>

<?php if (!$transactional): ?>
<!-- Thanh giỏ hàng dưới đáy (điện thoại) -->
<a class="cartbar<?= $cartCount > 0 ? ' is-visible' : '' ?>" id="cartBar" href="/gio-hang" data-open="miniCart"<?= $cartCount > 0 ? '' : ' hidden' ?>>
  <span class="cartbar__info">
    <small><span class="cart-count-text"><?= e($cartCount) ?></span> món trong giỏ</small>
    <strong class="cart-subtotal"><?= e(money($cartSubtotal)) ?></strong>
  </span>
  <span class="btn">Xem giỏ</span>
</a>
<?php endif ?>

<!-- Nút nổi -->
<div class="fab-stack">
  <button type="button" class="fab fab-tip" data-fab="top" data-tip="Lên đầu trang" aria-label="Lên đầu trang"><?= icon('arrow-up') ?></button>
  <div class="fab-rail">
    <?php if ($shop['phone'] !== ''): ?>
      <a class="fab fab-tip" href="tel:<?= e($shop['phone']) ?>" data-tip="Gọi <?= e($shop['phone']) ?>" aria-label="Gọi tiệm <?= e($shop['phone']) ?>"><?= icon('phone') ?></a>
    <?php endif ?>
    <?php if ($messenger !== ''): ?>
      <a class="fab fab-tip" href="<?= e($messenger) ?>" target="_blank" rel="noopener" data-tip="Nhắn Messenger" aria-label="Nhắn tin cho tiệm qua Messenger (mở tab mới)"><?= icon('messenger') ?></a>
    <?php endif ?>
  </div>
  <button type="button" class="fab fab-tip" data-picker data-tip="Hôm nay ăn gì?" aria-label="Hôm nay ăn gì? Chọn ngẫu nhiên một món"><?= icon('dices') ?></button>
  <button type="button" class="fab fab--main fab-tip" id="chatToggle" data-tip="Hỏi trợ lý của tiệm" aria-controls="chat" aria-expanded="false" aria-label="Mở khung chat với trợ lý của tiệm">
    <?= icon('message-circle') ?>
  </button>
</div>

<!-- Khung chat: câu trả lời từ GET /api/tro-ly?q= -->
<section class="chat" id="chat" role="dialog" aria-modal="false" aria-labelledby="chatTitle" hidden>
  <div class="chat__head">
    <div>
      <strong id="chatTitle"><?= e(theme('widgets.chat_title')) ?></strong>
      <?php if ($chatSubtitle !== ''): ?><small><?= e($chatSubtitle) ?></small><?php endif ?>
    </div>
    <button type="button" class="icon-btn" data-chat-close aria-label="Đóng khung chat"><?= icon('x', 'ico--lg') ?></button>
  </div>
  <div class="chat__body" id="chatBody" aria-live="polite">
    <p class="msg msg--bot"><?= e(theme('widgets.chat_greeting')) ?></p>
    <div class="chat__chips" id="chatChips">
      <button type="button" class="chip" data-ask="Món nào bán chạy?">Món bán chạy</button>
      <button type="button" class="chip" data-ask="Giờ mở cửa">Giờ mở cửa</button>
      <button type="button" class="chip" data-ask="Phí giao hàng">Phí giao hàng</button>
      <button type="button" class="chip" data-ask="Mã giảm giá đang có">Mã giảm giá</button>
      <button type="button" class="chip" data-ask="Thanh toán thế nào?">Cách thanh toán</button>
      <button type="button" class="chip" data-ask="Mì cay có mấy cấp độ?">Cấp độ cay</button>
    </div>
  </div>
  <?php if ($shop['phone'] !== '' || $messenger !== ''): ?>
  <p class="chat__direct">
    <?php if ($shop['phone'] !== ''): ?><a href="tel:<?= e($shop['phone']) ?>">Gọi <?= e($shop['phone']) ?></a><?php endif ?>
    <?php if ($messenger !== ''): ?><a href="<?= e($messenger) ?>" target="_blank" rel="noopener">Nhắn Messenger</a><?php endif ?>
  </p>
  <?php endif ?>
  <form class="chat__form" id="chatForm">
    <label class="sr-only" for="chatInput">Câu hỏi của bạn</label>
    <input class="input" id="chatInput" name="q" type="text" maxlength="200" placeholder="Hỏi về món, giờ mở cửa..." autocomplete="off" enterkeyhint="send">
    <button class="icon-btn" type="submit" aria-label="Gửi câu hỏi"><?= icon('send') ?></button>
  </form>
</section>

<!-- Hôm nay ăn gì? : GET /api/goi-y-mon?danh-muc= -->
<div class="dialog" id="picker" role="dialog" aria-modal="true" aria-labelledby="pickerTitle" hidden>
  <div class="dialog__box">
    <button type="button" class="icon-btn dialog__close" data-close aria-label="Đóng"><?= icon('x', 'ico--lg') ?></button>
    <h2 class="dialog__title" id="pickerTitle">Hôm nay ăn gì?</h2>
    <div class="picker__cats" role="group" aria-label="Chọn trong danh mục">
      <button type="button" class="chip is-active" data-picker-cat="" aria-pressed="true">Tất cả</button>
      <?php foreach ($categories as $pickerCategory): ?>
        <button type="button" class="chip" data-picker-cat="<?= e($pickerCategory->slug) ?>" aria-pressed="false"><?= e($pickerCategory->name) ?></button>
      <?php endforeach ?>
    </div>
    <div class="picker__stage" id="pickerStage" aria-live="polite">
      <div class="picker__dice"><?= icon('dices') ?></div>
      <p class="picker__name">Bấm "Chọn món" để bắt đầu</p>
    </div>
    <div class="dialog__actions">
      <button type="button" class="btn btn--ghost" id="pickerSpin">Chọn món</button>
      <button type="button" class="btn" id="pickerAdd" hidden>Thêm vào giỏ</button>
    </div>
  </div>
</div>

<div class="toasts" id="toasts"></div>
<div class="sr-only" id="liveRegion" aria-live="polite" aria-atomic="true"></div>
