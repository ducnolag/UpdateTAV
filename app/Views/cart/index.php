<?php
/**
 * Giỏ hàng: tập trung, yên tĩnh. Danh sách món là các hàng kẻ mảnh, bên cạnh là "phiếu tạm tính".
 *
 * @var App\Models\CartLine[] $lines        các dòng đã tính giá từ CSDL
 * @var int                   $subtotal     tạm tính (chỉ gồm các dòng còn bán được)
 * @var bool                  $canCheckout  có ít nhất một dòng còn bán được
 * @var int                   $maxQuantity  số lượng tối đa của một dòng
 */
$success = flash('success');
$error   = flash('error');
$shopUrl = '/san-pham';
$shop    = shop_info();

page_meta([
    'title'       => 'Giỏ hàng',
    'description' => 'Các món bạn đã chọn tại Tiệm Ăn Vặt Ngon Nhất Thế Giới.',
    'noindex'     => true,
    'css'         => ['/css/cart.css'],
    'js'          => ['/js/cart.js'],
]);
?>
<div class="wrap cart">
  <header class="cart__head">
    <a class="link link-arrow cart__back" href="<?= e($shopUrl) ?>"><?= icon('arrow-left') ?> Chọn thêm món</a>
    <h1 class="h1">Giỏ hàng</h1>
    <p class="text-2"><span id="itemCount" class="num"><?= e(count($lines)) ?></span> món đã chọn</p>
  </header>

  <?php if ($success): ?><p class="alert alert--ok" role="status"><?= icon('circle-check') ?> <?= e($success) ?></p><?php endif ?>
  <?php if ($error): ?><p class="alert alert--err" role="alert"><?= icon('circle-alert') ?> <?= e($error) ?></p><?php endif ?>

  <div class="cart__body">
    <div class="cart__list" id="cartItems">
      <?php if (!$lines): ?>
        <div class="empty">
          <p class="h3">Giỏ hàng đang trống</p>
          <p class="text-2">Bạn chọn vài món trong thực đơn rồi quay lại đây nhé.</p>
          <a class="btn btn--primary" href="<?= e($shopUrl) ?>">Xem thực đơn</a>
        </div>
      <?php endif ?>

      <?php foreach ($lines as $line): ?>
        <?php $productUrl = '/san-pham/' . rawurlencode($line->slug); ?>
        <div class="cart-item<?= $line->available ? '' : ' is-unavailable' ?>" data-line="<?= e($line->key) ?>">
          <a class="cart-item__photo" href="<?= e($productUrl) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e($line->imageUrl ?: '/assets/logo.svg') ?>" alt="" width="96" height="96" decoding="async">
          </a>

          <div class="cart-item__main">
            <a class="item-name cart-item__name" href="<?= e($productUrl) ?>"><?= e($line->name) ?></a>

            <?php if ($line->options): ?>
              <ul class="cart-item__opts">
                <?php foreach ($line->options as $option): ?>
                  <li><?= e($option['name']) ?>: <?= e($option['value']) ?></li>
                <?php endforeach ?>
              </ul>
            <?php endif ?>

            <?php if ($line->note !== null): ?>
              <p class="cart-item__note">Ghi chú: <?= e($line->note) ?></p>
            <?php endif ?>

            <p class="cart-item__unit"><span class="item-price num"><?= e(money($line->unitPrice)) ?></span> mỗi phần</p>

            <?php if (!$line->available): ?>
              <p class="cart-item__warn"><?= icon('circle-alert') ?> <?= e($line->unavailableReason) ?></p>
            <?php endif ?>
          </div>

          <div class="cart-item__side">
            <?php if ($line->available): ?>
              <p class="item-total cart-item__total"><span class="sr-only">Thành tiền </span><span class="price"><?= e(money($line->lineTotal())) ?></span></p>
              <!-- Không có JS thì hai nút vẫn gửi form bình thường; có JS thì public/js/cart.js gửi ngầm -->
              <form method="post" action="/gio-hang/cap-nhat" class="quantity-control stepper" data-max="<?= e($maxQuantity) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="line" value="<?= e($line->key) ?>">
                <button type="submit" class="qty-btn stepper__btn" name="quantity" value="<?= e($line->quantity - 1) ?>" data-step="-1"
                        aria-label="Giảm số lượng <?= e($line->name) ?>"<?= $line->quantity <= 1 ? ' disabled' : '' ?>><?= icon('minus') ?></button>
                <output class="qty-display stepper__value" aria-live="polite" aria-label="Số lượng"><?= e($line->quantity) ?></output>
                <button type="submit" class="qty-btn stepper__btn" name="quantity" value="<?= e($line->quantity + 1) ?>" data-step="1"
                        aria-label="Tăng số lượng <?= e($line->name) ?>"<?= $line->quantity >= $maxQuantity ? ' disabled' : '' ?>><?= icon('plus') ?></button>
              </form>
            <?php else: ?>
              <p class="cart-item__total text-3">Số lượng <?= e($line->quantity) ?>, không tính tiền</p>
            <?php endif ?>

            <form method="post" action="/gio-hang/xoa" class="remove-form">
              <?= csrf_field() ?>
              <input type="hidden" name="line" value="<?= e($line->key) ?>">
              <button type="submit" class="cart-item__remove" aria-label="Xoá <?= e($line->name) ?> khỏi giỏ hàng">
                <?= icon('trash-2') ?> <span>Xoá</span>
              </button>
            </form>
          </div>
        </div>
      <?php endforeach ?>

      <?php if ($lines): ?>
        <form method="post" action="/gio-hang/xoa-het" class="cart__clear" id="clearCartForm">
          <?= csrf_field() ?>
          <button type="submit" class="cart-item__remove"><?= icon('trash-2') ?> <span>Xoá hết giỏ hàng</span></button>
        </form>
      <?php endif ?>
    </div>

    <aside class="bill" aria-labelledby="bill-title">
      <h2 class="h3" id="bill-title">Phiếu tạm tính</h2>
      <dl class="bill__rows">
        <div>
          <dt>Tiền món</dt>
          <dd id="subtotal" class="price"><?= e(money($subtotal)) ?></dd>
        </div>
        <div class="bill__muted">
          <dt>Phí giao và ưu đãi</dt>
          <dd>tính ở bước sau</dd>
        </div>
      </dl>

      <a class="btn btn--primary btn--block checkout-btn<?= $canCheckout ? '' : ' is-disabled' ?>" id="checkoutBtn" href="/thanh-toan"
         <?= $canCheckout ? '' : 'aria-disabled="true" tabindex="-1"' ?>>
        Thanh toán <?= icon('arrow-right') ?>
      </a>

      <p class="bill__note lamp" data-open="<?= $shop['isOpen'] ? '1' : '0' ?>">
        <?= $shop['isOpen'] ? 'Tiệm đang nhận đơn đến ' . e($shop['close']) : 'Tiệm đã nghỉ, nhận đơn lại lúc ' . e($shop['open']) ?>
      </p>
    </aside>
  </div>
</div>

<!-- Giỏ trống: cart.js chèn khối này sau khi món cuối cùng bị xoá -->
<template id="emptyCartTemplate">
  <div class="empty">
    <p class="h3">Giỏ hàng đang trống</p>
    <p class="text-2">Bạn chọn vài món trong thực đơn rồi quay lại đây nhé.</p>
    <a class="btn btn--primary" href="<?= e($shopUrl) ?>">Xem thực đơn</a>
  </div>
</template>
