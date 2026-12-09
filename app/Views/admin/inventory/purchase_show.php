<?php
use App\Services\Catalog\InventoryService as Inv;

/**
 * Chi tiết phiếu nhập (UC-5.5): trạng thái duyệt, lý do từ chối, yêu cầu nhập hàng liên kết.
 *
 * @var array   $purchase id, code, supplier_name, supplier_phone, staff_name, total, note, received_at, status, reject_reason,
 *                        decider_name, decided_at, stock_request_id, request_code
 * @var array[] $items    ingredient_id, name, unit, quantity, unit_cost
 * @var bool    $isOwner
 * @var bool    $canEdit  người lập được sửa phiếu bị từ chối để gửi lại
 * @var array<string,string> $statuses
 */
$badges = ['pending' => 'badge--amber', 'approved' => 'badge--green', 'rejected' => 'badge--red'];
$status = (string) $purchase['status'];
?>
<div class="page-head">
    <div>
        <h2>Phiếu nhập <?= e($purchase['code']) ?> <span class="badge <?= e($badges[$status] ?? '') ?>"><?= e($statuses[$status] ?? $status) ?></span></h2>
        <p><?= e($purchase['supplier_name']) ?> · <?= e(date('H:i d/m/Y', strtotime($purchase['received_at']))) ?> · người lập <?= e($purchase['staff_name'] ?? '—') ?>
            <?php if ($purchase['request_code']): ?> · theo yêu cầu nhập hàng
                <a href="/admin/kho/yeu-cau-nhap/<?= e($purchase['stock_request_id']) ?>"><?= e($purchase['request_code']) ?></a><?php else: ?> · không gắn yêu cầu nhập hàng<?php endif ?></p>
    </div>
    <div class="page-head__actions">
        <?php if ($canEdit): ?>
            <a class="btn btn--primary" href="/admin/kho/nhap-hang/<?= e($purchase['id']) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa và gửi lại</a>
        <?php endif ?>
        <?php if ($isOwner && $status === 'pending'): ?>
            <a class="btn btn--primary" href="/admin/kho/duyet"><i class="fa-solid fa-clipboard-check"></i> Tới màn duyệt</a>
        <?php endif ?>
        <a class="btn" href="/admin/kho/nhap-hang"><i class="fa-solid fa-arrow-left"></i> Danh sách phiếu nhập</a>
    </div>
</div>

<?php if ($status === 'pending'): ?>
    <div class="alert alert--warn" role="status"><i class="fa-solid fa-hourglass-half"></i>
        <span>Phiếu đang <strong>chờ chủ tiệm duyệt</strong>. Tồn kho và giá vốn chưa đổi.</span></div>
<?php elseif ($status === 'rejected'): ?>
    <div class="alert alert--error" role="status"><i class="fa-solid fa-circle-xmark"></i>
        <span><strong>Phiếu bị từ chối</strong><?= $purchase['decider_name'] ? ' bởi ' . e($purchase['decider_name']) : '' ?><?= $purchase['decided_at'] ? ' lúc ' . e(date('H:i d/m/Y', strtotime($purchase['decided_at']))) : '' ?>.
            Lý do: <?= e($purchase['reject_reason'] ?? '') ?>. Tồn kho không đổi<?= $canEdit ? '; sửa phiếu rồi gửi lại' : '' ?>.</span></div>
<?php elseif ($purchase['decided_at']): ?>
    <div class="alert alert--success" role="status"><i class="fa-solid fa-circle-check"></i>
        <span>Phiếu đã duyệt và cộng tồn kho<?= $purchase['decider_name'] ? ' (' . e($purchase['decider_name']) . ', ' . e(date('H:i d/m/Y', strtotime($purchase['decided_at']))) . ')' : '' ?>.</span></div>
<?php endif ?>

<div class="card">
    <div class="table-wrap">
        <table class="table table--fit">
            <thead><tr><th>Nguyên liệu</th><th class="num">Số lượng thực nhận</th><th class="num">Đơn giá</th><th class="num">Thành tiền</th></tr></thead>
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
