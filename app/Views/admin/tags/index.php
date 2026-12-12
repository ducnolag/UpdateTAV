<?php
/**
 * UC-5.2 Danh sách nhãn món: danh sách và form thêm / đổi tên (cùng trang). Gắn nhãn cho món ở form sửa sản phẩm.
 *
 * @var array[]    $tags    id, name, slug, sort_order, source ('manual' | 'combo'), product_count - theo thứ tự hiển thị
 * @var array|null $editing nhãn đang sửa
 * @var int        $nameMin
 * @var int        $nameMax
 * @var int        $maxTags số nhãn tối đa mỗi món
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';
$isEdit = $editing !== null;
$action = $isEdit ? '/admin/nhan/' . (int) $editing['id'] . '/sua' : '/admin/nhan/them';
?>
<div class="page-head">
    <div>
        <h2>Nhãn món</h2>
        <p>Danh sách nhãn có sẵn để gắn lên món ở trang sửa sản phẩm (tối đa <?= e($maxTags) ?> nhãn mỗi món). Khách thấy nhãn trên thẻ món và lọc thực đơn theo nhãn.
            Nhãn "Tạm hết" và "-X%" do hệ thống tự hiện, không nằm trong danh sách này.
            Thanh lọc ở trang thực đơn hiện các danh mục rồi tới các nhãn theo cột "Thứ tự".</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/san-pham"><i class="fa-solid fa-bowl-food"></i> Sản phẩm</a>
    </div>
</div>

<div class="form-layout">
    <div class="card">
        <?php if (!$tags): ?>
            <div class="empty"><i class="fa-solid fa-tag"></i><p>Chưa có nhãn nào.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                        <thead><tr><th class="num">Thứ tự</th><th>Tên nhãn</th><th>Trang chủ</th><th>Đường dẫn lọc</th><th class="num">Số món</th><th class="actions">Thao tác</th></tr></thead>
                    <tbody>
                    <?php foreach ($tags as $t): ?>
                        <tr>
                            <?php $isCombo = $t['source'] === 'combo'; ?>
                            <td class="num"><?= e($t['sort_order']) ?></td>
                            <td><span class="table__title"><?= e($t['name']) ?></span>
                                <?php if ($isCombo): ?><br><small>Tự gắn cho món có đánh dấu "Đây là combo" ở form sản phẩm</small><?php endif ?></td>
                            <td><?= !empty($t['show_home']) ? 'Có' : 'Không' ?></td>
                            <td><a href="/san-pham?nhan=<?= e($t['slug']) ?>" target="_blank" rel="noopener">/san-pham?nhan=<?= e($t['slug']) ?></a></td>
                            <td class="num"><?= e($t['product_count']) ?></td>
                            <td class="actions">
                                <a class="btn btn--sm" href="/admin/nhan/<?= e($t['id']) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                                <?php if (!$isCombo): ?>
                                    <form class="inline-form" method="post" action="/admin/nhan/<?= e($t['id']) ?>/xoa"
                                          data-confirm="Xoá nhãn &quot;<?= e($t['name']) ?>&quot;?<?= (int) $t['product_count'] > 0 ? ' Nhãn sẽ được gỡ khỏi ' . (int) $t['product_count'] . ' món đang gắn.' : '' ?>"
                                          data-confirm-label="Xoá">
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
        <div class="card__head"><h3><?= $isEdit ? 'Sửa nhãn' : 'Thêm nhãn' ?></h3></div>
        <form method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <div class="card__body">
                <div class="field">
                    <label for="tagName">Tên nhãn <span class="req">*</span></label>
                    <input class="input" type="text" id="tagName" name="name" minlength="<?= e($nameMin) ?>" maxlength="<?= e($nameMax) ?>" required
                           placeholder="Ví dụ: Bán chạy" value="<?= e($val('name', $editing['name'] ?? '')) ?>">
                    <span class="field__hint">Từ <?= e($nameMin) ?> đến <?= e($nameMax) ?> ký tự, không trùng nhãn đã có.<?= $isEdit ? ' Đổi tên thì đường dẫn lọc đổi theo.' : '' ?></span>
                </div>
                <div class="field">
                    <label for="tagOrder">Thứ tự hiển thị</label>
                    <input class="input input--num" type="number" id="tagOrder" name="sort_order" min="0" max="9999" step="1"
                           value="<?= e($val('sort_order', $editing['sort_order'] ?? '')) ?>">
                    <span class="field__hint">Số nhỏ đứng trước trên thanh lọc thực đơn và trên thẻ món.<?= $isEdit ? '' : ' Để trống: đứng sau các nhãn đang có.' ?></span>
                </div>
            </div>
            <div class="card__foot">
                <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu</button>
                <?php if ($isEdit): ?><a class="btn" href="/admin/nhan">Huỷ</a><?php endif ?>
            </div>
        </form>
    </div>
</div>
