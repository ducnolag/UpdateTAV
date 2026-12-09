<?php
/**
 * Nhà cung cấp: danh sách và form thêm / sửa (cùng trang).
 *
 * @var array[]    $suppliers id, name, phone, address, note, purchase_count
 * @var array|null $editing   nhà cung cấp đang sửa
 * @var bool       $isOwner   chủ tiệm: nút "Lưu", áp dụng ngay; nhân viên kho: nút "Gửi duyệt", chờ chủ tiệm duyệt (UC-5.9)
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';
$isEdit = $editing !== null;
$action = $isEdit ? '/admin/kho/nha-cung-cap/' . (int) $editing['id'] . '/sua' : '/admin/kho/nha-cung-cap/them';
?>
<div class="page-head">
    <div>
        <h2>Nhà cung cấp</h2>
        <p>Nơi tiệm nhập nguyên liệu. Nhà cung cấp đã có phiếu nhập hoặc yêu cầu nhập hàng thì không xoá được.
            <?php if (!$isOwner): ?>Mọi thêm / sửa / xoá bạn gửi đều chờ chủ tiệm duyệt; xem kết quả ở <a href="/admin/kho/yeu-cau-cua-toi">Yêu cầu của tôi</a>.<?php endif ?></p>
    </div>
</div>

<div class="form-layout">
    <div class="card">
        <?php if (!$suppliers): ?>
            <div class="empty"><i class="fa-solid fa-handshake"></i><p>Chưa có nhà cung cấp nào.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tên</th><th>Liên hệ</th><th class="num">Phiếu / yêu cầu nhập</th><th class="actions">Thao tác</th></tr></thead>
                    <tbody>
                    <?php foreach ($suppliers as $s): ?>
                        <tr>
                            <td><span class="table__title"><?= e($s['name']) ?></span><?php if ($s['note']): ?><br><small><?= e($s['note']) ?></small><?php endif ?></td>
                            <td><?= e($s['phone'] ?? '—') ?><?php if ($s['address']): ?><br><small><?= e($s['address']) ?></small><?php endif ?></td>
                            <td class="num"><?= e($s['purchase_count']) ?></td>
                            <td class="actions">
                                <a class="btn btn--sm" href="/admin/kho/nha-cung-cap/<?= e($s['id']) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                                <?php if ((int) $s['purchase_count'] === 0): ?>
                                    <form class="inline-form" method="post" action="/admin/kho/nha-cung-cap/<?= e($s['id']) ?>/xoa"
                                          data-confirm="<?= $isOwner ? 'Xoá' : 'Gửi chủ tiệm duyệt yêu cầu xoá' ?> nhà cung cấp &quot;<?= e($s['name']) ?>&quot;?"
                                          data-confirm-label="<?= $isOwner ? 'Xoá' : 'Gửi duyệt' ?>">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>

    <div class="card">
        <div class="card__head"><h3><?= $isEdit ? 'Sửa nhà cung cấp' : 'Thêm nhà cung cấp' ?></h3></div>
        <form method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <div class="card__body">
                <div class="field">
                    <label for="supName">Tên <span class="req">*</span></label>
                    <input class="input" type="text" id="supName" name="name" maxlength="150" required value="<?= e($val('name', $editing['name'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="supPhone">Điện thoại</label>
                    <input class="input" type="tel" id="supPhone" name="phone" maxlength="10" value="<?= e($val('phone', $editing['phone'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="supAddress">Địa chỉ</label>
                    <input class="input" type="text" id="supAddress" name="address" maxlength="255" value="<?= e($val('address', $editing['address'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="supNote">Ghi chú</label>
                    <input class="input" type="text" id="supNote" name="note" maxlength="255" value="<?= e($val('note', $editing['note'] ?? '')) ?>">
                </div>
            </div>
            <div class="card__foot">
                <?php if ($isOwner): ?>
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
                <?php else: ?>
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-paper-plane"></i> Gửi duyệt</button>
                <?php endif ?>
                <?php if ($isEdit): ?><a class="btn" href="/admin/kho/nha-cung-cap">Huỷ</a><?php endif ?>
            </div>
        </form>
    </div>
</div>
