<?php
use App\Core\View;

/**
 * Tạo yêu cầu nhập hàng (UC-5.8), hoặc sửa yêu cầu bị từ chối để gửi lại: nhà cung cấp, ghi chú,
 * các dòng nguyên liệu - số lượng dự kiến - đơn giá dự kiến. Mở form lần đầu thì các nguyên liệu âm kho
 * hoặc bằng / dưới ngưỡng được điền sẵn. Nhân viên kho bấm "Gửi duyệt"; chủ tiệm tự lập thì coi như đã duyệt.
 *
 * @var array[]    $suppliers
 * @var array[]    $ingredients
 * @var int        $rows     số dòng tối thiểu
 * @var array|null $editing  yêu cầu bị từ chối đang sửa
 * @var array      $prefill  supplier_id, note
 * @var array[]    $lines    dòng điền sẵn
 * @var bool       $isOwner
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$action     = $editing === null ? '/admin/kho/yeu-cau-nhap/them' : '/admin/kho/yeu-cau-nhap/' . (int) $editing['id'] . '/sua';
$supplierId = $val('supplier_id', $prefill['supplier_id']);
?>
<div class="page-head">
    <div>
        <h2><?= $editing === null ? 'Tạo yêu cầu nhập hàng' : 'Sửa yêu cầu nhập hàng ' . e($editing['code']) ?></h2>
        <?php if ($isOwner): ?>
            <p>Yêu cầu không làm đổi tồn kho. Chủ tiệm tự lập thì yêu cầu coi như đã duyệt, dùng ngay để lập phiếu nhập khi hàng về.</p>
        <?php else: ?>
            <p>Yêu cầu không làm đổi tồn kho. Gửi duyệt xong, chờ chủ tiệm duyệt rồi mới đặt hàng với nhà cung cấp; hàng về thì lập phiếu nhập theo yêu cầu này.</p>
        <?php endif ?>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/yeu-cau-nhap"><i class="fa-solid fa-arrow-left"></i> Danh sách yêu cầu</a>
    </div>
</div>

<?php if ($editing !== null && $editing['reject_reason']): ?>
    <div class="alert alert--error" role="status"><i class="fa-solid fa-circle-xmark"></i>
        <span><strong>Yêu cầu bị từ chối.</strong> Lý do: <?= e($editing['reject_reason']) ?>. Sửa yêu cầu rồi gửi lại.</span></div>
<?php endif ?>

<?php if (!$suppliers || !$ingredients): ?>
    <div class="alert alert--warn"><i class="fa-solid fa-triangle-exclamation"></i>
        <span>Cần có ít nhất một nhà cung cấp và một nguyên liệu trước khi tạo yêu cầu nhập hàng. Thêm ở mục
            <a href="/admin/kho/nha-cung-cap">Nhà cung cấp</a> và <a href="/admin/kho/nguyen-lieu">Nguyên liệu</a>.</span></div>
<?php else: ?>
<form method="post" action="<?= e($action) ?>" class="card" id="stockRequestForm">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="rqSupplier">Nhà cung cấp <span class="req">*</span></label>
                <select class="select" id="rqSupplier" name="supplier_id" required>
                    <option value="">-- Chọn nhà cung cấp --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= e($s['id']) ?>" <?= $supplierId === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="rqNote">Ghi chú</label>
                <input class="input" type="text" id="rqNote" name="note" maxlength="255" placeholder="Ví dụ: cần hàng trước thứ Sáu"
                       value="<?= e($val('note', $prefill['note'])) ?>">
            </div>
        </div>
        <?php if ($editing === null && $lines): ?>
            <p class="field__hint">Các nguyên liệu âm kho hoặc bằng / dưới ngưỡng cảnh báo đã được điền sẵn. Nhập số lượng dự kiến; bỏ dòng không cần nhập.</p>
        <?php endif ?>
    </div>
    <?php View::partial('admin/inventory/_lines', [
        'ingredients' => $ingredients, 'lines' => $lines, 'rows' => $rows,
        'qtyHead' => 'Số lượng dự kiến', 'costHead' => 'Đơn giá dự kiến (đ / đơn vị)',
    ]) ?>
    <div class="card__foot">
        <button type="button" class="btn" data-inv-add><i class="fa-solid fa-plus"></i> Thêm dòng</button>
        <?php if ($isOwner): ?>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
        <?php else: ?>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-paper-plane"></i> Gửi duyệt</button>
        <?php endif ?>
        <span class="field__hint">Dòng không chọn nguyên liệu được bỏ qua. Số lẻ dùng dấu phẩy, ví dụ 2,5.</span>
    </div>
</form>
<script src="/js/admin-inventory.js" defer></script>
<?php endif ?>
