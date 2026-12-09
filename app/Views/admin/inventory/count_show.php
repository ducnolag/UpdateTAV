<?php
use App\Services\Catalog\InventoryService as Inv;

/**
 * Chi tiết phiếu kiểm kho (UC-5.6): trạng thái duyệt, lý do từ chối, chênh lệch từng dòng.
 *
 * @var array   $count id, code, staff_name, note, created_at, status, reject_reason, decider_name, decided_at
 * @var array[] $items ingredient_id, name, unit, system_qty, actual_qty, reason, avg_cost
 * @var bool    $isOwner
 * @var array<string,string> $statuses
 */
$badges    = ['pending' => 'badge--amber', 'approved' => 'badge--green', 'rejected' => 'badge--red'];
$status    = (string) $count['status'];
$valueDiff = 0;
$hasDiff   = false;
foreach ($items as $item) {
    $hasDiff = $hasDiff || Inv::toMilli($item['actual_qty']) !== Inv::toMilli($item['system_qty']);
}
?>
<div class="page-head">
    <div>
        <h2>Phiếu kiểm kho <?= e($count['code']) ?>
            <?php if ($hasDiff): ?><span class="badge <?= e($badges[$status] ?? '') ?>"><?= e($statuses[$status] ?? $status) ?></span>
            <?php else: ?><span class="badge badge--green">Khớp tồn</span><?php endif ?></h2>
        <p><?= e(date('H:i d/m/Y', strtotime($count['created_at']))) ?> · người kiểm <?= e($count['staff_name'] ?? '—') ?><?= $count['note'] ? ' · ' . e($count['note']) : '' ?></p>
    </div>
    <div class="page-head__actions">
        <?php if ($isOwner && $status === 'pending'): ?>
            <a class="btn btn--primary" href="/admin/kho/duyet"><i class="fa-solid fa-clipboard-check"></i> Tới màn duyệt</a>
        <?php endif ?>
        <a class="btn" href="/admin/kho/kiem-kho"><i class="fa-solid fa-arrow-left"></i> Danh sách phiếu kiểm kho</a>
    </div>
</div>

<?php if ($status === 'pending'): ?>
    <div class="alert alert--warn" role="status"><i class="fa-solid fa-hourglass-half"></i>
        <span>Phiếu có chênh lệch, đang <strong>chờ chủ tiệm duyệt</strong>. Tồn kho chưa đổi; khi duyệt, tồn được cộng / trừ đúng phần chênh lệch.</span></div>
<?php elseif ($status === 'rejected'): ?>
    <div class="alert alert--error" role="status"><i class="fa-solid fa-circle-xmark"></i>
        <span><strong>Phiếu bị từ chối</strong><?= $count['decider_name'] ? ' bởi ' . e($count['decider_name']) : '' ?><?= $count['decided_at'] ? ' lúc ' . e(date('H:i d/m/Y', strtotime($count['decided_at']))) : '' ?>.
            Lý do: <?= e($count['reject_reason'] ?? '') ?>. Tồn kho không đổi; hãy kiểm đếm lại và <a href="/admin/kho/kiem-kho/them">lập phiếu mới</a>.</span></div>
<?php elseif ($hasDiff): ?>
    <div class="alert alert--success" role="status"><i class="fa-solid fa-circle-check"></i>
        <span>Đã điều chỉnh tồn theo phần chênh lệch và ghi sổ kho "Điều chỉnh"<?= $count['decider_name'] && $count['decided_at'] ? ' (' . e($count['decider_name']) . ', ' . e(date('H:i d/m/Y', strtotime($count['decided_at']))) . ')' : '' ?>.</span></div>
<?php else: ?>
    <div class="alert alert--info" role="status"><i class="fa-solid fa-circle-info"></i>
        <span>Số đếm khớp tồn hệ thống: phiếu lưu xong ngay, không ghi sổ kho.</span></div>
<?php endif ?>

<div class="card">
    <div class="table-wrap">
        <table class="table table--fit">
            <thead><tr><th>Nguyên liệu</th><th class="num">Tồn hệ thống lúc kiểm</th><th class="num">Thực tế</th><th class="num">Chênh lệch</th><th>Lý do</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <?php
                $system = Inv::toMilli($item['system_qty']);
                $actual = Inv::toMilli($item['actual_qty']);
                $diff   = $actual - $system;
                $valueDiff += (int) round($diff * (int) $item['avg_cost'] / 1000);
                ?>
                <tr>
                    <td><a href="/admin/kho/nguyen-lieu/<?= e($item['ingredient_id']) ?>"><?= e($item['name']) ?></a> <small><?= e($item['unit']) ?></small></td>
                    <td class="num"><?= e(Inv::qty($system)) ?></td>
                    <td class="num"><?= e(Inv::qty($actual)) ?></td>
                    <td class="num"><?= $diff === 0 ? '0' : '<strong>' . ($diff > 0 ? '+' : '') . e(Inv::qty($diff)) . '</strong>' ?></td>
                    <td><?= e($item['reason'] ?? '') ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if ($isOwner): ?>
    <div class="card__body">
        <p class="muted">Giá trị chênh lệch ước tính theo giá vốn bình quân hiện tại: <strong><?= $valueDiff > 0 ? '+' : ($valueDiff < 0 ? '-' : '') ?><?= e(money(abs($valueDiff))) ?></strong><?= $valueDiff < 0 ? ' (hao hụt)' : '' ?>.</p>
    </div>
    <?php endif ?>
</div>
