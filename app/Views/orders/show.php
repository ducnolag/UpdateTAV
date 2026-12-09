<?php
/** @var App\Models\Order        $order */
/** @var App\Models\OrderItem[]  $items */
/** @var array                   $timeline   các mốc trạng thái: status, label, note, created_at */
/** @var App\Models\Payment|null $payment    lần yêu cầu thanh toán mới nhất của đơn (null: đơn COD) */
/** @var array|null              $transfer   thông tin thanh toán khi đơn còn chờ tiền; 'mode': image | vietqr | vnpay */
/** @var bool                    $waiting    đơn đang chờ khách thanh toán (chuyển khoản hoặc cổng VNPAY) */
/** @var App\Models\Payment|null $failedPayment  lần thanh toán VNPAY thất bại gần nhất của đơn còn chờ (UC-2.7) */
/** @var bool                    $paymentExpired đơn đã tự huỷ vì hết hạn thanh toán (UC-2.5, UC-2.12) */
/** @var bool                    $canCancel  khách còn tự huỷ được */
/** @var array|null              $reviewPanel   khối "Đánh giá đơn hàng" (UC-4.1, UC-4.2), null khi đơn không thuộc diện đánh giá */
/** @var array|null              $reviewDraft   bản nháp đánh giá đang soạn (trong phiên) */
/** @var bool                    $reviewEditing khách vừa bấm "Sửa" đánh giá */
$success = flash('success');
$error   = flash('error');
$time    = static function (string $datetime): string {
    return date('H:i d/m/Y', strtotime($datetime));
};
$bankQr = $order->isPrepaidTransfer();
$viaGateway = $payment !== null && $payment->isGateway();
$failedPayment  = $failedPayment ?? null;
$paymentExpired = $paymentExpired ?? false;

// Thanh tiến trình: các bước của đơn theo cách nhận hàng
$flow = $order->isDelivery()
    ? ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị', 'shipping' => 'Đang giao', 'completed' => 'Hoàn tất']
    : ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị', 'completed' => 'Đã nhận món'];
$flowKeys = array_keys($flow);
$reached  = array_search($order->status, $flowKeys, true);
$reached  = $reached === false ? -1 : $reached;

page_meta(['title' => 'Đơn hàng ' . $order->code, 'css' => ['/css/order.css'], 'js' => ['/js/order.js', '/js/qt4.js'], 'noindex' => true]);
if ($waiting && $transfer && $transfer['mode'] === 'vietqr') {
    page_meta(['js' => ['https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js']]);
}
?>
<div class="order-page" id="orderPage"
     data-status-url="<?= e($order->url()) ?>/trang-thai" data-waiting="<?= $waiting ? '1' : '0' ?>">
  <div class="page-head page-head--slim">
    <div class="wrap">
      <a class="link-arrow back-link" href="/tai-khoan/don-hang">Đơn hàng của tôi</a>
      <div class="order-head">
        <div>
          <h1 class="h1">Đơn <span class="order-code"><?= e($order->code) ?></span></h1>
          <p class="muted">Đặt lúc <?= e($time($order->createdAt)) ?> · <?= e($order->fulfillmentLabel()) ?></p>
        </div>
        <span class="status-pill status-<?= e($order->status) ?>" id="orderStatusBadge"><?= e($order->statusLabel()) ?></span>
      </div>
      <?php if ($order->status !== 'cancelled'): ?>
        <ol class="order-steps" id="orderSteps" aria-label="Tiến trình đơn">
          <?php foreach ($flowKeys as $i => $key): ?>
            <li class="<?= $i < $reached ? 'is-done' : ($i === $reached ? 'is-current' : '') ?>" data-step="<?= e($key) ?>"<?= $i === $reached ? ' aria-current="step"' : '' ?>>
              <span class="order-steps__dot"><?= $i < $reached ? icon('check', 'ico--sm') : e($i + 1) ?></span>
              <span class="order-steps__label"><?= e($flow[$key]) ?></span>
            </li>
          <?php endforeach ?>
        </ol>
      <?php endif ?>
    </div>
  </div>

  <div class="wrap page-body">
    <div class="alerts">
      <?php if ($success): ?><div class="alert alert--ok order-alert ok" role="status"><span><?= e($success) ?></span></div><?php endif ?>
      <?php if ($error): ?><div class="alert alert--err order-alert err" role="alert"><span><?= e($error) ?></span></div><?php endif ?>
      <?php if ($order->status === 'cancelled'): ?>
        <div class="alert alert--err order-alert" role="status">
         
          <span>
          <?php if ($paymentExpired): ?>
            <strong>Hết thời gian thanh toán.</strong> Đơn đã tự huỷ. Nếu bạn đã chuyển khoản, hãy gọi tiệm để được hỗ trợ.
          <?php else: ?>
            <strong>Đơn đã huỷ.</strong>
            <?php if ($order->cancelReason): ?>Lý do: <?= e($order->cancelReason) ?>.<?php endif ?>
          <?php endif ?>
          <?php if ($order->isPaid()): ?>Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán.
          <?php elseif ($order->isPartiallyRefunded()): ?>Tiệm đã hoàn lại một phần số tiền bạn đã thanh toán và sẽ liên hệ về phần còn lại.
          <?php elseif ($order->isRefunded()): ?>Tiệm đã hoàn lại toàn bộ số tiền bạn đã thanh toán.<?php endif ?></span>
        </div>
      <?php endif ?>
      <?php if (!$waiting && $bankQr && $order->isPaid() && $order->status !== 'cancelled'): ?>
        <div class="alert alert--ok order-alert" role="status"><span><?= $viaGateway ? 'Tiệm đã nhận được khoản thanh toán qua VNPAY của bạn.' : 'Tiệm đã nhận được tiền chuyển khoản của bạn.' ?></span></div>
      <?php endif ?>
    </div>

    <?php if ($waiting): ?>
      <!-- Chờ thanh toán: order.js vẽ mã QR (nếu có), đếm ngược và hỏi trạng thái mỗi 3 giây -->
      <section class="pay-card" id="payCard" data-seconds-left="<?= e($payment->secondsLeft()) ?>"
               data-notified="<?= $payment->hasCustomerNotified() ? '1' : '0' ?>" aria-labelledby="payTitle">
        <div class="pay-waiting" id="payWaiting">
          <div class="pay-card__head">
            <h2 class="h3" id="payTitle"><?= $viaGateway ? 'Thanh toán qua VNPAY' : 'Quét mã để thanh toán' ?></h2>
            <?php if ($payment->hasCustomerNotified()): ?>
              <span class="pay-timer is-checking"><span class="spinner" aria-hidden="true"></span> Tiệm đang kiểm tra</span>
            <?php else: ?>
              <span class="pay-timer">Còn <strong id="payCountdown" aria-live="off" class="num">--:--</strong></span>
            <?php endif ?>
          </div>

          <?php if ($transfer && $transfer['mode'] === 'vnpay'): ?>
            <!-- Cổng VNPAY (UC-2.7): khách bấm nút để sang trang VNPAY; cổng báo thất bại thì hiện lý do và nút Thử lại -->
            <div class="pay-vnpay">
              <?php if ($failedPayment !== null): ?>
                <p class="alert alert--err pay-vnpay__failed" role="alert"><span>Thanh toán chưa thành công: <?= e($failedPayment->failureReason ?? 'giao dịch không thành công') ?>.</span></p>
              <?php endif ?>
              <dl class="pay-rows">
                <div class="pay-row"><dt>Số tiền</dt><dd><strong class="pay-amount num"><?= e(money($transfer['amount'])) ?></strong></dd></div>
                <div class="pay-row"><dt>Đơn hàng</dt><dd><strong class="pay-content"><?= e($order->code) ?></strong></dd></div>
              </dl>
              <p class="hint">Bạn sẽ được chuyển sang trang VNPAY để trả bằng thẻ ATM, Visa/Master/JCB hoặc quét QR ngân hàng.</p>
              <form method="post" action="<?= e($order->url()) ?>/vnpay" class="pay-notify-form">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--lg btn--block pay-notify-btn"><?= $failedPayment !== null ? 'Thử lại' : 'Thanh toán qua VNPAY' ?></button>
              </form>
            </div>
          <?php elseif ($transfer && $transfer['mode'] === 'image'): ?>
            <!-- Ảnh mã QR có sẵn của tiệm: khách tự nhập số tiền, nhân viên xác nhận khi tiền về -->
            <div class="pay-grid">
              <figure class="pay-qr">
                <?php if ($transfer['qr_title'] !== ''): ?><p class="pay-qr__title"><?= e($transfer['qr_title']) ?></p><?php endif ?>
                <img class="qr-image" src="<?= e($transfer['qr_image']) ?>" width="240" height="240" alt="Mã QR chuyển khoản của tiệm">
                <?php if ($transfer['qr_caption'] !== ''): ?><figcaption><?= e($transfer['qr_caption']) ?></figcaption><?php endif ?>
              </figure>
              <div class="pay-info">
                <ol class="pay-steps">
                  <li>Mở ví MoMo hoặc app ngân hàng, quét mã QR.</li>
                  <li>Nhập đúng số tiền và ghi mã đơn vào lời nhắn.</li>
                  <li>Chuyển xong, bấm <strong>Tôi đã chuyển khoản</strong> để tiệm kiểm tra.</li>
                </ol>
                <dl class="pay-rows">
                  <div class="pay-row">
                    <dt>Số tiền</dt>
                    <dd><strong class="pay-amount num"><?= e(money($transfer['amount'])) ?></strong>
                      <button type="button" class="btn btn--soft btn--sm copy-btn" data-copy="<?= e($transfer['amount']) ?>">Chép</button></dd>
                  </div>
                  <div class="pay-row">
                    <dt>Lời nhắn</dt>
                    <dd><strong class="pay-content"><?= e($transfer['content']) ?></strong>
                      <button type="button" class="btn btn--soft btn--sm copy-btn" data-copy="<?= e($transfer['content']) ?>">Chép</button></dd>
                  </div>
                </dl>
                <?php if (!$payment->hasCustomerNotified()): ?>
                  <form method="post" action="<?= e($order->url()) ?>/da-chuyen-khoan" class="pay-notify-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--lg btn--block pay-notify-btn"><?= icon('check') ?> Tôi đã chuyển khoản</button>
                  </form>
                <?php endif ?>
              </div>
            </div>
          <?php elseif ($transfer): ?>
            <div class="pay-grid">
              <figure class="pay-qr">
                <div class="qr-box" id="qrBox" data-payload="<?= e($transfer['qr_payload']) ?>" role="img"
                     aria-label="Mã VietQR chuyển khoản <?= e(money($transfer['amount'])) ?>, nội dung <?= e($transfer['content']) ?>"></div>
                <figcaption>Mở app ngân hàng, chọn quét mã QR. Số tiền và nội dung đã điền sẵn.</figcaption>
              </figure>
              <div class="pay-info">
                <dl class="pay-rows">
                  <div class="pay-row"><dt>Ngân hàng</dt><dd><?= e($transfer['bank_name']) ?></dd></div>
                  <div class="pay-row">
                    <dt>Số tài khoản</dt>
                    <dd><span id="payAccount" class="num"><?= e($transfer['account_no']) ?></span>
                      <button type="button" class="btn btn--soft btn--sm copy-btn" data-copy="<?= e($transfer['account_no']) ?>">Chép</button></dd>
                  </div>
                  <div class="pay-row"><dt>Chủ tài khoản</dt><dd><?= e($transfer['account_name']) ?></dd></div>
                  <div class="pay-row">
                    <dt>Số tiền</dt>
                    <dd><strong class="pay-amount num"><?= e(money($transfer['amount'])) ?></strong>
                      <button type="button" class="btn btn--soft btn--sm copy-btn" data-copy="<?= e($transfer['amount']) ?>">Chép</button></dd>
                  </div>
                  <div class="pay-row">
                    <dt>Nội dung</dt>
                    <dd><strong class="pay-content"><?= e($transfer['content']) ?></strong>
                      <button type="button" class="btn btn--soft btn--sm copy-btn" data-copy="<?= e($transfer['content']) ?>">Chép</button></dd>
                  </div>
                </dl>
                <p class="callout pay-warning"><span>Chuyển <strong>đúng số tiền</strong> và <strong>đúng nội dung</strong> để đơn được xác nhận tự động.</span></p>
              </div>
            </div>
          <?php else: ?>
            <p class="alert alert--warn pay-warning"><span><?= $viaGateway ? 'Tiệm tạm thời chưa nhận được thanh toán qua VNPAY.' : 'Chưa hiện được thông tin chuyển khoản.' ?> Bạn gọi tiệm để được hướng dẫn thanh toán nhé.</span></p>
          <?php endif ?>

          <p class="pay-expire-note hint">
            <?php if ($payment->hasCustomerNotified()): ?>
              Đơn được xác nhận ngay khi tiệm thấy tiền về. Trang này tự cập nhật, bạn không cần tải lại.
            <?php elseif ($viaGateway): ?>
              Hết giờ mà bạn chưa thanh toán xong, đơn sẽ tự huỷ. Trang này tự cập nhật, bạn không cần tải lại.
            <?php elseif ($transfer && $transfer['mode'] === 'image'): ?>
              Hết giờ mà bạn chưa báo đã chuyển khoản, đơn sẽ tự huỷ. Trang này tự cập nhật, bạn không cần tải lại.
            <?php else: ?>
              Hết giờ mà tiệm chưa nhận được tiền, đơn sẽ tự huỷ. Trang này tự cập nhật, bạn không cần tải lại.
            <?php endif ?>
          </p>
        </div>

        <div class="pay-done" id="payDone" hidden role="status">
          <span class="pay-done__icon"><?= icon('check', 'ico--lg') ?></span>
          <h2 class="h3">Đã nhận thanh toán</h2>
          <p>Tiệm đã nhận <?= e(money($payment->amount)) ?>. Món của bạn đang được chuẩn bị.</p>
        </div>

        <div class="pay-expired" id="payExpired" hidden role="alert">
          <span class="pay-done__icon is-err"></span>
          <h2 class="h3">Hết thời gian thanh toán</h2>
          <p>Đơn đã tự huỷ. Nếu bạn đã chuyển khoản, hãy gọi tiệm để được hỗ trợ.</p>
        </div>
      </section>
    <?php endif ?>

    <div class="order-grid">
      <div class="order-main">
        <section class="card" aria-labelledby="itemsTitle">
          <h2 class="card__title" id="itemsTitle">Món đã đặt</h2>
          <ul class="order-items">
            <?php foreach ($items as $item): ?>
              <li class="order-item"<?= $item->productId !== null ? ' id="mon-' . e($item->productId) . '"' : '' ?>>
                <?= img($item->imageUrl, '', ['sizes' => '64px', 'width' => 64, 'height' => 64, 'class' => 'order-item__img']) ?>
                <div class="order-item__info">
                  <?php if ($item->productSlug !== null): ?>
                    <a href="/san-pham/<?= e(rawurlencode($item->productSlug)) ?>" class="order-item__name"><?= e($item->productName) ?></a>
                  <?php else: ?>
                    <span class="order-item__name"><?= e($item->productName) ?></span>
                  <?php endif ?>
                  <?php if ($item->optionsText !== ''): ?><p class="order-item__meta"><?= e($item->optionsText) ?></p><?php endif ?>
                  <?php if ($item->note !== null): ?><p class="order-item__meta">Ghi chú: <?= e($item->note) ?></p><?php endif ?>
                  <p class="order-item__meta num"><?= e(money($item->unitPrice)) ?> × <?= e($item->quantity) ?></p>
                </div>
                <p class="order-item__total num"><?= e(money($item->lineTotal)) ?></p>
              </li>
            <?php endforeach ?>
          </ul>

          <div class="order-totals">
            <div class="summary-line"><span>Tạm tính</span><span><?= e(money($order->subtotal)) ?></span></div>
            <?php if ($order->promotionDiscount > 0): ?>
              <div class="summary-line discount"><span>Khuyến mãi và ưu đãi thành viên</span><span>-<?= e(money($order->promotionDiscount)) ?></span></div>
            <?php endif ?>
            <?php if ($order->couponDiscount > 0): ?>
              <div class="summary-line discount"><span>Mã giảm giá <?= e($order->couponCode) ?></span><span>-<?= e(money($order->couponDiscount)) ?></span></div>
            <?php endif ?>
            <?php if ($order->isDelivery()): ?>
              <div class="summary-line"><span>Phí giao hàng</span><span><?= e(money($order->shippingFee)) ?></span></div>
              <?php if ($order->shippingDiscount > 0): ?>
                <div class="summary-line discount"><span>Giảm phí giao<?= $order->couponCode ? ' (mã ' . e($order->couponCode) . ')' : '' ?></span><span>-<?= e(money($order->shippingDiscount)) ?></span></div>
              <?php endif ?>
            <?php endif ?>
            <div class="summary-line total"><span>Tổng cộng</span><span><?= e(money($order->total)) ?></span></div>
          </div>
        </section>

        <?php if (($reviewPanel ?? null) !== null): ?>
          <?php App\Core\View::partial('orders/_review', ['order' => $order, 'panel' => $reviewPanel, 'draft' => $reviewDraft ?? null, 'editing' => $reviewEditing ?? false]) ?>
        <?php endif ?>

        <section class="card" aria-labelledby="timelineTitle">
          <h2 class="card__title" id="timelineTitle">Lịch sử đơn</h2>
          <ol class="timeline">
            <?php foreach ($timeline as $entry): ?>
              <li class="timeline__item is-<?= e($entry['status']) ?>">
                <p class="timeline__label"><?= e($entry['label']) ?></p>
                <?php if ($entry['note']): ?><p class="timeline__note"><?= e($entry['note']) ?></p><?php endif ?>
                <time class="timeline__time" datetime="<?= e(date('c', strtotime($entry['created_at']))) ?>"><?= e($time($entry['created_at'])) ?></time>
              </li>
            <?php endforeach ?>
          </ol>
        </section>
      </div>

      <aside class="order-side">
        <section class="card" aria-labelledby="receiveTitle">
          <h2 class="card__title" id="receiveTitle"><?= $order->isDelivery() ? 'Giao hàng' : 'Nhận tại tiệm' ?></h2>
          <ul class="info-list">
            <li><span><?= e($order->receiverName) ?> · <?= e($order->phone) ?></span></li>
            <?php if ($order->isDelivery()): ?>
              <li><span><?= e($order->fullAddress()) ?></span></li>
              <?php if ($order->status === 'shipping' && $order->shipperName): ?>
                <li><span>Người giao: <?= e($order->shipperName) ?><?php if ($order->shipperPhone): ?> · <a href="tel:<?= e($order->shipperPhone) ?>"><?= e($order->shipperPhone) ?></a><?php endif ?></span></li>
              <?php elseif ($order->status === 'shipping' && $order->externalDriver): ?>
                <li><span><?= e($order->externalCarrierLabel()) ?><?php if ($order->externalDriverName): ?>: <?= e($order->externalDriverName) ?><?php endif ?><?php if ($order->externalDriverPhone): ?> · <a href="tel:<?= e($order->externalDriverPhone) ?>"><?= e($order->externalDriverPhone) ?></a><?php endif ?></span></li>
              <?php endif ?>
            <?php else: ?>
              <li><span><?= $order->isDineIn() ? e($order->fulfillmentLabel()) : 'Khách đến lấy tại tiệm' ?></span></li>
            <?php endif ?>
            <?php if ($order->note): ?><li><span><?= e($order->note) ?></span></li><?php endif ?>
          </ul>
        </section>

        <section class="card" aria-labelledby="payInfoTitle">
          <h2 class="card__title" id="payInfoTitle">Thanh toán</h2>
          <ul class="info-list">
            <li><span><?= e($order->paymentMethodLabel()) ?></span></li>
            <li><span class="pay-badge pay-<?= e($order->paymentStatus) ?>" id="paymentStatusBadge"><?= e($order->paymentStatusLabel()) ?></span></li>
            <?php if ($order->pointsEarned > 0): ?>
              <li><span>Đơn này được cộng <?= e($order->pointsEarned) ?> điểm</span></li>
            <?php endif ?>
          </ul>
        </section>

        <section class="card order-actions">
          <form method="post" action="<?= e($order->url()) ?>/dat-lai">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--block">Đặt lại đơn này</button>
          </form>

          <?php if ($canCancel): ?>
            <details class="cancel-box">
              <summary class="btn btn--danger btn--block">Huỷ đơn</summary>
              <form method="post" action="<?= e($order->url()) ?>/huy" class="cancel-form">
                <?= csrf_field() ?>
                <div class="field">
                  <label class="label" for="cancelReason">Lý do huỷ</label>
                  <textarea class="textarea" id="cancelReason" name="reason" rows="2" maxlength="200" required
                            placeholder="Ví dụ: đặt nhầm món, đổi địa chỉ"></textarea>
                </div>
                <?php if ($order->isPaid()): ?>
                  <p class="hint">Đơn đã thanh toán: sau khi huỷ, tiệm sẽ liên hệ để hoàn tiền cho bạn.</p>
                <?php endif ?>
                <button type="submit" class="btn btn--block">Xác nhận huỷ đơn</button>
              </form>
            </details>
          <?php elseif (!in_array($order->status, ['completed', 'cancelled'], true)): ?>
            <p class="hint">Tiệm đã nhận đơn nên bạn không tự huỷ được nữa. Cần hỗ trợ, bạn gọi tiệm nhé.</p>
          <?php endif ?>
        </section>
      </aside>
    </div>
  </div>
</div>
