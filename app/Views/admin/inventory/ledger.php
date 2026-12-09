<?php
use App\Core\View;
use App\Services\Catalog\InventoryService as Inv;

/**
 * Sổ kho của một nguyên liệu: mọi lần nhập, xuất theo đơn, điều chỉnh kiểm kho.
 *
 * @var array   $ingredient xem InventoryService::ingredients()
 * @var array[] $movements  type, quantity, ref_type, ref_id, ref_code, note, staff_name, created_at
 * @var int     $total
 * @var int     $page
 * @var int     $totalPages
 * @var bool    $isOwner    nhân viên kho không mở được trang đơn hàng nên chỉ thấy mã đơn
 */
$types   = ['in' => ['Nhập', 'badge--green'], 'out' => ['Xuất', 'badge--orange'], 'adjust' => ['Điều chỉnh', 'badge--blue']];
$refLink = function (array $m) use ($isOwner): string {
    if ($m['ref_code'] === null) {
        return '—';
    }
    $paths = ['purchase' => '/admin/kho/nhap-hang/', 'count' => '/admin/kho/kiem-kho/'] + ($isOwner ? ['order' => '/admin/don-hang/'] : []);
    $href  = isset($paths[$m['ref_type']]) ? $paths[$m['ref_type']] . (int) $m['ref_id'] : null;
    return $href === null ? e($m['ref_code']) : '<a href="' . e($href) . '">' . e($m['ref_code']) . '</a>';
};
?>
<div class="page-head">
    <div>
        <h2>Sổ kho: <?= e($ingredient['name']) ?></h2>
        <p>Tồn hiện tại: <strong><?= e(Inv::qty($ingredient['stock'])) ?> <?= e($ingredient['unit']) ?></strong>
            <?php if ($ingredient['negative']): ?><span class="badge badge--red">Âm kho</span><?php elseif ($ingredient['low']): ?><span class="badge badge--amber">Sắp hết</span><?php endif ?>
            · ngưỡng cảnh báo <?= e(Inv::qty($ingredient['min'])) ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho"><i class="fa-solid fa-arrow-left"></i> Tồn kho</a>
    </div>
</div>

<div class="card">
    <?php if (!$movements): ?>
        <div class="empty"><i class="fa-solid fa-book"></i><p>Chưa có biến động kho nào.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr><th>Thời gian</th><th>Loại</th><th class="num">Số lượng</th><th>Chứng từ</th><th>Ghi chú</th><th>Người thực hiện</th></tr>
                </thead>
                <tbody>
                <?php foreach ($movements as $m): ?>
                    <?php [$label, $class] = $types[$m['type']] ?? [$m['type'], '']; $q = Inv::toMilli($m['quantity']); ?>
                    <tr>
                        <td class="nowrap"><?= e(date('H:i d/m/Y', strtotime($m['created_at']))) ?></td>
                        <td><span class="badge <?= e($class) ?>"><?= e($label) ?></span></td>
                        <td class="num"><strong><?= $q > 0 ? '+' : '' ?><?= e(Inv::qty($q)) ?></strong></td>
                        <td><?= $refLink($m) ?></td>
                        <td><?= e($m['note'] ?? '') ?></td>
                        <td><?= e($m['staff_name'] ?? 'Hệ thống') ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/kho/nguyen-lieu/' . $ingredient['id'], 'query' => [], 'unit' => 'dòng',
        ]) ?>
    </div>
</div>
