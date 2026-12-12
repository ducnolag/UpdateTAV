<?php
/**
 * UC-6.4: form tạo / sửa một đợt flash sale.
 *
 * @var array|null $sale      null: tạo mới; có: id, name, starts_at, ends_at, state
 * @var array<int, array{product_id: string, flash_price: string, quantity: string, limit: string}> $rows  các dòng món (kèm vài dòng trống ở cuối)
 * @var array<int, array{held: int, used: int, quantity: int}> $taken  số suất đã lưu / đã giữ / đã dùng theo id món (đợt đang sửa)
 * @var array<int, array{id: int, name: string, price: int, status: string, category: string}> $products
 * @var array<int, array{sale_name: string, starts_at: string, ends_at: string}> $busy  món đang trong đợt khác chưa kết thúc
 * @var array<string, string> $states
 * @var int $now       giờ máy chủ lúc dựng trang
 * @var int $maxItems  số món tối đa mỗi đợt
 * @var array|null $schedule  lịch lặp đang lưu (RecurringPromotionService::present()); chỉ đợt mới nhất của chuỗi mang lịch
 */
use App\Services\Promotion\AdminFlashSaleService;

$busy     = $busy ?? [];
$now      = $now ?? time();
$maxItems = $maxItems ?? 50;
$short    = function (string $value): string { return date('d/m H:i', strtotime($value)); };
$schedule   = $schedule ?? null;
$repeatNote = 'Mỗi đợt mới là một đợt flash sale riêng với đủ số suất và giới hạn mỗi khách; đợt cũ giữ lại trong danh sách. '
    . 'Món đã ẩn, giá flash không còn thấp hơn giá thường hoặc món đang nằm trong đợt khác thì không đưa vào đợt mới. '
    . '"Dừng ngay" chỉ dừng đợt đang chạy; muốn dừng cả lịch, chọn "Không lặp".';
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit = $sale !== null;
$action = $isEdit ? '/admin/flash-sale/' . $sale['id'] . '/sua' : '/admin/flash-sale/them';
$starts = $submitted ? old('starts_at') : $dt($sale['starts_at'] ?? date('Y-m-d H:00:00', strtotime('+1 hour')));
$ends   = $submitted ? old('ends_at') : $dt($sale['ends_at'] ?? date('Y-m-d H:00:00', strtotime('+3 hours')));

// Gom món theo danh mục cho ô chọn
$byCategory = [];
foreach ($products as $product) {
    $byCategory[$product['category_id']]['name'] = $product['category'];
    $byCategory[$product['category_id']]['products'][] = $product;
}
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa đợt flash sale' : 'Tạo đợt flash sale' ?></h2>
        <?php if ($isEdit): ?>
            <?php $leftText = AdminFlashSaleService::timeLeftText($sale, $now); ?>
            <p>Trạng thái: <strong><?= e($states[$sale['state']] ?? '') ?></strong><?php if ($leftText !== ''): ?> · <span class="muted"><?= e($leftText) ?></span><?php endif ?></p>
        <?php endif ?>
    </div>
    <div class="page-head__actions">
        <?php if ($isEdit && $sale['state'] === 'running'): ?>
            <form class="inline-form" method="post" action="/admin/flash-sale/<?= e($sale['id']) ?>/dung"
                  data-confirm="Dừng đợt? Giá flash tắt ngay. Đơn đã đặt giữ giá flash; giỏ của khách sẽ về giá thường."
                  data-confirm-label="Dừng ngay">
                <?= csrf_field() ?>
                <button type="submit" class="btn"><i class="fa-solid fa-stop"></i> Dừng ngay</button>
            </form>
        <?php endif ?>
        <a class="btn" href="/admin/flash-sale"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card" data-flash-windows="<?= e(json_encode($busyWindows ?? [], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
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
                <span class="field__hint">Muốn dừng đợt sớm thì sửa giờ kết thúc về thời điểm hiện tại<?= $isEdit && $sale['state'] === 'running' ? ' (hoặc bấm "Dừng ngay")' : '' ?>.<?= $isEdit && $sale['state'] === 'upcoming' ? ' Đợt chưa bắt đầu: muốn huỷ thì xoá đợt ở danh sách thay vì sửa giờ.' : '' ?></span>
            </div>
            <?php require BASE_PATH . '/app/Views/admin/partials/repeat_fields.php'; ?>
        </div>
    </div>

    <div class="card__body">
        <h3>Món tham gia</h3>
        <p class="field__hint">Giá flash phải nhỏ hơn giá bán thường của món. Một món không nằm trong hai đợt chồng giờ.
            Dòng hoàn toàn để trống sẽ được bỏ qua. Muốn bỏ món khỏi đợt, chọn lại "— Chọn món —" và xoá giá, số suất, giới hạn của dòng đó.</p>
        <p class="field__hint">Số suất là tổng số phần giá flash của từng món; để trống giới hạn mỗi khách nếu không giới hạn. Món đã có đơn giá flash không thể bỏ khỏi đợt, và số suất không được thấp hơn số đã giữ cộng đã dùng.</p>
        <p class="field__hint">Giới hạn mỗi khách tính trên mọi đơn chưa huỷ của khách trong đợt này (cả đơn đang chờ xử lý), không chỉ đơn đang đặt. Mỗi đợt tối đa <?= e($maxItems) ?> món.</p>
        <div class="alert alert--error" data-flash-overlap hidden role="alert"></div>
        <fieldset class="field" data-flash-method hidden>
            <legend>Chọn cách thêm món</legend>
            <label><input type="radio" name="flash_add_method" value="individual" checked> Chọn từng món</label>
            <label><input type="radio" name="flash_add_method" value="category"> Chọn theo danh mục</label>
            <span class="field__hint">Có thể chuyển qua lại giữa hai cách; các món đã thêm vẫn được giữ trong bảng.</span>
        </fieldset>
        <div data-flash-category-panel>
        <h4>Thêm nhanh theo danh mục</h4>
        <p class="field__hint">Chọn danh mục để tự thêm các món đang bán, rồi nhập giá hoặc mức giảm và số suất. Nút "Thêm món trong danh mục" thêm lại các món còn thiếu. Món thêm vào danh mục sau này không tự tham gia.</p>
        <div data-flash-category-rows><div data-flash-category-row>
        <div class="form-grid">
            <label class="field">Danh mục
                <select class="select" data-flash-category><option value="">— Chọn danh mục —</option>
                    <?php foreach ($byCategory as $categoryId => $category): ?>
                        <option value="<?= e($categoryId) ?>"><?= e($category['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label class="field">Cách tính giá
                <select class="select" data-flash-category-mode>
                    <option value="price">Giá cố định</option>
                    <option value="percent">Giảm theo phần trăm</option>
                </select>
            </label>
            <label class="field"><span data-flash-category-price-label>Giá flash mỗi món (₫)</span><input class="input" type="number" min="1" step="1" data-flash-category-price><span class="field__hint" data-flash-category-price-hint>Nhập cùng một giá flash cho mỗi món.</span><span class="field__hint" data-flash-category-conversion role="status"></span></label>
            <label class="field">Số suất mỗi món<input class="input" type="number" min="1" max="100000" step="1" data-flash-category-quantity></label>
        </div>
        <p class="form-actions"><button type="button" class="btn btn--sm" data-flash-category-apply>Thêm món trong danh mục</button>
            <button type="button" class="btn btn--sm" data-flash-category-remove>Xóa dòng danh mục</button></p>
        <p><label><input type="checkbox" data-flash-category-customize> Xem và tùy chỉnh món trong danh mục này</label></p>
        <p class="field__hint" data-flash-category-result role="status"></p>
        <div data-flash-category-preview hidden>
            <div class="table-wrap"><table class="table"><thead><tr><th>Món</th><th>Giá flash (₫)</th><th>Số suất</th><th>Giới hạn mỗi khách</th><th>Đã giữ / đã dùng / còn</th><th>Thao tác</th></tr></thead><tbody data-flash-category-items></tbody></table></div>
            <div data-flash-missing-controls hidden>
                <label>Món chưa tham gia <select class="select" data-flash-missing></select></label>
                <button type="button" class="btn btn--sm" data-flash-missing-add>Thêm món</button>
            </div>
        </div>
        </div></div>
        <p><button type="button" class="btn btn--sm" data-flash-category-row-add>Thêm danh mục</button></p>
        </div>
        <div data-flash-individual-panel>
        <h4>Danh sách món trong đợt</h4>
        <div class="table-wrap">
            <table class="table" data-flash-items data-max="<?= e($maxItems) ?>">
                <thead>
                <tr>
                    <th>Món <span class="req">*</span></th>
                    <th>Giá flash <span class="req">*</span></th>
                    <th>Số suất <span class="req">*</span></th>
                    <th>Giới hạn mỗi khách</th>
                    <th>Đã giữ / đã dùng / còn</th>
                    <th>Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $i => $row): ?>
                    <?php $used = $row['product_id'] !== '' ? ($taken[(int) $row['product_id']] ?? null) : null; ?>
                    <tr data-flash-row data-index="<?= e($i) ?>" data-taken="<?= e($used === null ? 0 : $used['held'] + $used['used']) ?>">
                        <td>
                            <select class="select" name="items[<?= e($i) ?>][product_id]" aria-label="Món ở dòng <?= e($i + 1) ?>">
                                <option value="">— Chọn món —</option>
                                <?php foreach ($byCategory as $categoryId => $category): ?>
                                    <optgroup label="<?= e($category['name']) ?>" data-category-id="<?= e($categoryId) ?>">
                                        <?php foreach ($category['products'] as $product): ?>
                                            <?php
                                            $other = $busy[(int) $product['id']] ?? null;
                                            $note  = '';
                                            if ($other !== null) {
                                                $note = strtotime($other['starts_at']) <= $now
                                                    ? ' (đang trong đợt ' . $other['sale_name'] . ' đến ' . $short($other['ends_at']) . ')'
                                                    : ' (có trong đợt ' . $other['sale_name'] . ' từ ' . $short($other['starts_at']) . ' đến ' . $short($other['ends_at']) . ')';
                                            }
                                            ?>
                                            <option value="<?= e($product['id']) ?>" data-price="<?= e((int) $product['price']) ?>" data-available="<?= $product['status'] === 'available' ? '1' : '0' ?>"<?= $row['product_id'] === (string) $product['id'] ? ' selected' : '' ?>>
                                                <?= e($product['name']) ?> · <?= e(money((int) $product['price'])) ?><?= $product['status'] !== 'available' ? ' (tạm hết)' : '' ?><?= e($note) ?>
                                            </option>
                                        <?php endforeach ?>
                                    </optgroup>
                                <?php endforeach ?>
                            </select>
                            <small class="field__hint" data-flash-preview hidden></small>
                            <small class="field__hint flash-overlap-status" data-flash-product-overlap="<?= e($row['product_id']) ?>" hidden></small>
                        </td>
                        <td>
                            <div class="input-group">
                                <input class="input input--num" type="number" name="items[<?= e($i) ?>][flash_price]" min="1" step="1"
                                       value="<?= e($row['flash_price']) ?>" aria-label="Giá flash ở dòng <?= e($i + 1) ?>">
                                <input class="input input--num" type="number" min="1" max="99" step="1" data-flash-rate hidden disabled
                                       aria-label="Phần trăm giảm ở dòng <?= e($i + 1) ?>">
                                <button class="input-group__addon" type="button" data-flash-price-mode aria-label="Đang nhập giá bằng đồng, bấm để chuyển sang phần trăm" title="Chuyển giữa giá tiền và phần trăm">₫</button>
                            </div>
                            <small class="field__hint" data-flash-percent hidden></small>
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
                            <?php if ($used !== null): ?>
                                <?= e($used['held']) ?> / <?= e($used['used']) ?> /
                                <strong><?= e(max(0, $used['quantity'] - $used['held'] - $used['used'])) ?></strong>
                                <br><small class="muted">còn = tổng suất đã lưu − giữ − dùng</small>
                            <?php else: ?><span class="muted">—</span><?php endif ?>
                        </td>
                        <td><button type="button" class="btn btn--sm" data-flash-remove>Xóa món</button></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <p>
            <button type="button" class="btn btn--sm" data-flash-add hidden><i class="fa-solid fa-plus"></i> Thêm dòng món</button>
            <span class="field__hint" data-flash-add-hint></span>
        </p>
        <noscript><p class="field__hint">Cần thêm nhiều món hơn số dòng trống: lưu đợt rồi mở lại để có thêm dòng.</p></noscript>
        </div>
    </div>

    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu đợt</button>
            <a class="btn" href="/admin/flash-sale">Huỷ</a>
        </div>
    </div>
</form>
<script src="<?= e(asset('/js/admin-flash.js')) ?>" defer></script>
