<?php
/**
 * Sửa định mức của một món (UC-5.4): mỗi dòng là một nguyên liệu và lượng dùng cho MỘT phần.
 * Chủ tiệm bấm "Lưu" (áp dụng ngay); nhân viên kho bấm "Gửi duyệt" (định mức chỉ đổi khi chủ tiệm duyệt, UC-5.9).
 *
 * @var array        $product     id, name, status, price
 * @var array[]      $recipe      ingredient_id, quantity, name, unit, avg_cost (định mức đang áp dụng)
 * @var array[]      $ingredients id, name, unit, ...
 * @var int          $unitCost    giá vốn ước tính một phần theo định mức đang áp dụng
 * @var array[]|null $lines       dòng điền lại (form vừa lỗi hoặc yêu cầu bị từ chối): ingredient_id, quantity; null = lấy định mức đang áp dụng
 * @var bool         $isOwner
 */
use App\Services\Catalog\InventoryService as Inv;

if ($lines === null) {
    $lines = [];
    foreach ($recipe as $row) {
        $lines[] = ['ingredient_id' => (string) $row['ingredient_id'], 'quantity' => Inv::qtyInput($row['quantity'])];
    }
}
$lines = array_values($lines);
$blank = max(2, Inv::FORM_ROWS - count($lines));
$price = (int) $product['price'];
?>
<div class="page-head">
    <div>
        <h2>Định mức: <?= e($product['name']) ?></h2>
        <p>Lượng nguyên liệu cho <strong>một phần</strong>. Giá bán website <?= e(money($price)) ?> · giá vốn ước tính một phần
            <strong><?= e(money($unitCost)) ?></strong><?= $price > 0 && $recipe ? ' (' . e(number_format($unitCost * 100 / $price, 1, ',', '.')) . '% giá bán)' : '' ?>.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/dinh-muc"><i class="fa-solid fa-arrow-left"></i> Danh sách món</a>
    </div>
</div>

<?php if (!$isOwner): ?>
    <div class="alert alert--info"><i class="fa-solid fa-circle-info"></i>
        <span>Định mức chỉ đổi khi chủ tiệm duyệt. Theo dõi kết quả ở <a href="/admin/kho/yeu-cau-cua-toi">Yêu cầu của tôi</a>.</span></div>
<?php endif ?>

<?php if (!$ingredients): ?>
    <div class="alert alert--warn"><i class="fa-solid fa-triangle-exclamation"></i>
        <span>Chưa có nguyên liệu nào. <a href="/admin/kho/nguyen-lieu">Thêm nguyên liệu</a> trước khi lập định mức.</span></div>
<?php else: ?>
<form method="post" action="/admin/kho/dinh-muc/<?= e($product['id']) ?>" class="card" id="recipeForm">
    <?= csrf_field() ?>
    <div class="table-wrap">
        <table class="table table--fit inv-lines" data-inv-lines>
            <thead><tr><th>Nguyên liệu</th><th class="num">Lượng cho 1 phần</th><th></th></tr></thead>
            <tbody>
            <?php for ($r = 0; $r < count($lines) + $blank; $r++): ?>
                <?php $row = $lines[$r] ?? ['ingredient_id' => '', 'quantity' => '']; ?>
                <tr data-inv-line>
                    <td>
                        <select class="select" name="ingredient_id[]" aria-label="Nguyên liệu">
                            <option value="">-- Chọn nguyên liệu --</option>
                            <?php foreach ($ingredients as $i): ?>
                                <option value="<?= e($i['id']) ?>"<?= (string) ($row['ingredient_id'] ?? '') === (string) $i['id'] ? ' selected' : '' ?>>
                                    <?= e($i['name']) ?> (<?= e($i['unit']) ?>)
                                </option>
                            <?php endforeach ?>
                        </select>
                    </td>
                    <td class="num"><input class="input input--num" type="text" inputmode="decimal" name="quantity[]" maxlength="16"
                                           value="<?= e((string) ($row['quantity'] ?? '')) ?>" placeholder="0,000" aria-label="Lượng cho một phần"></td>
                    <td><button type="button" class="btn btn--sm" data-inv-remove aria-label="Bỏ dòng">×</button></td>
                </tr>
            <?php endfor ?>
            </tbody>
        </table>
    </div>
    <div class="card__foot">
        <button type="button" class="btn" data-inv-add><i class="fa-solid fa-plus"></i> Thêm dòng</button>
        <?php if ($isOwner): ?>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
        <?php else: ?>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-paper-plane"></i> Gửi duyệt</button>
        <?php endif ?>
        <span class="field__hint">Số lẻ tối đa 3 chữ số, ví dụ 1,5. Để trống mọi dòng = xoá định mức (món không trừ kho nữa).</span>
    </div>
</form>
<script src="/js/admin-inventory.js" defer></script>
<?php endif ?>
