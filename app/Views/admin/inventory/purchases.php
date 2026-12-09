<?php
use App\Core\View;

/**
 * Danh sách phiếu nhập (UC-5.5) kèm trạng thái duyệt.
 *
 * @var array[] $purchases id, code, supplier_name, staff_name, total, note, received_at, status, reject_reason, request_code, stock_request_id, item_count
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var bool $isOwner
 * @var array<string,string> $statuses
 */
$badges = ['pending' => 'badge--amber', 'approved' => 'badge--green', 'rejected' => 'badge--red'];
?>
<div class="page-head">
    <div>
        <h2>Phiếu nhập</h2>
        <p>Phiếu được duyệt (hoặc do chủ tiệm tự lập) mới cộng tồn kho và tính lại giá vốn bình quân. Phiếu đã duyệt không sửa, không xoá.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/kho/nhap-hang/them"><i class="fa-solid fa-plus"></i> Tạo phiếu nhập</a>
    </div>
</div>

<div class="card">
    <?php if (!$purchases): ?>
        <div class="empty"><i class="fa-solid fa-truck-ramp-box"></i><p>Chưa có phiếu nhập nào.</p>
            <a class="btn btn--primary" href="/admin/kho/nhap-hang/them">Tạo phiếu nhập</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Mã phiếu</th><th>Trạng thái</th><th>Nhà cung cấp</th><th>Yêu cầu nhập hàng</th><th>Thời gian</th>
                    <th class="num">Số dòng</th><th class="num">Tổng tiền</th><th>Người lập</th></tr></thead>
                <tbody>
                <?php foreach ($purchases as $p): ?>
                    <tr>
                        <td><a class="table__title" href="/admin/kho/nhap-hang/<?= e($p['id']) ?>"><?= e($p['code']) ?></a><?php if ($p['note']): ?><br><small><?= e($p['note']) ?></small><?php endif ?></td>
                        <td><span class="badge <?= e($badges[$p['status']] ?? '') ?>"><?= e($statuses[$p['status']] ?? $p['status']) ?></span>
                            <?php if ($p['status'] === 'rejected' && $p['reject_reason']): ?><br><small>Lý do: <?= e($p['reject_reason']) ?></small><?php endif ?></td>
                        <td><?= e($p['supplier_name']) ?></td>
                        <td><?php if ($p['request_code']): ?><a href="/admin/kho/yeu-cau-nhap/<?= e($p['stock_request_id']) ?>"><?= e($p['request_code']) ?></a><?php else: ?>—<?php endif ?></td>
                        <td class="nowrap"><?= e(date('H:i d/m/Y', strtotime($p['received_at']))) ?></td>
                        <td class="num"><?= e($p['item_count']) ?></td>
                        <td class="num"><?= e(money((int) $p['total'])) ?></td>
                        <td><?= e($p['staff_name'] ?? '—') ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/kho/nhap-hang', 'query' => [], 'unit' => 'phiếu nhập',
        ]) ?>
    </div>
</div>
