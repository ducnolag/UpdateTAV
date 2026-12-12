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
 * @var bool                    $canRefund         đơn đã huỷ có khoản thu đã xác minh: được lập khoản hoàn (UC-2.16)
 * @var App\Models\Payment[]    $payments          mọi lần yêu cầu thanh toán của đơn, cũ trước
 * @var array[]                 $mismatched        giao dịch chưa khớp nhận ra là của đơn: id, provider, amount, content, received_at, mismatch
 * @var array                   $refundSummary     sổ tiền hoàn: collected, refunded, held, remaining, platform
 * @var App\Models\Refund[]     $refunds           các khoản hoàn của đơn, cũ trước
 * @var array<string, string>   $refundMethods     hình thức hoàn chọn được => nhãn
 * @var int                     $refundNoteMax     số ký tự tối đa của ghi chú hoàn tiền
 * @var array                   $cost              giá vốn ước tính: xem InventoryService::orderCost()
 * @var int                     $reasonMin         độ dài tối thiểu của lý do huỷ / kết thúc đơn
 * @var int                     $reasonMax         độ dài tối đa của lý do huỷ / kết thúc đơn
 * @var array|null              $delivery          đơn giao tận nơi (UC-2.17): canAssign, shippers, maxOrders, assignments,
 *                                                 awaitingShipper, canReportFailure, failReasons, carriers (hãng tài xế ngoài),
 *                                                 external (tài xế ngoài của lần giao hiện tại: carrier, driver_name, driver_phone,
 *                                                 driver_fee), canEditExternal, codToReceive (tiền COD phải nhận từ tài xế ngoài
 *                                                 khi bấm "Hoàn tất"), codReceiverName; null: đơn đến lấy / tại quầy / sàn
 * @var array|null              $failed            đơn đang "Giao thất bại" (UC-2.19): reasonLabel, canRedeliver, redeliveryCount,
 *                                                 maxRedeliveries, zones, contactResults, noShowCount; null: trạng thái khác
 */
$statusBadges  = [
    'pending' => 'badge--amber', 'confirmed' => 'badge--blue', 'preparing' => 'badge--blue',
    'shipping' => 'badge--orange', 'completed' => 'badge--green', 'cancelled' => 'badge--red', 'failed' => 'badge--red',
];
$paymentBadges = ['unpaid' => '', 'paid' => 'badge--green', 'partial_refund' => 'badge--blue', 'refunded' => 'badge--blue'];
$paymentStates = ['pending' => 'Đang chờ tiền', 'paid' => 'Đã nhận tiền', 'expired' => 'Hết hạn', 'failed' => 'Thất bại', 'refunded' => 'Đã nhận tiền'];
$refundBadges  = ['held' => 'badge--amber', 'reconcile' => 'badge--urgent', 'refunded' => 'badge--green', 'released' => ''];
$mismatchNotes = [
    'underpaid'   => 'chuyển thiếu so với tiền đơn',
    'late'        => 'tiền về sau hạn thanh toán, đơn đã tự huỷ',
    'cancelled'   => 'tiền về khi đơn đã huỷ',
    'not_pending' => 'đơn đã được ghi nhận tiền trước đó (khoản thu dư)',
    'amount'      => 'số tiền cổng báo không khớp tổng đơn',
];
$isOwner       = ($adminRole ?? '') === 'owner';
$roleLabels    = ['customer' => 'Khách'] + App\Models\User::ROLE_LABELS;
$time          = function (?string $datetime): string { return $datetime ? date('H:i d/m/Y', strtotime($datetime)) : '—'; };
$notified      = $payment !== null && $payment->awaitsStaffCheck() && $order->status !== 'cancelled';
$base          = '/admin/don-hang/' . $order->id;
$outcomes      = ['delivered' => 'Đã giao', 'failed' => 'Giao thất bại', 'replaced' => 'Đã đổi người', 'cancelled' => 'Đơn đã huỷ'];

// UC-3.3 Đơn sàn nhận tự động: phần riêng của đơn (null: đơn không nhận qua API của sàn).
// Đơn này đi theo Nhận đơn -> Sẵn sàng -> "Đã giao tài xế" và chỉ huỷ khi sàn báo huỷ, nên không dùng các nút chuyển trạng thái / huỷ chung.
$platform     = (new App\Services\Pos\PlatformOrderService())->panel($order, $items);
$platformOpen = $platform !== null && ($platform['canAccept'] || $platform['canReady'] || $platform['canHandover'] || $platform['canMap']);
if ($platform !== null) {
    // Máy chủ cũng từ chối route chung với đơn này (AdminOrderService::changeStatus() / cancel()), nên không hiện nút chung nào
    $nextStatuses = [];
    $canCancel    = false;
}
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
<?php if ($failed !== null): ?>
    <div class="alert alert--error" role="status">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>
            <strong>Giao thất bại: <?= e($failed['reasonLabel']) ?>.</strong>
            Hãy gọi khách xác nhận còn nhận đơn hay không<?php if ($order->phone): ?> (<a href="tel:<?= e($order->phone) ?>"><?= e($order->phone) ?></a>)<?php endif ?>.
            Đã giao lại <?= e($failed['redeliveryCount']) ?>/<?= e($failed['maxRedeliveries']) ?> lần<?= $failed['canRedeliver'] ? '' : ': đã hết lượt giao lại, chỉ còn "Kết thúc đơn"' ?>.
        </span>
    </div>
<?php endif ?>
<?php if ($mismatched): ?>
    <div class="alert alert--warn" role="status">
        <i class="fa-solid fa-money-bill-transfer"></i>
        <span>
            <strong>Có tiền về chưa ghi cho đơn này:</strong>
            <?php foreach ($mismatched as $i => $transaction): ?>
                <?= $i > 0 ? '; ' : '' ?><?= e(money((int) $transaction['amount'])) ?> lúc <?= e($time($transaction['received_at'])) ?>
                (<?= e($mismatchNotes[$transaction['mismatch']] ?? 'chưa khớp') ?>)<?php endforeach ?>.
            Xem ở <a href="/admin/giao-dich">Giao dịch chưa khớp</a>.
        </span>
    </div>
<?php endif ?>
<?php if ($order->status === 'cancelled'): ?>
    <div class="alert alert--error" role="status">
        <i class="fa-solid fa-ban"></i>
        <span>
            Đơn đã huỷ<?= $order->cancelReason ? ': ' . e($order->cancelReason) : '' ?>.
            <?php if ($canRefund && $refundSummary['remaining'] > 0): ?>
                <strong>Khách đã thanh toán <?= e(money($refundSummary['collected'])) ?>, còn được hoàn <?= e(money($refundSummary['remaining'])) ?> - cần hoàn tiền (khối <a href="#hoan-tien">Hoàn tiền</a>).</strong>
            <?php elseif ($refundSummary['platform'] && $order->paymentStatus !== 'unpaid'): ?>
                Đơn sàn: hoàn tiền qua sàn, tiệm không chi thêm.
            <?php endif ?>
        </span>
    </div>
<?php endif ?>
<?php if ($platform !== null): // UC-3.3: cảnh báo riêng của đơn sàn nhận tự động ?>
    <?php if ($platform['canMap']): ?>
        <div class="alert alert--warn" role="status">
            <i class="fa-solid fa-link-slash"></i>
            <span>
                <strong>Đơn có <?= e($platform['unmapped']) ?> món trên sàn chưa gắn với món của tiệm.</strong>
                Hãy ghép đầy đủ ở bảng <a href="#mon-trong-don">Món trong đơn</a> trước khi hoàn tất để trừ kho đúng định mức.
            </span>
        </div>
    <?php endif ?>
    <?php if ($platform['startedBeforeCancel']): ?>
        <div class="alert alert--warn" role="status">
            <i class="fa-solid fa-boxes-stacked"></i>
            <span>
                <strong>Sàn huỷ sau khi tiệm đã nhận làm: dừng làm món.</strong>
                Đơn chưa trừ kho nên hệ thống không trả kho. Món đã chế biến thì ghi hao hụt ở màn Kiểm kho, lý do ghi kèm mã đơn sàn <strong><?= e($order->externalCode) ?></strong>.
            </span>
        </div>
    <?php endif ?>
    <?php if ($platform['lateCancelAt'] !== null): ?>
        <div class="alert alert--warn" role="status">
            <i class="fa-solid fa-scale-balanced"></i>
            <span>
                <strong>Sàn báo huỷ lúc <?= e($time($platform['lateCancelAt'])) ?>, khi đơn đã Hoàn tất:</strong>
                hệ thống không huỷ đơn. Chủ tiệm đối soát khoản này với sàn ở <a href="/admin/tong-ket-san">Tổng kết sàn</a>.
            </span>
        </div>
    <?php endif ?>
<?php endif ?>

<div class="form-layout">
    <div>
        <div class="card">
            <div class="card__head" id="mon-trong-don"><h3>Món trong đơn</h3></div>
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
                                <?php if ($platform !== null && $item->externalItemCode !== null): // UC-3.3: món theo mã món trên sàn ?>
                                    <br><small>Mã món trên sàn: <?= e($item->externalItemCode) ?></small>
                                    <?php if ($item->productId === null): ?>
                                        <span class="badge badge--urgent">Chưa ghép</span>
                                        <?php if ($platform['canMap']): ?>
                                            <form class="platform-map" method="post" action="<?= e($base) ?>/ghep-mon">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="item_id" value="<?= e($item->id) ?>">
                                                <select class="select input--sm" name="product_id" required aria-label="Món của tiệm ứng với <?= e($item->productName) ?>">
                                                    <option value="">Chọn món của tiệm…</option>
                                                    <?php foreach ($platform['products'] as $product): ?>
                                                        <option value="<?= e($product['id']) ?>"><?= e($product['name']) ?></option>
                                                    <?php endforeach ?>
                                                </select>
                                                <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid fa-link"></i> Ghép</button>
                                            </form>
                                        <?php endif ?>
                                    <?php endif ?>
                                <?php endif ?>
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
                <?php if (($adminRole ?? '') === 'owner' && $cost['covered_items'] > 0): ?>
                    <!-- Giá vốn ước tính: định mức hiện tại x giá vốn bình quân hiện tại; chỉ tính các món đã có định mức -->
                    <dl class="money-list order-cost" id="orderCost">
                        <div><dt>Giá vốn ước tính (<?= e($cost['covered_items']) ?>/<?= e($cost['total_items']) ?> dòng món có định mức)</dt><dd><?= e(money($cost['cost'])) ?></dd></div>
                        <div><dt>Lãi gộp ước tính trên các món đó</dt><dd><?= e(money($cost['margin'])) ?><?= $cost['covered_revenue'] > 0 ? ' (' . e(number_format($cost['margin'] * 100 / $cost['covered_revenue'], 1, ',', '.')) . '%)' : '' ?></dd></div>
                    </dl>
                <?php endif ?>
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

        <?php if ($platform !== null && $platform['events']): ?>
            <!-- UC-3.3: sổ trao đổi với sàn (sàn gửi tới / tiệm báo trạng thái về sàn) -->
            <div class="card" id="trao-doi-san">
                <div class="card__head"><h3>Trao đổi với sàn</h3></div>
                <div class="card__body">
                    <ol class="timeline">
                        <?php foreach ($platform['events'] as $event): ?>
                            <li class="timeline__item is-<?= $event['direction'] === 'in' ? ($event['type'] === 'created' ? 'pending' : 'cancelled') : 'completed' ?>">
                                <div class="timeline__label">
                                    <?= e(App\Services\Pos\PlatformOrderService::EVENT_LABELS[$event['direction']][$event['type']] ?? $event['type']) ?>
                                    <time datetime="<?= e(date('c', strtotime($event['created_at']))) ?>"><?= e($time($event['created_at'])) ?></time>
                                </div>
                                <?php if ($event['note']): ?><div class="timeline__note"><?= e($event['note']) ?></div><?php endif ?>
                                <?php if ($event['direction'] === 'out'): ?>
                                    <div class="timeline__actor"><?= (int) $event['delivered'] === 1 ? 'Sàn đã nhận' : 'Chưa gửi được cho sàn' ?></div>
                                <?php endif ?>
                            </li>
                        <?php endforeach ?>
                    </ol>
                </div>
            </div>
        <?php endif ?>
    </div>

    <div>
        <div class="card">
            <div class="card__head"><h3>Xử lý đơn</h3></div>
            <div class="card__body order-actions">
                <?php if ($platform !== null): // UC-3.3: Nhận đơn -> Sẵn sàng -> "Đã giao tài xế" ?>
                    <?php if ($platform['canAccept']): ?>
                        <form method="post" action="<?= e($base) ?>/nhan-don">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-check"></i> Nhận đơn</button>
                        </form>
                        <p class="field__hint">Nhận đơn để bắt đầu làm món; hệ thống báo "đã nhận" cho sàn.</p>
                    <?php elseif ($platform['canReady']): ?>
                        <form method="post" action="<?= e($base) ?>/san-sang">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-bell-concierge"></i> Sẵn sàng</button>
                        </form>
                        <p class="field__hint">Làm món xong thì bấm "Sẵn sàng"; hệ thống báo "đã sẵn sàng" cho sàn để tài xế đến lấy.</p>
                    <?php elseif ($platform['canHandover']): ?>
                        <form method="post" action="<?= e($base) ?>/da-giao-tai-xe"
                              data-confirm="Tài xế sàn đã lấy món của đơn <?= e($order->code) ?>? Đơn sẽ Hoàn tất và trừ kho theo định mức."
                              data-confirm-label="Đã giao tài xế">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-motorcycle"></i> Đã giao tài xế</button>
                        </form>
                        <p class="field__hint">Đã báo sẵn sàng lúc <?= e($time($platform['readyAt'])) ?>. Tài xế sàn đến lấy món thì bấm "Đã giao tài xế".</p>
                    <?php elseif ($order->status === 'preparing' && $platform['unmapped'] > 0): ?>
                        <button type="button" class="btn btn--primary btn--block" disabled><i class="fa-solid fa-motorcycle"></i> Đã giao tài xế</button>
                        <p class="field__hint">Đơn còn món chưa ghép. <a href="#mon-trong-don">Ghép đầy đủ món</a> trước khi hoàn tất.</p>
                    <?php endif ?>
                    <?php if ($platformOpen): ?>
                        <p class="field__hint">Đơn nhận tự động từ sàn chỉ huỷ khi sàn báo huỷ. Tiệm không làm được đơn thì từ chối / huỷ trên ứng dụng của sàn, đơn ở đây sẽ tự huỷ theo.</p>
                    <?php endif ?>
                <?php endif ?>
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
                        Đơn thanh toán trả trước: xác nhận đã nhận tiền thì đơn tự chuyển sang "Đã xác nhận" và khách nhận thư biên nhận.
                        <?php if (!$payment->hasCustomerNotified()): ?>
                            Khách chưa báo đã chuyển; nếu không có tiền về, đơn tự huỷ lúc <?= e($time($payment->expiresAt)) ?>.
                        <?php endif ?>
                    </p>
                <?php endif ?>

                <?php foreach ($nextStatuses as $status => $label): ?>
                    <form method="post" action="<?= e($base) ?>/trang-thai">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="<?= e($status) ?>">
                        <?php if ($status === 'completed' && ($delivery['codToReceive'] ?? 0) > 0): ?>
                            <!-- Đơn COD đi tài xế ngoài: tài xế thu hộ rồi đưa tiền cho quầy, phải xác nhận đã nhận đủ mới hoàn tất được -->
                            <label class="check">
                                <input type="checkbox" name="cod_received" value="1" required>
                                Đã nhận đủ <strong><?= e(money($delivery['codToReceive'])) ?></strong> từ tài xế
                            </label>
                        <?php endif ?>
                        <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-arrow-right"></i> <?= e($label) ?></button>
                    </form>
                <?php endforeach ?>

                <?php if ($delivery !== null && $delivery['canAssign'] && !$order->hasCourier()): ?>
                    <p class="field__hint">Món xong thì phân công người giao ở mục <a href="#giao-hang">Giao hàng</a> bên dưới: người giao của quán bấm "Đã lấy hàng" trên trang Giao hàng là đơn sang "Đang giao"; chuyển tài xế ngoài thì đơn sang "Đang giao" ngay.</p>
                <?php endif ?>
                <?php if ($delivery !== null && $delivery['awaitingShipper']): ?>
                    <p class="field__hint">Đơn đang do <strong><?= e($order->shipperName ?? 'người giao') ?></strong> giao. Người giao báo "Giao thành công" hoặc "Giao thất bại" ở trang Giao hàng.</p>
                <?php endif ?>

                <?php if ($delivery !== null && $delivery['canReportFailure']): ?>
                    <!-- Đơn giao bằng tài xế ngoài: nhân viên ghi kết quả thay -->
                    <details class="cancel-box">
                        <summary class="btn btn--danger btn--block"><i class="fa-solid fa-triangle-exclamation"></i> Giao thất bại</summary>
                        <form method="post" action="<?= e($base) ?>/giao-that-bai" class="stack-form">
                            <?= csrf_field() ?>
                            <label class="field__label" for="extFailReason">Lý do <span class="req">*</span></label>
                            <select class="select" id="extFailReason" name="reason" required>
                                <option value="">Chọn lý do</option>
                                <?php foreach ($delivery['failReasons'] as $code => $label): ?>
                                    <option value="<?= e($code) ?>"><?= e($label) ?></option>
                                <?php endforeach ?>
                            </select>
                            <input class="input" type="text" name="note" maxlength="200" placeholder="Ghi rõ (bắt buộc khi chọn Khác)" aria-label="Ghi rõ lý do">
                            <button type="submit" class="btn btn--danger btn--block">Giao thất bại</button>
                        </form>
                    </details>
                <?php endif ?>

                <?php if ($failed !== null): ?>
                    <?php if ($failed['canRedeliver']): ?>
                        <!-- UC-2.19: khách vẫn nhận -> giao lại; khách đổi địa chỉ thì sửa ngay ở đây -->
                        <form method="post" action="<?= e($base) ?>/giao-lai" class="stack-form">
                            <?= csrf_field() ?>
                            <label class="field__label" for="redeliverAddress">Địa chỉ giao lại</label>
                            <input class="input" type="text" id="redeliverAddress" name="address" maxlength="255" required
                                   value="<?= e(old('address', (string) $order->address)) ?>">
                            <label class="field__label" for="redeliverZone">Khu vực</label>
                            <select class="select" id="redeliverZone" name="zone_id">
                                <?php $zoneListed = false; ?>
                                <?php foreach ($failed['zones'] as $zone): ?>
                                    <?php $zoneListed = $zoneListed || $zone->id === $order->zoneId; ?>
                                    <option value="<?= e($zone->id) ?>" <?= $zone->id === $order->zoneId ? 'selected' : '' ?>>
                                        <?= e($zone->name) ?> — phí giao <?= e(money($zone->shippingFee)) ?>
                                    </option>
                                <?php endforeach ?>
                                <?php if (!$zoneListed): ?>
                                    <option value="" selected><?= e($order->zoneName ?? 'Khu vực hiện tại') ?> (giữ nguyên)</option>
                                <?php endif ?>
                            </select>
                            <span class="field__hint">Khách đổi địa chỉ thì sửa ở đây. <?= $order->isPaid() ? 'Đơn đã thanh toán: sang khu vực phí cao hơn thì không thu thêm của khách, phần chênh ghi thành phí giao phát sinh tiệm chịu.' : 'Sang khu vực khác thì phí giao và tổng tiền được tính lại.' ?></span>
                            <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-rotate-right"></i> Giao lại</button>
                        </form>
                    <?php endif ?>

                    <details class="cancel-box"<?= $failed['canRedeliver'] && old('contact_result') === '' ? '' : ' open' ?>>
                        <summary class="btn btn--danger btn--block"><i class="fa-solid fa-ban"></i> Kết thúc đơn</summary>
                        <form method="post" action="<?= e($base) ?>/ket-thuc" class="stack-form">
                            <?= csrf_field() ?>
                            <label class="field__label" for="endContact">Kết quả liên hệ khách <span class="req">*</span></label>
                            <select class="select" id="endContact" name="contact_result" required>
                                <option value="">Chọn kết quả</option>
                                <?php foreach ($failed['contactResults'] as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= old('contact_result', $failed['canRedeliver'] ? '' : 'out_of_attempts') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach ?>
                            </select>
                            <label class="field__label" for="endReason">Lý do kết thúc <span class="req">*</span></label>
                            <textarea class="textarea" id="endReason" name="reason" rows="2" minlength="<?= e($reasonMin) ?>" maxlength="<?= e($reasonMax) ?>" required
                                      placeholder="Ví dụ: gọi 3 lần khách không nghe máy"><?= e(old('reason')) ?></textarea>
                            <span class="field__hint">Từ <?= e($reasonMin) ?> đến <?= e($reasonMax) ?> ký tự. Khách đọc được lý do này trên trang đơn hàng.</span>
                            <span class="field__label">Lỗi có phải do khách không? <span class="req">*</span></span>
                            <label class="check"><input type="radio" name="customer_fault" value="1" required <?= old('customer_fault') === '1' ? 'checked' : '' ?>> Lỗi do khách (từ chối nhận đơn COD, không liên lạc được dù số điện thoại đúng)</label>
                            <label class="check"><input type="radio" name="customer_fault" value="0" required <?= old('customer_fault') === '0' ? 'checked' : '' ?>> Lỗi do tiệm hoặc người giao</label>
                            <span class="field__hint">
                                Lỗi do khách thì hệ thống ghi 1 lần bom hàng vào tài khoản khách kèm lý do trên; lỗi do tiệm hoặc người giao thì không ghi.
                                <?php if ($failed['noShowCount'] !== null): ?>Khách này đã có <?= e($failed['noShowCount']) ?> lần bom hàng.<?php else: ?>Đơn không gắn tài khoản nên không ghi bom hàng.<?php endif ?>
                            </span>
                            <?php if ($order->isPaid()): ?>
                                <span class="field__hint">Đơn đã thanh toán: sau khi kết thúc cần lập khoản hoàn tiền cho khách ở khối "Hoàn tiền".</span>
                            <?php endif ?>
                            <button type="submit" class="btn btn--danger btn--block">Kết thúc đơn</button>
                        </form>
                    </details>
                <?php endif ?>

                <?php if ($canRefund): ?>
                    <p class="field__hint">
                        <?php if ($refundSummary['remaining'] > 0): ?>
                            Đơn đã huỷ, khách đã trả tiền: lập khoản hoàn ở khối <a href="#hoan-tien">Hoàn tiền</a> bên dưới.
                        <?php elseif ($refundSummary['held'] > 0): ?>
                            Có khoản hoàn đang chờ kết quả chi ở khối <a href="#hoan-tien">Hoàn tiền</a> bên dưới.
                        <?php else: ?>
                            Đã hoàn đủ số tiền khách trả.
                        <?php endif ?>
                    </p>
                <?php endif ?>

                <?php if ($canCancel): ?>
                    <details class="cancel-box">
                        <summary class="btn btn--danger btn--block"><i class="fa-solid fa-ban"></i> Huỷ đơn</summary>
                        <form method="post" action="<?= e($base) ?>/huy" class="stack-form">
                            <?= csrf_field() ?>
                            <label class="field__label" for="cancelReason">Lý do huỷ <span class="req">*</span></label>
                            <textarea class="textarea" id="cancelReason" name="reason" rows="2" minlength="<?= e($reasonMin) ?>" maxlength="<?= e($reasonMax) ?>" required
                                      placeholder="Ví dụ: hết món, không liên lạc được khách..."></textarea>
                            <span class="field__hint">Khách đọc được lý do này trên trang đơn hàng.</span>
                            <?php if ($order->isPaid()): ?>
                                <span class="field__hint">Đơn đã thanh toán: sau khi huỷ cần lập khoản hoàn tiền cho khách ở khối "Hoàn tiền".</span>
                            <?php endif ?>
                            <button type="submit" class="btn btn--danger btn--block">Huỷ đơn</button>
                        </form>
                    </details>
                <?php endif ?>

                <?php if (!$canConfirmPayment && !$nextStatuses && !$canRefund && !$canCancel && $failed === null && !$platformOpen): ?>
                    <p class="muted">Đơn đã kết thúc, không còn thao tác nào.</p>
                <?php endif ?>
            </div>
        </div>

        <?php if ($delivery !== null): ?>
            <!-- UC-2.17 Phân công người giao -->
            <div class="card" id="giao-hang">
                <div class="card__head"><h3>Giao hàng</h3></div>
                <div class="card__body order-actions">
                    <dl class="detail-list">
                        <dt>Người giao</dt>
                        <dd>
                            <?php if ($order->shipperId !== null): ?>
                                <?= e($order->shipperName ?? 'Người giao (đã xoá)') ?>
                                <?php if ($order->shipperPhone): ?> · <a href="tel:<?= e($order->shipperPhone) ?>"><?= e($order->shipperPhone) ?></a><?php endif ?>
                            <?php elseif ($order->externalDriver): ?>
                                Tài xế ngoài
                            <?php else: ?>
                                <span class="muted">Chưa phân công</span>
                            <?php endif ?>
                        </dd>
                        <?php if ($order->externalDriver): ?>
                            <dt>Hãng</dt>
                            <dd><?= e($delivery['carriers'][$order->externalCarrier] ?? 'Chưa ghi') ?></dd>
                            <dt>Tài xế</dt>
                            <dd>
                                <?php if ($order->externalDriverName || $order->externalDriverPhone): ?>
                                    <?= e($order->externalDriverName ?? '') ?><?= $order->externalDriverName && $order->externalDriverPhone ? ' · ' : '' ?><?php if ($order->externalDriverPhone): ?><a href="tel:<?= e($order->externalDriverPhone) ?>"><?= e($order->externalDriverPhone) ?></a><?php endif ?>
                                <?php else: ?>
                                    <span class="muted">Chưa có tên, số điện thoại</span>
                                <?php endif ?>
                            </dd>
                        <?php endif ?>
                        <?php if ($order->externalDriver || $order->externalDriverFee > 0): ?>
                            <dt>Phí thuê tài xế</dt>
                            <dd>
                                <?= e(money($order->externalDriverFee)) ?>
                                <?php if ($order->externalDriver && ($delivery['external']['driver_fee'] ?? null) === null): ?>
                                    <span class="badge badge--amber">Lượt này chưa nhập</span>
                                <?php endif ?>
                                <br><small class="muted">Tiệm trả cho tài xế ngoài, không tính vào tiền của khách</small>
                            </dd>
                        <?php endif ?>
                        <?php if ($order->extraShippingCost > 0): ?>
                            <dt>Phí giao phát sinh tiệm chịu</dt>
                            <dd>
                                <?= e(money($order->extraShippingCost)) ?>
                                <br><small class="muted">Đơn đã thanh toán giao lại sang khu vực phí cao hơn, không thu thêm của khách</small>
                            </dd>
                        <?php endif ?>
                        <?php if ($order->redeliveryCount > 0): ?>
                            <dt>Đã giao lại</dt>
                            <dd><?= e($order->redeliveryCount) ?> lần</dd>
                        <?php endif ?>
                        <?php if ($order->codCollected !== null): ?>
                            <dt>Tiền COD đã thu</dt>
                            <dd><?= e(money($order->codCollected)) ?></dd>
                        <?php endif ?>
                        <?php if ($order->codReceivedAmount !== null): ?>
                            <dt>Tiền COD</dt>
                            <dd>
                                Đã nhận <?= e(money($order->codReceivedAmount)) ?> từ <?= e(mb_strtolower(mb_substr($order->externalCarrierLabel(), 0, 1)) . mb_substr($order->externalCarrierLabel(), 1)) ?>,
                                <?= e($delivery['codReceiverName'] ?? 'nhân viên (đã xoá)') ?>,
                                <?= e($time($order->codReceivedAt)) ?>
                            </dd>
                        <?php endif ?>
                    </dl>

                    <?php if ($delivery['canAssign']): ?>
                        <?php if ($delivery['shippers']): ?>
                            <form method="post" action="<?= e($base) ?>/phan-cong" class="stack-form">
                                <?= csrf_field() ?>
                                <label class="field__label" for="assignShipper">Người giao đang làm ca</label>
                                <select class="select" id="assignShipper" name="shipper_id" required>
                                    <option value="">Chọn người giao</option>
                                    <?php foreach ($delivery['shippers'] as $shipper): ?>
                                        <option value="<?= e($shipper['id']) ?>" <?= $shipper['id'] === $order->shipperId ? 'disabled' : '' ?>>
                                            <?= e($shipper['full_name']) ?> — đang cầm <?= e($shipper['active_orders']) ?>/<?= e($delivery['maxOrders']) ?> đơn<?= $shipper['id'] === $order->shipperId ? ' (đang giao đơn này)' : '' ?>
                                        </option>
                                    <?php endforeach ?>
                                </select>
                                <button type="submit" class="btn btn--primary btn--block">
                                    <i class="fa-solid fa-motorcycle"></i> <?= $order->hasCourier() ? 'Đổi người giao' : 'Phân công' ?>
                                </button>
                                <span class="field__hint">Mỗi người giao cầm tối đa <?= e($delivery['maxOrders']) ?> đơn chưa giao xong. Đổi được người giao cho tới khi người giao lấy hàng.</span>
                            </form>
                        <?php else: ?>
                            <div class="alert alert--warn" role="status">
                                <i class="fa-solid fa-user-clock"></i>
                                <span><strong>Hiện không có người giao nào của tiệm đang làm ca.</strong>
                                <?= $order->externalDriver ? 'Đơn đang đi tài xế ngoài.' : 'Hãy đặt một tài xế ngoài (Grab, ShopeeFood, Be...) rồi chuyển đơn sang tài xế ngoài.' ?></span>
                            </div>
                            <?php if (!$order->externalDriver): ?>
                                <form method="post" action="<?= e($base) ?>/tai-xe-ngoai" class="stack-form">
                                    <?= csrf_field() ?>
                                    <label class="field__label" for="extCarrier">Hãng <span class="req">*</span></label>
                                    <select class="select" id="extCarrier" name="carrier" required>
                                        <option value="">Chọn hãng</option>
                                        <?php foreach ($delivery['carriers'] as $key => $label): ?>
                                            <option value="<?= e($key) ?>" <?= old('carrier') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                        <?php endforeach ?>
                                    </select>
                                    <label class="field__label" for="extDriverName">Tên tài xế</label>
                                    <input class="input" type="text" id="extDriverName" name="driver_name" maxlength="100" value="<?= e(old('driver_name')) ?>" placeholder="Bổ sung sau khi đặt được xe">
                                    <label class="field__label" for="extDriverPhone">Số điện thoại tài xế</label>
                                    <input class="input" type="tel" id="extDriverPhone" name="driver_phone" maxlength="10" inputmode="numeric" value="<?= e(old('driver_phone')) ?>" placeholder="10 chữ số">
                                    <label class="field__label" for="extDriverFee">Phí thuê tài xế (đ)</label>
                                    <input class="input input--num" type="text" id="extDriverFee" name="driver_fee" inputmode="numeric" autocomplete="off" value="<?= e(old('driver_fee')) ?>" placeholder="Bổ sung trước khi hoàn tất">
                                    <span class="field__hint">Phí thuê là chi phí của tiệm, không cộng vào tổng tiền của khách. Nhân viên tự bấm các bước giao của đơn này.</span>
                                    <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-truck-fast"></i> Chuyển sang tài xế ngoài</button>
                                </form>
                            <?php endif ?>
                        <?php endif ?>
                    <?php elseif (!$order->hasCourier() && in_array($order->status, ['pending', 'confirmed'], true)): ?>
                        <p class="field__hint">Phân công người giao khi đơn sang "Đang chuẩn bị".</p>
                    <?php endif ?>

                    <?php if ($delivery['canEditExternal']): ?>
                        <?php $ext = $delivery['external'] ?? []; ?>
                        <form method="post" action="<?= e($base) ?>/tai-xe-ngoai/cap-nhat" class="stack-form" id="tai-xe-ngoai">
                            <?= csrf_field() ?>
                            <label class="field__label" for="editCarrier">Tài xế ngoài: hãng <span class="req">*</span></label>
                            <select class="select" id="editCarrier" name="carrier" required>
                                <option value="">Chọn hãng</option>
                                <?php $carrierNow = old('carrier', (string) ($ext['carrier'] ?? '')); ?>
                                <?php foreach ($delivery['carriers'] as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $carrierNow === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach ?>
                            </select>
                            <label class="field__label" for="editDriverName">Tên tài xế</label>
                            <input class="input" type="text" id="editDriverName" name="driver_name" maxlength="100" value="<?= e(old('driver_name', (string) ($ext['driver_name'] ?? ''))) ?>">
                            <label class="field__label" for="editDriverPhone">Số điện thoại tài xế</label>
                            <input class="input" type="tel" id="editDriverPhone" name="driver_phone" maxlength="10" inputmode="numeric" value="<?= e(old('driver_phone', (string) ($ext['driver_phone'] ?? ''))) ?>" placeholder="10 chữ số">
                            <label class="field__label" for="editDriverFee">Phí thuê tài xế của lượt này (đ)</label>
                            <input class="input input--num" type="text" id="editDriverFee" name="driver_fee" inputmode="numeric" autocomplete="off" value="<?= e(old('driver_fee', isset($ext['driver_fee']) ? (string) $ext['driver_fee'] : '')) ?>" placeholder="Bổ sung trước khi hoàn tất">
                            <button type="submit" class="btn btn--block"><i class="fa-solid fa-floppy-disk"></i> Lưu thông tin tài xế</button>
                        </form>
                    <?php endif ?>

                    <?php if ($delivery['assignments']): ?>
                        <ol class="timeline">
                            <?php foreach ($delivery['assignments'] as $row): ?>
                                <li class="timeline__item is-<?= $row['outcome'] === 'failed' ? 'cancelled' : ($row['outcome'] === 'delivered' ? 'completed' : 'shipping') ?>">
                                    <div class="timeline__label">
                                        Lượt <?= e($row['attempt']) ?>: <?= e((int) $row['external_driver'] === 1 ? App\Models\Order::carrierLabel($row['carrier']) : ($row['shipper_name'] ?? 'Người giao (đã xoá)')) ?>
                                        <time datetime="<?= e(date('c', strtotime($row['assigned_at']))) ?>"><?= e($time($row['assigned_at'])) ?></time>
                                    </div>
                                    <div class="timeline__note">
                                        <?php if ($row['outcome'] === null): ?>
                                            <?= $row['picked_up_at'] ? 'Đã lấy hàng lúc ' . e($time($row['picked_up_at'])) . ', đang giao' : 'Đã phân công, chờ lấy hàng' ?>
                                        <?php else: ?>
                                            <?= e($outcomes[$row['outcome']] ?? $row['outcome']) ?> lúc <?= e($time($row['outcome_at'])) ?>
                                            <?php if ($row['outcome'] === 'failed'): ?>
                                                — <?= e(App\Services\Order\DeliveryService::failReasonLabel($row['failure_reason'], $row['failure_note'])) ?>
                                            <?php endif ?>
                                        <?php endif ?>
                                    </div>
                                    <?php if ((int) $row['external_driver'] === 1): ?>
                                        <div class="timeline__note">
                                            <?= e(implode(' · ', array_filter([$row['driver_name'], $row['driver_phone']])) ?: 'Chưa có tên, số điện thoại tài xế') ?>;
                                            phí thuê <?= $row['driver_fee'] === null ? 'chưa nhập' : e(money((int) $row['driver_fee'])) ?>
                                        </div>
                                    <?php endif ?>
                                    <div class="timeline__actor">Phân công bởi: <?= e($row['assigned_by_name'] ?? '—') ?></div>
                                </li>
                            <?php endforeach ?>
                        </ol>
                    <?php endif ?>
                </div>
            </div>
        <?php endif ?>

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
                        <dd><?= e($paymentStates[$payment->status] ?? $payment->status) ?><?= $payment->awaitsStaffCheck() ? ' - cần đối soát' : '' ?></dd>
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
                            <dd><?= e($payment->confirmedBy !== null ? ($payment->confirmedByName ?? 'Nhân viên (đã xoá)') : ($payment->isGateway() ? 'Hệ thống ghi theo kết quả của cổng VNPAY' : 'Hệ thống tự khớp giao dịch ngân hàng')) ?></dd>
                            <?php if ($payment->excessAmount() > 0): ?>
                                <dt>Thực nhận</dt>
                                <dd><?= e(money($payment->verifiedAmount())) ?> <span class="badge badge--amber">dư <?= e(money($payment->excessAmount())) ?>, cần đối soát</span></dd>
                            <?php endif ?>
                            <?php if ($payment->gatewayTxnNo !== null): ?>
                                <dt>Mã giao dịch VNPAY</dt>
                                <dd><code><?= e($payment->gatewayTxnNo) ?></code></dd>
                            <?php endif ?>
                        <?php endif ?>
                    <?php endif ?>
                    <?php if (count($payments) > 1): ?>
                        <dt>Các lần thanh toán</dt>
                        <dd>
                            <?php foreach ($payments as $i => $attempt): ?>
                                <?= $i > 0 ? '<br>' : '' ?>Lần <?= e($i + 1) ?> · <?= e($time($attempt->createdAt)) ?> · <?= e($paymentStates[$attempt->status] ?? $attempt->status) ?><?php if ($attempt->isFailed() && $attempt->failureReason): ?>
                                    <small>(<?= e($attempt->failureReason) ?>)</small><?php endif ?>
                            <?php endforeach ?>
                        </dd>
                    <?php endif ?>
                    <?php foreach ($bankTransactions as $transaction): ?>
                        <dt>Giao dịch ngân hàng</dt>
                        <dd><?= e(money((int) $transaction['amount'])) ?> · <?= e($time($transaction['received_at'])) ?><br><small><?= e($transaction['content']) ?></small></dd>
                    <?php endforeach ?>
                </dl>
            </div>
        </div>

        <?php if ($canRefund || $refunds): ?>
            <!-- UC-2.16 Hoàn tiền: giữ khoản trước khi chi, xác nhận kết quả theo mã khoản hoàn (sổ chung với sự cố UC-4.10) -->
            <div class="card" id="hoan-tien">
                <div class="card__head"><h3>Hoàn tiền</h3></div>
                <div class="card__body order-actions">
                    <dl class="detail-list">
                        <dt>Khách thực trả (đã xác minh)</dt>
                        <dd><?= e(money($refundSummary['collected'])) ?></dd>
                        <dt>Đã hoàn</dt>
                        <dd><?= e(money($refundSummary['refunded'])) ?></dd>
                        <dt>Đang giữ (gồm chờ đối soát)</dt>
                        <dd><?= e(money($refundSummary['held'])) ?></dd>
                        <dt>Còn được hoàn</dt>
                        <dd><strong><?= e(money($refundSummary['remaining'])) ?></strong></dd>
                    </dl>

                    <?php foreach ($refunds as $refund): ?>
                        <div class="refund-row">
                            <div class="refund-row__head">
                                <code><?= e($refund->code) ?></code>
                                <strong><?= e(money($refund->amount)) ?></strong>
                                <span class="badge <?= e($refundBadges[$refund->status] ?? '') ?>"><?= e($refund->statusLabel()) ?></span>
                            </div>
                            <div class="refund-row__meta">
                                <?= e($refund->methodLabel()) ?> · lập bởi <?= e($refund->createdByName ?? '—') ?> lúc <?= e($time($refund->createdAt)) ?><?= $refund->source === 'incident' ? ' · từ sự cố' : '' ?>
                                <?php if ($refund->note): ?><br><?= e($refund->note) ?><?php endif ?>
                                <?php if (!$refund->isOpen()): ?>
                                    <br>Kết quả: <?= e($refund->resolvedByName ?? '—') ?> lúc <?= e($time($refund->resolvedAt)) ?><?= $refund->reference ? ' · chứng từ: ' . e($refund->reference) : '' ?>
                                <?php endif ?>
                            </div>
                            <?php if ($refund->isOpen()): ?>
                                <?php App\Core\View::partial('admin/refunds/_actions', ['refund' => $refund, 'back' => $base, 'isOwner' => $isOwner]) ?>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>

                    <?php if ($canRefund && $refundSummary['remaining'] > 0): ?>
                        <form method="post" action="<?= e($base) ?>/hoan-tien" class="stack-form">
                            <?= csrf_field() ?>
                            <label class="field__label" for="refundAmount">Khoản cần hoàn <span class="req">*</span></label>
                            <input class="input" type="number" id="refundAmount" name="amount" min="1" max="<?= e($refundSummary['remaining']) ?>" step="1" required
                                   value="<?= e(old('amount', (string) $refundSummary['remaining'])) ?>" inputmode="numeric">
                            <label class="field__label" for="refundMethod">Hình thức <span class="req">*</span></label>
                            <select class="select" id="refundMethod" name="method" required>
                                <option value="">Chọn hình thức</option>
                                <?php foreach ($refundMethods as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= old('method') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach ?>
                            </select>
                            <label class="field__label" for="refundNote">Ghi chú</label>
                            <input class="input" type="text" id="refundNote" name="note" maxlength="<?= e($refundNoteMax) ?>" value="<?= e(old('note')) ?>" placeholder="Ví dụ: số tài khoản nhận, lý do hoàn một phần">
                            <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-lock"></i> Giữ khoản hoàn</button>
                            <span class="field__hint">Hệ thống giữ khoản và cấp mã khoản hoàn trước khi chi. Chi đúng một lần bên ngoài hệ thống (ngân hàng, MoMo, tiền mặt) rồi xác nhận kết quả theo mã đó.</span>
                        </form>
                    <?php elseif ($canRefund && $refundSummary['held'] === 0): ?>
                        <p class="muted">Đã hoàn đủ số tiền khách trả.</p>
                    <?php endif ?>
                </div>
            </div>
        <?php endif ?>

        <?php // QT-4 (UC-4.7, UC-4.10): ticket sự cố của đơn, nút "Tạo ticket", "Trả lời qua email" ?>
        <?php App\Core\View::partial('admin/incidents/_order_panel', ['order' => $order]) ?>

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
                        <?php // Nhân viên chỉ thấy email che bớt, chủ tiệm thấy đủ (D-38, D-69; cả tài khoản gắn ở đơn tại quầy, UC-3.1) ?>
                        <dd><?= e($order->customerName) ?><br><small><?= e($isOwner ? (string) $order->customerEmail : App\Services\System\AdminCustomerService::maskEmail((string) $order->customerEmail)) ?></small></dd>
                    <?php endif ?>
                    <dt>Nhận hàng</dt>
                    <dd>
                        <?php if ($order->channelCode !== 'web'): ?>
                            <?= e($order->channelCode === 'store' ? 'Mua tại quầy' : 'Qua ' . $order->channelName) ?>
                        <?php elseif ($order->isDelivery()): ?>
                            Giao tới: <?= e($order->fullAddress()) ?>
                        <?php else: ?>
                            <?= $order->isDineIn() ? e($order->fulfillmentLabel()) : 'Khách đến lấy tại tiệm' ?>
                        <?php endif ?>
                    </dd>
                    <?php if ($order->note): ?>
                        <dt>Ghi chú của khách</dt>
                        <dd><?= e($order->note) ?></dd>
                    <?php endif ?>
                    <dt>Nhân viên</dt>
                    <dd><?= e($order->staffName ?? '—') ?></dd>
                    <?php if ($order->pointsEarned > 0): ?>
                        <dt>Điểm đã cộng</dt>
                        <dd><?= e($order->pointsEarned) ?></dd>
                    <?php endif ?>
                </dl>
            </div>
        </div>
    </div>
</div>
