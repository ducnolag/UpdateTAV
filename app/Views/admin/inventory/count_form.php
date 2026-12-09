<?php
use App\Services\Catalog\InventoryService as Inv;

/**
 * Tạo phiếu kiểm kho (UC-5.6): nhập số đếm thực tế cho các nguyên liệu đã đếm (để trống = không kiểm nguyên liệu đó).
 * Tồn hệ thống được lấy lại lúc lưu (có thể khác số đang hiện nếu có đơn hoàn tất trong lúc đếm).
 * Có lệch: chủ tiệm lập thì điều chỉnh ngay, nhân viên kho lập thì phiếu "Chờ duyệt" (tồn chưa đổi).
 *
 * @var array[]               $ingredients
 * @var bool                  $isOwner
 * @var string                $oldNote    ghi chú vừa nhập (form bị trả về vì lỗi)
 * @var array<string,string>  $oldActual  id nguyên liệu => số đếm vừa nhập
 * @var array<string,string>  $oldReason  id nguyên liệu => lý do vừa nhập
 */
?>
<div class="page-head">
    <div>
        <h2>Tạo phiếu kiểm kho</h2>
        <?php if ($isOwner): ?>
            <p>Chỉ nhập số cho nguyên liệu đã đếm. Lưu phiếu thì tồn được cộng / trừ đúng phần chênh lệch (không ghi đè) và ghi sổ kho "Điều chỉnh".</p>
        <?php else: ?>
            <p>Chỉ nhập số cho nguyên liệu đã đếm. Số đếm khớp tồn thì phiếu lưu xong ngay; có chênh lệch thì phiếu chờ chủ tiệm duyệt, tồn kho chưa đổi.</p>
        <?php endif ?>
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
            <input class="input" type="text" id="countNote" name="note" maxlength="255" placeholder="Ví dụ: kiểm kho cuối tuần" value="<?= e($oldNote) ?>">
        </div>
    </div>
    <div class="table-wrap">
        <table class="table table--fit">
            <thead><tr><th>Nguyên liệu</th><th class="num">Tồn hệ thống</th><th class="num">Số đếm thực tế</th><th>Lý do chênh lệch</th></tr></thead>
            <tbody>
            <?php foreach ($ingredients as $i): ?>
                <?php $key = (string) $i['id']; ?>
                <tr class="<?= $i['negative'] ? 'is-negative' : '' ?>">
                    <td><span class="table__title"><?= e($i['name']) ?></span><br><small><?= e($i['unit']) ?></small></td>
                    <td class="num"><?= e(Inv::qty($i['stock'])) ?></td>
                    <td class="num"><input class="input input--num" type="text" inputmode="decimal" name="actual[<?= e($i['id']) ?>]" maxlength="16"
                                           aria-label="Số đếm thực tế của <?= e($i['name']) ?>" placeholder="Không kiểm" value="<?= e($oldActual[$key] ?? '') ?>"></td>
                    <td><input class="input" type="text" name="reason[<?= e($i['id']) ?>]" maxlength="255" aria-label="Lý do chênh lệch của <?= e($i['name']) ?>"
                               placeholder="Ví dụ: hỏng, đổ vỡ, hao hụt đơn sàn GF-123..." value="<?= e($oldReason[$key] ?? '') ?>"></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="card__foot">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
        <span class="field__hint">Ô số đếm để trống = không kiểm nguyên liệu đó. Lý do không bắt buộc. Phiếu đã lưu không sửa, không xoá.</span>
    </div>
</form>
<?php endif ?>
