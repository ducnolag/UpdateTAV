<?php
/**
 * @var array[] $pending  khoản COD người giao đã thu, chưa nộp: id, code, shipper_name, amount, collected_at
 * @var array[] $recent   đã bàn giao trong 7 ngày: thêm handed_over_at, receiver_name
 * @var array{count: int, amount: int} $totals
 */
$time = function (?string $datetime): string { return $datetime ? date('H:i d/m/Y', strtotime($datetime)) : ''; };

// Gộp theo người giao để quầy biết mỗi người cần nộp bao nhiêu
$byShipper = [];
foreach ($pending as $row) {
    $name = $row['shipper_name'] ?? '(không rõ)';
    $byShipper[$name] = ($byShipper[$name] ?? 0) + (int) $row['amount'];
}
?>
<div class="page-head">
    <div>
        <h2>Tiền COD</h2>
        <p>Tiền mặt người giao đã thu của khách khi giao xong đơn COD. Khi người giao nộp tiền về quầy, bấm "Đã nhận tiền" cho từng đơn.
           Doanh thu tính theo đơn hoàn tất; mục này chỉ để đối soát tiền mặt đang nằm ở người giao.</p>
    </div>
</div>

<div class="card" style="margin-bottom:16px">
    <div class="card__body" style="display:flex;gap:24px;flex-wrap:wrap;align-items:center">
        <div>
            <div class="muted">Người giao đang giữ</div>
            <strong style="font-size:22px"><?= e(money($totals['amount'])) ?></strong>
            <span class="muted">· <?= e($totals['count']) ?> đơn chưa nộp</span>
        </div>
        <?php foreach ($byShipper as $name => $amount): ?>
            <div><div class="muted"><?= e($name) ?></div><strong><?= e(money($amount)) ?></strong></div>
        <?php endforeach ?>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>Chờ nộp về quầy</h3></div>
    <?php if (!$pending): ?>
        <div class="empty">
            <i class="fa-solid fa-hand-holding-dollar"></i>
            <p>Không có khoản COD nào đang chờ nộp.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Đơn</th><th>Người giao</th><th>Thu lúc</th><th class="num">Số tiền</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pending as $row): ?>
                    <tr>
                        <td><a href="/admin/don-hang/<?= e($row['order_id']) ?>"><strong><?= e($row['code']) ?></strong></a></td>
                        <td><?= e($row['shipper_name'] ?? '(không rõ)') ?></td>
                        <td class="nowrap"><?= e($time($row['collected_at'])) ?></td>
                        <td class="num"><strong><?= e(money((int) $row['amount'])) ?></strong></td>
                        <td class="num">
                            <form method="post" action="/admin/tien-cod/<?= e($row['id']) ?>/da-nhan"
                                  data-confirm="Xác nhận đã nhận đủ <?= e(money((int) $row['amount'])) ?> tiền mặt của đơn <?= e($row['code']) ?>?"
                                  data-confirm-label="Đã nhận tiền">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid fa-check"></i> Đã nhận tiền</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>

<?php if ($recent): ?>
<div class="card" style="margin-top:16px">
    <div class="card__head"><h3>Đã nộp trong 7 ngày</h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Đơn</th><th>Người giao</th><th>Nộp lúc</th><th>Người nhận</th><th class="num">Số tiền</th></tr></thead>
            <tbody>
            <?php foreach ($recent as $row): ?>
                <tr>
                    <td><a href="/admin/don-hang/<?= e($row['order_id']) ?>"><?= e($row['code']) ?></a></td>
                    <td><?= e($row['shipper_name'] ?? '(không rõ)') ?></td>
                    <td class="nowrap"><?= e($time($row['handed_over_at'])) ?></td>
                    <td><?= e($row['receiver_name'] ?? '') ?></td>
                    <td class="num"><?= e(money((int) $row['amount'])) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif ?>
