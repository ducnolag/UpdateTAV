<?php
use App\Core\View;

/**
 * Trang Giao hàng của người giao (/giao-hang, UC-2.18): chỉ các đơn đang được phân công cho người đang đăng nhập.
 *
 * @var App\Models\Order[]                              $orders        đơn đang cầm: đang giao trước, rồi chờ lấy hàng
 * @var array<int, array{names: string, quantity: int}> $summaries     tóm tắt món theo id đơn
 * @var int                                             $held          tiền COD đang giữ (đã thu, chưa bàn giao ở quầy)
 * @var int                                             $threshold     ngưỡng nhắc nộp tiền
 * @var bool                                            $overThreshold tiền đang giữ vượt ngưỡng
 * @var string|null                                     $shiftStart    lúc bắt đầu ca đang mở; null: chưa vào ca
 * @var int                                             $maxOrders     số đơn chưa giao xong tối đa được cầm
 * @var array<string, string>                           $failReasons   lý do giao thất bại
 */
?>
<div class="page-head">
    <div>
        <h2>Giao hàng</h2>
        <p>Chỉ các đơn được phân công cho bạn hiện ở đây.</p>
    </div>
    <div class="page-head__actions">
        <form method="post" action="/giao-hang/ca">
            <?= csrf_field() ?>
            <?php if ($shiftStart === null): ?>
                <input type="hidden" name="action" value="start">
                <button type="submit" class="btn btn--primary"><i class="fa-solid fa-play"></i> Bắt đầu ca</button>
            <?php else: ?>
                <input type="hidden" name="action" value="end">
                <button type="submit" class="btn"><i class="fa-solid fa-stop"></i> Kết thúc ca</button>
            <?php endif ?>
        </form>
    </div>
</div>

<?php if ($overThreshold): ?>
    <!-- UC-2.18: tiền COD đang giữ vượt ngưỡng (D-25) thì nhắc nộp tiền ở quầy (UC-2.20) -->
    <div class="alert alert--warn" role="status">
        <i class="fa-solid fa-sack-dollar"></i>
        <span>Bạn đang giữ <strong><?= e(money($held)) ?></strong> tiền COD, vượt mức <?= e(money($threshold)) ?>. Hãy nộp tiền ở quầy.</span>
    </div>
<?php endif ?>

<div class="stat-grid">
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-clock"></i></span>
        <span>
            <span class="stat__value stat__value--money"><?= $shiftStart === null ? 'Chưa vào ca' : 'Đang làm ca' ?></span>
            <span class="stat__label">
                <?= $shiftStart === null ? 'Bấm "Bắt đầu ca" để được phân công đơn' : 'Từ ' . e(date('H:i d/m', strtotime($shiftStart))) ?>
            </span>
        </span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-motorcycle"></i></span>
        <span>
            <span class="stat__value"><?= e(count($orders)) ?>/<?= e($maxOrders) ?></span>
            <span class="stat__label">Đơn đang cầm</span>
        </span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-sack-dollar"></i></span>
        <span>
            <span class="stat__value stat__value--money"><?= e(money($held)) ?></span>
            <span class="stat__label">Tiền COD đang giữ, nộp ở quầy cuối ca</span>
        </span>
    </div>
</div>

<?php if (!$orders): ?>
    <div class="card">
        <div class="empty">
            <i class="fa-solid fa-motorcycle"></i>
            <p>Chưa có đơn nào được phân công cho bạn.</p>
        </div>
    </div>
<?php else: ?>
    <div class="delivery-list">
        <?php foreach ($orders as $order): ?>
            <?php
            $summary = $summaries[$order->id] ?? ['names' => '', 'quantity' => 0];
            View::partial('shipper/_order', [
                'order'       => $order,
                'itemsText'   => $summary['names'] === '' ? '' : $summary['names'] . ' (' . $summary['quantity'] . ' phần)',
                'failReasons' => $failReasons,
                'linkTitle'   => true,
            ]);
            ?>
        <?php endforeach ?>
    </div>
<?php endif ?>
