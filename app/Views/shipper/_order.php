<?php
/**
 * Thẻ một đơn trên trang Giao hàng (UC-2.18): tên khách, địa chỉ, nút gọi điện, nút mở bản đồ, số tiền phải thu
 * (hoặc "Đã thanh toán") và các nút theo trạng thái: "Đã lấy hàng" / "Giao thành công" / "Giao thất bại".
 *
 * @var App\Models\Order           $order
 * @var string                     $itemsText   tóm tắt món của đơn ('' nếu trang đã liệt kê món riêng)
 * @var array<string, string>      $failReasons lý do giao thất bại: mã => nhãn
 * @var bool                       $linkTitle   mã đơn là liên kết sang trang chi tiết
 */
$statusBadges = ['preparing' => 'badge--blue', 'shipping' => 'badge--orange', 'completed' => 'badge--green', 'failed' => 'badge--red', 'cancelled' => 'badge--red'];
$collect      = $order->amountToCollect();
$base         = '/giao-hang/don/' . $order->id;
$mapUrl       = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($order->fullAddress());
?>
<div class="card delivery-card" id="don-<?= e($order->id) ?>">
    <div class="card__head">
        <h3>
            <?php if ($linkTitle): ?>
                <a href="<?= e($base) ?>">Đơn <?= e($order->code) ?></a>
            <?php else: ?>
                Đơn <?= e($order->code) ?>
            <?php endif ?>
            <span class="badge <?= e($statusBadges[$order->status] ?? '') ?>"><?= e($order->status === 'preparing' ? 'Chờ lấy hàng' : $order->statusLabel()) ?></span>
        </h3>
        <?php if ($collect > 0): ?>
            <strong class="delivery-card__money">Phải thu <?= e(money($collect)) ?></strong>
        <?php else: ?>
            <span class="badge badge--green">Đã thanh toán</span>
        <?php endif ?>
    </div>
    <div class="card__body order-actions">
        <dl class="detail-list">
            <dt>Khách</dt>
            <dd><?= e($order->receiverName ?: 'Khách') ?><?php if ($order->phone): ?> · <?= e($order->phone) ?><?php endif ?></dd>
            <dt>Địa chỉ</dt>
            <dd><?= e($order->fullAddress()) ?></dd>
            <?php if ($itemsText !== ''): ?>
                <dt>Món</dt>
                <dd><?= e($itemsText) ?></dd>
            <?php endif ?>
            <?php if ($order->note): ?>
                <dt>Ghi chú của khách</dt>
                <dd><?= e($order->note) ?></dd>
            <?php endif ?>
            <?php if ($order->redeliveryCount > 0): ?>
                <dt>Giao lại</dt>
                <dd>Lần <?= e($order->redeliveryCount) ?></dd>
            <?php endif ?>
        </dl>

        <div class="delivery-card__links">
            <?php if ($order->phone): ?>
                <a class="btn" href="tel:<?= e($order->phone) ?>"><i class="fa-solid fa-phone"></i> Gọi khách</a>
            <?php endif ?>
            <a class="btn" href="<?= e($mapUrl) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-map-location-dot"></i> Mở bản đồ</a>
        </div>

        <?php if ($order->status === 'preparing'): ?>
            <form method="post" action="<?= e($base) ?>/da-lay-hang">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-box"></i> Đã lấy hàng</button>
            </form>
        <?php elseif ($order->status === 'shipping'): ?>
            <form method="post" action="<?= e($base) ?>/giao-thanh-cong" class="stack-form">
                <?= csrf_field() ?>
                <?php if ($collect > 0 && $order->paymentMethod === 'cod'): ?>
                    <label class="check">
                        <input type="checkbox" name="collected" value="1" required>
                        Đã thu đủ <?= e(money($collect)) ?> của khách
                    </label>
                <?php endif ?>
                <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-circle-check"></i> Giao thành công</button>
            </form>

            <details class="cancel-box">
                <summary class="btn btn--danger btn--block"><i class="fa-solid fa-triangle-exclamation"></i> Giao thất bại</summary>
                <form method="post" action="<?= e($base) ?>/giao-that-bai" class="stack-form">
                    <?= csrf_field() ?>
                    <label class="field__label" for="failReason<?= e($order->id) ?>">Lý do <span class="req">*</span></label>
                    <select class="select" id="failReason<?= e($order->id) ?>" name="reason" required>
                        <option value="">Chọn lý do</option>
                        <?php foreach ($failReasons as $code => $label): ?>
                            <option value="<?= e($code) ?>"><?= e($label) ?></option>
                        <?php endforeach ?>
                    </select>
                    <label class="field__label" for="failNote<?= e($order->id) ?>">Ghi rõ</label>
                    <input class="input" type="text" id="failNote<?= e($order->id) ?>" name="note" maxlength="200" placeholder="Bắt buộc khi chọn Khác">
                    <button type="submit" class="btn btn--danger btn--block">Giao thất bại</button>
                </form>
            </details>
        <?php elseif ($order->status === 'failed'): ?>
            <p class="field__hint">Đã ghi giao thất bại. Nhân viên đang gọi khách để giao lại hoặc kết thúc đơn.</p>
        <?php elseif ($order->status === 'completed'): ?>
            <p class="field__hint">
                Đã giao thành công<?= $order->deliveredAt ? ' lúc ' . e(date('H:i d/m/Y', strtotime($order->deliveredAt))) : '' ?>.
                <?php if ($order->codCollected !== null): ?>Đã thu <?= e(money($order->codCollected)) ?> tiền COD.<?php endif ?>
            </p>
        <?php endif ?>
    </div>
</div>
