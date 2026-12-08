<?php
use App\Services\Catalog\InventoryService as Inv;

/**
 * Tạo phiếu kiểm kho: nhập số đếm thực tế cho các nguyên liệu đã đếm (để trống = không kiểm nguyên liệu đó).
 * Tồn hệ thống được chụp lại lúc lưu (có thể khác số đang hiện nếu có đơn hoàn tất trong lúc đếm).
 *
 * @var array[] $ingredients
 */
?>
<div class="page-head">
    <div>
        <h2>Tạo phiếu kiểm kho</h2>
        <p>Chỉ nhập số cho nguyên liệu đã đếm. Lưu phiếu thì tồn được đặt bằng số đếm và chênh lệch được ghi vào sổ kho.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/kiem-kho"><i class="fa-solid fa-arrow-left"></i> Danh sách phiếu kiểm kho</a>
    </div>
</div>

<?php if (!$ingredients): ?>
    <div class="alert alert--warn"><i class="fa-solid fa-triangle-exclamation"></i><span>Chưa có nguyên liệu nào để kiểm.</span></div>
<?php else: ?>
<form method="post" action="/admin/kho/kiem-kho/them" class="card" id="countForm">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="field">
            <label for="countNote">Ghi chú</label>
            <input class="input" type="text" id="countNote" name="note" maxlength="255" placeholder="Ví dụ: kiểm kho cuối tuần">
        </div>
    </div>
    <div class="table-wrap">
        <table class="table table--fit">
            <thead><tr><th>Nguyên liệu</th><th class="num">Tồn hệ thống</th><th class="num">Số đếm thực tế</th><th>Lý do chênh lệch</th></tr></thead>
            <tbody>
            <?php foreach ($ingredients as $i): ?>
                <tr class="<?= $i['negative'] ? 'is-negative' : '' ?>">
                    <td><span class="table__title"><?= e($i['name']) ?></span><br><small><?= e($i['unit']) ?></small></td>
                    <td class="num"><?= e(Inv::qty($i['stock'])) ?></td>
                    <td class="num"><input class="input input--num" type="text" inputmode="decimal" name="actual[<?= e($i['id']) ?>]" maxlength="16"
                                           aria-label="Số đếm thực tế của <?= e($i['name']) ?>" placeholder="Không kiểm"></td>
                    <td><input class="input" type="text" name="reason[<?= e($i['id']) ?>]" maxlength="255" aria-label="Lý do chênh lệch của <?= e($i['name']) ?>"
                               placeholder="Ví dụ: hỏng, đổ vỡ, nhập thiếu..."></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="card__foot">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu phiếu kiểm kho</button>
    </div>
</form>
<?php endif ?>
