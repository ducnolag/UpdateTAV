<?php
use App\Core\View;

/**
 * Tạo phiếu nhập (UC-5.5), hoặc sửa phiếu bị từ chối để gửi lại: nhà cung cấp, yêu cầu nhập hàng đã duyệt, ghi chú,
 * các dòng nguyên liệu - số lượng thực nhận - đơn giá. Thành tiền hiển thị chỉ để xem; máy chủ tính lại khi lưu.
 * Nhân viên kho: bắt buộc chọn yêu cầu đã duyệt, nút "Gửi duyệt" (phiếu chờ chủ tiệm duyệt mới cộng tồn).
 * Chủ tiệm: có thể không gắn yêu cầu, nút "Lưu" (cộng tồn ngay).
 *
 * @var array[]    $suppliers
 * @var array[]    $ingredients
 * @var array[]    $requests    yêu cầu nhập hàng "Đã duyệt": id, code, supplier_name, total, created_at, item_count
 * @var int        $rows        số dòng tối thiểu
 * @var array|null $editing     phiếu bị từ chối đang sửa
 * @var array      $prefill     supplier_id, stock_request_id, note
 * @var array[]    $lines       dòng điền sẵn
 * @var bool       $isOwner
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$action     = $editing === null ? '/admin/kho/nhap-hang/them' : '/admin/kho/nhap-hang/' . (int) $editing['id'] . '/sua';
$supplierId = $val('supplier_id', $prefill['supplier_id']);
$requestId  = $val('stock_request_id', $prefill['stock_request_id']);
?>
<div class="page-head">
    <div>
        <h2><?= $editing === null ? 'Tạo phiếu nhập' : 'Sửa phiếu nhập ' . e($editing['code']) ?></h2>
        <?php if ($isOwner): ?>
            <p>Chủ tiệm lưu phiếu thì tồn kho được cộng ngay và giá vốn bình quân được tính lại. Có thể không gắn yêu cầu nhập hàng.</p>
        <?php else: ?>
            <p>Chọn yêu cầu nhập hàng đã duyệt, nhập số lượng thực nhận rồi gửi duyệt. Tồn kho chỉ được cộng khi chủ tiệm duyệt phiếu.</p>
        <?php endif ?>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/nhap-hang"><i class="fa-solid fa-arrow-left"></i> Danh sách phiếu nhập</a>
    </div>
</div>

<?php if ($editing !== null && $editing['reject_reason']): ?>
    <div class="alert alert--error" role="status"><i class="fa-solid fa-circle-xmark"></i>
        <span><strong>Phiếu bị từ chối.</strong> Lý do: <?= e($editing['reject_reason']) ?>. Sửa phiếu rồi gửi lại.</span></div>
<?php endif ?>

<?php if (!$suppliers || !$ingredients): ?>
    <div class="alert alert--warn"><i class="fa-solid fa-triangle-exclamation"></i>
        <span>Cần có ít nhất một nhà cung cấp và một nguyên liệu trước khi nhập hàng. Thêm ở mục
            <a href="/admin/kho/nha-cung-cap">Nhà cung cấp</a> và <a href="/admin/kho/nguyen-lieu">Nguyên liệu</a>.</span></div>
<?php else: ?>
<?php if (!$isOwner && !$requests): ?>
    <div class="alert alert--warn"><i class="fa-solid fa-triangle-exclamation"></i>
        <span>Chưa có yêu cầu nhập hàng nào đã duyệt. Nhân viên kho chỉ lập phiếu nhập theo yêu cầu đã duyệt:
            <a href="/admin/kho/yeu-cau-nhap/them">tạo yêu cầu nhập hàng</a> và chờ chủ tiệm duyệt.</span></div>
<?php endif ?>
<form method="post" action="<?= e($action) ?>" class="card" id="purchaseForm">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="poSupplier">Nhà cung cấp <span class="req">*</span></label>
                <select class="select" id="poSupplier" name="supplier_id" required>
                    <option value="">-- Chọn nhà cung cấp --</option>
                    <?php foreach ($suppliers as $s): ?>
                        <option value="<?= e($s['id']) ?>" <?= $supplierId === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="poRequest">Yêu cầu nhập hàng đã duyệt <?php if (!$isOwner): ?><span class="req">*</span><?php endif ?></label>
                <select class="select" id="poRequest" name="stock_request_id"
                        <?= $editing === null ? 'data-request-url="/admin/kho/nhap-hang/them?yeu-cau="' : '' ?>>
                    <option value=""><?= $isOwner ? '-- Không gắn yêu cầu (nhập trực tiếp) --' : '-- Chọn yêu cầu đã duyệt --' ?></option>
                    <?php foreach ($requests as $rq): ?>
                        <option value="<?= e($rq['id']) ?>" <?= $requestId === (string) $rq['id'] ? 'selected' : '' ?>>
                            <?= e($rq['code']) ?> · <?= e($rq['supplier_name']) ?> · <?= e($rq['item_count']) ?> dòng · <?= e(money((int) $rq['total'])) ?>
                        </option>
                    <?php endforeach ?>
                </select>
                <span class="field__hint"><?= $isOwner
                    ? 'Chọn yêu cầu thì các dòng dự kiến được điền sẵn; áp phiếu sẽ đóng yêu cầu thành "Đã nhập hàng".'
                    : 'Bắt buộc. Chọn yêu cầu thì các dòng dự kiến được điền sẵn; sửa lại theo số thực nhận.' ?></span>
            </div>
            <div class="field field--full">
                <label for="poNote">Ghi chú</label>
                <input class="input" type="text" id="poNote" name="note" maxlength="255" placeholder="Ví dụ: số hoá đơn của nhà cung cấp"
                       value="<?= e($val('note', $prefill['note'])) ?>">
            </div>
        </div>
    </div>
    <?php View::partial('admin/inventory/_lines', [
        'ingredients' => $ingredients, 'lines' => $lines, 'rows' => $rows,
        'qtyHead' => 'Số lượng thực nhận', 'costHead' => 'Đơn giá nhập (đ / đơn vị)',
    ]) ?>
    <div class="card__foot">
        <button type="button" class="btn" data-inv-add><i class="fa-solid fa-plus"></i> Thêm dòng</button>
        <?php if ($isOwner): ?>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
        <?php else: ?>
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-paper-plane"></i> Gửi duyệt</button>
        <?php endif ?>
        <span class="field__hint">Dòng không chọn nguyên liệu được bỏ qua. Số lẻ dùng dấu phẩy, ví dụ 2,5. Đơn giá 0 là hàng tặng.</span>
    </div>
</form>
<script src="/js/admin-inventory.js" defer></script>
<?php endif ?>
