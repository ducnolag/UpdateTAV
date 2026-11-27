<?php
/**
 * @var App\Models\Order        $order             kèm tên kênh, nhân viên, tài khoản khách
 * @var App\Models\OrderItem[]  $items
 * @var App\Models\Payment|null $payment           yêu cầu chuyển khoản mới nhất (null: đơn không chuyển khoản)
 * @var array[]                 $history           status, note, created_at, actor_name, actor_role
 * @var array[]                 $bankTransactions  giao dịch ngân hàng đã khớp: amount, content, received_at, provider
 * @var array<string, string>   $nextStatuses      trạng thái được phép chuyển tới => nhãn nút (không gồm huỷ)
 * @var bool                    $canConfirmPayment đơn chuyển khoản còn chờ tiền
 * @var bool                    $canCancel
 * @var bool                    $canRefund         đơn đã huỷ nhưng tiền đã nhận, chưa hoàn
 */
$statusBadges  = [
    'pending' => 'badge--amber', 'confirmed' => 'badge--blue', 'preparing' => 'badge--blue',
    'shipping' => 'badge--orange', 'failed' => 'badge--red', 'completed' => 'badge--green', 'cancelled' => 'badge--red',
];
$paymentBadges = ['unpaid' => '', 'paid' => 'badge--green', 'refunded' => 'badge--blue'];
$paymentStates = ['pending' => 'Đang chờ tiền', 'paid' => 'Đã nhận tiền', 'expired' => 'Hết hạn', 'refunded' => 'Đã hoàn tiền'];
$roleLabels    = ['owner' => 'Chủ tiệm', 'staff' => 'Nhân viên', 'shipper' => 'Người giao', 'customer' => 'Khách'];
$cancelLabel   = ['pending' => 'Từ chối đơn', 'failed' => 'Kết thúc đơn giao thất bại'][$order->status] ?? 'Huỷ đơn';
$time          = function (?string $datetime): string { return $datetime ? date('H:i d/m/Y', strtotime($datetime)) : '—'; };
$notified      = $payment !== null && $payment->awaitsStaffCheck() && $order->status !== 'cancelled';
$base          = '/admin/don-hang/' . $order->id;
?>
<div class="page-head">
    <div>
        <h2>
            Đơn <?= e($order->code) ?>
            <span class="badge <?= e($statusBadges[$order->status] ?? '') ?>"><?= e($order->statusLabel()) ?></span>
        </h2>
        <p>
            <?= e($order->channelName) ?> · đặt lúc <?= e($time($order->createdAt)) ?>
            <?php if ($order->externalCode): ?> · mã trên sàn <?= e($order->externalCode) ?><?php endif ?>
        </p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="<?= e($base) ?>/in" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> In hoá đơn</a>
        <a class="btn" href="/admin/don-hang"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<?php if ($notified): ?>
    <div class="alert alert--warn" role="status">
        <i class="fa-solid fa-money-bill-transfer"></i>
        <span>
            <strong>Khách báo đã chuyển khoản</strong> lúc <?= e($time($payment->customerNotifiedAt)) ?>.
            Hãy kiểm tra tài khoản nhận tiền: số tiền <strong><?= e(money($payment->amount)) ?></strong>,
            lời nhắn <strong><?= e($payment->transferContent) ?></strong>, rồi bấm "Xác nhận đã nhận tiền".
        </span>
    </div>
<?php endif ?>
<?php if ($order->status === 'failed'): ?>
    <div class="alert alert--error" role="status">
        <i class="fa-solid fa-truck-ramp-box"></i>
        <span>Giao thất bại<?= $order->failedReason ? ': ' . e($order->failedReason) : '' ?>.
              Kiểm tra lại với khách / người giao rồi bấm "<?= e($cancelLabel) ?>".</span>
    </div>
<?php endif ?>
<?php if ($order->status === 'cancelled'): ?>
    <div class="alert alert--error" role="status">
        <i class="fa-solid fa-ban"></i>
        <span>
            Đơn đã huỷ<?= $order->cancelReason ? ': ' . e($order->cancelReason) : '' ?>.
            <?php if ($canRefund): ?><strong>Khách đã thanh toán <?= e(money($order->total)) ?> - cần hoàn tiền.</strong><?php endif ?>
        </span>
    </div>
<?php endif ?>

<div class="form-layout">
    <div>
        <div class="card">
            <div class="card__head"><h3>Món trong đơn</h3></div>
            <div class="table-wrap">
                <table class="table table--fit">
                    <thead>
                    <tr>
                        <th>Món</th>
                        <th class="num">Đơn giá</th>
                        <th class="num">SL</th>
                        <th class="num">Thành tiền</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <span class="table__title"><?= e($item->productName) ?></span>
                                <?php if ($item->optionsText !== ''): ?><br><small><?= e($item->optionsText) ?></small><?php endif ?>
                                <?php if ($item->note !== null): ?><br><small class="item-note"><i class="fa-solid fa-note-sticky"></i> <?= e($item->note) ?></small><?php endif ?>
                            </td>
                            <td class="num"><?= e(money($item->unitPrice)) ?></td>
                            <td class="num"><?= e($item->quantity) ?></td>
                            <td class="num"><?= e(money($item->lineTotal)) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="card__body">
                <dl class="money-list">
                    <div><dt>Tiền hàng</dt><dd><?= e(money($order->subtotal)) ?></dd></div>
                    <?php if ($order->promotionDiscount > 0): ?>
                        <div><dt>Khuyến mãi và ưu đãi thành viên</dt><dd>-<?= e(money($order->promotionDiscount)) ?></dd></div>
                    <?php endif ?>
                    <?php if ($order->couponDiscount > 0): ?>
                        <div><dt>Mã giảm giá <?= e($order->couponCode) ?></dt><dd>-<?= e(money($order->couponDiscount)) ?></dd></div>
                    <?php endif ?>
                    <?php if ($order->isDelivery()): ?>
                        <div><dt>Phí giao hàng</dt><dd><?= e(money($order->shippingFee)) ?></dd></div>
                    <?php endif ?>
                    <?php if ($order->shippingDiscount > 0): ?>
                        <div><dt>Giảm phí giao hàng</dt><dd>-<?= e(money($order->shippingDiscount)) ?></dd></div>
                    <?php endif ?>
                    <div class="money-list__total"><dt>Khách phải trả</dt><dd><?= e(money($order->total)) ?></dd></div>
                    <?php if ($order->channelFee > 0): ?>
                        <div><dt>Phí sàn thu của tiệm</dt><dd>-<?= e(money($order->channelFee)) ?></dd></div>
                        <div><dt>Tiệm thực nhận</dt><dd><?= e(money($order->total - $order->channelFee)) ?></dd></div>
                    <?php endif ?>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Tiến trình đơn hàng</h3></div>
            <div class="card__body">
                <ol class="timeline">
                    <?php foreach ($history as $entry): ?>
                        <li class="timeline__item is-<?= e($entry['status']) ?>">
                            <div class="timeline__label">
                                <?= e(App\Models\Order::STATUS_LABELS[$entry['status']] ?? $entry['status']) ?>
                                <time datetime="<?= e(date('c', strtotime($entry['created_at']))) ?>"><?= e($time($entry['created_at'])) ?></time>
                            </div>
                            <?php if ($entry['note']): ?><div class="timeline__note"><?= e($entry['note']) ?></div><?php endif ?>
                            <div class="timeline__actor">
                                <?php if ($entry['actor_name'] !== null): ?>
                                    <?= e($roleLabels[$entry['actor_role']] ?? '') ?>: <?= e($entry['actor_name']) ?>
                                <?php else: ?>
                                    Hệ thống
                                <?php endif ?>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ol>
            </div>
        </div>
    </div>

    <div>
        <div class="card">
            <div class="card__head"><h3>Xử lý đơn</h3></div>
            <div class="card__body order-actions">
                <?php if ($canConfirmPayment): ?>
                    <form method="post" action="<?= e($base) ?>/xac-nhan-thanh-toan"
                          data-confirm="Xác nhận ĐÃ NHẬN <?= e(money($payment->amount)) ?> cho đơn <?= e($order->code) ?>? Hãy chắc chắn tiền đã về tài khoản của tiệm."
                          data-confirm-label="Đã nhận tiền">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn--primary btn--block">
                            <i class="fa-solid fa-circle-check"></i> Xác nhận đã nhận tiền
                        </button>
                    </form>
                    <p class="field__hint">
                        Đơn thanh toán chuyển khoản: xác nhận đã nhận tiền thì đơn tự chuyển sang "Đã xác nhận".
                        <?php if (!$payment->hasCustomerNotified()): ?>
                            Khách chưa báo đã chuyển; nếu không có tiền về, đơn tự huỷ lúc <?= e($time($payment->expiresAt)) ?>.
                        <?php endif ?>
                    </p>
                <?php endif ?>

                <?php if ($canAssign): ?>
                    <form method="post" action="<?= e($base) ?>/phan-cong" class="stack-form">
                        <?= csrf_field() ?>
                        <label class="field__label" for="shipperId">
                            <?= $order->shipperId ? 'Đổi người giao' : 'Phân công người giao' ?> <span class="req">*</span>
                        </label>
                        <?php if (!$shippers): ?>
                            <span class="field__hint">Chưa có nhân viên giao hàng nào. Chủ tiệm tạo tài khoản vai trò "Nhân viên giao hàng" ở mục Nhân viên.</span>
                        <?php else: ?>
                            <select class="select" id="shipperId" name="shipper_id" required>
                                <option value="">Chọn người giao…</option>
                                <?php foreach ($shippers as $shipperId => $shipperName): ?>
                                    <option value="<?= e($shipperId) ?>"<?= $order->shipperId === (int) $shipperId ? ' selected' : '' ?>><?= e($shipperName) ?></option>
                                <?php endforeach ?>
                            </select>
                            <button type="submit" class="btn btn--block"><i class="fa-solid fa-motorcycle"></i> <?= $order->shipperId ? 'Đổi người giao' : 'Phân công' ?></button>
                        <?php endif ?>
                    </form>
                <?php endif ?>

                <?php foreach ($nextStatuses as $status => $label): ?>
                    <form method="post" action="<?= e($base) ?>/trang-thai">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= e($status) ?>">
                        <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-arrow-right"></i> <?= e($label) ?></button>
                    </form>
                <?php endforeach ?>

                <?php if ($canRefund): ?>
                    <form method="post" action="<?= e($base) ?>/hoan-tien" class="stack-form"
                          data-confirm="Ghi nhận ĐÃ HOÀN <?= e(money($order->total)) ?> cho khách của đơn <?= e($order->code) ?>? Chỉ bấm sau khi đã chuyển tiền trả khách."
                          data-confirm-label="Đã hoàn tiền">
                        <?= csrf_field() ?>
                        <label class="field__label" for="refundNote">Ghi chú hoàn tiền</label>
                        <input class="input" type="text" id="refundNote" name="note" maxlength="200" placeholder="Ví dụ: chuyển MoMo lúc 14:20">
                        <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-rotate-left"></i> Đã hoàn tiền</button>
                    </form>
                <?php endif ?>

                <?php if ($canCancel): ?>
                    <details class="cancel-box">
                        <summary class="btn btn--danger btn--block"><i class="fa-solid fa-ban"></i> <?= e($cancelLabel) ?></summary>
                        <form method="post" action="<?= e($base) ?>/huy" class="stack-form">
                            <?= csrf_field() ?>
                            <label class="field__label" for="cancelReason">Lý do <?= $order->status === 'pending' ? 'từ chối' : 'huỷ' ?> <span class="req">*</span></label>
                            <textarea class="textarea" id="cancelReason" name="reason" rows="2" minlength="3" maxlength="200" required
                                      placeholder="Ví dụ: hết món, không liên lạc được khách..."></textarea>
                            <span class="field__hint">Khách đọc được lý do này trên trang đơn hàng.</span>
                            <?php if ($order->isPaid()): ?>
                                <span class="field__hint">Đơn đã thanh toán: sau khi huỷ cần hoàn tiền cho khách rồi bấm "Đã hoàn tiền".</span>
                            <?php endif ?>
                            <button type="submit" class="btn btn--danger btn--block">Xác nhận <?= e(mb_strtolower($cancelLabel)) ?></button>
                        </form>
                    </details>
                <?php endif ?>

                <?php if (!$canConfirmPayment && !$nextStatuses && !$canRefund && !$canCancel): ?>
                    <p class="muted">Đơn đã kết thúc, không còn thao tác nào.</p>
                <?php endif ?>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Thanh toán</h3></div>
            <div class="card__body">
                <dl class="detail-list">
                    <dt>Phương thức</dt>
                    <dd><?= e($order->paymentMethodLabel()) ?></dd>
                    <dt>Tình trạng</dt>
                    <dd><span class="badge <?= e($paymentBadges[$order->paymentStatus] ?? '') ?>"><?= e($order->paymentStatusLabel()) ?></span></dd>
                    <?php if ($payment !== null): ?>
                        <dt>Số tiền cần chuyển</dt>
                        <dd><?= e(money($payment->amount)) ?></dd>
                        <dt>Nội dung chuyển khoản</dt>
                        <dd><code><?= e($payment->transferContent) ?></code></dd>
                        <dt>Yêu cầu thanh toán</dt>
                        <dd><?= e($paymentStates[$payment->status] ?? $payment->status) ?></dd>
                        <dt>Khách báo đã chuyển</dt>
                        <dd>
                            <?php if ($payment->hasCustomerNotified()): ?>
                                <span class="badge badge--urgent">Khách báo đã chuyển khoản</span> <?= e($time($payment->customerNotifiedAt)) ?>
                            <?php else: ?>
                                Chưa báo
                            <?php endif ?>
                        </dd>
                        <?php if ($payment->paidAt !== null): ?>
                            <dt>Nhận tiền lúc</dt>
                            <dd><?= e($time($payment->paidAt)) ?></dd>
                            <dt>Người xác nhận</dt>
                            <dd><?= e($payment->confirmedBy !== null ? ($payment->confirmedByName ?? 'Nhân viên (đã xoá)') : 'Hệ thống tự khớp giao dịch ngân hàng') ?></dd>
                        <?php endif ?>
                        <?php if ($payment->refundedAt !== null): ?>
                            <dt>Hoàn tiền lúc</dt>
                            <dd><?= e($time($payment->refundedAt)) ?><?= $payment->refundNote ? ' - ' . e($payment->refundNote) : '' ?></dd>
                        <?php endif ?>
                    <?php endif ?>
                    <?php foreach ($bankTransactions as $transaction): ?>
                        <dt>Giao dịch ngân hàng</dt>
                        <dd><?= e(money((int) $transaction['amount'])) ?> · <?= e($time($transaction['received_at'])) ?><br><small><?= e($transaction['content']) ?></small></dd>
                    <?php endforeach ?>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h3>Khách hàng và nhận hàng</h3></div>
            <div class="card__body">
                <dl class="detail-list">
                    <dt>Người nhận</dt>
                    <dd><?= e($order->receiverName ?: 'Khách lẻ') ?></dd>
                    <dt>Điện thoại</dt>
                    <dd><?php if ($order->phone): ?><a href="tel:<?= e($order->phone) ?>"><?= e($order->phone) ?></a><?php else: ?>—<?php endif ?></dd>
                    <?php if ($order->userId !== null): ?>
                        <dt>Tài khoản</dt>
                        <dd><?= e($order->customerName) ?><br><small><?= e($order->customerEmail) ?></small></dd>
                    <?php endif ?>
                    <dt>Nhận hàng</dt>
                    <dd>
                        <?php if ($order->channelCode !== 'web'): ?>
                            <?= e($order->channelCode === 'store' ? 'Mua tại quầy' : 'Qua ' . $order->channelName) ?>
                        <?php elseif ($order->isDelivery()): ?>
                            Giao tới: <?= e($order->fullAddress()) ?>
                        <?php else: ?>
                            Khách đến lấy tại tiệm
                        <?php endif ?>
                    </dd>
                    <?php if ($order->note): ?>
                        <dt>Ghi chú của khách</dt>
                        <dd><?= e($order->note) ?></dd>
                    <?php endif ?>
                    <dt>Nhân viên</dt>
                    <dd><?= e($order->staffName ?? '—') ?></dd>
                    <?php if ($order->isDelivery()): ?>
                        <dt>Người giao</dt>
                        <dd><?= e($order->shipperName ?? 'Chưa phân công') ?></dd>
                    <?php endif ?>
                    <?php if ($order->pointsEarned > 0): ?>
                        <dt>Điểm đã cộng</dt>
                        <dd><?= e($order->pointsEarned) ?></dd>
                    <?php endif ?>
                </dl>
            </div>
        </div>
    </div>
</div>
