<?php
/**
 * Sửa định mức của một món: mỗi dòng là một nguyên liệu và lượng dùng cho MỘT phần.
 *
 * @var array   $product     id, name, status, price
 * @var array[] $recipe      ingredient_id, quantity, name, unit, avg_cost
 * @var array[] $ingredients id, name, unit, ...
 * @var int     $unitCost    giá vốn ước tính một phần theo định mức đang lưu
 */
use App\Services\Catalog\InventoryService as Inv;

$rows = array_values($recipe);
$blank = max(2, Inv::FORM_ROWS - count($rows));
$price = (int) $product['price'];
?>
<div class="page-head">
    <div>
        <h2>Định mức: <?= e($product['name']) ?></h2>
        <p>Lượng nguyên liệu cho <strong>một phần</strong>. Giá bán website <?= e(money($price)) ?> · giá vốn ước tính
            <strong><?= e(money($unitCost)) ?></strong><?= $price > 0 && $recipe ? ' (' . e(number_format($unitCost * 100 / $price, 1, ',', '.')) . '% giá bán)' : '' ?>.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/dinh-muc"><i class="fa-solid fa-arrow-left"></i> Danh sách món</a>
    </div>
</div>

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
            <?php for ($r = 0; $r < count($rows) + $blank; $r++): ?>
                <?php $row = $rows[$r] ?? null; ?>
                <tr data-inv-line>
                    <td>
                        <select class="select" name="ingredient_id[]" aria-label="Nguyên liệu">
                            <option value="">-- Chọn nguyên liệu --</option>
                            <?php foreach ($ingredients as $i): ?>
                                <option value="<?= e($i['id']) ?>"<?= $row !== null && (int) $row['ingredient_id'] === (int) $i['id'] ? ' selected' : '' ?>>
                                    <?= e($i['name']) ?> (<?= e($i['unit']) ?>)
                                </option>
                            <?php endforeach ?>
                        </select>
                    </td>
                    <td class="num"><input class="input input--num" type="text" inputmode="decimal" name="quantity[]" maxlength="16"
                                           value="<?= $row !== null ? e(Inv::qty($row['quantity'])) : '' ?>" placeholder="0,000" aria-label="Lượng cho một phần"></td>
                    <td><button type="button" class="btn btn--sm" data-inv-remove aria-label="Bỏ dòng">×</button></td>
                </tr>
            <?php endfor ?>
            </tbody>
        </table>
    </div>
    <div class="card__foot">
        <button type="button" class="btn" data-inv-add><i class="fa-solid fa-plus"></i> Thêm dòng</button>
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu định mức</button>
        <span class="field__hint">Để trống mọi dòng rồi lưu = xoá định mức (món không trừ kho nữa).</span>
    </div>
</form>
<script src="/js/admin-inventory.js" defer></script>
<?php endif ?>
