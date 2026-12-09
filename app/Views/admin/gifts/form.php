<?php
use App\Models\Coupon;
use App\Services\Support\CouponGiftService;

/**
 * "Tặng mã" / "Nâng cấp mã" cho một khách (UC-4.8).
 *
 * @var array      $customer        id, full_name, email, phone
 * @var Coupon[]   $templates       mẫu mã tặng: các mã đang chạy
 * @var array[]    $wallet          mã khách đang có, còn dùng được: id (dòng ví), source, is_personal, note, coupon
 * @var array[]    $history         lịch sử tặng / nâng cấp của khách
 * @var App\Models\OrderReview|null $review  đánh giá đang xử lý (khi mở từ đánh giá)
 * @var bool       $pendingMode     quà sẽ được giữ "Chờ đánh giá lại"
 * @var bool       $giftedRecently  khách đã nhận mã tặng trong khoảng giới hạn
 * @var array{value: int, perMonth: int, used: int} $staffLimit
 * @var string     $origin
 * @var int        $originId
 * @var string     $back
 * @var bool       $isOwner
 */
$val      = function (string $key, string $default = ''): string { return old($key, $default); };
$action   = '/admin/tang-ma/' . $customer['id'];
$days     = App\Services\System\Settings::int('gift_customer_interval_days');
$validFor = App\Services\System\Settings::int('gift_coupon_valid_days');
$sources  = ['redeem' => 'Đổi bằng điểm', 'gift' => 'Quà từ tiệm', 'review' => 'Thưởng đánh giá', 'refund' => 'Hoàn tiền sự cố'];
$status   = ['done' => ['badge--green', 'Đã có hiệu lực'], 'pending' => ['badge--amber', 'Chờ đánh giá lại'], 'cancelled' => ['', 'Đã huỷ']];
$time     = function (?string $d): string { return $d ? date('H:i d/m/Y', strtotime($d)) : '—'; };
?>
<div class="page-head">
    <div>
        <h2>Tặng mã cho <?= e($customer['full_name']) ?></h2>
        <p><?= e((string) $customer['email']) ?><?= !empty($customer['phone']) ? ' · ' . e($customer['phone']) : '' ?>
            <?php if ($review !== null): ?> · từ đánh giá đơn <a href="/admin/danh-gia/<?= e($review->id) ?>"><?= e($review->orderCode) ?></a><?php endif ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="<?= e($back) ?>"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>
    </div>
</div>

<?php if ($pendingMode): ?>
    <div class="alert alert--info" role="status">Mở từ đánh giá 1–2 sao đang xử lý: mã tặng hoặc mức nâng cấp sẽ được giữ ở trạng thái
        <strong>"Chờ đánh giá lại"</strong>, chưa vào ví. Khách nhận khi đánh giá lại đạt từ 3 sao, không chứa từ cấm.</div>
<?php endif ?>
<?php if (!$isOwner): ?>
    <div class="alert alert--info" role="status">Mức trần của nhân viên: mỗi mã trị giá tối đa <strong><?= e(money($staffLimit['value'])) ?></strong>,
        <strong><?= e($staffLimit['perMonth']) ?></strong> lần tặng / nâng cấp mỗi tháng (tháng này bạn đã dùng <?= e($staffLimit['used']) ?> lần). Vượt mức thì cần chủ tiệm thực hiện.</div>
<?php endif ?>

<div class="card" id="tang-ma">
    <div class="card__head"><h3>Tặng mã mới</h3></div>
    <div class="card__body">
        <?php if ($giftedRecently): ?>
            <p class="alert alert--warn">Khách đã nhận mã tặng trong <?= e($days) ?> ngày qua. Bạn có thể nâng cấp mã khách đang có.</p>
        <?php endif ?>
        <form class="stack-form" method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="origin" value="<?= e($origin) ?>">
            <input type="hidden" name="origin_id" value="<?= e($originId) ?>">
            <div class="form-grid">
                <div class="field field--full">
                    <label><input type="radio" name="mode" value="template"<?= $val('mode', 'template') !== 'quick' ? ' checked' : '' ?>> Dùng mẫu mã tặng</label>
                    <select class="select" name="coupon_id" aria-label="Mẫu mã tặng">
                        <option value="">Chọn mẫu</option>
                        <?php foreach ($templates as $tpl): ?>
                            <option value="<?= e($tpl->id) ?>"<?= $val('coupon_id') === (string) $tpl->id ? ' selected' : '' ?>>
                                <?= e($tpl->code) ?> · <?= e($tpl->valueLabel()) ?><?= $tpl->minOrder > 0 ? ' · đơn từ ' . e(money($tpl->minOrder)) : '' ?> · đến <?= e(date('d/m/Y', strtotime($tpl->endsAt))) ?>
                            </option>
                        <?php endforeach ?>
                    </select>
                    <small class="muted">Khách nhận một mã riêng (dùng một lần, chỉ dùng khi có trong ví) có cùng mức giảm, điều kiện và hạn dùng với mẫu.</small>
                </div>
                <div class="field field--full">
                    <label><input type="radio" name="mode" value="quick"<?= $val('mode') === 'quick' ? ' checked' : '' ?>> Tạo nhanh mã mới (hạn dùng <?= e($validFor) ?> ngày)</label>
                </div>
                <div class="field">
                    <label for="type">Loại mã</label>
                    <select class="select" id="type" name="type">
                        <?php foreach (Coupon::TYPES as $key => $label): ?>
                            <option value="<?= e($key) ?>"<?= $val('type', 'fixed') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach ?>
                    </select>
                </div>
                <div class="field">
                    <label for="value">Giá trị (đ hoặc %)</label>
                    <input class="input" type="text" id="value" name="value" inputmode="numeric" maxlength="12" value="<?= e($val('value')) ?>" placeholder="20000">
                </div>
                <div class="field">
                    <label for="max_discount">Giảm tối đa (mã %)</label>
                    <input class="input" type="text" id="max_discount" name="max_discount" inputmode="numeric" maxlength="12" value="<?= e($val('max_discount')) ?>" placeholder="Bỏ trống: không giới hạn">
                </div>
                <div class="field">
                    <label for="min_order">Đơn tối thiểu</label>
                    <input class="input" type="text" id="min_order" name="min_order" inputmode="numeric" maxlength="12" value="<?= e($val('min_order')) ?>" placeholder="0">
                </div>
                <div class="field field--full">
                    <label for="reason">Lý do</label>
                    <input class="input" type="text" id="reason" name="reason" required maxlength="<?= CouponGiftService::REASON_MAX ?>" value="<?= e($val('reason')) ?>" placeholder="Xin lỗi vì giao trễ đơn...">
                </div>
                <div class="field field--full">
                    <label><input type="checkbox" name="send_email" value="1"<?= $val('_submitted') === '' || $val('send_email') === '1' ? ' checked' : '' ?>> Gửi email báo cho khách</label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn--primary"><i class="fa-solid fa-gift"></i> Tặng</button>
            </div>
        </form>
    </div>
</div>

<div class="card" id="nang-cap">
    <div class="card__head"><h3>Nâng cấp mã khách đang có</h3></div>
    <div class="card__body">
        <?php if (!$wallet): ?>
            <p class="muted">Ví của khách không có mã nào còn dùng được.</p>
        <?php else: ?>
            <form class="stack-form" method="post" action="<?= e($action) ?>/nang-cap">
                <?= csrf_field() ?>
                <input type="hidden" name="origin" value="<?= e($origin) ?>">
                <input type="hidden" name="origin_id" value="<?= e($originId) ?>">
                <div class="form-grid">
                    <div class="field field--full">
                        <label for="wallet_id">Mã trong ví</label>
                        <select class="select" id="wallet_id" name="wallet_id" required>
                            <option value="">Chọn mã</option>
                            <?php foreach ($wallet as $entry): ?>
                                <?php $c = $entry['coupon']; ?>
                                <option value="<?= e($entry['id']) ?>"<?= $val('wallet_id') === (string) $entry['id'] ? ' selected' : '' ?>>
                                    <?= e($c->code) ?> · <?= e($c->valueLabel()) ?> · hạn <?= e(date('d/m/Y', strtotime($c->endsAt))) ?> · <?= e($sources[$entry['source']] ?? $entry['source']) ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="new_value">Giá trị mới (đ hoặc %)</label>
                        <input class="input" type="text" id="new_value" name="new_value" inputmode="numeric" maxlength="12" value="<?= e($val('new_value')) ?>" placeholder="Bỏ trống: giữ nguyên">
                    </div>
                    <div class="field">
                        <label for="new_max_discount">Giảm tối đa mới (mã %)</label>
                        <input class="input" type="text" id="new_max_discount" name="new_max_discount" inputmode="numeric" maxlength="12" value="<?= e($val('new_max_discount')) ?>" placeholder="Bỏ trống: giữ nguyên">
                    </div>
                    <div class="field">
                        <label for="new_ends_at">Gia hạn đến ngày</label>
                        <input class="input" type="date" id="new_ends_at" name="new_ends_at" value="<?= e($val('new_ends_at')) ?>">
                    </div>
                    <div class="field field--full">
                        <label for="upgrade_reason">Lý do</label>
                        <input class="input" type="text" id="upgrade_reason" name="reason" required maxlength="<?= CouponGiftService::REASON_MAX ?>" value="" placeholder="Bù cho đơn giao thiếu món...">
                    </div>
                    <div class="field field--full">
                        <label><input type="checkbox" name="send_email" value="1" checked> Gửi email báo cho khách</label>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-arrow-up"></i> Nâng cấp mã</button>
                </div>
                <p class="muted"><small>Tăng giá trị hoặc gia hạn (không giảm). Nâng cấp mã không tính vào giới hạn "mỗi khách 1 mã tặng trong <?= e($days) ?> ngày".</small></p>
            </form>
        <?php endif ?>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>Lịch sử tặng / nâng cấp của khách</h3></div>
    <?php if (!$history): ?>
        <div class="card__body"><p class="muted">Khách chưa được tặng hay nâng cấp mã lần nào.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Thời gian</th><th>Việc</th><th>Mã</th><th>Lý do</th><th>Người làm</th><th>Trạng thái</th></tr></thead>
                <tbody>
                <?php foreach ($history as $row): ?>
                    <tr>
                        <td class="nowrap"><?= e($time($row['created_at'])) ?></td>
                        <td><?= $row['kind'] === 'upgrade' ? 'Nâng cấp' : 'Tặng mã' ?></td>
                        <td><?= e((string) $row['code']) ?><?= (int) $row['amount'] > 0 ? '<br><small>' . e(money((int) $row['amount'])) . '</small>' : '' ?></td>
                        <td><?= e($row['reason']) ?></td>
                        <td><?= e((string) ($row['staff_name'] ?? 'Hệ thống')) ?></td>
                        <td><span class="badge <?= e($status[$row['status']][0] ?? '') ?>"><?= e($status[$row['status']][1] ?? $row['status']) ?></span>
                            <?php if ($row['resolve_note']): ?><br><small class="muted"><?= e($row['resolve_note']) ?></small><?php endif ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
