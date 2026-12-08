<?php
/**
 * @var int      $days        số ngày đang xem
 * @var int[]    $dayOptions
 * @var string[] $dates       'Y-m-d', mới nhất trước
 * @var App\Models\SalesChannel[] $channels  các sàn
 * @var array<string, array<int, array>> $cells   [ngày][id kênh] => state ('entered' | 'missing' | 'today' | 'none'), summary, net, diff
 * @var array<int, array>     $totals  [id kênh] => order_count, gross, fee, net (cộng các ngày đang xem)
 * @var array|null $editing    tổng kết đã lưu của ô đang mở (null: nhập mới)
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
?>
<div class="page-head">
    <div>
        <h2>Tổng kết sàn theo ngày</h2>
        <p>Các sàn không cho lấy đơn tự động, nên cuối ngày nhập một dòng cho mỗi sàn: số đơn và doanh thu trước phí.</p>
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
            <p>Mỗi sàn mỗi ngày một dòng; nhập lại cùng sàn cùng ngày sẽ ghi đè số cũ.</p>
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
                    <input class="input input--num" type="number" id="summaryCount" name="order_count" min="0" max="10000" step="1" required
                           value="<?= e($val('order_count', $editing['order_count'] ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="summaryGross">Doanh thu trước phí <span class="req">*</span></label>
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
                                <a class="summary-cell is-entered<?= $cell['diff'] !== null && $cell['diff'] !== 0 ? ' is-diff' : '' ?>" href="<?= e($cellUrl($channel->id, $date)) ?>">
                                    <strong><?= e(money($s['gross_revenue'])) ?></strong>
                                    <span><?= e($s['order_count']) ?> đơn · phí <?= e(money($s['channel_fee'])) ?></span>
                                    <span>Tiệm nhận <?= e(money($cell['net'])) ?></span>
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
                                <small><?= e($t['order_count']) ?> đơn · phí <?= e(money($t['fee'])) ?> · nhận <?= e(money($t['net'])) ?></small>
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
