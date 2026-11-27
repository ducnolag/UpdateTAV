<?php
/** @var App\Models\CartLine[] $lines        các dòng đã tính giá từ CSDL */
/** @var int                   $subtotal     tạm tính (chỉ gồm các dòng còn bán được) */
/** @var bool                  $canCheckout  có ít nhất một dòng còn bán được */
/** @var int                   $maxQuantity  số lượng tối đa của một dòng */
$success = flash('success');
$error   = flash('error');
$shopUrl = '/san-pham';
?>
<link rel="stylesheet" href="/page/cart/cart.css">

<div class="wrapper cart-wrapper">
  <div class="cart-header-section">
    <div class="breadcrumb-nav">
      <a href="<?= e($shopUrl) ?>" class="back-link">
        <i class="fa-solid fa-arrow-left"></i>
        Tiếp tục mua sắm
      </a>
    </div>

    <div class="page-header">
      <div class="page-header-content">
        <div class="page-title" style="border-bottom: none;">Giỏ hàng</div>
        <span class="item-badge">
          <i class="fa-solid fa-shopping-bag"></i>
          <span id="itemCount"><?= e(count($lines)) ?></span> sản phẩm
        </span>
      </div>
    </div>

    <?php if ($success): ?><div class="cart-alert ok" role="status"><?= e($success) ?></div><?php endif ?>
    <?php if ($error): ?><div class="cart-alert err" role="alert"><?= e($error) ?></div><?php endif ?>
  </div>

  <div class="cart-container">
    <div class="cart-list-section" id="cartItems">
      <?php if (!$lines): ?>
        <div class="empty-cart">
          <div class="empty-cart-icon">🛒</div>
          <h3>Giỏ hàng trống</h3>
          <p>Hãy thêm sản phẩm vào giỏ hàng để tiếp tục mua sắm</p>
          <a class="shop-now-btn" href="<?= e($shopUrl) ?>">Mua sắm ngay</a>
        </div>
      <?php endif ?>

      <?php foreach ($lines as $line): ?>
        <?php $productUrl = '/san-pham/' . rawurlencode($line->slug); ?>
        <div class="cart-item<?= $line->available ? '' : ' is-unavailable' ?>" data-line="<?= e($line->key) ?>"
             data-total="<?= e($line->available ? $line->lineTotal() : 0) ?>">
          <!-- Ô chọn món để đặt (thuộc form #pickForm ở cột tóm tắt): bỏ chọn = món ở lại trong giỏ -->
          <label class="item-select" title="<?= $line->available ? 'Chọn món này để thanh toán' : 'Món này hiện không đặt được' ?>">
            <input type="checkbox" class="line-select" form="pickForm" name="lines[]" value="<?= e($line->key) ?>"
                   <?= $line->available ? 'checked' : 'disabled' ?> aria-label="Chọn <?= e($line->name) ?>">
          </label>
          <a class="item-image" href="<?= e($productUrl) ?>">
            <img src="<?= e($line->imageUrl ?: '/assets/logo.svg') ?>" alt="<?= e($line->name) ?>">
          </a>
          <div class="item-details">
            <div class="item-header">
              <div>
                <a class="item-name" href="<?= e($productUrl) ?>"><?= e($line->name) ?></a>

                <?php if ($line->options): ?>
                  <div class="item-options-display">
                    <?php foreach ($line->options as $option): ?>
                      <div>
                        <i class="fa-solid fa-caret-right"></i>
                        <?= e($option['name']) ?>: <strong><?= e($option['value']) ?></strong>
                      </div>
                    <?php endforeach ?>
                  </div>
                <?php endif ?>

                <?php if ($line->note !== null): ?>
                  <div class="item-note">Ghi chú: <?= e($line->note) ?></div>
                <?php endif ?>

                <div class="item-price"><?= e(money($line->unitPrice)) ?></div>

                <?php if (!$line->available): ?>
                  <div class="item-unavailable">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= e($line->unavailableReason) ?>
                  </div>
                <?php endif ?>
              </div>

              <form method="post" action="/gio-hang/xoa" class="remove-form">
                <?= csrf_field() ?>
                <input type="hidden" name="line" value="<?= e($line->key) ?>">
                <button type="submit" class="delete-btn" title="Xoá món này" aria-label="Xoá <?= e($line->name) ?> khỏi giỏ hàng">
                  <i class="fa fa-trash-alt"></i>
                </button>
              </form>
            </div>

            <div class="item-footer">
              <?php if ($line->available): ?>
                <!-- Không có JS thì hai nút vẫn gửi form bình thường; có JS thì public/js/cart.js gửi ngầm -->
                <form method="post" action="/gio-hang/cap-nhat" class="quantity-control" data-max="<?= e($maxQuantity) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="line" value="<?= e($line->key) ?>">
                  <button type="submit" class="qty-btn" name="quantity" value="<?= e($line->quantity - 1) ?>" data-step="-1"
                          aria-label="Giảm số lượng"<?= $line->quantity <= 1 ? ' disabled' : '' ?>>−</button>
                  <div class="qty-display"><?= e($line->quantity) ?></div>
                  <button type="submit" class="qty-btn" name="quantity" value="<?= e($line->quantity + 1) ?>" data-step="1"
                          aria-label="Tăng số lượng"<?= $line->quantity >= $maxQuantity ? ' disabled' : '' ?>>+</button>
                </form>
                <div class="item-total">
                  Thành tiền: <span><?= e(money($line->lineTotal())) ?></span>
                </div>
              <?php else: ?>
                <div class="item-total item-total-muted">
                  Số lượng: <?= e($line->quantity) ?> · không tính vào tạm tính
                </div>
              <?php endif ?>
            </div>
          </div>
        </div>
      <?php endforeach ?>

      <?php if ($lines): ?>
        <form method="post" action="/gio-hang/xoa-het" class="cart-actions" id="clearCartForm">
          <?= csrf_field() ?>
          <label class="select-all">
            <input type="checkbox" id="selectAll" <?= $canCheckout ? 'checked' : 'disabled' ?>> Chọn tất cả
          </label>
          <button type="submit" class="clear-cart-btn">
            <i class="fa fa-trash-alt"></i> Xoá tất cả
          </button>
        </form>
      <?php endif ?>
    </div>

    <div class="cart-summary-section">
      <div class="summary-card">
        <h2 class="summary-title">Tóm tắt đơn hàng</h2>

        <div class="summary-details">
          <div class="row">
            <span>Đã chọn</span>
            <span class="value"><span id="pickedCount"><?= e(count(array_filter($lines, static fn ($l) => $l->available))) ?></span> món</span>
          </div>
          <div class="row">
            <span>Tạm tính</span>
            <span id="subtotal" class="value"><?= e(money($subtotal)) ?></span>
          </div>
        </div>

        <p class="summary-note">Phí vận chuyển và các ưu đãi giảm giá sẽ được tính ở bước thanh toán.</p>

        <div class="divider"></div>

        <!-- Gửi danh sách món đã chọn; server kiểm tra lại rồi chuyển sang trang thanh toán -->
        <form method="post" action="/gio-hang/chon" id="pickForm">
          <?= csrf_field() ?>
          <button type="submit" class="checkout-btn<?= $canCheckout ? '' : ' is-disabled' ?>" id="checkoutBtn"
                  <?= $canCheckout ? '' : 'disabled' ?>>
            Thanh toán
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<!-- Giỏ trống: cart.js chèn khối này sau khi món cuối cùng bị xoá -->
<template id="emptyCartTemplate">
  <div class="empty-cart">
    <div class="empty-cart-icon">🛒</div>
    <h3>Giỏ hàng trống</h3>
    <p>Hãy thêm sản phẩm vào giỏ hàng để tiếp tục mua sắm</p>
    <a class="shop-now-btn" href="<?= e($shopUrl) ?>">Mua sắm ngay</a>
  </div>
</template>

<div id="toast-container" class="toast-container"></div>

<!-- Hộp xác nhận trước khi xoá -->
<div class="modal-cart" id="confirmModal">
  <div class="modal-content-cart" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
    <div class="modal-header-cart">
      <h2 id="confirmTitle">Xác nhận</h2>
      <button type="button" class="close-btn-cart" data-confirm-close aria-label="Đóng">&times;</button>
    </div>
    <div class="modal-body-cart">
      <p id="confirmMessage"></p>
    </div>
    <div class="modal-actions-cart">
      <button type="button" class="modal-btn-cart" data-confirm-close>Hủy</button>
      <button type="button" class="modal-btn-cart modal-btn-primary-cart" id="confirmButton">Xác nhận</button>
    </div>
  </div>
</div>

<script src="/js/cart.js" defer></script>
