<?php
/** @var App\Models\Order        $order */
/** @var App\Models\OrderItem[]  $items */
/** @var array                   $timeline   các mốc trạng thái: status, label, note, created_at */
/** @var App\Models\Payment|null $payment    yêu cầu chuyển khoản mới nhất của đơn (null: đơn COD) */
/** @var array|null              $transfer   thông tin chuyển khoản khi đơn còn chờ tiền */
/** @var bool                    $waiting    đơn đang chờ khách chuyển khoản */
/** @var bool                    $canCancel  khách còn tự huỷ được */
/** @var array<int, true>        $reviewable id các món khách còn đánh giá được (đơn đã hoàn tất) */
$success = flash('success');
$error   = flash('error');
$time    = static function (string $datetime): string {
    return date('H:i d/m/Y', strtotime($datetime));
};
$bankQr = $order->isPrepaidTransfer();

// Thanh tiến trình: các bước của đơn theo cách nhận hàng
$flow = $order->isDelivery()
    ? ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị', 'shipping' => 'Đang giao', 'completed' => 'Hoàn tất']
    : ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'preparing' => 'Đang chuẩn bị', 'completed' => 'Đã nhận món'];
$flowKeys = array_keys($flow);
$reached  = array_search($order->status, $flowKeys, true);
$reached  = $reached === false ? -1 : $reached;

page_meta(['title' => 'Đơn hàng ' . $order->code, 'css' => ['/css/order.css'], 'js' => ['/js/order.js'], 'noindex' => true]);
if ($waiting && $transfer && $transfer['mode'] === 'vietqr') {
    page_meta(['js' => ['https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js']]);
}
?>
<div class="order-page" id="orderPage"
     data-status-url="<?= e($order->url()) ?>/trang-thai" data-waiting="<?= $waiting ? '1' : '0' ?>">
  <div class="page-head page-head--slim">
    <div class="wrap">
      <a class="link-arrow back-link" href="/tai-khoan/don-hang"><?= icon('arrow-left', 'ico--sm') ?> Đơn hàng của tôi</a>
      <div class="order-head">
        <div>
          <h1 class="h1">Đơn <span class="order-code"><?= e($order->code) ?></span></h1>
          <p class="muted">Đặt lúc <?= e($time($order->createdAt)) ?> · <?= $order->isDelivery() ? 'Giao tận nơi' : 'Đến lấy tại tiệm' ?></p>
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
      <?php if ($success): ?><div class="alert alert--ok order-alert ok" role="status"><?= icon('circle-check') ?><span><?= e($success) ?></span></div><?php endif ?>
      <?php if ($error): ?><div class="alert alert--err order-alert err" role="alert"><?= icon('circle-alert') ?><span><?= e($error) ?></span></div><?php endif ?>
      <?php if ($order->status === 'cancelled'): ?>
        <div class="alert alert--err order-alert" role="status">
          <?= icon('ban') ?>
          <span><strong>Đơn đã huỷ.</strong>
          <?php if ($order->cancelReason): ?>Lý do: <?= e($order->cancelReason) ?>.<?php endif ?>
          <?php if ($order->isPaid()): ?>Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán.<?php endif ?></span>
        </div>
      <?php endif ?>
      <?php if (!$waiting && $bankQr && $order->isPaid() && $order->status !== 'cancelled'): ?>
        <div class="alert alert--ok order-alert" role="status"><?= icon('circle-check') ?><span>Tiệm đã nhận được tiền chuyển khoản của bạn.</span></div>
      <?php endif ?>
    </div>

    <?php if ($waiting): ?>
      <!-- Chờ chuyển khoản: order.js vẽ mã QR, đếm ngược và hỏi trạng thái mỗi 3 giây -->
      <section class="pay-card" id="payCard" data-seconds-left="<?= e($payment->secondsLeft()) ?>"
               data-notified="<?= $payment->hasCustomerNotified() ? '1' : '0' ?>" aria-labelledby="payTitle">
        <div class="pay-waiting" id="payWaiting">
          <div class="pay-card__head">
            <h2 class="h3" id="payTitle"><?= icon('qr-code') ?> Quét mã để thanh toán</h2>
            <?php if ($payment->hasCustomerNotified()): ?>
              <span class="pay-timer is-checking"><span class="spinner" aria-hidden="true"></span> Tiệm đang kiểm tra</span>
            <?php else: ?>
              <span class="pay-timer"><?= icon('timer', 'ico--sm') ?> Còn <strong id="payCountdown" aria-live="off" class="num">--:--</strong></span>
            <?php endif ?>
          </div>

          <?php if ($transfer && $transfer['mode'] === 'image'): ?>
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
                <p class="callout pay-warning"><?= icon('info') ?><span>Chuyển <strong>đúng số tiền</strong> và <strong>đúng nội dung</strong> để đơn được xác nhận tự động.</span></p>
              </div>
            </div>
          <?php else: ?>
            <p class="alert alert--warn pay-warning"><?= icon('circle-alert') ?><span>Chưa hiện được thông tin chuyển khoản. Bạn gọi tiệm để được hướng dẫn thanh toán nhé.</span></p>
          <?php endif ?>

          <p class="pay-expire-note hint">
            <?php if ($payment->hasCustomerNotified()): ?>
              Đơn được xác nhận ngay khi tiệm thấy tiền về. Trang này tự cập nhật, bạn không cần tải lại.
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
          <span class="pay-done__icon is-err"><?= icon('timer', 'ico--lg') ?></span>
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
                  <?php if ($item->productId !== null && !empty($reviewable[$item->productId]) && $item->productSlug !== null): ?>
                    <?php $reviewable[$item->productId] = false; // mỗi món chỉ một form dù đơn có nhiều dòng cùng món ?>
                    <details class="review-box" data-review-product="<?= e($item->productId) ?>">
                      <summary class="btn btn--soft btn--sm review-btn"><?= icon('star', 'ico--sm') ?> Đánh giá món</summary>
                      <form method="post" action="/san-pham/<?= e(rawurlencode($item->productSlug)) ?>/danh-gia" class="review-inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="order_id" value="<?= e($order->id) ?>">
                        <input type="hidden" name="back" value="<?= e($order->code) ?>">
                        <div class="field">
                          <label class="label" for="rating-<?= e($item->productId) ?>">Số sao</label>
                          <select class="select" id="rating-<?= e($item->productId) ?>" name="rating" required>
                            <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> sao</option><?php endfor ?>
                          </select>
                        </div>
                        <div class="field">
                          <label class="label" for="comment-<?= e($item->productId) ?>">Nhận xét <span class="opt-label">(không bắt buộc)</span></label>
                          <textarea class="textarea" id="comment-<?= e($item->productId) ?>" name="comment" rows="2" maxlength="1000" placeholder="Món có ngon không?"></textarea>
                        </div>
                        <button type="submit" class="btn btn--sm">Gửi đánh giá</button>
                      </form>
                    </details>
                  <?php endif ?>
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
            <li><?= icon('user') ?><span><?= e($order->receiverName) ?> · <?= e($order->phone) ?></span></li>
            <?php if ($order->isDelivery()): ?>
              <li><?= icon('map-pin') ?><span><?= e($order->fullAddress()) ?></span></li>
            <?php else: ?>
              <li><?= icon('store') ?><span>Khách đến lấy tại tiệm</span></li>
            <?php endif ?>
            <?php if ($order->note): ?><li><?= icon('sticky-note') ?><span><?= e($order->note) ?></span></li><?php endif ?>
          </ul>
        </section>

        <section class="card" aria-labelledby="payInfoTitle">
          <h2 class="card__title" id="payInfoTitle">Thanh toán</h2>
          <ul class="info-list">
            <li><?= icon('wallet') ?><span><?= e($order->paymentMethodLabel()) ?></span></li>
            <li><?= icon('receipt') ?><span class="pay-badge pay-<?= e($order->paymentStatus) ?>" id="paymentStatusBadge"><?= e($order->paymentStatusLabel()) ?></span></li>
            <?php if ($order->pointsEarned > 0): ?>
              <li><?= icon('gift') ?><span>Đơn này được cộng <?= e($order->pointsEarned) ?> điểm</span></li>
            <?php endif ?>
          </ul>
        </section>

        <section class="card order-actions">
          <form method="post" action="<?= e($order->url()) ?>/dat-lai">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn--block"><?= icon('refresh-cw') ?> Đặt lại đơn này</button>
          </form>

          <?php if ($canCancel): ?>
            <details class="cancel-box">
              <summary class="btn btn--danger btn--block"><?= icon('ban') ?> Huỷ đơn</summary>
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
