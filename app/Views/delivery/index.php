<?php
/**
 * Trang "Đơn giao của tôi" của nhân viên giao hàng.
 *
 * @var App\Models\Order[] $active     đơn đang cần xử lý (đã xác nhận / đang chuẩn bị / đang giao)
 * @var App\Models\Order[] $done       đơn đã xong hôm nay
 * @var array<int, array{names: string, quantity: int}> $summaries
 * @var int $cashHeld                  tiền COD đang giữ, chưa nộp về quầy
 */
$success = flash('success');
$error   = flash('error');
$time    = static function (string $datetime): string { return date('H:i d/m', strtotime($datetime)); };
?>
<?php if ($success): ?><div class="dl-alert ok" role="status"><?= e($success) ?></div><?php endif ?>
<?php if ($error): ?><div class="dl-alert err" role="alert"><?= e($error) ?></div><?php endif ?>

<section class="dl-cash">
    <div>
        <span class="dl-muted">Tiền COD đang giữ</span>
        <strong><?= e(money($cashHeld)) ?></strong>
    </div>
    <span class="dl-muted">Nộp về quầy khi hết ca</span>
</section>

<h1 class="dl-h1">Cần giao <span class="dl-count"><?= e(count($active)) ?></span></h1>

<?php if (!$active): ?>
    <p class="dl-empty"><i class="fa-solid fa-mug-hot"></i> Chưa có đơn nào được phân công cho bạn.</p>
<?php endif ?>

<?php foreach ($active as $order): ?>
    <?php
    $collect = $order->paymentMethod === 'cod' && !$order->isPaid();
    $summary = $summaries[$order->id] ?? ['names' => '', 'quantity' => 0];
    $mapUrl  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($order->fullAddress());
    ?>
    <article class="dl-card status-<?= e($order->status) ?>">
        <div class="dl-card__head">
            <strong class="dl-code"><?= e($order->code) ?></strong>
            <span class="dl-badge"><?= e($order->statusLabel()) ?></span>
        </div>

        <div class="dl-row"><i class="fa-solid fa-user"></i>
            <span><?= e($order->receiverName) ?> · <a href="tel:<?= e($order->phone) ?>"><?= e($order->phone) ?></a></span>
        </div>
        <div class="dl-row"><i class="fa-solid fa-location-dot"></i>
            <a href="<?= e($mapUrl) ?>" target="_blank" rel="noopener"><?= e($order->fullAddress()) ?></a>
        </div>
        <div class="dl-row"><i class="fa-solid fa-bowl-food"></i>
            <span><?= e($summary['quantity']) ?> món: <?= e($summary['names']) ?></span>
        </div>
        <?php if ($order->note): ?>
            <div class="dl-row dl-note"><i class="fa-solid fa-note-sticky"></i><span><?= e($order->note) ?></span></div>
        <?php endif ?>

        <div class="dl-money <?= $collect ? 'collect' : 'paid' ?>">
            <?php if ($collect): ?>
                Thu tiền mặt: <strong><?= e(money($order->total)) ?></strong>
            <?php else: ?>
                Khách đã thanh toán online - <strong>không thu tiền</strong>
            <?php endif ?>
        </div>

        <div class="dl-actions">
            <?php if ($order->status === 'confirmed'): ?>
                <p class="dl-muted"><i class="fa-solid fa-hourglass-half"></i> Đơn đã xác nhận, chờ quầy chuẩn bị món.</p>
            <?php elseif ($order->status === 'preparing'): ?>
                <form method="post" action="/giao-hang/<?= e($order->id) ?>/bat-dau">
                    <?= csrf_field() ?>
                    <button type="submit" class="dl-btn primary"><i class="fa-solid fa-motorcycle"></i> Nhận hàng đi giao</button>
                </form>
            <?php elseif ($order->status === 'shipping'): ?>
                <form method="post" action="/giao-hang/<?= e($order->id) ?>/da-giao"
                      onsubmit="return confirm('<?= $collect ? 'Xác nhận đã giao và đã thu ' . e(money($order->total)) . '?' : 'Xác nhận đã giao cho khách?' ?>')">
                    <?= csrf_field() ?>
                    <button type="submit" class="dl-btn success">
                        <i class="fa-solid fa-check"></i> <?= $collect ? 'Đã giao & thu ' . e(money($order->total)) : 'Đã giao' ?>
                    </button>
                </form>
                <details class="dl-fail">
                    <summary class="dl-btn danger"><i class="fa-solid fa-triangle-exclamation"></i> Giao thất bại</summary>
                    <form method="post" action="/giao-hang/<?= e($order->id) ?>/that-bai">
                        <?= csrf_field() ?>
                        <label for="reason<?= e($order->id) ?>">Lý do <span class="req">*</span></label>
                        <textarea id="reason<?= e($order->id) ?>" name="reason" rows="2" minlength="3" maxlength="200" required
                                  placeholder="Ví dụ: gọi 3 lần không nghe máy, khách từ chối nhận..."></textarea>
                        <button type="submit" class="dl-btn danger">Báo giao thất bại</button>
                    </form>
                </details>
            <?php endif ?>
        </div>
    </article>
<?php endforeach ?>

<?php if ($done): ?>
    <h2 class="dl-h2">Đã xong hôm nay</h2>
    <ul class="dl-done">
        <?php foreach ($done as $order): ?>
            <li>
                <strong><?= e($order->code) ?></strong>
                <span class="dl-badge small status-<?= e($order->status) ?>"><?= e($order->statusLabel()) ?></span>
                <span class="dl-muted"><?= e(money($order->total)) ?></span>
                <?php if ($order->status === 'failed' && $order->failedReason): ?>
                    <div class="dl-muted">Lý do: <?= e($order->failedReason) ?></div>
                <?php endif ?>
            </li>
        <?php endforeach ?>
    </ul>
<?php endif ?>
