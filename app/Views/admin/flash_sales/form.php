<?php
/**
 * UC-6.4: form tạo / sửa một đợt flash sale.
 *
 * @var array|null $sale      null: tạo mới; có: id, name, starts_at, ends_at, state
 * @var array<int, array{product_id: string, flash_price: string, quantity: string, limit: string}> $rows  các dòng món (kèm vài dòng trống ở cuối)
 * @var array<int, array{held: int, used: int}> $taken  số suất đã giữ / đã dùng theo id món (đợt đang sửa)
 * @var array<int, array{id: int, name: string, price: int, status: string, category: string}> $products
 * @var array<string, string> $states
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit = $sale !== null;
$action = $isEdit ? '/admin/flash-sale/' . $sale['id'] . '/sua' : '/admin/flash-sale/them';
$starts = $submitted ? old('starts_at') : $dt($sale['starts_at'] ?? date('Y-m-d H:00:00', strtotime('+1 hour')));
$ends   = $submitted ? old('ends_at') : $dt($sale['ends_at'] ?? date('Y-m-d H:00:00', strtotime('+3 hours')));

// Gom món theo danh mục cho ô chọn
$byCategory = [];
foreach ($products as $product) {
    $byCategory[$product['category']][] = $product;
}
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa đợt flash sale' : 'Tạo đợt flash sale' ?></h2>
        <?php if ($isEdit): ?><p>Trạng thái: <strong><?= e($states[$sale['state']] ?? '') ?></strong></p><?php endif ?>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/flash-sale"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card">
    <?= csrf_field() ?>
    <div class="card__body">
        <div class="form-grid">
            <div class="field field--full">
                <label for="name">Tên đợt <span class="req">*</span></label>
                <input class="input" type="text" id="name" name="name" maxlength="150" required
                       placeholder="Ví dụ: Giờ vàng trưa thứ Sáu" value="<?= e($val('name', $sale['name'] ?? '')) ?>">
            </div>
            <div class="field">
                <label for="starts_at">Giờ bắt đầu <span class="req">*</span></label>
                <input class="input" type="datetime-local" id="starts_at" name="starts_at" required value="<?= e($starts) ?>">
            </div>
            <div class="field">
                <label for="ends_at">Giờ kết thúc <span class="req">*</span></label>
                <input class="input" type="datetime-local" id="ends_at" name="ends_at" required value="<?= e($ends) ?>">
                <span class="field__hint">Muốn dừng đợt sớm thì sửa giờ kết thúc về thời điểm hiện tại.</span>
            </div>
        </div>
    </div>

    <div class="card__body">
        <h3>Món tham gia</h3>
        <p class="field__hint">Giá flash phải nhỏ hơn giá bán thường của món. Một món không nằm trong hai đợt chồng giờ.
            Dòng để trống ô "Món" sẽ bị bỏ qua; muốn bỏ một món khỏi đợt thì chọn lại "— Chọn món —".</p>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Món <span class="req">*</span></th>
                    <th>Giá flash <span class="req">*</span></th>
                    <th>Số suất <span class="req">*</span></th>
                    <th>Giới hạn mỗi khách</th>
                    <th>Đã giữ / đã dùng</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $row): ?>
                    <?php $used = $row['product_id'] !== '' ? ($taken[(int) $row['product_id']] ?? null) : null; ?>
                    <tr>
                        <td>
                            <select class="select" name="items[<?= e($i) ?>][product_id]" aria-label="Món ở dòng <?= e($i + 1) ?>">
                                <option value="">— Chọn món —</option>
                                <?php foreach ($byCategory as $category => $list): ?>
                                    <optgroup label="<?= e($category) ?>">
                                        <?php foreach ($list as $product): ?>
                                            <option value="<?= e($product['id']) ?>"<?= $row['product_id'] === (string) $product['id'] ? ' selected' : '' ?>>
                                                <?= e($product['name']) ?> · <?= e(money((int) $product['price'])) ?><?= $product['status'] !== 'available' ? ' (tạm hết)' : '' ?>
                                            </option>
                                        <?php endforeach ?>
                                    </optgroup>
                                <?php endforeach ?>
                            </select>
                        </td>
                        <td>
                            <div class="input-group">
                                <input class="input input--num" type="number" name="items[<?= e($i) ?>][flash_price]" min="1" step="1"
                                       value="<?= e($row['flash_price']) ?>" aria-label="Giá flash ở dòng <?= e($i + 1) ?>">
                                <span class="input-group__addon">₫</span>
                            </div>
                        </td>
                        <td>
                            <input class="input input--num" type="number" name="items[<?= e($i) ?>][quantity]" min="1" max="100000" step="1"
                                   value="<?= e($row['quantity']) ?>" aria-label="Số suất ở dòng <?= e($i + 1) ?>">
                        </td>
                        <td>
                            <input class="input input--num" type="number" name="items[<?= e($i) ?>][limit]" min="1" max="100000" step="1"
                                   placeholder="Không giới hạn" value="<?= e($row['limit']) ?>" aria-label="Giới hạn mỗi khách ở dòng <?= e($i + 1) ?>">
                        </td>
                        <td class="nowrap">
                            <?php if ($used !== null): ?><?= e($used['held']) ?> / <?= e($used['used']) ?><?php else: ?><span class="muted">—</span><?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <p class="field__hint">Cần thêm nhiều món hơn số dòng trống: lưu đợt rồi mở lại để có thêm dòng.</p>
    </div>

    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu đợt</button>
            <a class="btn" href="/admin/flash-sale">Huỷ</a>
        </div>
    </div>
</form>
