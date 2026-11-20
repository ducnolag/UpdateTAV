<?php
/** @var App\Models\CartLine[]      $lines        các dòng còn đặt được, đã tính giá từ CSDL */
/** @var App\Models\CartLine[]      $unavailable  các dòng không còn đặt được (phải xoá khỏi giỏ trước khi đặt) */
/** @var App\Models\PriceBreakdown  $quote        bảng tính tiền theo lựa chọn hiện tại */
/** @var array                      $selection    fulfillment, address_id, zone_id đang chọn */
/** @var App\Models\DeliveryZone[]  $zones        khu vực tiệm nhận giao */
/** @var App\Models\Address[]       $addresses    địa chỉ đã lưu của khách */
/** @var App\Models\User            $user */
/** @var bool                       $isOpen       tiệm đang trong giờ nhận đơn */
/** @var string                     $closedText */
/** @var array                      $methods      phương thức thanh toán khả dụng: mã => [title, description] */
/** @var array                      $store        address, phone của tiệm */
$success = flash('success');
$error   = flash('error');

$delivery   = $selection['fulfillment'] === 'delivery';
$addressId  = $selection['address_id'];
$zoneId     = $selection['zone_id'];
$usable     = array_filter($addresses, static function ($a) { return $a->zoneActive; });
$newAddress = $addressId === 0;                       // đang nhập địa chỉ mới (hoặc chưa có địa chỉ nào)
$method     = old('payment_method', 'cod');
if (!isset($methods[$method])) {
    $method = 'cod';
}
$canPlace   = $isOpen && !$unavailable;
$itemCount  = 0;
foreach ($lines as $line) {
    $itemCount += $line->quantity;
}
?>
<link rel="stylesheet" href="/css/checkout.css">

<div class="checkout-page">
  <div class="checkout-container">
    <div class="checkout-head">
      <a href="/gio-hang" class="back-link"><i class="fa-solid fa-arrow-left"></i> Quay lại giỏ hàng</a>
      <h1 class="checkout-title">Thanh toán</h1>
    </div>

    <?php if ($success): ?><div class="checkout-alert ok" role="status"><?= e($success) ?></div><?php endif ?>
    <?php if ($error): ?><div class="checkout-alert err" role="alert"><?= e($error) ?></div><?php endif ?>
    <?php if (!$isOpen): ?>
      <div class="checkout-alert warn" role="alert"><i class="fa-solid fa-clock"></i> <?= e($closedText) ?></div>
    <?php endif ?>
    <?php if ($unavailable): ?>
      <div class="checkout-alert warn" role="alert">
        <i class="fa-solid fa-circle-exclamation"></i>
        Có món trong giỏ hiện không đặt được:
        <?php foreach ($unavailable as $i => $line): ?><?= $i ? ', ' : ' ' ?><strong><?= e($line->name) ?></strong><?php endforeach ?>.
        Vui lòng <a href="/gio-hang">xoá khỏi giỏ hàng</a> trước khi đặt.
      </div>
    <?php endif ?>

    <!-- Form chỉ gửi lựa chọn của khách; không có trường giá hay tổng tiền - server tự tính lại khi đặt -->
    <form method="post" action="/thanh-toan" class="grid-wrapper" id="checkoutForm">
      <?= csrf_field() ?>

      <!-- Cột 1: nhận hàng -->
      <div class="card-modern">
        <div class="card-header"><i class="fas fa-map-marker-alt"></i> Thông tin nhận hàng</div>
        <div class="card-body">
          <div class="fulfillment-switch" role="radiogroup" aria-label="Cách nhận hàng">
            <label class="switch-option">
              <input type="radio" name="fulfillment" value="delivery"<?= $delivery ? ' checked' : '' ?>>
              <span><i class="fa-solid fa-motorcycle"></i> Giao tận nơi</span>
            </label>
            <label class="switch-option">
              <input type="radio" name="fulfillment" value="pickup"<?= $delivery ? '' : ' checked' ?>>
              <span><i class="fa-solid fa-store"></i> Đến lấy tại tiệm</span>
            </label>
          </div>

          <!-- Giao tận nơi: chọn địa chỉ đã lưu hoặc nhập địa chỉ mới -->
          <div id="deliverySection"<?= $delivery ? '' : ' hidden' ?>>
            <?php if ($addresses): ?>
              <div class="address-list">
                <?php foreach ($addresses as $address): ?>
                  <label class="address-option<?= $address->zoneActive ? '' : ' is-disabled' ?>">
                    <input type="radio" name="address_id" value="<?= e($address->id) ?>" data-zone="<?= e($address->zoneId) ?>"
                           <?= $address->id === $addressId ? 'checked' : '' ?><?= $address->zoneActive ? '' : ' disabled' ?>>
                    <span class="address-text">
                      <strong><?= e($address->receiverName) ?></strong> · <?= e($address->phone) ?>
                      <?php if ($address->isDefault): ?><em class="address-tag">Mặc định</em><?php endif ?>
                      <br><?= e($address->addressLine) ?>, <?= e($address->zoneName) ?>
                      <?php if (!$address->zoneActive): ?><br><small>Tiệm đã ngừng giao tới khu vực này</small><?php endif ?>
                    </span>
                  </label>
                <?php endforeach ?>
                <label class="address-option">
                  <input type="radio" name="address_id" value="0"<?= $newAddress ? ' checked' : '' ?>>
                  <span class="address-text"><strong><i class="fa-solid fa-plus"></i> Giao đến địa chỉ khác</strong></span>
                </label>
              </div>
            <?php else: ?>
              <input type="hidden" name="address_id" value="0">
            <?php endif ?>
          </div>

          <!-- Người nhận: dùng cho địa chỉ mới và cho đơn đến lấy -->
          <div id="receiverSection"<?= $delivery && !$newAddress ? ' hidden' : '' ?>>
            <div class="form-row">
              <div class="form-group">
                <label for="receiverName">Người nhận</label>
                <input type="text" id="receiverName" name="receiver_name" maxlength="100" autocomplete="name"
                       value="<?= e(old('receiver_name', $user->fullName)) ?>">
              </div>
              <div class="form-group">
                <label for="receiverPhone">Số điện thoại</label>
                <input type="tel" id="receiverPhone" name="phone" maxlength="10" pattern="0[0-9]{9}" autocomplete="tel"
                       title="10 chữ số, bắt đầu bằng 0" placeholder="09xxxxxxxx"
                       value="<?= e(old('phone', (string) $user->phone)) ?>">
              </div>
            </div>
          </div>

          <div id="newAddressSection"<?= $delivery && $newAddress ? '' : ' hidden' ?>>
            <div class="form-group">
              <label for="zoneSelect">Khu vực giao hàng</label>
              <select id="zoneSelect" name="zone_id">
                <option value="">-- Chọn khu vực --</option>
                <?php foreach ($zones as $zone): ?>
                  <option value="<?= e($zone->id) ?>"<?= $newAddress && $zone->id === $zoneId ? ' selected' : '' ?>>
                    <?= e($zone->name) ?><?= $zone->shippingFee > 0 ? ' - phí giao ' . e(money($zone->shippingFee)) : '' ?>
                  </option>
                <?php endforeach ?>
              </select>
              <div class="helper-text">Tiệm chỉ giao trong các khu vực trên. Ở khu vực khác, bạn vui lòng chọn "Đến lấy tại tiệm".</div>
            </div>
            <div class="form-group">
              <label for="addressLine">Địa chỉ chi tiết</label>
              <input type="text" id="addressLine" name="address_line" maxlength="255" autocomplete="street-address"
                     placeholder="Số nhà, ngõ, tên đường, toà nhà..." value="<?= e(old('address_line')) ?>">
            </div>
            <label class="check-line">
              <input type="checkbox" name="save_address" value="1"<?= old('save_address') !== '' ? ' checked' : '' ?>>
              Lưu địa chỉ này cho lần sau
            </label>
          </div>

          <div id="pickupSection" class="pickup-box"<?= $delivery ? ' hidden' : '' ?>>
            <i class="fa-solid fa-store"></i>
            <div>
              Bạn đến lấy món tại tiệm<?= $store['address'] !== '' ? ': ' . e($store['address']) : '' ?>.
              Tiệm sẽ gọi số điện thoại ở trên khi món sẵn sàng.
              <?php if ($store['phone'] !== ''): ?><br>Hotline: <strong><?= e($store['phone']) ?></strong><?php endif ?>
            </div>
          </div>

          <div class="form-group form-group-last">
            <label for="orderNote">Ghi chú cho tiệm</label>
            <textarea id="orderNote" name="note" rows="3" maxlength="500"
                      placeholder="Ví dụ: gọi trước khi giao, để ở sảnh..."><?= e(old('note')) ?></textarea>
          </div>
        </div>
      </div>

      <!-- Cột 2: thanh toán -->
      <div class="card-modern">
        <div class="card-header"><i class="fas fa-wallet"></i> Phương thức thanh toán</div>
        <div class="card-body">
          <?php foreach ($methods as $code => $info): ?>
            <label class="payment-option<?= $code === $method ? ' active' : '' ?>">
              <input type="radio" name="payment_method" value="<?= e($code) ?>"<?= $code === $method ? ' checked' : '' ?>>
              <span class="custom-radio"></span>
              <span class="option-info">
                <strong><?= e($info['title']) ?></strong>
                <small><?= e($info['description']) ?></small>
              </span>
            </label>
          <?php endforeach ?>
          <?php if (isset($methods['bank_qr'])): ?>
            <p class="payment-hint" data-payment-hint="bank_qr">
              <i class="fa-solid fa-qrcode"></i>
              Chuyển khoản ngân hàng: sau khi đặt, trang đơn hàng sẽ hiện mã VietQR có sẵn số tiền và nội dung.
              Đơn được giữ trong thời gian chờ thanh toán và tự xác nhận khi tiệm nhận được tiền.
            </p>
          <?php endif ?>
          <?php if (isset($methods['momo_qr'])): ?>
            <p class="payment-hint" data-payment-hint="momo_qr">
              <i class="fa-solid fa-mobile-screen"></i>
              Quét mã QR của tiệm: sau khi đặt, trang đơn hàng hiện mã QR của tiệm kèm số tiền và lời nhắn cần nhập.
              Chuyển xong bấm "Tôi đã chuyển khoản", tiệm kiểm tra rồi xác nhận đơn.
            </p>
          <?php endif ?>
        </div>
      </div>

      <!-- Cột 3: đơn hàng -->
      <div class="card-modern sticky-column">
        <div class="card-header"><i class="fas fa-shopping-bag"></i> Đơn hàng (<?= e($itemCount) ?> món)</div>
        <div class="card-body">
          <div class="cart-list">
            <?php foreach ($lines as $line): ?>
              <div class="co-item">
                <div class="item-thumb">
                  <img src="<?= e($line->imageUrl ?: '/assets/logo.svg') ?>" alt="<?= e($line->name) ?>">
                </div>
                <div class="item-details">
                  <div class="item-name"><?= e($line->name) ?></div>
                  <?php foreach ($line->options as $option): ?>
                    <div class="item-meta"><?= e($option['name']) ?>: <?= e($option['value']) ?></div>
                  <?php endforeach ?>
                  <?php if ($line->note !== null): ?><div class="item-meta">Ghi chú: <?= e($line->note) ?></div><?php endif ?>
                  <div class="item-meta"><?= e(money($line->unitPrice)) ?> × <?= e($line->quantity) ?></div>
                </div>
                <div class="item-price"><?= e(money($line->lineTotal())) ?></div>
              </div>
            <?php endforeach ?>
          </div>

          <div class="promo-section">
            <!-- Hai nút dưới đây gửi cùng form tới địa chỉ khác (formaction); có JS thì checkout.js gửi ngầm -->
            <div class="promo-group" id="couponEntry"<?= $quote->couponCode !== null ? ' hidden' : '' ?>>
              <input type="text" name="coupon_code" id="couponInput" maxlength="30" placeholder="Mã giảm giá"
                     autocomplete="off" aria-label="Mã giảm giá">
              <button type="submit" name="coupon_action" value="apply" formaction="/thanh-toan/ma-giam-gia" formnovalidate
                      id="couponApply">Áp dụng</button>
            </div>
            <div class="applied-badge<?= $quote->couponError !== null ? ' has-error' : '' ?>" id="couponApplied"<?= $quote->couponCode === null ? ' hidden' : '' ?>>
              <span>
                <i class="fas fa-ticket-alt"></i>
                <strong id="couponCode"><?= e($quote->couponCode) ?></strong>
                <span id="couponLabel"><?= $quote->coupon ? e($quote->coupon->valueLabel()) : '' ?></span>
              </span>
              <button type="submit" name="coupon_action" value="remove" formaction="/thanh-toan/ma-giam-gia" formnovalidate
                      id="couponRemove" class="badge-remove" aria-label="Gỡ mã giảm giá"><i class="fas fa-times"></i></button>
            </div>
            <div class="coupon-error" id="couponError" role="alert"<?= $quote->couponError === null ? ' hidden' : '' ?>><?= e($quote->couponError) ?></div>
          </div>

          <div id="summaryRows">
            <?php foreach ($quote->rows($delivery) as $row): ?>
              <div class="summary-line <?= e($row['kind']) ?>">
                <span><?= e($row['label']) ?></span>
                <span><?= $row['amount'] < 0 ? '-' : '' ?><?= e(money(abs($row['amount']))) ?></span>
              </div>
            <?php endforeach ?>
          </div>
          <p class="zone-hint" id="zoneHint"<?= !$delivery || $zoneId !== null ? ' hidden' : '' ?>>
            Chọn khu vực giao hàng để tính phí giao.
          </p>

          <button type="submit" class="btn-place-order" id="placeOrderBtn"<?= $canPlace ? '' : ' disabled' ?>>Đặt hàng ngay</button>
          <?php if (!$isOpen): ?><p class="place-note">Ngoài giờ nhận đơn nên chưa thể đặt hàng.</p><?php endif ?>
        </div>
      </div>
    </form>
  </div>
</div>

<script src="/js/checkout.js" defer></script>
