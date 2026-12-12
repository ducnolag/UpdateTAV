<?php
/**
 * UC-6.4: form tạo / sửa một đợt flash sale.
 *
 * @var array|null $sale
 * @var array<int, array> $rows món đã chọn
 * @var array<int, array{held: int, used: int}> $taken
 * @var array<int, array{id: int, name: string, price: int, status: string, category: string}> $products
 * @var array<string, string> $states
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit = $sale !== null;
$action = $isEdit ? '/admin/flash-sale/' . $sale['id'] . '/sua' : '/admin/flash-sale/them';
$starts = $submitted ? old('starts_at') : $dt($sale['starts_at'] ?? date('Y-m-d H:00:00', strtotime('+1 hour')));
$ends   = $submitted ? old('ends_at') : $dt($sale['ends_at'] ?? date('Y-m-d H:00:00', strtotime('+3 hours')));

$byCategory = [];
$productsById = [];
foreach ($products as $product) {
    $byCategory[$product['category']][] = $product;
    $productsById[(string) $product['id']] = $product;
}
$categoryKeys = [];
foreach (array_keys($byCategory) as $index => $category) {
    $categoryKeys[$category] = 'category-' . $index;
}
$selectedProducts = [];
foreach ($rows as $row) {
    if (($row['product_id'] ?? '') !== '') {
        $selectedProducts[(string) $row['product_id']] = true;
    }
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
        <div class="flash-section-head">
            <div>
                <h3>Món tham gia</h3>
                <p class="field__hint">Giá flash được chốt khi lưu. Giá giảm theo % hoặc số tiền được làm tròn đến 1.000đ. Món trùng giờ sẽ được bỏ qua, các món còn lại vẫn lưu.</p>
            </div>
            <button type="button" class="btn btn--primary" data-flash-add>
                <i class="fa-solid fa-plus"></i> Thêm món
            </button>
        </div>

        <div class="flash-bulk" data-flash-bulk>
            <div class="flash-bulk__head">
                <strong><i class="fa-solid fa-wand-magic-sparkles"></i> Thiết lập giảm giá hàng loạt</strong>
                <span class="muted">Áp dụng cho các món được chọn trong bảng</span>
            </div>
            <div class="flash-bulk__grid">
                <div class="field">
                    <label for="bulk_mode">Cách giảm</label>
                    <select class="select" id="bulk_mode" data-bulk-mode>
                        <option value="percent">Giảm theo %</option>
                        <option value="amount">Giảm số tiền</option>
                        <option value="fixed">Đồng giá</option>
                    </select>
                </div>
                <div class="field">
                    <label for="bulk_value" data-bulk-value-label>Mức giảm (%)</label>
                    <div class="input-group">
                        <input class="input input--num" type="number" id="bulk_value" min="1" max="99" step="1"
                               placeholder="Ví dụ: 20" data-bulk-value>
                        <span class="input-group__addon" data-bulk-addon>%</span>
                    </div>
                </div>
                <div class="field">
                    <label for="bulk_quantity">Số suất / món</label>
                    <input class="input input--num" type="number" id="bulk_quantity" min="1" max="100000" step="1"
                           placeholder="Nhập số suất" data-bulk-quantity>
                </div>
                <div class="field">
                    <label for="bulk_limit">Giới hạn mỗi khách</label>
                    <input class="input input--num" type="number" id="bulk_limit" min="1" max="100000" step="1"
                           placeholder="Không giới hạn" data-bulk-limit>
                </div>
                <div class="field flash-bulk__action">
                    <button type="button" class="btn" data-bulk-apply>
                        <i class="fa-solid fa-check"></i> Áp dụng cho món đã chọn
                    </button>
                </div>
            </div>
        </div>

        <div class="table-wrap">
            <table class="table flash-lines" data-flash-lines>
                <thead>
                <tr>
                    <th><input type="checkbox" aria-label="Chọn tất cả món trong bảng" data-lines-select-all></th>
                    <th>Món</th>
                    <th>Cách tính</th>
                    <th>Giá / mức giảm</th>
                    <th>Giá flash</th>
                    <th>Số suất / món</th>
                    <th>Giới hạn mỗi khách</th>
                    <th>Đã giữ / đã dùng</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $row): ?>
                    <?php
                    $productId = (string) ($row['product_id'] ?? '');
                    $product = $productsById[$productId] ?? null;
                    $productName = (string) ($row['product_name'] ?? $product['name'] ?? ('Món #' . $productId));
                    $regularPrice = (int) ($row['product_price'] ?? $product['price'] ?? 0);
                    $mode = in_array($row['price_mode'] ?? '', ['fixed', 'percent', 'amount'], true) ? $row['price_mode'] : 'fixed';
                    $used = $productId !== '' ? ($taken[(int) $productId] ?? null) : null;
                    ?>
                    <tr data-flash-line data-base-price="<?= e($regularPrice) ?>">
                        <td><input type="checkbox" aria-label="Chọn <?= e($productName) ?> để áp dụng hàng loạt" data-line-select></td>
                        <td>
                            <input type="hidden" name="items[<?= e($i) ?>][product_id]" value="<?= e($productId) ?>">
                            <strong data-line-name><?= e($productName) ?></strong>
                            <div class="muted">Giá thường: <span data-line-base><?= $regularPrice > 0 ? e(money($regularPrice)) : '—' ?></span></div>
                        </td>
                        <td>
                            <select class="select" name="items[<?= e($i) ?>][price_mode]" aria-label="Cách tính giá của <?= e($productName) ?>" data-line-mode>
                                <option value="fixed"<?= $mode === 'fixed' ? ' selected' : '' ?>>Giá cụ thể</option>
                                <option value="percent"<?= $mode === 'percent' ? ' selected' : '' ?>>Giảm %</option>
                                <option value="amount"<?= $mode === 'amount' ? ' selected' : '' ?>>Giảm số tiền</option>
                            </select>
                        </td>
                        <td>
                            <div class="input-group">
                                <input class="input input--num" type="number" name="items[<?= e($i) ?>][flash_price]" min="1" max="<?= $mode === 'percent' ? '99' : '100000000' ?>" step="1"
                                       value="<?= e($row['flash_price'] ?? '') ?>" aria-label="Giá hoặc mức giảm của <?= e($productName) ?>" data-line-value>
                                <span class="input-group__addon" data-line-addon><?= $mode === 'percent' ? '%' : '₫' ?></span>
                            </div>
                        </td>
                        <td class="nowrap"><strong data-line-preview>—</strong></td>
                        <td>
                            <input class="input input--num" type="number" name="items[<?= e($i) ?>][quantity]" min="1" max="100000" step="1"
                                   value="<?= e($row['quantity'] ?? '') ?>" aria-label="Số suất của <?= e($productName) ?>">
                        </td>
                        <td>
                            <input class="input input--num" type="number" name="items[<?= e($i) ?>][limit]" min="1" max="100000" step="1"
                                   placeholder="Không giới hạn" value="<?= e($row['limit'] ?? '') ?>" aria-label="Giới hạn mỗi khách của <?= e($productName) ?>">
                        </td>
                        <td class="nowrap">
                            <?php if ($used !== null): ?><?= e($used['held']) ?> / <?= e($used['used']) ?><?php else: ?><span class="muted">—</span><?php endif ?>
                        </td>
                        <td class="nowrap">
                            <button type="button" class="btn btn--sm btn--danger" data-flash-remove title="Xóa món" aria-label="Xóa <?= e($productName) ?>">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                <?php endforeach ?>
                <tr data-flash-empty<?= $rows ? ' hidden' : '' ?>>
                    <td colspan="9" class="muted">Chưa có món nào. Bấm “Thêm món” để chọn từ thực đơn.</td>
                </tr>
                </tbody>
            </table>
        </div>
        <p class="field__hint">Mỗi món có số suất riêng. Topping và size vẫn cộng theo phụ thu gốc, không bị giảm theo giá flash.</p>
    </div>

    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu đợt</button>
            <a class="btn" href="/admin/flash-sale">Huỷ</a>
        </div>
    </div>
</form>

<template data-flash-line-template>
    <tr data-flash-line data-base-price="0">
        <td><input type="checkbox" aria-label="Chọn món để áp dụng hàng loạt" data-line-select checked></td>
        <td>
            <input type="hidden" name="items[0][product_id]" value="">
            <strong data-line-name></strong>
            <div class="muted">Giá thường: <span data-line-base>—</span></div>
        </td>
        <td>
            <select class="select" name="items[0][price_mode]" aria-label="Cách tính giá" data-line-mode>
                <option value="fixed">Giá cụ thể</option>
                <option value="percent">Giảm %</option>
                <option value="amount">Giảm số tiền</option>
            </select>
        </td>
        <td>
            <div class="input-group">
                <input class="input input--num" type="number" name="items[0][flash_price]" min="1" max="99" step="1" aria-label="Giá hoặc mức giảm" data-line-value>
                <span class="input-group__addon" data-line-addon>%</span>
            </div>
        </td>
        <td class="nowrap"><strong data-line-preview>—</strong></td>
        <td><input class="input input--num" type="number" name="items[0][quantity]" min="1" max="100000" step="1" aria-label="Số suất"></td>
        <td><input class="input input--num" type="number" name="items[0][limit]" min="1" max="100000" step="1" placeholder="Không giới hạn" aria-label="Giới hạn mỗi khách"></td>
        <td class="nowrap"><span class="muted">—</span></td>
        <td class="nowrap">
            <button type="button" class="btn btn--sm btn--danger" data-flash-remove title="Xóa món" aria-label="Xóa món">
                <i class="fa-solid fa-trash"></i>
            </button>
        </td>
    </tr>
</template>

<dialog class="flash-picker" aria-labelledby="flash-picker-title" data-flash-picker>
    <div class="flash-picker__head">
        <div>
            <h3 id="flash-picker-title">Chọn món tham gia</h3>
            <p class="field__hint">Có thể chọn từng món, chọn cả danh mục hoặc chọn toàn bộ thực đơn.</p>
        </div>
        <button type="button" class="btn btn--sm" aria-label="Đóng cửa sổ chọn món" data-picker-close>
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <?php if (!$products): ?>
        <p class="empty">Không có món nào đang hiển thị để thêm vào flash sale.</p>
    <?php else: ?>
        <label class="flash-picker__all">
            <input type="checkbox" data-picker-all>
            <strong>Chọn tất cả món</strong>
        </label>
        <div class="flash-picker__categories">
            <?php foreach ($byCategory as $category => $list): ?>
                <?php $categoryKey = $categoryKeys[$category]; ?>
                <section class="flash-picker__category">
                    <label class="flash-picker__category-head">
                        <input type="checkbox" data-picker-category="<?= e($categoryKey) ?>">
                        <strong><?= e($category) ?></strong>
                    </label>
                    <div class="flash-picker__products">
                        <?php foreach ($list as $product): ?>
                            <?php
                            $productId = (string) $product['id'];
                            $alreadySelected = isset($selectedProducts[$productId]);
                            $unavailable = $product['status'] !== 'available';
                            ?>
                            <label class="flash-picker__product<?= $unavailable ? ' is-unavailable' : '' ?>">
                                <input type="checkbox" value="<?= e($productId) ?>" data-picker-product
                                       data-category="<?= e($categoryKey) ?>" data-name="<?= e($product['name']) ?>"
                                       data-price="<?= e($product['price']) ?>"
                                       data-available="<?= $unavailable ? 'false' : 'true' ?>"
                                       <?= $alreadySelected ? ' checked disabled' : ($unavailable ? ' disabled' : '') ?>>
                                <span><?= e($product['name']) ?> <small><?= e(money((int) $product['price'])) ?><?= $unavailable ? ' · tạm hết' : '' ?></small></span>
                                <?php if ($alreadySelected): ?><em>Đã thêm</em><?php endif ?>
                            </label>
                        <?php endforeach ?>
                    </div>
                </section>
            <?php endforeach ?>
        </div>
    <?php endif ?>
    <div class="flash-picker__foot">
        <button type="button" class="btn" data-picker-close>Huỷ</button>
        <?php if ($products): ?>
            <button type="button" class="btn btn--primary" data-picker-add>
                <i class="fa-solid fa-plus"></i> Thêm món đã chọn
            </button>
        <?php endif ?>
    </div>
</dialog>

<script src="/js/admin-flash-sale.js" defer></script>
