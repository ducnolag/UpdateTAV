<?php
use App\Core\View;

/**
 * Chi tiết một đơn của người giao (/giao-hang/don/{id}, UC-2.18): thông tin giao, các nút thao tác và danh sách món để kiểm hàng.
 *
 * @var App\Models\Order       $order       đơn đang được phân công cho người đang đăng nhập
 * @var App\Models\OrderItem[] $items
 * @var array<string, string>  $failReasons lý do giao thất bại
 */
?>
<div class="page-head">
    <div>
        <h2>Đơn <?= e($order->code) ?></h2>
        <p>Đặt lúc <?= e(date('H:i d/m/Y', strtotime($order->createdAt))) ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/giao-hang"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<?php View::partial('shipper/_order', ['order' => $order, 'itemsText' => '', 'failReasons' => $failReasons, 'linkTitle' => false]) ?>

<div class="card">
    <div class="card__head"><h3>Món trong đơn</h3></div>
    <div class="table-wrap">
        <table class="table table--fit">
            <thead>
            <tr>
                <th>Món</th>
                <th class="num">SL</th>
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
                    <td class="num"><?= e($item->quantity) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
