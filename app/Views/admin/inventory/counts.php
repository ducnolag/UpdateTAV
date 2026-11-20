<?php
use App\Core\View;

/**
 * @var array[] $counts id, code, staff_name, note, created_at, item_count, diff_count
 * @var int $total
 * @var int $page
 * @var int $totalPages
 */
?>
<div class="page-head">
    <div>
        <h2>Kiểm kho</h2>
        <p>Đếm tồn thực tế; chênh lệch so với hệ thống được ghi vào sổ kho và tồn được đặt về số đếm.</p>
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
                <thead><tr><th>Mã phiếu</th><th>Thời gian</th><th class="num">Nguyên liệu đã đếm</th><th class="num">Có chênh lệch</th><th>Người kiểm</th></tr></thead>
                <tbody>
                <?php foreach ($counts as $c): ?>
                    <tr>
                        <td><a class="table__title" href="/admin/kho/kiem-kho/<?= e($c['id']) ?>"><?= e($c['code']) ?></a><?php if ($c['note']): ?><br><small><?= e($c['note']) ?></small><?php endif ?></td>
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
