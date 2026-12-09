<?php
use App\Core\View;
use App\Models\Incident;
use App\Services\Support\IncidentService;

/**
 * Chi tiết và xử lý một ticket sự cố (UC-4.10).
 *
 * @var Incident   $incident
 * @var array[]    $events           diễn biến: type, note, is_public, created_at, actor_name, actor_role
 * @var array|null $order            IncidentRepository::orderBrief()
 * @var App\Models\Refund[] $refunds các khoản hoàn lập từ ticket
 * @var array|null $refundSummary    collected, refunded, held, remaining, platform (sổ chung với UC-2.16)
 * @var array|null $bankTransaction  giao dịch ngân hàng của ticket "Tiền về cho đơn đã huỷ"
 * @var int        $pointValue       1 điểm = bao nhiêu đồng khi hoàn bằng điểm
 * @var bool       $canRefund
 * @var array[]    $mails
 * @var array<string, string> $refundMethods
 * @var bool       $isOwner
 */
$time  = function (?string $d): string { return $d ? date('H:i d/m/Y', strtotime($d)) : '—'; };
$badge = [Incident::STATUS_NEW => 'badge--urgent', Incident::STATUS_PROCESSING => 'badge--blue', Incident::STATUS_AWAITING => 'badge--amber',
          Incident::STATUS_RESOLVED => 'badge--green', Incident::STATUS_REJECTED => ''];
$refundBadge = ['held' => 'badge--amber', 'reconcile' => 'badge--urgent', 'refunded' => 'badge--green', 'released' => ''];
$base     = '/admin/su-co/' . $incident->id;
$open     = $incident->isOpen();
$isNew    = $incident->status === Incident::STATUS_NEW;
$platform = $refundSummary !== null && $refundSummary['platform'];
$hasAccount = $incident->userId !== null;
$email    = $incident->userEmail ?: $incident->contactEmail;
$phone    = $incident->userPhone ?: $incident->contactPhone;
$openRefunds = 0;
foreach ($refunds as $r) {
    if ($r->isOpen()) {
        $openRefunds++;
    }
}
$canClose = $open && !$isNew && $incident->status !== Incident::STATUS_AWAITING && $incident->pendingAction === 'none' && $openRefunds === 0;
// Gợi ý cách xử lý theo loại sự cố (D-42)
$guides = [
    Incident::TYPE_DELIVERY_FAILED => 'Liên hệ khách. Khách vẫn nhận thì giao lại ở trang đơn; khách từ chối, không liên lạc được hoặc hết lượt giao lại thì kết thúc đơn ở trang đơn (lỗi do khách thì trang đơn ghi 1 lần bom hàng). Đơn đã trả tiền thì hoàn tiền tại đây.',
    Incident::TYPE_WRONG_MISSING   => 'Giao bù món thiếu hoặc hoàn phần tiền thiếu.',
    Incident::TYPE_DEFECTIVE       => 'Hoàn tiền hoặc giao bù theo lựa chọn của khách; có thể tặng thêm mã bù.',
    Incident::TYPE_ORPHAN_PAYMENT  => 'Hoàn lại số tiền khách đã chuyển cho đơn đã huỷ.',
    Incident::TYPE_COD_MISMATCH    => 'Đối chiếu số tiền người giao nộp với các đơn COD của lần nộp, ghi kết luận rồi đóng ticket.',
];
?>
<div class="page-head">
    <div>
        <h2>Sự cố <?= e($incident->code) ?> · <?= e($incident->typeLabel()) ?></h2>
        <p><span class="badge <?= e($badge[$incident->status] ?? '') ?>"><?= e($incident->statusLabel()) ?></span>
            <?php if ($incident->pendingAction !== 'none'): ?><span class="badge badge--orange"><?= e(Incident::ACTIONS[$incident->pendingAction]) ?> đang dở</span><?php endif ?>
            · <?= e($incident->sourceLabel()) ?> · tạo lúc <?= e($time($incident->createdAt)) ?><?= $incident->creatorName ? ' bởi ' . e($incident->creatorName) : '' ?></p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/su-co"><i class="fa-solid fa-arrow-left"></i> Về sổ sự cố</a>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>Thông tin sự cố</h3></div>
    <div class="card__body">
        <dl class="form-grid">
            <div class="field">
                <dt><strong>Đơn hàng</strong></dt>
                <dd><?php if ($order !== null): ?>
                        <a href="/admin/don-hang/<?= e($order['id']) ?>"><?= e($order['code']) ?></a> · <?= e(money($order['total'])) ?>
                        <?= $order['channel_name'] ? '<br><small>' . e($order['channel_name']) . ' · ' . e(App\Models\Order::STATUS_LABELS[$order['status']] ?? $order['status']) . '</small>' : '' ?>
                    <?php else: ?><span class="muted">Không gắn đơn</span><?php endif ?></dd>
            </div>
            <div class="field">
                <dt><strong>Khách</strong></dt>
                <dd><?php if ($hasAccount): ?>
                        <a href="/admin/khach-hang/<?= e($incident->userId) ?>"><?= e((string) $incident->userName) ?></a> <small class="muted">· có tài khoản, thấy ticket ở "Sự cố của tôi"</small>
                    <?php else: ?>
                        <?= e($incident->contactName ?? '—') ?> <small class="muted">· không có tài khoản, báo kết quả qua liên hệ bên cạnh</small>
                    <?php endif ?></dd>
            </div>
            <div class="field">
                <dt><strong>Điện thoại</strong></dt>
                <dd><?= $phone ? '<a href="tel:' . e($phone) . '">' . e($phone) . '</a>' : '<span class="muted">Không có</span>' ?></dd>
            </div>
            <div class="field">
                <dt><strong>Email</strong></dt>
                <dd><?= $email ? e($email) : '<span class="muted">Không có</span>' ?></dd>
            </div>
            <div class="field field--full">
                <dt><strong>Mô tả</strong></dt>
                <dd style="white-space:pre-line"><?= e($incident->description) ?></dd>
            </div>
            <?php if ($bankTransaction !== null): ?>
                <div class="field field--full">
                    <dt><strong>Giao dịch ngân hàng</strong></dt>
                    <dd>#<?= e($bankTransaction['id']) ?> · <?= e(money($bankTransaction['amount'])) ?> · nhận lúc <?= e($time($bankTransaction['received_at'])) ?>
                        <?= $bankTransaction['content'] ? '<br><small>' . e($bankTransaction['content']) . '</small>' : '' ?></dd>
                </div>
            <?php endif ?>
            <?php if ($incident->cause !== null): ?>
                <div class="field">
                    <dt><strong>Nguyên nhân</strong></dt>
                    <dd><?= e($incident->cause) ?></dd>
                </div>
                <div class="field">
                    <dt><strong>Bên chịu lỗi</strong></dt>
                    <dd><?= e($incident->faultLabel()) ?><?= $incident->verifierName ? ' <small class="muted">· kiểm tra bởi ' . e($incident->verifierName) . ', ' . e($time($incident->verifiedAt)) . '</small>' : '' ?></dd>
                </div>
            <?php endif ?>
            <?php if ($incident->rejectReason !== null): ?>
                <div class="field field--full">
                    <dt><strong>Lý do từ chối (khách thấy)</strong></dt>
                    <dd><?= e($incident->rejectReason) ?></dd>
                </div>
            <?php endif ?>
            <?php if ($incident->conclusion !== null): ?>
                <div class="field field--full">
                    <dt><strong>Kết luận</strong></dt>
                    <dd style="white-space:pre-line"><?= e($incident->conclusion) ?>
                        <br><small class="muted">Đóng bởi <?= e((string) ($incident->closerName ?? '—')) ?>, <?= e($time($incident->closedAt)) ?></small></dd>
                </div>
            <?php endif ?>
        </dl>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <a class="btn" href="/admin/thu-khach/incident/<?= e($incident->id) ?>"><i class="fa-solid fa-envelope"></i> Trả lời qua email</a>
            <?php if ($hasAccount): ?>
                <a class="btn" href="/admin/tang-ma/<?= e($incident->userId) ?>?nguon=incident&amp;id=<?= e($incident->id) ?>"><i class="fa-solid fa-gift"></i> Tặng mã</a>
            <?php endif ?>
            <?php if ($order !== null): ?><a class="btn" href="/admin/don-hang/<?= e($order['id']) ?>"><i class="fa-solid fa-receipt"></i> Mở đơn hàng</a><?php endif ?>
        </div>
    </div>
</div>

<?php if ($open && $isNew): ?>
    <div class="card" id="kiem-tra">
        <div class="card__head"><h3>Bước 1 · Kiểm tra sự cố đúng / sai</h3></div>
        <div class="card__body">
            <p class="muted">Đối chiếu đơn, lịch sử giao, ảnh khách gửi. Mọi loại sự cố đều qua bước này trước khi xử lý.</p>
            <form class="stack-form" method="post" action="<?= e($base) ?>/kiem-tra">
                <?= csrf_field() ?>
                <input type="hidden" name="valid" value="1">
                <div class="form-grid">
                    <div class="field field--full">
                        <label for="cause">Sự cố đúng: nguyên nhân</label>
                        <input class="input" type="text" id="cause" name="cause" required minlength="<?= IncidentService::TEXT_MIN ?>" maxlength="<?= IncidentService::TEXT_MAX ?>" value="<?= e(old('cause')) ?>">
                    </div>
                    <div class="field">
                        <label for="fault">Bên chịu lỗi</label>
                        <select class="select" id="fault" name="fault" required>
                            <option value="">Chọn</option>
                            <?php foreach (Incident::FAULTS as $key => $label): ?>
                                <option value="<?= e($key) ?>"<?= old('fault') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-check"></i> Sự cố đúng, chuyển "Đang xử lý"</button>
                </div>
            </form>
            <hr>
            <form class="stack-form" method="post" action="<?= e($base) ?>/kiem-tra"
                  data-confirm="Đóng ticket ở trạng thái &quot;Từ chối&quot;? Ticket đã đóng không mở lại được, khách thấy lý do." data-confirm-label="Từ chối">
                <?= csrf_field() ?>
                <input type="hidden" name="valid" value="0">
                <div class="field">
                    <label for="reject_reason">Sự cố không đúng: lý do từ chối (khách thấy)</label>
                    <input class="input" type="text" id="reject_reason" name="reject_reason" required minlength="<?= IncidentService::TEXT_MIN ?>" maxlength="<?= IncidentService::TEXT_MAX ?>" value="<?= e(old('reject_reason')) ?>">
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn--danger"><i class="fa-solid fa-xmark"></i> Đóng "Từ chối"</button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>

<?php if ($open && !$isNew): ?>
    <div class="card" id="xu-ly">
        <div class="card__head"><h3>Xử lý</h3></div>
        <div class="card__body">
            <p class="alert alert--info"><?= e($guides[$incident->type] ?? '') ?></p>

            <h4>Giao lại / giao bù</h4>
            <?php if ($incident->pendingAction === 'none'): ?>
                <form class="toolbar" method="post" action="<?= e($base) ?>/khac-phuc">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="action">Cách khắc phục</label>
                        <select class="select" id="action" name="action" required>
                            <?php foreach (Incident::ACTIONS as $key => $label): ?>
                                <option value="<?= e($key) ?>"<?= ($incident->type === Incident::TYPE_DELIVERY_FAILED ? 'redelivery' : 'replacement') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                    <div class="field field--grow">
                        <label for="action_note">Ghi chú (khách thấy)</label>
                        <input class="input" type="text" id="action_note" name="note" maxlength="<?= IncidentService::TEXT_MAX ?>" placeholder="Giao bù 1 trà sữa trong hôm nay">
                    </div>
                    <button type="submit" class="btn"><i class="fa-solid fa-truck"></i> Bắt đầu</button>
                </form>
                <?php if ($incident->type === Incident::TYPE_DELIVERY_FAILED && $order !== null): ?>
                    <p class="muted"><small>Giao lại đơn giao thất bại làm ở <a href="/admin/don-hang/<?= e($order['id']) ?>">trang đơn</a> (UC-2.19): ticket tự ghi "đang giao lại" và tự ghi kết quả khi đơn hoàn tất hoặc bị kết thúc.</small></p>
                <?php endif ?>
            <?php else: ?>
                <p>Đang <strong><?= e(mb_strtolower(Incident::ACTIONS[$incident->pendingAction])) ?></strong>. Ticket giữ "Đang xử lý" đến khi khách nhận được món.</p>
                <form class="toolbar" method="post" action="<?= e($base) ?>/ket-qua-giao">
                    <?= csrf_field() ?>
                    <div class="field field--grow">
                        <label for="result_note">Ghi chú</label>
                        <input class="input" type="text" id="result_note" name="note" maxlength="<?= IncidentService::TEXT_MAX ?>">
                    </div>
                    <button type="submit" name="received" value="1" class="btn btn--primary"><i class="fa-solid fa-check"></i> Khách đã nhận món</button>
                    <button type="submit" name="received" value="0" class="btn"><i class="fa-solid fa-xmark"></i> Thất bại</button>
                </form>
            <?php endif ?>

            <?php if ($order !== null): ?>
                <h4>Hoàn tiền</h4>
                <?php if ($platform): ?>
                    <p class="alert alert--warn">Đơn sàn hoàn tiền qua sàn, tiệm không hoàn thêm. Hãy ghi kết quả sàn đã xử lý cho khách vào kết luận.</p>
                <?php else: ?>
                    <p>Khách thực trả đã xác minh <strong><?= e(money($refundSummary['collected'])) ?></strong> · đã hoàn <?= e(money($refundSummary['refunded'])) ?> ·
                        đang giữ <?= e(money($refundSummary['held'])) ?> · <strong>còn được hoàn <?= e(money($refundSummary['remaining'])) ?></strong>
                        <small class="muted">(sổ chung của đơn, gồm mọi ticket và khoản hoàn khi huỷ đơn)</small></p>
                    <?php if ($refundSummary['remaining'] > 0): ?>
                        <form class="toolbar" method="post" action="<?= e($base) ?>/hoan-tien"
                              data-confirm="Lập khoản hoàn cho ticket <?= e($incident->code) ?>? Hoàn điểm / mã được cấp ngay cho khách; chuyển khoản, MoMo, tiền mặt thì giữ khoản chờ chủ tiệm chi." data-confirm-label="Lập khoản hoàn">
                            <?= csrf_field() ?>
                            <div class="field">
                                <label for="amount">Số tiền hoàn</label>
                                <input class="input" type="text" id="amount" name="amount" inputmode="numeric" required maxlength="12" value="<?= e(old('amount')) ?>" placeholder="<?= e($refundSummary['remaining']) ?>">
                            </div>
                            <div class="field">
                                <label for="method">Hình thức</label>
                                <select class="select" id="method" name="method" required>
                                    <?php foreach ($refundMethods as $key => $label): ?>
                                        <?php if (!$hasAccount && in_array($key, ['points', 'coupon'], true)) { continue; } ?>
                                        <option value="<?= e($key) ?>"<?= old('method') === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </div>
                            <div class="field field--grow">
                                <label for="refund_note">Ghi chú</label>
                                <input class="input" type="text" id="refund_note" name="note" maxlength="150" value="<?= e(old('note')) ?>" placeholder="Hoàn phần món thiếu">
                            </div>
                            <button type="submit" class="btn"><i class="fa-solid fa-rotate-left"></i> Hoàn tiền</button>
                        </form>
                        <p class="muted"><small>
                            <?= $hasAccount
                                ? 'Hoàn bằng điểm: 1 điểm = ' . e(money($pointValue)) . ' (làm tròn lên). Hoàn bằng mã: khách nhận một mã giảm đúng số tiền hoàn trong ví.'
                                : 'Khách không có tài khoản nên không hoàn bằng điểm hoặc mã được: chỉ chuyển khoản / MoMo / tiền mặt hoặc giao bù.' ?>
                            Chuyển khoản, MoMo, tiền mặt: ticket sang "Chờ chuyển tiền", chủ tiệm chi theo mã khoản rồi xác nhận kết quả ở <a href="/admin/hoan-tien">Sổ hoàn tiền</a>.</small></p>
                    <?php else: ?>
                        <p class="muted">Đơn không còn số tiền nào được hoàn.</p>
                    <?php endif ?>
                <?php endif ?>
            <?php endif ?>
        </div>
    </div>
<?php endif ?>

<?php if ($refunds): ?>
    <div class="card" id="khoan-hoan">
        <div class="card__head"><h3>Khoản hoàn của ticket</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Mã khoản</th><th>Số tiền</th><th>Hình thức</th><th>Trạng thái</th><th>Lập lúc</th><th>Ghi chú</th></tr></thead>
                <tbody>
                <?php foreach ($refunds as $r): ?>
                    <tr>
                        <td><a href="/admin/hoan-tien<?= $r->isOpen() ? '?trang-thai=open' : '' ?>"><?= e($r->code) ?></a></td>
                        <td class="nowrap"><?= e(money($r->amount)) ?></td>
                        <td><?= e($r->methodLabel()) ?></td>
                        <td><span class="badge <?= e($refundBadge[$r->status] ?? '') ?>"><?= e($r->statusLabel()) ?></span></td>
                        <td class="nowrap"><?= e($time($r->createdAt)) ?><?= $r->createdByName ? '<br><small>' . e($r->createdByName) . '</small>' : '' ?></td>
                        <td><?= e((string) $r->note) ?><?= $r->reference ? '<br><small class="muted">' . e($r->reference) . '</small>' : '' ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php if ($openRefunds > 0): ?>
            <div class="card__foot"><p class="muted"><small>Còn <?= e($openRefunds) ?> khoản chưa có kết quả.
                <?= $isOwner ? 'Chi theo mã khoản rồi xác nhận kết quả ở <a href="/admin/hoan-tien?trang-thai=open">Sổ hoàn tiền</a>.' : 'Chỉ chủ tiệm chuyển tiền và xác nhận kết quả ở Sổ hoàn tiền.' ?></small></p></div>
        <?php endif ?>
    </div>
<?php endif ?>

<?php if ($open): ?>
    <div class="card" id="ghi-chu">
        <div class="card__head"><h3>Bổ sung thông tin</h3></div>
        <div class="card__body">
            <form class="stack-form" method="post" action="<?= e($base) ?>/ghi-chu">
                <?= csrf_field() ?>
                <div class="field">
                    <label class="sr-only" for="note">Ghi chú</label>
                    <textarea class="input" id="note" name="note" rows="2" required minlength="<?= IncidentService::TEXT_MIN ?>" maxlength="<?= IncidentService::NOTE_MAX ?>" placeholder="Khách gửi thêm ảnh, đã gọi lại lúc..."></textarea>
                </div>
                <div class="form-actions">
                    <label><input type="checkbox" name="public" value="1"> Khách thấy dòng này</label>
                    <button type="submit" class="btn"><i class="fa-solid fa-plus"></i> Ghi vào ticket</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$isNew): ?>
        <div class="card" id="dong">
            <div class="card__head"><h3>Đóng ticket "Đã giải quyết"</h3></div>
            <div class="card__body">
                <?php if (!$canClose): ?>
                    <p class="alert alert--warn">Sự cố chưa khắc phục xong, chưa đóng được:
                        <?= $incident->pendingAction !== 'none' ? e(mb_strtolower(Incident::ACTIONS[$incident->pendingAction])) . ' chưa có kết quả' : 'còn khoản hoàn chưa có kết quả' ?>.</p>
                <?php endif ?>
                <form class="stack-form" method="post" action="<?= e($base) ?>/dong"
                      data-confirm="Đóng ticket <?= e($incident->code) ?> ở trạng thái &quot;Đã giải quyết&quot;? Ticket đã đóng không mở lại được." data-confirm-label="Đóng ticket">
                    <?= csrf_field() ?>
                    <div class="field">
                        <label for="conclusion">Kết luận (khách thấy)</label>
                        <textarea class="input" id="conclusion" name="conclusion" rows="3" maxlength="<?= IncidentService::CONCLUSION_MAX ?>"
                                  placeholder="<?= $platform ? 'Sàn đã hoàn tiền cho khách ngày...' : 'Đã giao bù món, khách đã nhận...' ?>"><?= e(old('conclusion')) ?></textarea>
                    </div>
                    <div class="form-actions">
                        <label><input type="checkbox" name="send_email" value="1"<?= $email ? ' checked' : ' disabled' ?>> Gửi email kết quả cho khách<?= $email ? '' : ' (khách không có email)' ?></label>
                        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-circle-check"></i> Đóng "Đã giải quyết"</button>
                    </div>
                    <?php if (!$hasAccount): ?><p class="muted"><small>Khách không có tài khoản: hãy báo kết quả qua số điện thoại / email ghi trên ticket.</small></p><?php endif ?>
                </form>
            </div>
        </div>
    <?php endif ?>
<?php endif ?>

<div class="card">
    <div class="card__head"><h3>Diễn biến</h3></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Thời gian</th><th>Nội dung</th><th>Người làm</th><th>Khách thấy</th></tr></thead>
            <tbody>
            <?php foreach ($events as $event): ?>
                <tr>
                    <td class="nowrap"><?= e($time($event['created_at'])) ?></td>
                    <td style="white-space:pre-line"><?= e($event['note']) ?></td>
                    <td><?= $event['actor_name'] !== null ? e($event['actor_name']) : 'Hệ thống' ?></td>
                    <td><?= (int) $event['is_public'] === 1 ? '<span class="badge badge--green">Có</span>' : '<span class="badge">Nội bộ</span>' ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<?php View::partial('admin/mail/_history', ['mails' => $mails]) ?>
