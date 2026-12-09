<?php
use App\Core\View;

/**
 * Danh sách yêu cầu nhập hàng (UC-5.8).
 *
 * @var array[] $requests id, code, supplier_name, creator_name, total, note, status, reject_reason, created_at, purchase_code,
 *                        purchase_order_id, item_count
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var array<string,string> $statuses
 * @var bool $isOwner
 */
$badges = ['pending' => 'badge--amber', 'approved' => 'badge--blue', 'rejected' => 'badge--red', 'received' => 'badge--green'];
?>
<div class="page-head">
    <div>
        <h2>Yêu cầu nhập hàng</h2>
        <p>Yêu cầu không làm đổi tồn kho. Yêu cầu "Đã duyệt" là căn cứ lập phiếu nhập khi hàng về; áp phiếu nhập thì yêu cầu thành "Đã nhập hàng".</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/kho/yeu-cau-nhap/them"><i class="fa-solid fa-plus"></i> Tạo yêu cầu nhập hàng</a>
    </div>
</div>

<div class="card">
    <?php if (!$requests): ?>
        <div class="empty"><i class="fa-solid fa-cart-flatbed"></i><p>Chưa có yêu cầu nhập hàng nào.</p>
            <a class="btn btn--primary" href="/admin/kho/yeu-cau-nhap/them">Tạo yêu cầu nhập hàng</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Mã yêu cầu</th><th>Trạng thái</th><th>Nhà cung cấp</th><th>Thời gian</th><th class="num">Số dòng</th>
                    <th class="num">Tổng dự kiến</th><th>Người lập</th><th>Phiếu nhập</th></tr></thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td><a class="table__title" href="/admin/kho/yeu-cau-nhap/<?= e($r['id']) ?>"><?= e($r['code']) ?></a><?php if ($r['note']): ?><br><small><?= e($r['note']) ?></small><?php endif ?></td>
                        <td><span class="badge <?= e($badges[$r['status']] ?? '') ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></span>
                            <?php if ($r['status'] === 'rejected' && $r['reject_reason']): ?><br><small>Lý do: <?= e($r['reject_reason']) ?></small><?php endif ?></td>
                        <td><?= e($r['supplier_name']) ?></td>
                        <td class="nowrap"><?= e(date('H:i d/m/Y', strtotime($r['created_at']))) ?></td>
                        <td class="num"><?= e($r['item_count']) ?></td>
                        <td class="num"><?= e(money((int) $r['total'])) ?></td>
                        <td><?= e($r['creator_name'] ?? '—') ?></td>
                        <td>
                            <?php if ($r['purchase_code']): ?>
                                <a href="/admin/kho/nhap-hang/<?= e($r['purchase_order_id']) ?>"><?= e($r['purchase_code']) ?></a>
                            <?php elseif ($r['status'] === 'approved'): ?>
                                <a class="btn btn--sm" href="/admin/kho/nhap-hang/them?yeu-cau=<?= e($r['id']) ?>">Lập phiếu nhập</a>
                            <?php else: ?>—<?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/kho/yeu-cau-nhap', 'query' => [], 'unit' => 'yêu cầu',
        ]) ?>
    </div>
</div>
