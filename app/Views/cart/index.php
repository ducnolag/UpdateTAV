<?php
/** @var App\Models\CartLine[] $lines        các dòng đã tính giá từ CSDL */
/** @var int                   $subtotal     tạm tính (chỉ gồm các dòng còn bán được) */
/** @var bool                  $canCheckout  có ít nhất một dòng còn bán được */
/** @var int                   $maxQuantity  số lượng tối đa của một dòng */
$success = flash('success');
$error   = flash('error');
$count   = 0;
foreach ($lines as $line) {
    $count += $line->quantity;
}
page_meta(['title' => 'Giỏ hàng', 'css' => ['/css/cart.css'], 'js' => ['/js/cart.js'], 'noindex' => true]);
?>
<div class="page-head page-head--slim">
  <div class="wrap">
    <a class="link-arrow back-link" href="/san-pham"><?= icon('arrow-left', 'ico--sm') ?> Tiếp tục chọn món</a>
    <h1 class="h1">Giỏ hàng <span class="h1-count" id="itemCountWrap">(<span id="itemCount"><?= e($count) ?></span> món)</span></h1>
  </div>
</div>

<div class="wrap page-body">
  <?php if ($success || $error): ?>
    <div class="alerts">
      <?php if ($success): ?><div class="alert alert--ok cart-alert" role="status"><?= icon('circle-check') ?><span><?= e($success) ?></span></div><?php endif ?>
      <?php if ($error): ?><div class="alert alert--err cart-alert" role="alert"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div><?php endif ?>
    </div>
  <?php endif ?>

  <div class="cart-layout">
    <section class="cart-lines" id="cartItems" aria-label="Món trong giỏ">
      <?php if (!$lines): ?>
        <div class="empty">
          <?= icon('shopping-bag') ?>
          <h2>Giỏ hàng đang trống</h2>
          <p>Chọn vài món ngon rồi quay lại đây để thanh toán nhé.</p>
          <a class="btn" href="/san-pham">Xem thực đơn</a>
        </div>
      <?php endif ?>

      <?php foreach ($lines as $line): ?>
        <?php $productUrl = '/san-pham/' . rawurlencode($line->slug); ?>
        <article class="cart-item<?= $line->available ? '' : ' is-unavailable' ?>" data-line="<?= e($line->key) ?>">
          <a class="cart-item__img" href="<?= e($productUrl) ?>" tabindex="-1" aria-hidden="true">
            <?= img($line->imageUrl, '', ['sizes' => '96px', 'width' => 96, 'height' => 96]) ?>
          </a>
          <div class="cart-item__info">
            <h2 class="cart-item__name"><a class="item-name" href="<?= e($productUrl) ?>"><?= e($line->name) ?></a></h2>
            <?php foreach ($line->options as $option): ?>
              <p class="cart-item__meta"><?= e($option['name']) ?>: <strong><?= e($option['value']) ?></strong></p>
            <?php endforeach ?>
            <?php if ($line->note !== null): ?><p class="cart-item__meta">Ghi chú: <?= e($line->note) ?></p><?php endif ?>
            <p class="cart-item__meta">Đơn giá <span class="item-price num"><?= e(money($line->unitPrice)) ?></span></p>
            <?php if (!$line->available): ?>
              <p class="cart-item__warn"><?= icon('circle-alert', 'ico--sm') ?> <?= e($line->unavailableReason) ?></p>
            <?php endif ?>

            <div class="cart-item__actions">
              <?php if ($line->available): ?>
                <!-- Không có JS thì hai nút vẫn gửi form bình thường; có JS thì cart.js gửi ngầm -->
                <form method="post" action="/gio-hang/cap-nhat" class="stepper quantity-control" data-max="<?= e($maxQuantity) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="line" value="<?= e($line->key) ?>">
                  <button type="submit" name="quantity" value="<?= e($line->quantity - 1) ?>" data-step="-1"
                          aria-label="Bớt một phần <?= e($line->name) ?>"<?= $line->quantity <= 1 ? ' disabled' : '' ?>><?= icon('minus') ?></button>
                  <output class="qty-display" aria-label="Số lượng"><?= e($line->quantity) ?></output>
                  <button type="submit" name="quantity" value="<?= e($line->quantity + 1) ?>" data-step="1"
                          aria-label="Thêm một phần <?= e($line->name) ?>"<?= $line->quantity >= $maxQuantity ? ' disabled' : '' ?>><?= icon('plus') ?></button>
                </form>
              <?php else: ?>
                <span class="muted small">Số lượng <?= e($line->quantity) ?> · không tính vào tạm tính</span>
              <?php endif ?>
              <form method="post" action="/gio-hang/xoa" class="remove-form">
                <?= csrf_field() ?>
                <input type="hidden" name="line" value="<?= e($line->key) ?>">
                <button type="submit" class="btn btn--ghost btn--sm" aria-label="Xoá <?= e($line->name) ?> khỏi giỏ hàng"><?= icon('trash-2', 'ico--sm') ?> Xoá</button>
              </form>
            </div>
          </div>
          <p class="cart-item__total item-total"><?php if ($line->available): ?><span class="num"><?= e(money($line->lineTotal())) ?></span><?php endif ?></p>
        </article>
      <?php endforeach ?>

      <?php if ($lines): ?>
        <form method="post" action="/gio-hang/xoa-het" class="cart-clear" id="clearCartForm">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn--danger btn--sm"><?= icon('trash-2', 'ico--sm') ?> Xoá cả giỏ</button>
        </form>
      <?php endif ?>
    </section>

    <aside class="cart-summary card" aria-labelledby="summaryTitle"<?= $lines ? '' : ' hidden' ?> id="cartSummary">
      <h2 class="card__title" id="summaryTitle">Tóm tắt</h2>
      <div class="sum-row"><span>Tạm tính</span><strong class="price num" id="subtotal"><?= e(money($subtotal)) ?></strong></div>
      <p class="hint cart-summary__note">Phí giao theo quận và mã giảm giá được tính ở bước thanh toán.</p>
      <a class="btn btn--lg btn--block<?= $canCheckout ? '' : ' is-disabled' ?>" id="checkoutBtn" href="/thanh-toan"
         <?= $canCheckout ? '' : 'aria-disabled="true"' ?>>Thanh toán <?= icon('arrow-right') ?></a>
      <ul class="cart-summary__facts">
        <li><?= icon('ticket') ?> Có mã giảm giá? Nhập ở trang thanh toán</li>
        <li><?= icon('wallet') ?> Chọn giao tận nơi hay tự đến lấy ở bước sau</li>
      </ul>
    </aside>
  </div>
</div>

<!-- Giỏ trống: cart.js chèn khối này sau khi món cuối cùng bị xoá -->
<template id="emptyCartTemplate">
  <div class="empty">
    <?= icon('shopping-bag') ?>
    <h2>Giỏ hàng đang trống</h2>
    <p>Chọn vài món ngon rồi quay lại đây để thanh toán nhé.</p>
    <a class="btn" href="/san-pham">Xem thực đơn</a>
  </div>
</template>

<!-- Hộp xác nhận trước khi xoá -->
<div class="dialog" id="confirmModal" role="alertdialog" aria-modal="true" aria-labelledby="confirmTitle" aria-describedby="confirmMessage" hidden>
  <div class="dialog__box">
    <h2 class="dialog__title" id="confirmTitle">Xác nhận</h2>
    <p id="confirmMessage" class="muted"></p>
    <div class="dialog__actions">
      <button type="button" class="btn btn--ghost" data-confirm-close>Giữ lại</button>
      <button type="button" class="btn" id="confirmButton">Xoá</button>
    </div>
  </div>
</div>
