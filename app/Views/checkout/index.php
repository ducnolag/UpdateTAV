<?php
/** @var App\Models\CartLine[]      $lines        các dòng còn đặt được, đã tính giá từ CSDL */
/** @var App\Models\CartLine[]      $unavailable  các dòng không còn đặt được (phải xoá khỏi giỏ trước khi đặt) */
/** @var App\Models\PriceBreakdown  $quote        bảng tính tiền theo lựa chọn hiện tại */
/** @var array                      $selection    fulfillment, address_id, zone_id, zone_stopped, block đang chọn */
/** @var bool                       $partial      UC-2.4: đang đặt một phần giỏ (chỉ các dòng đã tích ở giỏ hàng) */
/** @var int                        $restCount    số dòng không được chọn, vẫn ở lại giỏ */
/** @var bool                       $channelOn    kênh website đang bật (false: chủ tiệm tạm tắt nhận đơn online) */
/** @var string|null                $codBlock     câu báo khi khách phải trả trước vì bom hàng nhiều lần (D-25) */
/** @var string|null                $tableNumber  số bàn điền sẵn khi khách vào từ mã QR của bàn */
/** @var App\Models\DeliveryZone[]  $zones        khu vực tiệm nhận giao */
/** @var App\Models\Address[]       $addresses    địa chỉ đã lưu của khách */
/** @var App\Models\User            $user */
/** @var bool                       $isOpen       tiệm đang trong giờ nhận đơn */
/** @var string                     $closedText */
/** @var array                      $methods      phương thức thanh toán khách chọn được: mã => [title, description, counter_title?, counter_description?] */
/** @var array                      $store        address, phone của tiệm */
$success = flash('success');
$error   = flash('error');

$fulfillment = $selection['fulfillment'];
$delivery   = $fulfillment === 'delivery';
$dineIn     = $fulfillment === 'dine_in';
$addressId  = $selection['address_id'];
$zoneId     = $selection['zone_id'];
$newAddress = $addressId === 0;                       // đang nhập địa chỉ mới (hoặc chưa có địa chỉ nào)
// COD là lựa chọn mặc định (UC-2.6); khách phải trả trước thì chọn sẵn phương thức đầu tiên còn lại
$method     = old('payment_method', 'cod');
if (!isset($methods[$method])) {
    $method = isset($methods['cod']) ? 'cod' : (string) array_key_first($methods);
}
// Khoá cố định của máy chủ (ngoài giờ, tắt kênh, món không đặt được, không còn phương thức thanh toán);
// khu vực ngừng giao là khoá theo lựa chọn, checkout.js bật / tắt khi khách đổi địa chỉ hay cách nhận
$baseLocked = !$isOpen || $unavailable || !$methods || !$lines;
$canPlace   = !$baseLocked && !$selection['zone_stopped'];
$partial    = !empty($partial);
$itemCount = 0;
foreach ($lines as $line) {
    $itemCount += $line->quantity;
}
$rows        = $quote->rows($delivery);
$totalRow    = end($rows);
page_meta(['title' => 'Thanh toán', 'css' => ['/css/checkout.css'], 'js' => ['/js/checkout.js'], 'noindex' => true]);
?>
<div class="page-head page-head--slim">
  <div class="wrap">
    <a class="link-arrow back-link" href="<?= $partial ? '/gio-hang?chon=1' : '/gio-hang' ?>">Quay lại giỏ hàng</a>
    <h1 class="h1">Thanh toán</h1>
    <ol class="steps" aria-label="Các bước đặt hàng">
      <li class="is-done"><span>1</span> Giỏ hàng</li>
      <li aria-current="step"><span>2</span> Thông tin và thanh toán</li>
      <li><span>3</span> Theo dõi đơn</li>
    </ol>
  </div>
</div>

<div class="wrap page-body checkout-page">
  <div class="alerts">
    <?php if ($success): ?><div class="alert alert--ok checkout-alert" role="status"><span><?= e($success) ?></span></div><?php endif ?>
    <?php if ($error): ?><div class="alert alert--err checkout-alert" role="alert"><span><?= e($error) ?></span></div><?php endif ?>
    <?php if (!$isOpen): ?>
      <div class="alert alert--warn checkout-alert" role="alert"><span><strong><?= $channelOn ? 'Tiệm đang ngoài giờ nhận đơn.' : 'Tiệm tạm ngừng nhận đơn online.' ?></strong> <?= e($closedText) ?></span></div>
    <?php endif ?>
    <?php if ($partial): ?>
      <!-- UC-2.4: nói rõ đơn này chỉ gồm các món đã chọn -->
      <div class="alert alert--warn checkout-alert" role="status">
        <span><strong>Bạn đang đặt một phần giỏ.</strong> Đơn này chỉ gồm các món đã chọn<?= $restCount > 0 ? '; ' . e($restCount) . ' dòng món còn lại vẫn ở trong giỏ' : '' ?>.
          <a href="/gio-hang?chon=1">Chọn lại</a> · <a href="/thanh-toan">Thanh toán cả giỏ</a></span>
      </div>
    <?php endif ?>
    <?php if ($unavailable && $partial): ?>
      <div class="alert alert--warn checkout-alert" role="alert">
        <span><?php foreach ($unavailable as $line): ?>Món <strong>"<?= e($line->name) ?>"</strong> hiện không đặt được. Vui lòng bỏ chọn món này. <?php endforeach ?>
          <a href="/gio-hang?chon=1">Về giỏ hàng để chọn lại</a></span>
      </div>
    <?php elseif ($unavailable): ?>
      <div class="alert alert--warn checkout-alert" role="alert">
       
        <span>Có món hiện không đặt được:
          <?php foreach ($unavailable as $i => $line): ?><?= $i ? ', ' : ' ' ?><strong><?= e($line->name) ?></strong><?php endforeach ?>.
          Bạn <a href="/gio-hang">xoá khỏi giỏ hàng</a> rồi đặt lại nhé.</span>
      </div>
    <?php endif ?>
    <?php if ($codBlock !== null): ?>
      <!-- D-25: khách bom hàng nhiều lần phải trả trước -->
      <div class="alert alert--warn checkout-alert" role="alert"><span><?= e($codBlock) ?></span></div>
    <?php endif ?>
    <!-- D-73: khu vực của địa chỉ đã chọn ngừng giao; checkout.js bật / tắt theo lựa chọn hiện tại -->
    <div class="alert alert--warn checkout-alert" role="alert" id="zoneBlock"<?= $selection['block'] === null ? ' hidden' : '' ?>><span id="zoneBlockText"><?= e((string) $selection['block']) ?></span></div>
  </div>

  <!-- Form chỉ gửi lựa chọn của khách; không có trường giá hay tổng tiền - máy chủ tự tính lại khi đặt -->
  <form method="post" action="/thanh-toan" class="checkout-grid" id="checkoutForm" novalidate<?= $baseLocked ? ' data-locked' : '' ?>>
    <?= csrf_field() ?>
    <?php if ($partial): ?><input type="hidden" name="chon" value="1"><?php endif ?>

    <div class="checkout-main">
      <!-- 1. Nhận hàng -->
      <section class="co-step" aria-labelledby="stepReceive">
        <h2 class="co-step__title" id="stepReceive"><span class="co-step__num">1</span> Nhận hàng</h2>

        <div class="segmented segmented--3" role="radiogroup" aria-label="Cách nhận hàng">
          <label class="segmented__opt">
            <input type="radio" name="fulfillment" value="delivery"<?= $delivery ? ' checked' : '' ?>>
            <span>Giao tận nơi</span>
          </label>
          <label class="segmented__opt">
            <input type="radio" name="fulfillment" value="pickup"<?= $fulfillment === 'pickup' ? ' checked' : '' ?>>
            <span>Đến lấy tại tiệm</span>
          </label>
          <label class="segmented__opt">
            <input type="radio" name="fulfillment" value="dine_in"<?= $dineIn ? ' checked' : '' ?>>
            <span>Tại quán (lấy tại quầy)</span>
          </label>
        </div>

        <!-- Giao tận nơi: chọn địa chỉ đã lưu hoặc nhập địa chỉ mới -->
        <div id="deliverySection" class="co-block"<?= $delivery ? '' : ' hidden' ?>>
          <?php if ($addresses): ?>
            <fieldset class="choice-list">
              <legend class="label">Giao đến</legend>
              <?php foreach ($addresses as $address): ?>
                <?php /* Địa chỉ thuộc khu vực ngừng giao vẫn chọn được: chọn xong hệ thống báo lý do và khoá nút "Đặt hàng" (D-73) */ ?>
                <label class="choice">
                  <input type="radio" name="address_id" value="<?= e($address->id) ?>" data-zone="<?= e($address->zoneId) ?>"
                         <?= $address->id === $addressId ? 'checked' : '' ?>>
                  <span class="choice__body">
                    <strong><?= e($address->receiverName) ?> · <?= e($address->phone) ?></strong>
                    <?php if ($address->isDefault): ?><span class="badge badge--soft">Mặc định</span><?php endif ?>
                    <span class="choice__text"><?= e($address->addressLine) ?>, <?= e($address->zoneName) ?></span>
                    <?php if (!$address->zoneActive): ?><span class="choice__warn">Tiệm đã ngừng giao tới khu vực này</span><?php endif ?>
                  </span>
                </label>
              <?php endforeach ?>
              <label class="choice">
                <input type="radio" name="address_id" value="0"<?= $newAddress ? ' checked' : '' ?>>
                <span class="choice__body"><strong><?= icon('plus', 'ico--sm') ?> Giao đến địa chỉ khác</strong></span>
              </label>
            </fieldset>
          <?php else: ?>
            <input type="hidden" name="address_id" value="0">
          <?php endif ?>
        </div>

        <!-- Người nhận: dùng cho địa chỉ mới, đơn đến lấy và đơn tại quán -->
        <div id="receiverSection" class="co-block"<?= $delivery && !$newAddress ? ' hidden' : '' ?>>
          <div class="field-row field-row--2">
            <div class="field">
              <label class="label" for="receiverName">Người nhận</label>
              <input class="input" type="text" id="receiverName" name="receiver_name" maxlength="100" autocomplete="name"
                     value="<?= e(old('receiver_name', $user->fullName)) ?>" aria-describedby="receiverNameError">
              <p class="field-error" id="receiverNameError" hidden></p>
            </div>
            <div class="field">
              <label class="label" for="receiverPhone">Số điện thoại</label>
              <input class="input" type="tel" id="receiverPhone" name="phone" maxlength="10" pattern="0[0-9]{9}" autocomplete="tel" inputmode="tel"
                     placeholder="09xxxxxxxx" value="<?= e(old('phone', (string) $user->phone)) ?>" aria-describedby="receiverPhoneHint receiverPhoneError">
              <p class="hint" id="receiverPhoneHint">10 chữ số, bắt đầu bằng 0. Tiệm gọi số này khi giao. Đơn tại quán có thể bỏ trống.</p>
              <p class="field-error" id="receiverPhoneError" hidden></p>
            </div>
          </div>
        </div>

        <div id="newAddressSection" class="co-block"<?= $delivery && $newAddress ? '' : ' hidden' ?>>
          <div class="field">
            <label class="label" for="zoneSelect">Quận giao hàng</label>
            <select class="select" id="zoneSelect" name="zone_id" aria-describedby="zoneHelp zoneSelectError">
              <option value="">Chọn quận</option>
              <?php foreach ($zones as $zone): ?>
                <option value="<?= e($zone->id) ?>"<?= $newAddress && $zone->id === $zoneId ? ' selected' : '' ?>>
                  <?= e($zone->name) ?><?= $zone->shippingFee > 0 ? ' - phí giao ' . e(money($zone->shippingFee)) : ' - miễn phí giao' ?>
                </option>
              <?php endforeach ?>
            </select>
            <p class="hint" id="zoneHelp">Tiệm chỉ giao các quận trên. Ở quận khác, bạn chọn "Đến lấy tại tiệm".</p>
            <p class="field-error" id="zoneSelectError" hidden></p>
          </div>
          <div class="field">
            <label class="label" for="addressLine">Địa chỉ chi tiết</label>
            <input class="input" type="text" id="addressLine" name="address_line" maxlength="255" autocomplete="street-address"
                   placeholder="Số nhà, ngõ, tên đường, toà nhà" value="<?= e(old('address_line')) ?>" aria-describedby="addressLineError">
            <p class="field-error" id="addressLineError" hidden></p>
          </div>
          <?php if ($addresses): ?>
            <label class="check">
              <input type="checkbox" name="save_address" value="1"<?= old('save_address') !== '' ? ' checked' : '' ?>>
              <span>Lưu địa chỉ này vào sổ địa chỉ</span>
            </label>
          <?php else: ?>
            <!-- Sổ địa chỉ đang trống: địa chỉ nhập ở đây được lưu vào sổ khi đặt hàng (UC-2.3, UC-1.5) -->
            <input type="hidden" name="save_address" value="1">
            <p class="hint">Sổ địa chỉ của bạn đang trống. Địa chỉ này sẽ được lưu vào sổ để lần sau chọn nhanh.</p>
          <?php endif ?>
        </div>

        <!-- Tại quán: khách đang ở quán, lấy món tại quầy; số bàn không bắt buộc -->
        <div id="dineInSection" class="co-block"<?= $dineIn ? '' : ' hidden' ?>>
          <div class="field">
            <label class="label" for="tableNumber">Số bàn <span class="opt-label">(không bắt buộc)</span></label>
            <input class="input" type="text" id="tableNumber" name="table_number" maxlength="20" autocomplete="off"
                   placeholder="Ví dụ: 5" value="<?= e(old('table_number', (string) $tableNumber)) ?>">
            <p class="hint">Bạn đang ở quán: không tính phí giao. Món xong tiệm gọi tên bạn, bạn nhận và trả tiền tại quầy.</p>
          </div>
        </div>

        <div id="pickupSection" class="co-block pickup-box"<?= $fulfillment === 'pickup' ? '' : ' hidden' ?>>
         
          <p>
            Bạn đến lấy món tại tiệm<?= $store['address'] !== '' ? ': <strong>' . e($store['address']) . '</strong>' : '' ?>.
            Tiệm gọi số điện thoại ở trên khi món sẵn sàng.
            <?php if ($store['phone'] !== ''): ?>Hotline <a class="link" href="tel:<?= e($store['phone']) ?>"><?= e($store['phone']) ?></a>.<?php endif ?>
          </p>
        </div>

        <div class="field co-block">
          <label class="label" for="orderNote">Ghi chú cho tiệm <span class="opt-label">(không bắt buộc)</span></label>
          <textarea class="textarea" id="orderNote" name="note" rows="2" maxlength="500"
                    placeholder="Ví dụ: gọi trước khi giao, để ở sảnh"><?= e(old('note')) ?></textarea>
        </div>
      </section>

      <!-- 2. Thanh toán -->
      <section class="co-step" aria-labelledby="stepPay">
        <h2 class="co-step__title" id="stepPay"><span class="co-step__num">2</span> Thanh toán</h2>
        <fieldset class="choice-list pay-methods">
          <legend class="sr-only">Phương thức thanh toán</legend>
          <?php foreach ($methods as $code => $info): ?>
            <?php // COD của đơn đến lấy / tại quán hiện là "Trả tại quầy" (UC-2.6): checkout.js đổi chữ theo cách nhận hàng
            $counter = !$delivery && isset($info['counter_title']); ?>
            <label class="choice payment-option<?= $code === $method ? ' active' : '' ?>">
              <input type="radio" name="payment_method" value="<?= e($code) ?>"<?= $code === $method ? ' checked' : '' ?>>
              <span class="choice__body">
                <strong<?php if (isset($info['counter_title'])): ?> data-label-delivery="<?= e($info['title']) ?>" data-label-counter="<?= e($info['counter_title']) ?>"<?php endif ?>><?= e($counter ? $info['counter_title'] : $info['title']) ?></strong>
                <span class="choice__text"<?php if (isset($info['counter_description'])): ?> data-label-delivery="<?= e($info['description']) ?>" data-label-counter="<?= e($info['counter_description']) ?>"<?php endif ?>><?= e($counter ? $info['counter_description'] : $info['description']) ?></span>
              </span>
            </label>
          <?php endforeach ?>
        </fieldset>
        <?php if (!$methods): ?>
          <p class="callout payment-hint"><span>Hiện chưa có phương thức thanh toán nào dùng được cho đơn này.</span></p>
        <?php endif ?>
        <?php if (isset($methods['bank_qr'])): ?>
          <p class="callout payment-hint" data-payment-hint="bank_qr"<?= $method === 'bank_qr' ? '' : ' hidden' ?>>
           
            <span>Sau khi đặt, trang đơn hàng hiện mã VietQR có sẵn số tiền và nội dung. Đơn được giữ trong thời gian chờ và tự xác nhận khi tiệm nhận được tiền.</span>
          </p>
        <?php endif ?>
        <?php if (isset($methods['momo_qr'])): ?>
          <p class="callout payment-hint" data-payment-hint="momo_qr"<?= $method === 'momo_qr' ? '' : ' hidden' ?>>
           
            <span>Sau khi đặt, trang đơn hàng hiện mã QR của tiệm kèm số tiền và lời nhắn cần nhập. Chuyển xong bạn bấm "Tôi đã chuyển khoản", tiệm kiểm tra rồi xác nhận đơn.</span>
          </p>
        <?php endif ?>
        <?php if (isset($methods['vnpay'])): ?>
          <p class="callout payment-hint" data-payment-hint="vnpay"<?= $method === 'vnpay' ? '' : ' hidden' ?>>

            <span>Sau khi đặt, bạn được chuyển sang trang VNPAY để trả bằng thẻ ATM, Visa/Master/JCB hoặc QR ngân hàng. Đơn được giữ trong thời gian chờ và tự xác nhận khi VNPAY báo thanh toán thành công.</span>
          </p>
        <?php endif ?>
      </section>
    </div>

    <!-- 3. Đơn hàng -->
    <aside class="card co-summary" aria-labelledby="stepOrder">
      <h2 class="card__title" id="stepOrder">Đơn hàng <span class="muted small">(<?= e($itemCount) ?> món)</span></h2>
      <ul class="co-items">
        <?php foreach ($lines as $line): ?>
          <li class="co-item">
            <?= img($line->imageUrl, '', ['sizes' => '56px', 'width' => 56, 'height' => 56]) ?>
            <div>
              <p class="co-item__name"><?= e($line->name) ?> <span class="muted">× <?= e($line->quantity) ?></span></p>
              <?php foreach ($line->options as $option): ?>
                <p class="co-item__meta"><?= e($option['name']) ?>: <?= e($option['value']) ?></p>
              <?php endforeach ?>
              <?php if ($line->note !== null): ?><p class="co-item__meta">Ghi chú: <?= e($line->note) ?></p><?php endif ?>
              <?php if ($line->isFlash()): ?>
                <p class="co-item__meta"><span class="flash-tag__name">Giá flash</span> <?= e(money($line->unitPrice)) ?> <s class="price-old"><?= e(money((int) $line->regularUnitPrice)) ?></s> · còn <?= e((int) $line->flashRemaining) ?> suất</p>
              <?php endif ?>
              <?php if ($line->flashNote !== null): ?><p class="flash-note"><?= e($line->flashNote) ?></p><?php endif ?>
            </div>
            <p class="co-item__price num"><?= e(money($line->lineTotal())) ?></p>
          </li>
        <?php endforeach ?>
      </ul>

      <div class="promo-box">
        <!-- Hai nút dưới đây gửi cùng form tới địa chỉ khác (formaction); có JS thì checkout.js gửi ngầm -->
        <div class="promo-box__entry" id="couponEntry"<?= $quote->couponCode !== null ? ' hidden' : '' ?>>
          <label class="sr-only" for="couponInput">Mã giảm giá</label>
          <input class="input" type="text" name="coupon_code" id="couponInput" maxlength="30" placeholder="Mã giảm giá"
                 autocomplete="off" autocapitalize="characters" aria-describedby="couponError">
          <button type="submit" class="btn btn--ghost" name="coupon_action" value="apply" formaction="/thanh-toan/ma-giam-gia" formnovalidate
                  id="couponApply">Áp dụng</button>
        </div>
        <div class="promo-box__applied<?= $quote->couponError !== null ? ' has-error' : '' ?>" id="couponApplied"<?= $quote->couponCode === null ? ' hidden' : '' ?>>
         
          <span><strong id="couponCode"><?= e($quote->couponCode) ?></strong> <span id="couponLabel"><?= $quote->coupon ? e($quote->coupon->valueLabel()) : '' ?></span></span>
          <button type="submit" name="coupon_action" value="remove" formaction="/thanh-toan/ma-giam-gia" formnovalidate
                  id="couponRemove" class="icon-btn" aria-label="Gỡ mã giảm giá"><?= icon('x') ?></button>
        </div>
        <p class="field-error" id="couponError" role="alert"<?= $quote->couponError === null ? ' hidden' : '' ?>><?= e($quote->couponError) ?></p>
        <a class="link small" href="/khuyen-mai" target="_blank" rel="noopener">Xem mã đang có (mở tab mới)</a>
      </div>

      <div id="summaryRows" class="co-rows" aria-live="polite">
        <?php foreach ($rows as $row): ?>
          <div class="summary-line <?= e($row['kind']) ?>">
            <span><?= e($row['label']) ?></span>
            <span><?= $row['amount'] < 0 ? '-' : '' ?><?= e(money(abs($row['amount']))) ?></span>
          </div>
        <?php endforeach ?>
      </div>
      <p class="hint zone-hint" id="zoneHint"<?= !$delivery || $zoneId !== null ? ' hidden' : '' ?>>Chọn quận giao hàng để tính phí giao.</p>

      <button type="submit" class="btn btn--lg btn--block btn-place-order js-place" id="placeOrderBtn"<?= $canPlace ? '' : ' disabled' ?>>Đặt hàng</button>
      <?php if (!$isOpen): ?><p class="hint place-note"><?= $channelOn ? 'Ngoài giờ nhận đơn nên chưa đặt được.' : 'Tiệm đang tạm ngừng nhận đơn trên website nên chưa đặt được.' ?></p><?php endif ?>
      <p class="hint co-terms">Đơn còn chờ tiệm nhận thì bạn tự huỷ được ở trang đơn hàng. Xem <a class="link" href="/chinh-sach/thanh-toan">chính sách thanh toán</a>.</p>
    </aside>

    <!-- Thanh đặt hàng dưới đáy (điện thoại) -->
    <div class="place-bar">
      <div class="place-bar__info">
        <small>Tổng cộng</small>
        <strong id="placeBarTotal"><?= e(money($totalRow['amount'])) ?></strong>
      </div>
      <button type="submit" class="btn btn--lg js-place"<?= $canPlace ? '' : ' disabled' ?>>Đặt hàng</button>
    </div>
  </form>
</div>
