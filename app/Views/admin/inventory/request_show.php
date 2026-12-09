<?php
use App\Services\Catalog\InventoryService as Inv;

/**
 * Chi tiết yêu cầu nhập hàng (UC-5.8): trạng thái, lý do từ chối, phiếu nhập đã áp theo yêu cầu.
 *
 * @var array   $request id, code, supplier_name, creator_name, total, note, status, reject_reason, created_at, decided_at,
 *                       decider_name, purchase_order_id, purchase_code, received_at
 * @var array[] $items   ingredient_id, name, unit, quantity, unit_cost, stock_qty, min_qty
 * @var array<string,string> $statuses
 * @var bool    $isOwner
 * @var bool    $canEdit người lập được sửa yêu cầu bị từ chối để gửi lại
 */
$badges = ['pending' => 'badge--amber', 'approved' => 'badge--blue', 'rejected' => 'badge--red', 'received' => 'badge--green'];
$status = (string) $request['status'];
?>
<div class="page-head">
    <div>
        <h2>Yêu cầu nhập hàng <?= e($request['code']) ?> <span class="badge <?= e($badges[$status] ?? '') ?>"><?= e($statuses[$status] ?? $status) ?></span></h2>
        <p><?= e($request['supplier_name']) ?> · <?= e(date('H:i d/m/Y', strtotime($request['created_at']))) ?> · người lập <?= e($request['creator_name'] ?? '—') ?></p>
    </div>
    <div class="page-head__actions">
        <?php if ($canEdit): ?>
            <a class="btn btn--primary" href="/admin/kho/yeu-cau-nhap/<?= e($request['id']) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa và gửi lại</a>
        <?php endif ?>
        <?php if ($status === 'approved'): ?>
            <a class="btn btn--primary" href="/admin/kho/nhap-hang/them?yeu-cau=<?= e($request['id']) ?>"><i class="fa-solid fa-truck-ramp-box"></i> Lập phiếu nhập theo yêu cầu này</a>
        <?php endif ?>
        <?php if ($isOwner && $status === 'pending'): ?>
            <a class="btn btn--primary" href="/admin/kho/duyet"><i class="fa-solid fa-clipboard-check"></i> Tới màn duyệt</a>
        <?php endif ?>
        <a class="btn" href="/admin/kho/yeu-cau-nhap"><i class="fa-solid fa-arrow-left"></i> Danh sách yêu cầu</a>
    </div>
</div>

<?php if ($status === 'pending'): ?>
    <div class="alert alert--warn" role="status"><i class="fa-solid fa-hourglass-half"></i>
        <span>Yêu cầu đang <strong>chờ chủ tiệm duyệt</strong>.</span></div>
<?php elseif ($status === 'rejected'): ?>
    <div class="alert alert--error" role="status"><i class="fa-solid fa-circle-xmark"></i>
        <span><strong>Yêu cầu bị từ chối</strong><?= $request['decider_name'] ? ' bởi ' . e($request['decider_name']) : '' ?><?= $request['decided_at'] ? ' lúc ' . e(date('H:i d/m/Y', strtotime($request['decided_at']))) : '' ?>.
            Lý do: <?= e($request['reject_reason'] ?? '') ?><?= $canEdit ? '. Sửa yêu cầu rồi gửi lại' : '' ?>.</span></div>
<?php elseif ($status === 'approved'): ?>
    <div class="alert alert--success" role="status"><i class="fa-solid fa-circle-check"></i>
        <span>Yêu cầu đã duyệt<?= $request['decider_name'] && $request['decided_at'] ? ' (' . e($request['decider_name']) . ', ' . e(date('H:i d/m/Y', strtotime($request['decided_at']))) . ')' : '' ?>.
            Đặt hàng với nhà cung cấp; hàng về thì lập phiếu nhập theo yêu cầu này với số lượng thực nhận.</span></div>
<?php elseif ($status === 'received'): ?>
    <div class="alert alert--success" role="status"><i class="fa-solid fa-circle-check"></i>
        <span>Đã nhập hàng<?php if ($request['purchase_code']): ?> theo phiếu
            <a href="/admin/kho/nhap-hang/<?= e($request['purchase_order_id']) ?>"><?= e($request['purchase_code']) ?></a><?php endif ?><?= $request['received_at'] ? ' lúc ' . e(date('H:i d/m/Y', strtotime($request['received_at']))) : '' ?>.
            Yêu cầu đã đóng; còn cần hàng thì lập yêu cầu mới.</span></div>
<?php endif ?>

<div class="card">
    <div class="table-wrap">
        <table class="table table--fit">
            <thead><tr><th>Nguyên liệu</th><th class="num">Tồn hiện tại</th><th class="num">Ngưỡng cảnh báo</th><th class="num">Số lượng dự kiến</th>
                <th class="num">Đơn giá dự kiến</th><th class="num">Thành tiền</th></tr></thead>
            <tbody>
            <?php foreach ($items as $item): ?>
                <?php $q = Inv::toMilli($item['quantity']); ?>
                <tr>
                    <td><a href="/admin/kho/nguyen-lieu/<?= e($item['ingredient_id']) ?>"><?= e($item['name']) ?></a> <small><?= e($item['unit']) ?></small></td>
                    <td class="num"><?= e(Inv::qty($item['stock_qty'])) ?></td>
                    <td class="num"><?= e(Inv::qty($item['min_qty'])) ?></td>
                    <td class="num"><?= e(Inv::qty($q)) ?></td>
                    <td class="num"><?= e(money((int) $item['unit_cost'])) ?></td>
                    <td class="num"><?= e(money((int) round($q * (int) $item['unit_cost'] / 1000))) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
            <tfoot><tr><th colspan="5" scope="row">Tổng dự kiến</th><td class="num"><strong><?= e(money((int) $request['total'])) ?></strong></td></tr></tfoot>
        </table>
    </div>
    <?php if ($request['note']): ?><div class="card__body"><p>Ghi chú: <?= e($request['note']) ?></p></div><?php endif ?>
</div>
