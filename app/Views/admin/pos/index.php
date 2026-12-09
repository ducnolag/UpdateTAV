<?php
/**
 * Bán tại quầy (UC-3.1). Trình duyệt chỉ gửi id món, id lựa chọn, số lượng và ghi chú (ô ẩn items_json);
 * giá hiển thị ở đây chỉ để nhân viên xem, máy chủ tính lại theo giá niêm yết sau mỗi thay đổi và khi lưu (D-28).
 * Các tab đơn đang soạn nằm ở trình duyệt (admin-pos.js, localStorage theo nhân viên): lưu xong một tab thì các tab khác giữ nguyên.
 *
 * @var App\Models\SalesChannel[]      $channels   kênh được ghi đơn (tại quầy + các sàn đang bật)
 * @var array[]                        $menu       id, name, price, image, available, category, groups
 * @var array<int, array<int, int>>    $prices     [id kênh => [id món => giá riêng]]
 * @var int[]                          $connected  id các sàn đang kết nối API (đơn tự về, chỉ ghi tay đơn còn thiếu)
 * @var array                          $limits     lines, quantity, total, tabs (tham số, D-27)
 * @var string                         $pointsRule câu mô tả cách tính điểm đơn tại quầy đang cấu hình
 * @var App\Models\Order|null          $created    đơn vừa tạo xong (để mời in hoá đơn)
 * @var string                         $savedTab   id tab vừa lưu xong (admin-pos.js đóng tab này)
 * @var int                            $staffId    nhân viên đang đăng nhập (khoá lưu tab ở trình duyệt)
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$channelData = [];
foreach ($channels as $channel) {
    $channelData[] = [
        'id'        => $channel->id,
        'name'      => $channel->name,
        'platform'  => $channel->isPlatform(),
        'rate'      => (float) $channel->commissionRate,
        'connected' => in_array($channel->id, $connected, true),
    ];
}
$categories = array_values(array_unique(array_column($menu, 'category')));
$json = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

// Lần lưu trước bị lỗi: gửi lại dữ liệu form để dựng lại đơn khi trình duyệt không lưu được tab
$retry = null;
if ($submitted) {
    $retry = [
        'tabId'        => old('tab_id'),
        'channelId'    => old('channel_id'),
        'externalCode' => old('external_code'),
        'items'        => old('items_json'),
        'name'         => old('customer_name'),
        'phone'        => old('customer_phone'),
        'note'         => old('note'),
    ];
}
?>
<?php if ($created !== null): ?>
    <div class="card pos-done">
        <div class="card__body">
            <div>
                <strong>Đơn <?= e($created->code) ?></strong> · <?= e($created->channelName) ?> · <?= e(money($created->total)) ?>
                <?php if ($created->channelFee > 0): ?><span class="muted">(phí sàn <?= e(money($created->channelFee)) ?>)</span><?php endif ?>
                <?php if ($created->pointsEarned > 0): ?><span class="muted">· đã cộng <?= e($created->pointsEarned) ?> điểm cho khách</span><?php endif ?>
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
<!-- Các tab đơn đang soạn (Đơn 1, Bàn 3...): mỗi tab một giỏ riêng -->
<div class="pos-tabs" id="posTabs" role="tablist" aria-label="Các đơn đang soạn"></div>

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
        <input type="hidden" name="items_json" id="posItems" value="">
        <input type="hidden" name="tab_id" id="posTabId" value="">
        <input type="hidden" name="customer_user_id" id="posCustomerId" value="">

        <div class="card__head pos__head">
            <input class="input input--sm pos__tabname" type="text" id="posTabName" maxlength="30" aria-label="Tên tab đơn (ví dụ: Bàn 3)" placeholder="Tên đơn, ví dụ: Bàn 3">
            <button type="button" class="btn btn--sm" id="posClear">Xoá hết món</button>
        </div>
        <div class="card__body">
            <div class="field">
                <label for="posChannel">Kênh bán</label>
                <select class="select" id="posChannel" name="channel_id">
                    <?php foreach ($channels as $channel): ?>
                        <option value="<?= e($channel->id) ?>">
                            <?= e($channel->name) ?><?= $channel->isPlatform() ? ' (ghi tay đơn sàn)' : '' ?>
                        </option>
                    <?php endforeach ?>
                </select>
                <span class="field__hint" id="posChannelHint"></span>
            </div>
            <div class="field" id="posExternalField" hidden>
                <label for="posExternal">Mã đơn trên sàn <span class="req">*</span></label>
                <input class="input" type="text" id="posExternal" name="external_code" maxlength="50" placeholder="Chép đúng mã đơn trên ứng dụng của sàn">
                <span class="field__hint">Bắt buộc với đơn sàn ghi tay, để không ghi trùng và để đối chiếu với tổng kết sàn.</span>
            </div>

            <!-- Gắn tài khoản khách để tích điểm: chỉ với kênh Tại quầy (D-28, D-52) -->
            <div class="pos-customer" id="posCustomer">
                <div class="field">
                    <label for="posPhone">Số điện thoại khách <small class="muted">(không bắt buộc)</small></label>
                    <div class="pos-customer__find">
                        <input class="input" type="tel" id="posPhone" name="customer_phone" maxlength="10" inputmode="numeric" placeholder="Khách lẻ thì bỏ trống">
                        <button type="button" class="btn" id="posFind"><i class="fa-solid fa-magnifying-glass"></i> Tìm tài khoản</button>
                    </div>
                </div>
                <div class="pos-customer__result" id="posFound" aria-live="polite" hidden></div>
                <div class="pos-customer__attached" id="posAttached" hidden></div>
                <p class="field__hint" id="posCustomerHint">
                    Tài khoản gắn ở quầy chỉ để tích điểm: <?= e($pointsRule) ?>
                    Khách muốn dùng ưu đãi hạng, mã giảm giá hoặc đổi điểm lấy quà: mời khách quét mã QR ở quầy và tự đặt trên website với hình thức "Tại quán (lấy tại quầy)".
                    Khách chưa có tài khoản: bán như khách lẻ, gợi ý khách đăng ký để tích điểm lần sau.
                </p>
            </div>

            <div class="pos__lines" id="posLines" aria-live="polite"></div>
            <p class="pos__empty muted" id="posEmpty">Chưa có món nào. Bấm vào món bên cạnh để thêm.</p>
            <p class="pos__error" id="posError" role="alert" hidden></p>

            <div class="form-grid pos__customer">
                <div class="field field--full">
                    <label for="posName">Tên khách</label>
                    <input class="input" type="text" id="posName" name="customer_name" maxlength="100" placeholder="Khách lẻ">
                </div>
                <div class="field field--full">
                    <label for="posNote">Ghi chú đơn</label>
                    <input class="input" type="text" id="posNote" name="note" maxlength="500">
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
                <i class="fa-solid fa-check"></i> <span id="posSubmitLabel">Lưu đơn</span>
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

<script type="application/json" id="posData"><?= json_encode([
    'menu'     => $menu,
    'prices'   => $prices,
    'channels' => $channelData,
    'limits'   => $limits,
    'staffId'  => $staffId,
    'savedTab' => $savedTab,
    'retry'    => $retry,
], $json) ?></script>
<script src="/js/admin-pos.js" defer></script>
<?php endif ?>
