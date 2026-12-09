<?php
/**
 * Tồn kho hiện tại của mọi nguyên liệu. Tồn <= ngưỡng: "Sắp hết"; tồn âm: "Âm kho" (bán theo định mức nhiều hơn số đã nhập
 * - cần kiểm kho hoặc nhập bổ sung).
 *
 * @var array[] $ingredients xem InventoryService::ingredients()
 * @var bool    $isOwner
 */
use App\Services\Catalog\InventoryService as Inv;

$low      = array_filter($ingredients, function (array $i): bool { return $i['low']; });
$negative = array_filter($ingredients, function (array $i): bool { return $i['negative']; });
$value    = array_sum(array_column($ingredients, 'value'));
?>
<div class="page-head">
    <div>
        <h2>Tồn kho</h2>
        <p>Tồn được cộng khi phiếu nhập được duyệt, trừ tự động khi đơn hoàn tất (theo định mức món), và cộng / trừ phần chênh lệch
            của phiếu kiểm kho được duyệt. Món không còn đủ nguyên liệu cho một phần tự chuyển "Tạm hết".</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/kho/yeu-cau-nhap/them"><i class="fa-solid fa-cart-plus"></i> Tạo yêu cầu nhập hàng</a>
        <a class="btn" href="/admin/kho/nhap-hang/them"><i class="fa-solid fa-truck-ramp-box"></i> Tạo phiếu nhập</a>
        <a class="btn" href="/admin/kho/kiem-kho/them"><i class="fa-solid fa-clipboard-check"></i> Tạo phiếu kiểm kho</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-boxes-stacked"></i></span>
        <span><span class="stat__value"><?= e(count($ingredients)) ?></span><span class="stat__label">Nguyên liệu</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
        <span><span class="stat__value"><?= e(count($low)) ?></span><span class="stat__label">Sắp hết (tồn ≤ ngưỡng)</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-circle-minus"></i></span>
        <span><span class="stat__value"><?= e(count($negative)) ?></span><span class="stat__label">Đang âm kho</span></span>
    </div>
    <?php if ($isOwner): ?>
        <div class="stat">
            <span class="stat__icon"><i class="fa-solid fa-sack-dollar"></i></span>
            <span><span class="stat__value stat__value--money"><?= e(money($value)) ?></span><span class="stat__label">Giá trị tồn (giá vốn bình quân)</span></span>
        </div>
    <?php endif ?>
</div>

<?php if ($low): ?>
    <!-- UC-5.8 bước 1: cảnh báo nguyên liệu âm kho hoặc bằng / dưới ngưỡng, dẫn sang tạo yêu cầu nhập hàng (đã điền sẵn) -->
    <div class="alert alert--warn" role="status" id="lowStockAlert">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span><strong>Có <?= e(count($low)) ?> nguyên liệu âm kho hoặc bằng / dưới ngưỡng cảnh báo</strong><?php if ($negative): ?>
            (trong đó <?= e(count($negative)) ?> nguyên liệu đang âm kho - đã bán theo định mức nhiều hơn số đã nhập)<?php endif ?>.
            <a href="/admin/kho/yeu-cau-nhap/them"><strong>Tạo yêu cầu nhập hàng</strong></a> - các nguyên liệu này được điền sẵn.</span>
    </div>
<?php endif ?>

<div class="card">
    <?php if (!$ingredients): ?>
        <div class="empty">
            <i class="fa-solid fa-boxes-stacked"></i>
            <p>Chưa có nguyên liệu nào.</p>
            <a class="btn btn--primary" href="/admin/kho/nguyen-lieu">Thêm nguyên liệu</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" id="stockTable">
                <thead>
                <tr>
                    <th>Nguyên liệu</th>
                    <th class="num">Tồn kho</th>
                    <th class="num">Ngưỡng cảnh báo</th>
                    <?php if ($isOwner): ?><th class="num">Giá vốn BQ</th><th class="num">Giá trị tồn</th><?php endif ?>
                    <th>Tình trạng</th>
                    <th class="actions">Sổ kho</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($ingredients as $i): ?>
                    <tr data-ingredient-id="<?= e($i['id']) ?>" class="<?= $i['negative'] ? 'is-negative' : ($i['low'] ? 'is-low' : '') ?>">
                        <td><span class="table__title"><?= e($i['name']) ?></span><br><small><?= e($i['unit']) ?><?= $i['recipe_count'] > 0 ? ' · dùng trong ' . e($i['recipe_count']) . ' món' : '' ?></small></td>
                        <td class="num"><strong><?= e(Inv::qty($i['stock'])) ?></strong> <small><?= e($i['unit']) ?></small></td>
                        <td class="num"><?= e(Inv::qty($i['min'])) ?></td>
                        <?php if ($isOwner): ?>
                            <td class="num"><?= e(money($i['avg_cost'])) ?></td>
                            <td class="num"><?= e(money($i['value'])) ?></td>
                        <?php endif ?>
                        <td>
                            <?php if ($i['negative']): ?>
                                <span class="badge badge--red">Âm kho</span>
                            <?php elseif ($i['low']): ?>
                                <span class="badge badge--amber">Sắp hết</span>
                            <?php else: ?>
                                <span class="badge badge--green">Đủ</span>
                            <?php endif ?>
                        </td>
                        <td class="actions"><a class="btn btn--sm" href="/admin/kho/nguyen-lieu/<?= e($i['id']) ?>"><i class="fa-solid fa-book"></i> Xem</a></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
