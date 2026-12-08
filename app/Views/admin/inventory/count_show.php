<?php
use App\Services\Catalog\InventoryService as Inv;

/**
 * @var array   $count id, code, staff_name, note, created_at
 * @var array[] $items ingredient_id, name, unit, system_qty, actual_qty, reason, avg_cost
 */
$valueDiff = 0;
?>
<div class="page-head">
    <div>
        <h2>Phiếu kiểm kho <?= e($count['code']) ?></h2>
        <p><?= e(date('H:i d/m/Y', strtotime($count['created_at']))) ?> · người kiểm <?= e($count['staff_name'] ?? '—') ?><?= $count['note'] ? ' · ' . e($count['note']) : '' ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/kiem-kho"><i class="fa-solid fa-arrow-left"></i> Danh sách phiếu kiểm kho</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table table--fit">
            <thead><tr><th>Nguyên liệu</th><th class="num">Tồn hệ thống</th><th class="num">Thực tế</th><th class="num">Chênh lệch</th><th>Lý do</th></tr></thead>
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
    <div class="card__body">
        <p class="muted">Giá trị chênh lệch ước tính theo giá vốn bình quân hiện tại: <strong><?= $valueDiff > 0 ? '+' : ($valueDiff < 0 ? '-' : '') ?><?= e(money(abs($valueDiff))) ?></strong><?= $valueDiff < 0 ? ' (hao hụt)' : '' ?>.</p>
    </div>
</div>
