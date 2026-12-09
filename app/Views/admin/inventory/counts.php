<?php
use App\Core\View;

/**
 * Danh sách phiếu kiểm kho (UC-5.6) kèm trạng thái duyệt.
 *
 * @var array[] $counts id, code, staff_name, note, created_at, status, reject_reason, item_count, diff_count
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
        <h2>Kiểm kho</h2>
        <p>Đếm tồn thực tế. Phiếu có chênh lệch do nhân viên kho lập phải chờ chủ tiệm duyệt; khi duyệt, tồn được cộng / trừ đúng phần chênh lệch và ghi sổ kho "Điều chỉnh".</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/kho/kiem-kho/them"><i class="fa-solid fa-plus"></i> Tạo phiếu kiểm kho</a>
    </div>
</div>

<div class="card">
    <?php if (!$counts): ?>
        <div class="empty"><i class="fa-solid fa-clipboard-check"></i><p>Chưa có phiếu kiểm kho nào.</p>
            <a class="btn btn--primary" href="/admin/kho/kiem-kho/them">Tạo phiếu kiểm kho</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Mã phiếu</th><th>Trạng thái</th><th>Thời gian</th><th class="num">Nguyên liệu đã đếm</th><th class="num">Có chênh lệch</th><th>Người kiểm</th></tr></thead>
                <tbody>
                <?php foreach ($counts as $c): ?>
                    <tr>
                        <td><a class="table__title" href="/admin/kho/kiem-kho/<?= e($c['id']) ?>"><?= e($c['code']) ?></a><?php if ($c['note']): ?><br><small><?= e($c['note']) ?></small><?php endif ?></td>
                        <td>
                            <?php if ((int) $c['diff_count'] === 0): ?>
                                <span class="badge badge--green">Khớp tồn</span>
                            <?php else: ?>
                                <span class="badge <?= e($badges[$c['status']] ?? '') ?>"><?= e($statuses[$c['status']] ?? $c['status']) ?></span>
                                <?php if ($c['status'] === 'rejected' && $c['reject_reason']): ?><br><small>Lý do: <?= e($c['reject_reason']) ?></small><?php endif ?>
                            <?php endif ?>
                        </td>
                        <td class="nowrap"><?= e(date('H:i d/m/Y', strtotime($c['created_at']))) ?></td>
                        <td class="num"><?= e($c['item_count']) ?></td>
                        <td class="num"><?= (int) $c['diff_count'] > 0 ? '<span class="badge badge--amber">' . e($c['diff_count']) . '</span>' : '0' ?></td>
                        <td><?= e($c['staff_name'] ?? '—') ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/kho/kiem-kho', 'query' => [], 'unit' => 'phiếu kiểm kho',
        ]) ?>
    </div>
</div>
