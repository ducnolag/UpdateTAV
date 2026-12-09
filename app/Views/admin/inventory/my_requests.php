<?php
use App\Core\View;

/**
 * "Yêu cầu của tôi": người lập (nhân viên kho) xem kết quả duyệt của từng yêu cầu thay đổi kho và lý do từ chối (UC-5.9 bước 5),
 * mở lại yêu cầu bị từ chối để sửa rồi gửi lại.
 *
 * @var array[] $requests dòng change_requests: id, type, action, ref_id, summary, status, created_at, decided_at, reject_reason, decider_name, seen_at
 * @var int $total
 * @var int $page
 * @var int $totalPages
 * @var array<string,string> $labels   loại yêu cầu => tên
 * @var array<string,string> $statuses
 */
$badges  = ['pending' => 'badge--amber', 'approved' => 'badge--green', 'rejected' => 'badge--red'];
$actions = ['create' => 'Thêm', 'update' => 'Sửa', 'delete' => 'Xoá'];

// Chứng từ / form để xem lại hoặc sửa rồi gửi lại
$target = static function (array $r): ?array {
    $ref = (int) ($r['ref_id'] ?? 0);
    $rejected = $r['status'] === 'rejected';
    switch ($r['type']) {
        case 'stock_request':
            return ['/admin/kho/yeu-cau-nhap/' . $ref, $rejected ? 'Xem và sửa lại' : 'Xem yêu cầu'];
        case 'purchase':
            return ['/admin/kho/nhap-hang/' . $ref, $rejected ? 'Xem và sửa lại' : 'Xem phiếu'];
        case 'stock_count':
            return ['/admin/kho/kiem-kho/' . $ref, 'Xem phiếu'];
        case 'supplier':
            if (!$rejected || $r['action'] === 'delete') {
                return null;
            }
            return [$r['action'] === 'create' ? '/admin/kho/nha-cung-cap?yeu-cau=' . (int) $r['id'] : '/admin/kho/nha-cung-cap/' . $ref . '/sua?yeu-cau=' . (int) $r['id'], 'Sửa rồi gửi lại'];
        case 'ingredient':
            if (!$rejected || $r['action'] === 'delete') {
                return null;
            }
            return [$r['action'] === 'create' ? '/admin/kho/nguyen-lieu?yeu-cau=' . (int) $r['id'] : '/admin/kho/nguyen-lieu/' . $ref . '/sua?yeu-cau=' . (int) $r['id'], 'Sửa rồi gửi lại'];
        case 'recipe':
            return ['/admin/kho/dinh-muc/' . $ref . ($rejected ? '?yeu-cau=' . (int) $r['id'] : ''), $rejected ? 'Sửa rồi gửi lại' : 'Xem định mức'];
        default:
            return null;
    }
};
?>
<div class="page-head">
    <div>
        <h2>Yêu cầu của tôi</h2>
        <p>Kết quả duyệt các thay đổi kho bạn đã gửi. Thay đổi chỉ có hiệu lực khi chủ tiệm duyệt; yêu cầu bị từ chối có kèm lý do để sửa rồi gửi lại.</p>
    </div>
</div>

<div class="card">
    <?php if (!$requests): ?>
        <div class="empty"><i class="fa-solid fa-inbox"></i><p>Bạn chưa gửi yêu cầu nào.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Yêu cầu</th><th>Loại</th><th>Gửi lúc</th><th>Kết quả</th><th>Người duyệt</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($requests as $r): ?>
                    <?php $link = $target($r); $isNew = $r['status'] !== 'pending' && $r['seen_at'] === null; ?>
                    <tr id="yc-<?= e($r['id']) ?>">
                        <td><span class="table__title"><?= e($r['summary']) ?></span><?php if ($isNew): ?> <span class="badge badge--urgent">Mới</span><?php endif ?></td>
                        <td><?= e($labels[$r['type']] ?? $r['type']) ?><?= isset($actions[$r['action']]) && in_array($r['type'], ['supplier', 'ingredient', 'recipe'], true) ? ' · ' . e($actions[$r['action']]) : '' ?></td>
                        <td class="nowrap"><?= e(date('H:i d/m/Y', strtotime($r['created_at']))) ?></td>
                        <td><span class="badge <?= e($badges[$r['status']] ?? '') ?>"><?= e($statuses[$r['status']] ?? $r['status']) ?></span>
                            <?php if ($r['status'] === 'rejected'): ?><br><small>Lý do: <?= e($r['reject_reason'] ?? '') ?></small><?php endif ?></td>
                        <td><?= $r['status'] === 'pending' ? '—' : e($r['decider_name'] ?? '—') ?><?php if ($r['decided_at']): ?><br><small><?= e(date('H:i d/m/Y', strtotime($r['decided_at']))) ?></small><?php endif ?></td>
                        <td><?php if ($link !== null): ?><a class="btn btn--sm" href="<?= e($link[0]) ?>"><?= e($link[1]) ?></a><?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/kho/yeu-cau-cua-toi', 'query' => [], 'unit' => 'yêu cầu',
        ]) ?>
    </div>
</div>
