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
$bankQr  = $order->isPrepaidTransfer();
?>
<link rel="stylesheet" href="/css/orders.css">

<div class="order-page" id="orderPage"
     data-status-url="<?= e($order->url()) ?>/trang-thai" data-waiting="<?= $waiting ? '1' : '0' ?>">
  <div class="order-wrap">
    <a href="/tai-khoan/don-hang" class="order-back"><i class="fa-solid fa-arrow-left"></i> Đơn hàng của tôi</a>

    <div class="order-head">
      <div>
        <h1>Đơn hàng <span class="order-code"><?= e($order->code) ?></span></h1>
        <p class="order-sub">Đặt lúc <?= e($time($order->createdAt)) ?></p>
      </div>
      <span class="order-badge status-<?= e($order->status) ?>" id="orderStatusBadge"><?= e($order->statusLabel()) ?></span>
    </div>

    <?php if ($success): ?><div class="order-alert ok" role="status"><?= e($success) ?></div><?php endif ?>
    <?php if ($error): ?><div class="order-alert err" role="alert"><?= e($error) ?></div><?php endif ?>

    <?php if ($order->status === 'cancelled'): ?>
      <div class="order-alert err" role="status">
        <strong>Đơn đã bị huỷ.</strong>
        <?php if ($order->cancelReason): ?>Lý do: <?= e($order->cancelReason) ?>.<?php endif ?>
        <?php if ($order->isPaid()): ?>Tiệm sẽ liên hệ để hoàn lại số tiền bạn đã thanh toán.<?php endif ?>
      </div>
    <?php endif ?>

    <?php if ($waiting): ?>
      <!-- Chờ chuyển khoản: order.js vẽ mã QR, đếm ngược và hỏi trạng thái mỗi 3 giây -->
      <section class="pay-card" id="payCard" data-seconds-left="<?= e($payment->secondsLeft()) ?>"
               data-notified="<?= $payment->hasCustomerNotified() ? '1' : '0' ?>">
        <div class="pay-waiting" id="payWaiting">
          <h2><i class="fa-solid fa-qrcode"></i> Quét mã để thanh toán</h2>
          <?php if ($transfer && $transfer['mode'] === 'image'): ?>
            <!-- Ảnh mã QR có sẵn của tiệm: khách tự nhập số tiền, nhân viên xác nhận khi tiền về -->
            <div class="pay-grid">
              <div class="pay-qr">
                <?php if ($transfer['qr_title'] !== ''): ?><p class="qr-title"><?= e($transfer['qr_title']) ?></p><?php endif ?>
                <img class="qr-image" src="<?= e($transfer['qr_image']) ?>" width="260" height="260"
                     alt="Mã QR chuyển khoản của tiệm">
                <?php if ($transfer['qr_caption'] !== ''): ?><p class="qr-caption"><?= e($transfer['qr_caption']) ?></p><?php endif ?>
              </div>
              <div class="pay-info">
                <ol class="pay-steps">
                  <li>Mở ví MoMo hoặc app ngân hàng và quét mã QR.</li>
                  <li>Nhập đúng số tiền và ghi mã đơn vào lời nhắn.</li>
                  <li>Chuyển xong, bấm <strong>Tôi đã chuyển khoản</strong> để tiệm kiểm tra.</li>
                </ol>
                <dl>
                  <div class="pay-row">
                    <dt>Số tiền</dt>
                    <dd>
                      <strong class="pay-amount"><?= e(money($transfer['amount'])) ?></strong>
                      <button type="button" class="copy-btn" data-copy="<?= e($transfer['amount']) ?>">Sao chép</button>
                    </dd>
                  </div>
                  <div class="pay-row">
                    <dt>Lời nhắn</dt>
                    <dd>
                      <strong class="pay-content"><?= e($transfer['content']) ?></strong>
                      <button type="button" class="copy-btn" data-copy="<?= e($transfer['content']) ?>">Sao chép</button>
                    </dd>
                  </div>
                </dl>
                <?php if (!$payment->hasCustomerNotified()): ?>
                  <form method="post" action="<?= e($order->url()) ?>/da-chuyen-khoan" class="pay-notify-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="pay-notify-btn">Tôi đã chuyển khoản</button>
                  </form>
                <?php endif ?>
              </div>
            </div>
          <?php elseif ($transfer): ?>
            <div class="pay-grid">
              <div class="pay-qr">
                <div class="qr-box" id="qrBox" data-payload="<?= e($transfer['qr_payload']) ?>" role="img"
                     aria-label="Mã VietQR chuyển khoản <?= e(money($transfer['amount'])) ?>, nội dung <?= e($transfer['content']) ?>"></div>
                <p class="qr-note">Mở app ngân hàng, chọn quét mã QR. Số tiền và nội dung đã được điền sẵn.</p>
              </div>
              <div class="pay-info">
                <dl>
                  <div class="pay-row">
                    <dt>Ngân hàng</dt>
                    <dd><?= e($transfer['bank_name']) ?></dd>
                  </div>
                  <div class="pay-row">
                    <dt>Số tài khoản</dt>
                    <dd>
                      <span id="payAccount"><?= e($transfer['account_no']) ?></span>
                      <button type="button" class="copy-btn" data-copy="<?= e($transfer['account_no']) ?>">Sao chép</button>
                    </dd>
                  </div>
                  <div class="pay-row">
                    <dt>Chủ tài khoản</dt>
                    <dd><?= e($transfer['account_name']) ?></dd>
                  </div>
                  <div class="pay-row">
                    <dt>Số tiền</dt>
                    <dd>
                      <strong class="pay-amount"><?= e(money($transfer['amount'])) ?></strong>
                      <button type="button" class="copy-btn" data-copy="<?= e($transfer['amount']) ?>">Sao chép</button>
                    </dd>
                  </div>
                  <div class="pay-row">
                    <dt>Nội dung</dt>
                    <dd>
                      <strong class="pay-content"><?= e($transfer['content']) ?></strong>
                      <button type="button" class="copy-btn" data-copy="<?= e($transfer['content']) ?>">Sao chép</button>
                    </dd>
                  </div>
                </dl>
                <p class="pay-warning">
                  Chuyển <strong>đúng số tiền</strong> và <strong>đúng nội dung</strong> để đơn được xác nhận tự động.
                </p>
              </div>
            </div>
          <?php else: ?>
            <p class="pay-warning">
              Hiện chưa hiển thị được thông tin chuyển khoản. Vui lòng liên hệ tiệm để được hướng dẫn thanh toán.
            </p>
          <?php endif ?>

          <?php if ($payment->hasCustomerNotified()): ?>
            <div class="pay-status">
              <span class="pay-spinner" aria-hidden="true"></span>
              <span>Tiệm đang kiểm tra khoản chuyển của bạn…</span>
            </div>
            <p class="pay-expire-note">
              Đơn sẽ được xác nhận ngay khi tiệm thấy tiền về. Trang này tự cập nhật, bạn không cần tải lại.
            </p>
          <?php else: ?>
            <div class="pay-status">
              <span class="pay-spinner" aria-hidden="true"></span>
              <span>Đang chờ thanh toán… còn <strong id="payCountdown" aria-live="off">--:--</strong></span>
            </div>
            <p class="pay-expire-note">
              <?php if ($transfer && $transfer['mode'] === 'image'): ?>
                Quá thời gian trên mà bạn chưa báo đã chuyển khoản, đơn sẽ tự huỷ. Trang này tự cập nhật, bạn không cần tải lại.
              <?php else: ?>
                Quá thời gian trên mà tiệm chưa nhận được tiền, đơn sẽ tự huỷ. Trang này tự cập nhật, bạn không cần tải lại.
              <?php endif ?>
            </p>
          <?php endif ?>
        </div>

        <div class="pay-done" id="payDone" hidden role="status">
          <div class="pay-done-icon"><i class="fa-solid fa-check"></i></div>
          <h2>Đã nhận thanh toán</h2>
          <p>Cảm ơn bạn! Tiệm đã nhận được <?= e(money($payment->amount)) ?>. Đơn của bạn đang được chuẩn bị.</p>
        </div>

        <div class="pay-expired" id="payExpired" hidden role="alert">
          <h2>Đã hết thời gian thanh toán</h2>
          <p>Đơn hàng đã được huỷ tự động. Nếu bạn đã chuyển khoản, vui lòng liên hệ tiệm để được hỗ trợ.</p>
        </div>
      </section>
    <?php elseif ($bankQr && $order->isPaid() && $order->status !== 'cancelled'): ?>
      <div class="order-alert ok" role="status"><i class="fa-solid fa-circle-check"></i> Tiệm đã nhận được thanh toán chuyển khoản của bạn.</div>
    <?php endif ?>

    <div class="order-grid">
      <div class="order-main">
        <section class="order-card">
          <h2>Món đã đặt</h2>
          <?php foreach ($items as $item): ?>
            <div class="order-item"<?= $item->productId !== null ? ' id="mon-' . e($item->productId) . '"' : '' ?>>
              <div class="order-item-thumb">
                <img src="<?= e($item->imageUrl ?: '/assets/logo.svg') ?>" alt="">
              </div>
              <div class="order-item-info">
                <?php if ($item->productSlug !== null): ?>
                  <a href="/san-pham/<?= e(rawurlencode($item->productSlug)) ?>" class="order-item-name"><?= e($item->productName) ?></a>
                <?php else: ?>
                  <span class="order-item-name"><?= e($item->productName) ?></span>
                <?php endif ?>
                <?php if ($item->optionsText !== ''): ?><div class="order-item-meta"><?= e($item->optionsText) ?></div><?php endif ?>
                <?php if ($item->note !== null): ?><div class="order-item-meta">Ghi chú: <?= e($item->note) ?></div><?php endif ?>
                <div class="order-item-meta"><?= e(money($item->unitPrice)) ?> × <?= e($item->quantity) ?></div>
                <?php if ($item->productId !== null && !empty($reviewable[$item->productId]) && $item->productSlug !== null): ?>
                  <?php $reviewable[$item->productId] = false; // mỗi món chỉ một form dù đơn có nhiều dòng cùng món ?>
                  <details class="review-box" data-review-product="<?= e($item->productId) ?>">
                    <summary class="order-btn review-btn"><i class="fa-solid fa-star"></i> Đánh giá</summary>
                    <form method="post" action="/san-pham/<?= e(rawurlencode($item->productSlug)) ?>/danh-gia" class="review-inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="order_id" value="<?= e($order->id) ?>">
                      <input type="hidden" name="back" value="<?= e($order->code) ?>">
                      <label>Số sao
                        <select name="rating" required>
                          <?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> sao</option><?php endfor ?>
                        </select>
                      </label>
                      <label>Nhận xét (không bắt buộc)
                        <textarea name="comment" rows="2" maxlength="1000" placeholder="Món có ngon không?"></textarea>
                      </label>
                      <button type="submit" class="order-btn primary">Gửi đánh giá</button>
                    </form>
                  </details>
                <?php endif ?>
              </div>
              <div class="order-item-total"><?= e(money($item->lineTotal)) ?></div>
            </div>
          <?php endforeach ?>

          <div class="order-totals">
            <div class="total-row"><span>Tạm tính</span><span><?= e(money($order->subtotal)) ?></span></div>
            <?php if ($order->promotionDiscount > 0): ?>
              <div class="total-row discount"><span>Khuyến mãi và ưu đãi thành viên</span><span>-<?= e(money($order->promotionDiscount)) ?></span></div>
            <?php endif ?>
            <?php if ($order->couponDiscount > 0): ?>
              <div class="total-row discount"><span>Mã giảm giá <?= e($order->couponCode) ?></span><span>-<?= e(money($order->couponDiscount)) ?></span></div>
            <?php endif ?>
            <?php if ($order->isDelivery()): ?>
              <div class="total-row"><span>Phí giao hàng</span><span><?= e(money($order->shippingFee)) ?></span></div>
              <?php if ($order->shippingDiscount > 0): ?>
                <div class="total-row discount"><span>Giảm phí giao hàng<?= $order->couponCode ? ' (mã ' . e($order->couponCode) . ')' : '' ?></span><span>-<?= e(money($order->shippingDiscount)) ?></span></div>
              <?php endif ?>
            <?php endif ?>
            <div class="total-row grand"><span>Tổng cộng</span><span><?= e(money($order->total)) ?></span></div>
          </div>
        </section>

        <section class="order-card">
          <h2>Tiến trình đơn hàng</h2>
          <ol class="order-timeline">
            <?php foreach ($timeline as $entry): ?>
              <li class="timeline-item is-<?= e($entry['status']) ?>">
                <div class="timeline-label"><?= e($entry['label']) ?></div>
                <?php if ($entry['note']): ?><div class="timeline-note"><?= e($entry['note']) ?></div><?php endif ?>
                <time class="timeline-time" datetime="<?= e(date('c', strtotime($entry['created_at']))) ?>"><?= e($time($entry['created_at'])) ?></time>
              </li>
            <?php endforeach ?>
          </ol>
        </section>
      </div>

      <aside class="order-side">
        <section class="order-card">
          <h2><?= $order->isDelivery() ? 'Giao hàng' : 'Nhận tại tiệm' ?></h2>
          <p class="info-line"><i class="fa-solid fa-user"></i> <?= e($order->receiverName) ?> · <?= e($order->phone) ?></p>
          <?php if ($order->isDelivery()): ?>
            <p class="info-line"><i class="fa-solid fa-location-dot"></i> <?= e($order->fullAddress()) ?></p>
          <?php else: ?>
            <p class="info-line"><i class="fa-solid fa-store"></i> Khách đến lấy tại tiệm</p>
          <?php endif ?>
          <?php if ($order->note): ?><p class="info-line"><i class="fa-solid fa-note-sticky"></i> <?= e($order->note) ?></p><?php endif ?>
        </section>

        <section class="order-card">
          <h2>Thanh toán</h2>
          <p class="info-line"><i class="fa-solid fa-wallet"></i> <?= e($order->paymentMethodLabel()) ?></p>
          <p class="info-line">
            <i class="fa-solid fa-receipt"></i>
            <span class="pay-badge pay-<?= e($order->paymentStatus) ?>" id="paymentStatusBadge"><?= e($order->paymentStatusLabel()) ?></span>
          </p>
          <?php if ($order->pointsEarned > 0): ?>
            <p class="info-line"><i class="fa-solid fa-star"></i> Đơn này được cộng <?= e($order->pointsEarned) ?> điểm</p>
          <?php endif ?>
        </section>

        <section class="order-card order-actions">
          <form method="post" action="<?= e($order->url()) ?>/dat-lai">
            <?= csrf_field() ?>
            <button type="submit" class="order-btn primary"><i class="fa-solid fa-rotate-right"></i> Đặt lại đơn này</button>
          </form>

          <?php if ($canCancel): ?>
            <details class="cancel-box">
              <summary class="order-btn danger"><i class="fa-solid fa-ban"></i> Huỷ đơn hàng</summary>
              <form method="post" action="<?= e($order->url()) ?>/huy" class="cancel-form">
                <?= csrf_field() ?>
                <label for="cancelReason">Lý do huỷ</label>
                <textarea id="cancelReason" name="reason" rows="2" maxlength="200" required
                          placeholder="Ví dụ: đặt nhầm món, đổi địa chỉ..."></textarea>
                <?php if ($order->isPaid()): ?>
                  <p class="cancel-note">Đơn đã thanh toán: sau khi huỷ, tiệm sẽ liên hệ để hoàn tiền cho bạn.</p>
                <?php endif ?>
                <button type="submit" class="order-btn danger solid">Xác nhận huỷ đơn</button>
              </form>
            </details>
          <?php elseif (!in_array($order->status, ['completed', 'cancelled'], true)): ?>
            <p class="cancel-note">Đơn đã được tiệm tiếp nhận nên không tự huỷ được. Cần hỗ trợ, bạn vui lòng gọi tiệm.</p>
          <?php endif ?>
        </section>
      </aside>
    </div>
  </div>
</div>

<?php if ($waiting && $transfer && $transfer['mode'] === 'vietqr'): ?>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" defer></script>
<?php endif ?>
<script src="/js/order.js" defer></script>
