<?php
use App\Services\Catalog\InventoryService as Inv;

/**
 * @var array   $purchase id, code, supplier_name, supplier_phone, staff_name, total, note, received_at
 * @var array[] $items    ingredient_id, name, unit, quantity, unit_cost
 */
?>
<div class="page-head">
    <div>
        <h2>Phiếu nhập <?= e($purchase['code']) ?></h2>
        <p><?= e($purchase['supplier_name']) ?> · <?= e(date('H:i d/m/Y', strtotime($purchase['received_at']))) ?> · người nhập <?= e($purchase['staff_name'] ?? '—') ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/nhap-hang"><i class="fa-solid fa-arrow-left"></i> Danh sách phiếu nhập</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table table--fit">
            <thead><tr><th>Nguyên liệu</th><th class="num">Số lượng</th><th class="num">Đơn giá</th><th class="num">Thành tiền</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <?php $q = Inv::toMilli($item['quantity']); ?>
                <tr>
                    <td><a href="/admin/kho/nguyen-lieu/<?= e($item['ingredient_id']) ?>"><?= e($item['name']) ?></a></td>
                    <td class="num"><?= e(Inv::qty($q)) ?> <?= e($item['unit']) ?></td>
                    <td class="num"><?= e(money((int) $item['unit_cost'])) ?></td>
                    <td class="num"><?= e(money((int) round($q * (int) $item['unit_cost'] / 1000))) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
            <tfoot><tr><th colspan="3" scope="row">Tổng tiền</th><td class="num"><strong><?= e(money((int) $purchase['total'])) ?></strong></td></tr></tfoot>
        </table>
    </div>
    <?php if ($purchase['note']): ?><div class="card__body"><p>Ghi chú: <?= e($purchase['note']) ?></p></div><?php endif ?>
</div>
