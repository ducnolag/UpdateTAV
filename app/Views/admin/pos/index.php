<?php
/**
 * Bán tại quầy. Trình duyệt chỉ gửi id món, id lựa chọn, số lượng và ghi chú (ô ẩn items_json);
 * giá hiển thị ở đây chỉ để nhân viên xem, máy chủ tính lại toàn bộ từ CSDL khi lưu (admin-pos.js vẽ giao diện).
 *
 * @var App\Models\SalesChannel[]      $channels  kênh được ghi đơn (tại quầy + các sàn đang bật)
 * @var array[]                        $menu      id, name, price, image, available, category, groups
 * @var array<int, array<int, int>>    $prices    [id kênh => [id món => giá riêng]]
 * @var App\Models\Order|null          $created   đơn vừa tạo xong (để mời in hoá đơn)
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$channelData = [];
foreach ($channels as $channel) {
    $channelData[] = [
        'id'       => $channel->id,
        'name'     => $channel->name,
        'platform' => $channel->isPlatform(),
        'rate'     => (float) $channel->commissionRate,
    ];
}
$categories = array_values(array_unique(array_column($menu, 'category')));
$json = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$selectedChannel = $val('channel_id', $channels ? (string) $channels[0]->id : '');
?>
<?php if ($created !== null): ?>
    <div class="card pos-done">
        <div class="card__body">
            <div>
                <strong>Đơn <?= e($created->code) ?></strong> · <?= e($created->channelName) ?> · <?= e(money($created->total)) ?>
                <?php if ($created->channelFee > 0): ?><span class="muted">(phí sàn <?= e(money($created->channelFee)) ?>)</span><?php endif ?>
            </div>
            <div class="pos-done__actions">
                <a class="btn btn--primary" href="/admin/don-hang/<?= e($created->id) ?>/in" target="_blank" rel="noopener">
                    <i class="fa-solid fa-print"></i> In hoá đơn
                </a>
                <a class="btn" href="/admin/don-hang/<?= e($created->id) ?>">Xem đơn</a>
            </div>
        </div>
    </div>
<?php endif ?>

<?php if (!$channels): ?>
    <div class="alert alert--warn">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>Kênh "Tại quầy" và các sàn đều đang tắt nên chưa tạo đơn được. Chủ tiệm bật lại trong Cấu hình &gt; Kênh bán.</span>
    </div>
<?php elseif (!$menu): ?>
    <div class="card"><div class="empty"><i class="fa-solid fa-bowl-food"></i><p>Chưa có món nào đang bán.</p></div></div>
<?php else: ?>
<div class="pos" id="pos">
    <section class="pos__menu" aria-label="Chọn món">
        <div class="pos__search">
            <input class="input" type="search" id="posSearch" placeholder="Tìm món theo tên…" autocomplete="off" aria-label="Tìm món">
            <select class="select" id="posCategory" aria-label="Danh mục">
                <option value="">Tất cả danh mục</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category) ?>"><?= e($category) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="pos__grid" id="posGrid"></div>
        <p class="pos__empty muted" id="posNoMatch" hidden>Không có món nào khớp.</p>
    </section>

    <form class="pos__cart card" id="posForm" method="post" action="/admin/ban-hang" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="items_json" id="posItems" value="<?= e($val('items_json')) ?>">

        <div class="card__head">
            <h3>Đơn đang tạo</h3>
            <button type="button" class="btn btn--sm" id="posClear">Xoá hết</button>
        </div>
        <div class="card__body">
            <div class="field">
                <label for="posChannel">Kênh bán</label>
                <select class="select" id="posChannel" name="channel_id">
                    <?php foreach ($channels as $channel): ?>
                        <option value="<?= e($channel->id) ?>" <?= $selectedChannel === (string) $channel->id ? 'selected' : '' ?>>
                            <?= e($channel->name) ?><?= $channel->isPlatform() ? ' (ghi đơn sàn)' : '' ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="field" id="posExternalField" hidden>
                <label for="posExternal">Mã đơn trên sàn</label>
                <input class="input" type="text" id="posExternal" name="external_code" maxlength="50" value="<?= e($val('external_code')) ?>"
                       placeholder="Không bắt buộc">
            </div>

            <div class="pos__lines" id="posLines" aria-live="polite"></div>
            <p class="pos__empty muted" id="posEmpty">Chưa có món nào. Bấm vào món bên cạnh để thêm.</p>

            <!-- Chỉ với kênh Tại quầy: khuyến mãi tự động + mã giảm giá, máy chủ tính bằng PricingService (/admin/ban-hang/tinh-tien) -->
            <div class="pos__promo" id="posPromo">
                <div class="field">
                    <label for="posCoupon">Mã giảm giá</label>
                    <div class="input-group">
                        <input class="input" type="text" id="posCoupon" name="coupon_code" maxlength="30" autocomplete="off"
                               value="<?= e($val('coupon_code')) ?>" placeholder="Không bắt buộc" style="text-transform:uppercase">
                        <button type="button" class="btn" id="posCouponApply">Áp dụng</button>
                    </div>
                    <span class="field__hint" id="posCouponError" role="alert" hidden></span>
                </div>
                <dl class="money-list pos__discounts" id="posDiscounts" hidden></dl>
            </div>

            <div class="form-grid pos__customer">
                <div class="field">
                    <label for="posName">Tên khách</label>
                    <input class="input" type="text" id="posName" name="customer_name" maxlength="100" value="<?= e($val('customer_name')) ?>" placeholder="Khách lẻ">
                </div>
                <div class="field">
                    <label for="posPhone">Điện thoại</label>
                    <input class="input" type="tel" id="posPhone" name="customer_phone" maxlength="10" inputmode="numeric" value="<?= e($val('customer_phone')) ?>">
                </div>
                <div class="field field--full">
                    <label for="posNote">Ghi chú đơn</label>
                    <input class="input" type="text" id="posNote" name="note" maxlength="500" value="<?= e($val('note')) ?>">
                </div>
            </div>
        </div>
        <div class="card__foot pos__foot">
            <div class="pos__total">
                <span>Tổng cộng <small id="posCount"></small></span>
                <strong id="posTotal">0₫</strong>
                <small class="muted" id="posFee" hidden></small>
            </div>
            <button type="submit" class="btn btn--primary pos__submit" id="posSubmit" disabled>
                <i class="fa-solid fa-check"></i> <span id="posSubmitLabel">Thu tiền mặt và lưu đơn</span>
            </button>
        </div>
    </form>
</div>

<!-- Hộp chọn lựa chọn của món (độ cay, size...) -->
<dialog class="confirm pos-dialog" id="posDialog">
    <form method="dialog" id="posDialogForm">
        <div class="confirm__body">
            <h3 id="posDialogTitle"></h3>
            <div id="posDialogGroups"></div>
            <div class="field">
                <label for="posDialogNote">Ghi chú cho món</label>
                <input class="input" type="text" id="posDialogNote" maxlength="255" placeholder="Ví dụ: không hành">
            </div>
            <p class="pos-dialog__error" id="posDialogError" role="alert" hidden></p>
        </div>
        <div class="confirm__actions">
            <button type="button" class="btn" id="posDialogCancel">Huỷ</button>
            <button type="submit" class="btn btn--primary" id="posDialogOk">Thêm vào đơn</button>
        </div>
    </form>
</dialog>

<script type="application/json" id="posData"><?= json_encode(['menu' => $menu, 'prices' => $prices, 'channels' => $channelData], $json) ?></script>
<script src="/js/admin-pos.js" defer></script>
<?php endif ?>
