<?php
/**
 * Tạo phiếu nhập: nhà cung cấp + các dòng nguyên liệu, số lượng, đơn giá nhập (theo đơn vị tính của nguyên liệu).
 * Thành tiền hiển thị chỉ để xem (admin-inventory.js); máy chủ tính lại khi lưu.
 *
 * @var array[] $suppliers
 * @var array[] $ingredients
 * @var int     $rows        số dòng trống ban đầu
 */
?>
<div class="page-head">
    <div>
        <h2>Tạo phiếu nhập</h2>
        <p>Lưu phiếu thì tồn kho được cộng ngay và giá vốn bình quân được tính lại.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/nhap-hang"><i class="fa-solid fa-arrow-left"></i> Danh sách phiếu nhập</a>
    </div>
</div>

<?php if (!$suppliers || !$ingredients): ?>
    <div class="alert alert--warn"><i class="fa-solid fa-triangle-exclamation"></i>
        <span>Cần có ít nhất một nhà cung cấp và một nguyên liệu trước khi nhập hàng. Chủ tiệm thêm ở mục
            <a href="/admin/kho/nha-cung-cap">Nhà cung cấp</a> và <a href="/admin/kho/nguyen-lieu">Nguyên liệu</a>.</span></div>
<?php else: ?>
<form method="post" action="/admin/kho/nhap-hang/them" class="card" id="purchaseForm">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="poSupplier">Nhà cung cấp <span class="req">*</span></label>
                <select class="select" id="poSupplier" name="supplier_id" required>
                    <option value="">-- Chọn nhà cung cấp --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= e($s['id']) ?>"><?= e($s['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="poNote">Ghi chú</label>
                <input class="input" type="text" id="poNote" name="note" maxlength="255" placeholder="Ví dụ: số hoá đơn của nhà cung cấp">
            </div>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table table--fit inv-lines" data-inv-lines data-inv-amounts>
            <thead><tr><th>Nguyên liệu</th><th class="num">Số lượng</th><th class="num">Đơn giá nhập (đ / đơn vị)</th><th class="num">Thành tiền</th><th></th></tr></thead>
            <tbody>
            <?php for ($r = 0; $r < $rows; $r++): ?>
                <tr data-inv-line>
                    <td>
                        <select class="select" name="ingredient_id[]" aria-label="Nguyên liệu">
                            <option value="">-- Chọn nguyên liệu --</option>
                            <?php foreach ($ingredients as $i): ?>
                                <option value="<?= e($i['id']) ?>" data-unit="<?= e($i['unit']) ?>" data-cost="<?= e($i['avg_cost']) ?>"><?= e($i['name']) ?> (<?= e($i['unit']) ?>)</option>
                            <?php endforeach ?>
                        </select>
                    </td>
                    <td class="num"><input class="input input--num" type="text" inputmode="decimal" name="quantity[]" maxlength="16" placeholder="0" aria-label="Số lượng" data-inv-qty></td>
                    <td class="num"><input class="input input--num" type="text" inputmode="numeric" name="unit_cost[]" maxlength="12" placeholder="0" aria-label="Đơn giá nhập" data-inv-cost></td>
                    <td class="num" data-inv-amount>—</td>
                    <td><button type="button" class="btn btn--sm" data-inv-remove aria-label="Bỏ dòng">×</button></td>
                </tr>
            <?php endfor ?>
            </tbody>
            <tfoot><tr><th colspan="3" scope="row">Tổng tiền (tạm tính)</th><td class="num"><strong data-inv-total>0₫</strong></td><td></td></tr></tfoot>
        </table>
    </div>
    <div class="card__foot">
        <button type="button" class="btn" data-inv-add><i class="fa-solid fa-plus"></i> Thêm dòng</button>
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu phiếu nhập</button>
        <span class="field__hint">Dòng không chọn nguyên liệu được bỏ qua. Số lẻ dùng dấu phẩy, ví dụ 2,5.</span>
    </div>
</form>
<script src="/js/admin-inventory.js" defer></script>
<?php endif ?>
