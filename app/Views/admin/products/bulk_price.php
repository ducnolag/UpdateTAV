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

<form class="card" id="bulkPriceForm" method="get" action="/admin/san-pham/cap-nhat-gia">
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
                <span class="field__hint">Chọn một danh mục chỉ đổi giá món thuộc trực tiếp danh mục đó, không gồm danh mục con. Có tính cả món đang ẩn hoặc tạm hết.</span>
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
                <span class="field__hint">Làm tròn đến mức gần nhất sau khi tăng hoặc giảm; có thể làm giá thực tế thay đổi khác mức đã nhập.</span>
            </div>
        </div>
    </div>
    <div class="card__foot">
        <input type="hidden" name="xem-truoc" value="1">
        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-eye"></i> Xem trước</button>
    </div>
</form>

<?php if ($preview !== null): ?>
    <?php
    $scope = 'tất cả danh mục';
    foreach ($tree as $node) {
        if ((string) $node['category']->id === (string) ($preview['params']['category_id'] ?? '')) {
            $scope = 'danh mục ' . $node['category']->name . ' (không gồm danh mục con)';
            break;
        }
    }
    $change = ($preview['params']['direction'] === 'up' ? 'Tăng ' : 'Giảm ')
        . ($preview['params']['mode'] === 'percent' ? $preview['params']['amount'] . '%' : money($preview['params']['amount']));
    $roundingLabel = $roundings[(string) $preview['params']['rounding']] ?? '';
    ?>
    <?php
    $total     = count($preview['rows']);
    $invalid   = (int) $preview['invalid'];
    $canApply  = $preview['changed'] > 0 && $invalid === 0;
    $summary   = $preview['changed'] . ' / ' . $total . ' món sẽ đổi giá';
    if ($preview['droppedPriceOld'] > 0) {
        $summary .= ' · ' . $preview['droppedPriceOld'] . ' món bỏ giá cũ gạch ngang';
    }
    if ($invalid > 0) {
        $summary .= ' · ' . $invalid . ' món ra giá không hợp lệ';
    }
    ?>
    <?php if ($invalid > 0): ?>
        <div class="alert alert--error" role="alert"><i class="fa-solid fa-circle-exclamation"></i>
            <span><strong>Không thể áp dụng:</strong> <?= e($invalid) ?> sản phẩm sẽ có giá nhỏ hơn hoặc bằng 0 (hoặc vượt mức cho phép), xem các dòng tô đỏ bên dưới.
                Hãy giảm mức thay đổi, đổi sang tính theo % hoặc chọn danh mục khác rồi bấm "Xem trước" lại.</span></div>
    <?php endif ?>
    <div class="card">
        <div class="card__head">
            <div>
                <h3>2. Xem trước: <?= e($summary) ?></h3>
                <p><strong><?= e($change) ?></strong> · <?= e($scope) ?> · <?= e($roundingLabel) ?>.</p>
                <p>Chưa có gì được lưu. Giá website đổi ngay sau khi áp dụng; giá trên sàn và đơn đã đặt không đổi.</p>
                <?php if ($canApply): ?>
                    <p class="muted" id="bulkPriceSelected" role="status">Đã chọn <?= e($preview['changed']) ?> / <?= e($preview['changed']) ?> món sẽ đổi giá. Bỏ tích ở cột đầu để giữ nguyên giá món đó.</p>
                <?php endif ?>
                <p id="bulkPriceChanged" role="status" hidden>Đã thay đổi lựa chọn. Bảng bên dưới vẫn là kết quả cũ; bấm "Xem trước" lại trước khi áp dụng.</p>
                <?php if ($preview['changed'] === 0 && $invalid === 0): ?><p>Không có giá nào thay đổi với lựa chọn này. Bạn có thể thử mức khác hoặc thay cách làm tròn.</p><?php endif ?>
            </div>
            <?php if ($preview['changed'] > 0): ?>
                <?php $confirmTail = ' món thuộc ' . $scope . '? Giá website đổi ngay; giá trên sàn và đơn đã đặt không đổi.'; ?>
                <form method="post" action="/admin/san-pham/cap-nhat-gia"
                      id="bulkPriceApply" data-confirm="<?= e($change) ?> cho <?= e($preview['changed']) ?><?= e($confirmTail) ?>"
                      data-confirm-head="<?= e($change) ?> cho " data-confirm-tail="<?= e($confirmTail) ?>"
                      data-blocked="<?= $canApply ? '0' : '1' ?>" data-confirm-label="Áp dụng">
                    <?= csrf_field() ?>
                    <input type="hidden" name="category_id" value="<?= e($preview['params']['category_id'] ?? '') ?>">
                    <input type="hidden" name="mode" value="<?= e($preview['params']['mode']) ?>">
                    <input type="hidden" name="direction" value="<?= e($preview['params']['direction']) ?>">
                    <input type="hidden" name="amount" value="<?= e($preview['params']['amount']) ?>">
                    <input type="hidden" name="rounding" value="<?= e($preview['params']['rounding']) ?>">
                    <input type="hidden" name="token" value="<?= e($preview['token']) ?>">
                    <button type="submit" class="btn btn--primary" <?= $canApply ? '' : 'disabled' ?>
                            <?= $canApply ? '' : 'title="Có món ra giá không hợp lệ nên không áp dụng được."' ?>><i class="fa-solid fa-check"></i> Áp dụng giá mới</button>
                </form>
            <?php endif ?>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th style="width:36px">
                        <?php if ($canApply): ?>
                            <input type="checkbox" id="bulkPickAll" checked aria-label="Chọn hoặc bỏ chọn tất cả món sẽ đổi giá" title="Chọn / bỏ chọn tất cả">
                        <?php endif ?>
                    </th>
                    <th>Mã món</th>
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
                    <tr class="<?= $row['error'] !== null ? 'is-negative' : '' ?>">
                        <td>
                            <?php if ($canApply && $row['changed']): ?>
                                <input type="checkbox" name="pick[]" value="<?= e($row['pick']) ?>" form="bulkPriceApply" checked data-bulk-pick
                                       aria-label="Đổi giá món <?= e($row['name']) ?>">
                            <?php endif ?>
                        </td>
                        <td class="nowrap"><?= $row['sku'] !== null ? '<code>' . e($row['sku']) . '</code>' : '—' ?></td>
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
                        <td class="<?= $row['error'] !== null ? '' : 'muted' ?>">
                            <?php if ($row['error'] !== null): ?>
                                <span class="badge badge--red">Lỗi</span> <?= e($row['error']) ?>
                            <?php elseif ($row['old_price_old'] !== null && $row['new_price_old'] === null): ?>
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
<script src="<?= e(asset('/js/admin-bulk-price.js')) ?>" defer></script>
