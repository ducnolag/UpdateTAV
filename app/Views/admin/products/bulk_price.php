<?php
/**
 * @var array<int, array{category: App\Models\Category, depth: int}> $tree
 * @var array<string, string> $modes
 * @var array<string, string> $directions
 * @var array<string, string> $roundings
 * @var array       $params   lựa chọn đang nhập: category_id, mode, direction, amount, rounding
 * @var array|null  $preview  kết quả AdminPriceService::preview() hoặc null nếu chưa xem trước
 * @var string|null $error    lỗi khi tính bảng xem trước
 */
?>
<div class="page-head">
    <div>
        <h2>Cập nhật giá hàng loạt</h2>
        <p>Chọn cách đổi giá, xem trước bảng giá mới rồi mới áp dụng. Giá riêng trên sàn không bị thay đổi.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/san-pham"><i class="fa-solid fa-arrow-left"></i> Về danh sách sản phẩm</a>
    </div>
</div>

<?php if ($error !== null): ?>
    <div class="alert alert--error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span><?= e($error) ?></span></div>
<?php endif ?>

<form class="card" method="get" action="/admin/san-pham/cap-nhat-gia">
    <div class="card__head"><h3>1. Chọn cách đổi giá</h3></div>
    <div class="card__body">
        <div class="form-grid form-grid--3">
            <div class="field">
                <label for="bulkCategory">Danh mục</label>
                <select class="select" id="bulkCategory" name="danh-muc">
                    <option value="">Tất cả danh mục</option>
                    <?php foreach ($tree as $node): ?>
                        <option value="<?= e($node['category']->id) ?>" <?= (string) $params['category_id'] === (string) $node['category']->id ? 'selected' : '' ?>>
                            <?= e(str_repeat('— ', $node['depth']) . $node['category']->name) ?> (<?= e($node['category']->productCount) ?> món)
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="bulkDirection">Tăng hay giảm</label>
                <select class="select" id="bulkDirection" name="huong">
                    <?php foreach ($directions as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $params['direction'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="bulkMode">Cách tính</label>
                <select class="select" id="bulkMode" name="cach-tinh">
                    <?php foreach ($modes as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= $params['mode'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field">
                <label for="bulkAmount">Mức thay đổi <span class="req">*</span></label>
                <input class="input input--num" type="number" id="bulkAmount" name="muc" min="1" step="1" required
                       value="<?= e($params['amount']) ?>">
                <span class="field__hint">Phần trăm: 1-100. Số tiền: tính bằng đồng, ví dụ 2000.</span>
            </div>
            <div class="field">
                <label for="bulkRounding">Làm tròn giá mới</label>
                <select class="select" id="bulkRounding" name="lam-tron">
                    <?php foreach ($roundings as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= (string) $params['rounding'] === (string) $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <input type="hidden" name="xem-truoc" value="1">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-eye"></i> Xem trước</button>
    </div>
</form>

<?php if ($preview !== null): ?>
    <div class="card">
        <div class="card__head">
            <div>
                <h3>2. Xem trước: <?= e($preview['changed']) ?> / <?= e(count($preview['rows'])) ?> món sẽ đổi giá</h3>
                <p>Chưa có gì được lưu. Kiểm tra bảng dưới rồi bấm "Áp dụng".</p>
            </div>
            <?php if ($preview['changed'] > 0): ?>
                <form method="post" action="/admin/san-pham/cap-nhat-gia"
                      data-confirm="Áp dụng giá mới cho <?= e($preview['changed']) ?> sản phẩm? Giá trên website sẽ đổi ngay."
                      data-confirm-label="Áp dụng">
                    <?= csrf_field() ?>
                    <input type="hidden" name="category_id" value="<?= e($preview['params']['category_id'] ?? '') ?>">
                    <input type="hidden" name="mode" value="<?= e($preview['params']['mode']) ?>">
                    <input type="hidden" name="direction" value="<?= e($preview['params']['direction']) ?>">
                    <input type="hidden" name="amount" value="<?= e($preview['params']['amount']) ?>">
                    <input type="hidden" name="rounding" value="<?= e($preview['params']['rounding']) ?>">
                    <input type="hidden" name="token" value="<?= e($preview['token']) ?>">
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-check"></i> Áp dụng giá mới</button>
                </form>
            <?php endif ?>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Tên món</th>
                    <th>Danh mục</th>
                    <th class="num">Giá hiện tại</th>
                    <th class="num">Giá mới</th>
                    <th class="num">Chênh lệch</th>
                    <th>Ghi chú</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($preview['rows'] as $row): ?>
                    <?php $diff = $row['new'] - $row['old']; ?>
                    <tr>
                        <td class="table__title"><?= e($row['name']) ?></td>
                        <td><?= e($row['category']) ?></td>
                        <td class="num"><?= e(money($row['old'])) ?></td>
                        <td class="num"><strong><?= e(money($row['new'])) ?></strong></td>
                        <td class="num">
                            <?php if ($diff > 0): ?>
                                <span class="price-up">+<?= e(money($diff)) ?></span>
                            <?php elseif ($diff < 0): ?>
                                <span class="price-down">-<?= e(money(-$diff)) ?></span>
                            <?php else: ?>
                                <span class="muted">Không đổi</span>
                            <?php endif ?>
                        </td>
                        <td class="muted">
                            <?php if ($row['old_price_old'] !== null && $row['new_price_old'] === null): ?>
                                Bỏ giá cũ <?= e(money($row['old_price_old'])) ?> (không còn cao hơn giá bán)
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif ?>
