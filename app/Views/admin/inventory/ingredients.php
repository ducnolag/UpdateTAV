<?php
/**
 * Nguyên liệu: danh sách và form thêm / sửa. Tồn kho và giá vốn bình quân chỉ đọc
 * (thay đổi qua phiếu nhập, phiếu kiểm kho và bán hàng).
 *
 * @var array[]    $ingredients xem InventoryService::ingredients()
 * @var array|null $editing
 * @var bool       $isOwner   chủ tiệm: nút "Lưu", áp dụng ngay; nhân viên kho: nút "Gửi duyệt", chờ chủ tiệm duyệt (UC-5.9)
 */
use App\Services\Catalog\InventoryService as Inv;

require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';
$isEdit = $editing !== null;
$action = $isEdit ? '/admin/kho/nguyen-lieu/' . (int) $editing['id'] . '/sua' : '/admin/kho/nguyen-lieu/them';
?>
<div class="page-head">
    <div>
        <h2>Nguyên liệu</h2>
        <p>Danh mục nguyên liệu và ngưỡng cảnh báo sắp hết. Tồn kho và giá vốn bình quân tự cập nhật, không sửa tay.
            <?php if (!$isOwner): ?>Mọi thêm / sửa / xoá bạn gửi đều chờ chủ tiệm duyệt; xem kết quả ở <a href="/admin/kho/yeu-cau-cua-toi">Yêu cầu của tôi</a>.<?php endif ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/kho/dinh-muc"><i class="fa-solid fa-scale-balanced"></i> Định mức món</a>
    </div>
</div>

<div class="form-layout">
    <div class="card">
        <?php if (!$ingredients): ?>
            <div class="empty"><i class="fa-solid fa-carrot"></i><p>Chưa có nguyên liệu nào.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nguyên liệu</th><th class="num">Tồn</th><th class="num">Ngưỡng</th><?php if ($isOwner): ?><th class="num">Giá vốn BQ</th><?php endif ?><th class="actions">Thao tác</th></tr></thead>
                    <tbody>
                    <?php foreach ($ingredients as $i): ?>
                        <tr class="<?= $i['negative'] ? 'is-negative' : ($i['low'] ? 'is-low' : '') ?>">
                            <td><a class="table__title" href="/admin/kho/nguyen-lieu/<?= e($i['id']) ?>"><?= e($i['name']) ?></a><br><small><?= e($i['unit']) ?></small></td>
                            <td class="num"><?= e(Inv::qty($i['stock'])) ?><?php if ($i['negative']): ?> <span class="badge badge--red">Âm</span><?php endif ?></td>
                            <td class="num"><?= e(Inv::qty($i['min'])) ?></td>
                            <?php if ($isOwner): ?><td class="num"><?= e(money($i['avg_cost'])) ?></td><?php endif ?>
                            <td class="actions">
                                <a class="btn btn--sm" href="/admin/kho/nguyen-lieu/<?= e($i['id']) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                                <form class="inline-form" method="post" action="/admin/kho/nguyen-lieu/<?= e($i['id']) ?>/xoa"
                                      data-confirm="<?= $isOwner ? 'Xoá' : 'Gửi chủ tiệm duyệt yêu cầu xoá' ?> nguyên liệu &quot;<?= e($i['name']) ?>&quot;? Chỉ xoá được nguyên liệu chưa có lịch sử kho và chưa dùng trong định mức."
                                      data-confirm-label="<?= $isOwner ? 'Xoá' : 'Gửi duyệt' ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>

    <div class="card">
        <div class="card__head"><h3><?= $isEdit ? 'Sửa nguyên liệu' : 'Thêm nguyên liệu' ?></h3></div>
        <form method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <div class="card__body">
                <div class="field">
                    <label for="ingName">Tên nguyên liệu <span class="req">*</span></label>
                    <input class="input" type="text" id="ingName" name="name" maxlength="150" required value="<?= e($val('name', $editing['name'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="ingUnit">Đơn vị tính <span class="req">*</span></label>
                    <input class="input" type="text" id="ingUnit" name="unit" maxlength="20" required placeholder="gói, kg, lít, chai..." value="<?= e($val('unit', $editing['unit'] ?? '')) ?>">
                    <span class="field__hint">Định mức, phiếu nhập và kiểm kho đều tính theo đơn vị này.</span>
                </div>
                <div class="field">
                    <label for="ingMin">Ngưỡng cảnh báo sắp hết</label>
                    <input class="input input--num" type="text" inputmode="decimal" id="ingMin" name="min_qty" maxlength="16"
                           value="<?= e($val('min_qty', $isEdit ? Inv::qtyInput($editing['min']) : '0')) ?>">
                    <span class="field__hint">Tồn từ mức này trở xuống hiện ở mục "Sắp hết" trên trang Tổng quan. Số lẻ dùng dấu phẩy, ví dụ 1,5.</span>
                </div>
                <?php if ($isEdit): ?>
                    <dl class="detail-list">
                        <dt>Tồn hiện tại</dt><dd><?= e(Inv::qty($editing['stock'])) ?> <?= e($editing['unit']) ?></dd>
                        <?php if ($isOwner): ?><dt>Giá vốn bình quân</dt><dd><?= e(money($editing['avg_cost'])) ?> / <?= e($editing['unit']) ?></dd><?php endif ?>
                    </dl>
                <?php endif ?>
            </div>
            <div class="card__foot">
                <?php if ($isOwner): ?>
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
                <?php else: ?>
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-paper-plane"></i> Gửi duyệt</button>
                <?php endif ?>
                <?php if ($isEdit): ?><a class="btn" href="/admin/kho/nguyen-lieu">Huỷ</a><?php endif ?>
            </div>
        </form>
    </div>
</div>
