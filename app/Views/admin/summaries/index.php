<?php
/**
 * @var int      $days        số ngày đang xem
 * @var int[]    $dayOptions
 * @var string[] $dates       'Y-m-d', mới nhất trước
 * @var App\Models\SalesChannel[] $channels  các sàn
 * @var array<string, array<int, array>> $cells   [ngày][id kênh] => state ('entered' | 'missing' | 'today' | 'none'), summary, net, diff,
 *                                               recorded {count, revenue}, compared (false: ngày chưa ghi đơn chi tiết nào, không so),
 *                                               order_diff, revenue_diff, mismatch (ô "lệch" với đơn đã ghi; chỉ khi compared)
 * @var array<int, array>     $totals  [id kênh] => order_count, gross, fee, other, net (cộng các ngày đang xem)
 * @var array|null $editing    tổng kết đã lưu của ô đang mở (null: nhập mới), kèm net, diff và phần so với đơn đã ghi
 * @var array[]  $recorded     các đơn của sàn đã ghi trong ngày của ô đang mở (id, code, external_code, via_api, status, total, created_at)
 * @var int      $maxOrders    số đơn tối đa của một dòng tổng kết (tham số)
 * @var int      $pickChannel  id sàn của ô vừa bấm (0: chưa chọn)
 * @var string   $pickDate     ngày của ô vừa bấm ('' : chưa chọn)
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$weekdays = ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'];
$dayLabel = function (string $date) use ($weekdays): string {
    $t = strtotime($date);
    return $weekdays[(int) date('w', $t)] . ' ' . date('d/m', $t);
};
$today   = date('Y-m-d');
$self    = '/admin/tong-ket-san' . ($days !== App\Services\Pos\AdminSummaryService::DEFAULT_DAYS ? '?ngay=' . $days : '');
$cellUrl = function (int $channelId, string $date) use ($days): string {
    return '/admin/tong-ket-san?' . http_build_query(['ngay' => $days, 'kenh' => $channelId, 'ngay-tk' => $date]) . '#nhap';
};

// Giá trị điền sẵn trong form: số vừa gõ (nếu form bị trả về) > số đã lưu của ô đang mở > trống
$formChannel = $val('channel_id', $editing['channel_id'] ?? ($pickChannel ?: ''));
$formDate    = $val('summary_date', $editing['summary_date'] ?? ($pickDate !== '' ? $pickDate : date('Y-m-d', strtotime('-1 day'))));
$activeCount = count(array_filter($channels, function ($c): bool { return $c->isActive; }));
// "+2", "-1", "0"; với tiền: "+200.000₫"
$signed = function (int $value, bool $asMoney = false): string {
    return ($value > 0 ? '+' : ($value < 0 ? '-' : '')) . ($asMoney ? money(abs($value)) : (string) abs($value));
};
$statusLabels = App\Models\Order::STATUS_LABELS;
// Sàn và ngày của ô đang mở (để hiện danh sách đơn đã ghi và đường dẫn ghi tay đơn còn thiếu)
$openChannel = null;
foreach ($channels as $channel) {
    if ($channel->id === $pickChannel) {
        $openChannel = $channel;
    }
}
?>
<div class="page-head">
    <div>
        <h2>Tổng kết sàn theo ngày</h2>
        <p>Cuối ngày lấy báo cáo trên ứng dụng của sàn và nhập một dòng cho mỗi sàn. Hệ thống tính tiền tiệm thực nhận và so với các đơn của sàn đã ghi trong ngày (đơn nhận tự động và đơn ghi tay).</p>
    </div>
    <form class="page-head__actions" method="get" action="/admin/tong-ket-san">
        <label class="check" for="summaryDays">Xem</label>
        <select class="select" id="summaryDays" name="ngay" data-auto-submit style="width:auto">
            <?php foreach ($dayOptions as $option): ?>
                <option value="<?= e($option) ?>" <?= $option === $days ? 'selected' : '' ?>><?= e($option) ?> ngày gần nhất</option>
            <?php endforeach ?>
        </select>
        <noscript><button type="submit" class="btn">Xem</button></noscript>
    </form>
</div>

<?php if (!$channels): ?>
    <div class="card"><div class="empty"><i class="fa-solid fa-store"></i><p>Chưa có kênh bán nào thuộc loại sàn.</p></div></div>
<?php else: ?>

<div class="card" id="nhap">
    <div class="card__head">
        <div>
            <h3><?= $editing !== null ? 'Sửa tổng kết đã nhập' : 'Nhập tổng kết' ?></h3>
            <p>Mỗi sàn mỗi ngày một dòng; nhập lại cùng sàn cùng ngày sẽ ghi đè số cũ. Sàn không có đơn trong ngày thì nhập 0 đơn, 0 doanh thu.</p>
            <?php if ($editing !== null && ($editing['created_by_name'] !== null || $editing['entered_at'] !== null)): ?>
                <p>Lần nhập gần nhất:
                    <?= e($editing['created_by_name'] ?? 'không rõ người nhập') ?><?php if ($editing['entered_at'] !== null): ?>,
                    lúc <?= e(date('H:i d/m/Y', strtotime($editing['entered_at']))) ?><?php endif ?>.
                </p>
            <?php endif ?>
        </div>
        <?php if ($editing !== null): ?><a class="btn btn--sm" href="<?= e($self) ?>#nhap">Nhập dòng khác</a><?php endif ?>
    </div>
    <form method="post" action="/admin/tong-ket-san" id="summaryForm">
        <?= csrf_field() ?>
        <input type="hidden" name="_back" value="<?= e($self) ?>">
        <input type="hidden" name="days" value="<?= e($days) ?>">
        <div class="card__body">
            <div class="form-grid form-grid--3">
                <div class="field">
                    <label for="summaryChannel">Sàn <span class="req">*</span></label>
                    <select class="select" id="summaryChannel" name="channel_id" required>
                        <option value="">Chọn sàn…</option>
                        <?php foreach ($channels as $channel): ?>
                            <option value="<?= e($channel->id) ?>" data-rate="<?= e($channel->commissionRate) ?>"
                                <?= $formChannel === (string) $channel->id ? 'selected' : '' ?>>
                                <?= e($channel->name) ?> (phí <?= e(rtrim(rtrim($channel->commissionRate, '0'), '.')) ?>%)<?= $channel->isActive ? '' : ' - đã tắt' ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="field">
                    <label for="summaryDate">Ngày <span class="req">*</span></label>
                    <input class="input" type="date" id="summaryDate" name="summary_date" required max="<?= e($today) ?>" value="<?= e($formDate) ?>">
                </div>
                <div class="field">
                    <label for="summaryCount">Số đơn <span class="req">*</span></label>
                    <input class="input input--num" type="number" id="summaryCount" name="order_count" min="0" max="<?= e($maxOrders) ?>" step="1" required
                           value="<?= e($val('order_count', $editing['order_count'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="summaryGross">Doanh thu bán hàng <span class="req">*</span></label>
                    <div class="input-group">
                        <input class="input input--num" type="number" id="summaryGross" name="gross_revenue" min="0" max="100000000" step="1" required
                               value="<?= e($val('gross_revenue', $editing['gross_revenue'] ?? '')) ?>">
                        <span class="input-group__addon">đ</span>
                    </div>
                    <span class="field__hint">Tổng tiền khách trả cho các đơn của sàn trong ngày.</span>
                </div>
                <div class="field">
                    <label for="summaryFee">Phí sàn</label>
                    <div class="input-group">
                        <input class="input input--num" type="number" id="summaryFee" name="channel_fee" min="0" max="100000000" step="1"
                               value="<?= e($val('channel_fee', $editing['channel_fee'] ?? '')) ?>">
                        <span class="input-group__addon">đ</span>
                    </div>
                    <span class="field__hint" id="summaryFeeHint">Để trống: tự tính theo % phí của sàn. Sửa được nếu sàn thu khác.</span>
                </div>
                <div class="field">
                    <label for="summaryOther">Khoản khấu trừ khác</label>
                    <div class="input-group">
                        <input class="input input--num" type="number" id="summaryOther" name="other_deduction" min="0" max="100000000" step="1"
                               value="<?= e($val('other_deduction', ($editing['other_deduction'] ?? 0) > 0 ? $editing['other_deduction'] : '')) ?>">
                        <span class="input-group__addon">đ</span>
                    </div>
                    <span class="field__hint">Khoản sàn trừ thêm ngoài phí sàn (nếu có). Để trống: 0.</span>
                </div>
                <div class="field">
                    <label for="summaryReceived">Sàn thực trả (đối soát)</label>
                    <div class="input-group">
                        <input class="input input--num" type="number" id="summaryReceived" name="received_amount" min="0" max="100000000" step="1"
                               value="<?= e($val('received_amount', $editing['received_amount'] ?? '')) ?>">
                        <span class="input-group__addon">đ</span>
                    </div>
                    <span class="field__hint" id="summaryNetHint">Nhập sau, khi sàn đã chuyển tiền. Để trống: chưa đối soát.</span>
                </div>
                <div class="field field--full">
                    <label for="summaryNote">Ghi chú</label>
                    <input class="input" type="text" id="summaryNote" name="note" maxlength="255" value="<?= e($val('note', $editing['note'] ?? '')) ?>">
                </div>
            </div>
        </div>
        <div class="card__foot">
            <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> <?= $editing !== null ? 'Lưu thay đổi' : 'Lưu tổng kết' ?></button>
            <?php if ($editing !== null): ?>
                <button type="submit" class="btn btn--danger" form="summaryDelete"><i class="fa-solid fa-trash"></i> Xoá tổng kết này</button>
            <?php endif ?>
        </div>
    </form>
    <?php if ($editing !== null): ?>
        <form method="post" action="/admin/tong-ket-san/<?= e($editing['id']) ?>/xoa" id="summaryDelete"
              data-confirm="Xoá tổng kết ngày <?= e(date('d/m/Y', strtotime($editing['summary_date']))) ?>? Ngày này sẽ trở lại trạng thái chưa nhập."
              data-confirm-label="Xoá">
            <?= csrf_field() ?>
            <input type="hidden" name="_back" value="<?= e($self) ?>">
        </form>
    <?php endif ?>
</div>

<?php if ($openChannel !== null && $pickDate !== ''): ?>
    <!-- Đối chiếu với đơn đã ghi (UC-3.2 bước 8): đơn nhận tự động (UC-3.3) và đơn ghi tay (UC-3.1) của sàn trong ngày -->
    <div class="card" id="don-da-ghi">
        <div class="card__head">
            <div>
                <h3>Đơn <?= e($openChannel->name) ?> đã ghi ngày <?= e(date('d/m/Y', strtotime($pickDate))) ?></h3>
                <?php if ($editing !== null): ?>
                    <p>
                        Tổng kết nhập <?= e($editing['order_count']) ?> đơn, <?= e(money($editing['gross_revenue'])) ?>;
                        hệ thống đã ghi <?= e($editing['recorded']['count']) ?> đơn, <?= e(money($editing['recorded']['revenue'])) ?> (không tính đơn đã huỷ).
                        <?php if (!$editing['compared']): // ngày chưa ghi đơn chi tiết nào: không so, không coi là lệch ?>
                            <span class="muted">Chưa ghi đơn chi tiết nên không so với số tổng kết.</span>
                        <?php elseif ($editing['mismatch']): ?>
                            <strong class="summary-cell__mismatch">Lệch <?= e($signed($editing['order_diff'])) ?> đơn, <?= e($signed($editing['revenue_diff'], true)) ?>.</strong>
                        <?php else: ?>
                            <span class="summary-cell__ok"><i class="fa-solid fa-check"></i> Khớp.</span>
                        <?php endif ?>
                    </p>
                <?php else: ?>
                    <p>Chưa nhập tổng kết cho ô này. Danh sách dưới đây là các đơn hệ thống đã ghi.</p>
                <?php endif ?>
            </div>
            <a class="btn btn--sm" href="/admin/ban-hang"><i class="fa-solid fa-pen"></i> Ghi tay đơn còn thiếu</a>
        </div>
        <?php if ($editing !== null && $editing['mismatch']): ?>
            <div class="card__body">
                <div class="alert alert--warn" style="margin:0">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Số tổng kết lệch với đơn đã ghi: có thể sót đơn ghi tay hoặc nhập nhầm số. Nhập nhầm thì sửa lại số ở form trên; thiếu đơn thì ghi tay ở màn Bán hàng (chọn kênh <?= e($openChannel->name) ?>, kèm mã đơn sàn). Đây chỉ là cảnh báo, tổng kết vẫn được lưu.</span>
                </div>
            </div>
        <?php endif ?>
        <?php if (!$recorded): ?>
            <div class="empty"><i class="fa-solid fa-receipt"></i><p>Ngày này hệ thống chưa ghi đơn nào của <?= e($openChannel->name) ?>.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr><th>Giờ</th><th>Mã đơn</th><th>Mã đơn sàn</th><th>Nguồn</th><th>Trạng thái</th><th class="num">Tổng tiền</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recorded as $row): ?>
                        <tr>
                            <td class="nowrap"><?= e(date('H:i', strtotime($row['created_at']))) ?></td>
                            <td><a class="table__title" href="/admin/don-hang/<?= e($row['id']) ?>"><?= e($row['code']) ?></a></td>
                            <td><?= e($row['external_code'] ?? '—') ?></td>
                            <td><?= $row['via_api'] ? 'Nhận tự động' : 'Ghi tay' ?></td>
                            <td>
                                <?= e($statusLabels[$row['status']] ?? $row['status']) ?>
                                <?php if ($row['status'] === 'cancelled'): ?><small>(không tính)</small><?php endif ?>
                            </td>
                            <td class="num"><?= e(money($row['total'])) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
<?php endif ?>

<div class="card">
    <div class="card__head">
        <div>
            <h3><?= e($days) ?> ngày gần nhất</h3>
            <p>Bấm vào một ô để nhập hoặc sửa. "Thiếu" chỉ tính cho sàn đang bật và các ngày từ khi tiệm có dữ liệu bán hàng.</p>
        </div>
        <div class="legend">
            <span><i class="dot dot--green"></i> Đã nhập</span>
            <span><i class="dot dot--red"></i> Thiếu</span>
            <span><i class="dot dot--amber"></i> Lệch đối soát</span>
            <span><i class="dot dot--blue"></i> Lệch với đơn đã ghi</span>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table summary-grid">
            <thead>
            <tr>
                <th>Ngày</th>
                <?php foreach ($channels as $channel): ?>
                    <th><?= e($channel->name) ?><?php if (!$channel->isActive): ?> <span class="badge">Đã tắt</span><?php endif ?></th>
                <?php endforeach ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($dates as $date): ?>
                <tr>
                    <th scope="row" class="nowrap"><?= e($dayLabel($date)) ?><?= $date === $today ? ' <small>(hôm nay)</small>' : '' ?></th>
                    <?php foreach ($channels as $channel): ?>
                        <?php $cell = $cells[$date][$channel->id]; ?>
                        <td>
                            <?php if ($cell['state'] === 'entered'): ?>
                                <?php $s = $cell['summary']; ?>
                                <a class="summary-cell is-entered<?= $cell['diff'] !== null && $cell['diff'] !== 0 ? ' is-diff' : '' ?><?= $cell['mismatch'] ? ' is-mismatch' : '' ?>" href="<?= e($cellUrl($channel->id, $date)) ?>">
                                    <strong><?= e(money($s['gross_revenue'])) ?></strong>
                                    <span><?= e($s['order_count']) ?> đơn · phí <?= e(money($s['channel_fee'])) ?><?= $s['other_deduction'] > 0 ? ' · trừ khác ' . e(money($s['other_deduction'])) : '' ?></span>
                                    <span>Tiệm nhận <?= e(money($cell['net'])) ?></span>
                                    <?php if ($cell['mismatch']): ?>
                                        <span class="summary-cell__mismatch">
                                            <i class="fa-solid fa-not-equal"></i> Lệch: đã ghi <?= e($cell['recorded']['count']) ?> đơn, <?= e(money($cell['recorded']['revenue'])) ?>
                                        </span>
                                    <?php elseif (!$cell['compared']): ?>
                                        <span class="muted">Chưa ghi đơn chi tiết</span>
                                    <?php endif ?>
                                    <?php if ($cell['diff'] === null): ?>
                                        <span class="muted">Chưa đối soát</span>
                                    <?php elseif ($cell['diff'] === 0): ?>
                                        <span class="summary-cell__ok"><i class="fa-solid fa-check"></i> Sàn trả đủ</span>
                                    <?php else: ?>
                                        <span class="summary-cell__diff">
                                            Sàn trả <?= e(money($s['received_amount'])) ?>:
                                            <?= $cell['diff'] > 0 ? 'thừa' : 'thiếu' ?> <?= e(money(abs($cell['diff']))) ?>
                                        </span>
                                    <?php endif ?>
                                </a>
                            <?php elseif ($cell['state'] === 'missing'): ?>
                                <a class="summary-cell is-missing" href="<?= e($cellUrl($channel->id, $date)) ?>">
                                    <strong><i class="fa-solid fa-triangle-exclamation"></i> Thiếu</strong>
                                    <span>Bấm để nhập</span>
                                </a>
                            <?php elseif ($cell['state'] === 'today'): ?>
                                <a class="summary-cell" href="<?= e($cellUrl($channel->id, $date)) ?>"><span>Nhập cuối ngày</span></a>
                            <?php else: ?>
                                <a class="summary-cell is-none" href="<?= e($cellUrl($channel->id, $date)) ?>" title="Không bắt buộc - bấm nếu muốn nhập">—</a>
                            <?php endif ?>
                        </td>
                    <?php endforeach ?>
                </tr>
            <?php endforeach ?>
            </tbody>
            <?php if ($totals): ?>
                <tfoot>
                <tr>
                    <th scope="row">Cộng</th>
                    <?php foreach ($channels as $channel): ?>
                        <?php $t = $totals[$channel->id] ?? null; ?>
                        <td>
                            <?php if ($t !== null): ?>
                                <strong><?= e(money($t['gross'])) ?></strong><br>
                                <small><?= e($t['order_count']) ?> đơn · phí <?= e(money($t['fee'])) ?><?= $t['other'] > 0 ? ' · trừ khác ' . e(money($t['other'])) : '' ?> · nhận <?= e(money($t['net'])) ?></small>
                            <?php else: ?>
                                <span class="muted">—</span>
                            <?php endif ?>
                        </td>
                    <?php endforeach ?>
                </tr>
                </tfoot>
            <?php endif ?>
        </table>
    </div>
</div>

<?php if ($activeCount === 0): ?>
    <div class="alert alert--info"><i class="fa-solid fa-circle-info"></i><span>Mọi sàn đang tắt nên hệ thống không nhắc nhập tổng kết.</span></div>
<?php endif ?>
<?php endif ?>
