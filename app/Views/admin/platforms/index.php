<?php
/**
 * Kết nối sàn (điều kiện đầu vào của UC-3.3; chỉ chủ tiệm): mỗi sàn một bộ kết nối, địa chỉ nhận đơn, khoá bí mật dùng chung,
 * kèm "sàn giả lập" của bản đồ án để gửi đơn mẫu / báo huỷ và xem trạng thái tiệm báo về.
 *
 * @var array[] $platforms   channel (App\Models\SalesChannel), connection (array|null), webhook, url, simulator (bool), events, openOrders
 * @var array<string, array{label: string, auth: string}> $connectors  mã bộ kết nối => nhãn và cách xác thực
 */
use App\Services\Pos\PlatformOrderService;

$time = function (?string $value): string { return $value ? date('H:i d/m/Y', strtotime($value)) : '—'; };
$statusLabels = App\Models\Order::STATUS_LABELS;
?>
<div class="page-head">
    <div>
        <h2>Kết nối sàn</h2>
        <p>Sàn đã kết nối thì đơn tự về trang Đơn hàng; sàn chưa kết nối thì nhân viên ghi tay đơn ở màn Bán hàng. Mỗi sàn dùng một bộ kết nối riêng với cách xác thực của sàn đó.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/ghep-mon-san"><i class="fa-solid fa-link"></i> Ghép món sàn</a>
    </div>
</div>

<div class="alert alert--info">
    <i class="fa-solid fa-circle-info"></i>
    <span>Hiện có bộ kết nối "Sàn giả lập" (gửi đơn mẫu đúng định dạng, xác thực bằng chữ ký HMAC-SHA256). Bộ kết nối thật của GrabFood (mã truy cập) và ShopeeFood (qua phần mềm trung gian) được thêm khi tiệm được sàn cấp quyền và có tài liệu đối tác.</span>
</div>

<?php if (!$platforms): ?>
    <div class="card"><div class="empty"><i class="fa-solid fa-store"></i><p>Chưa có kênh bán nào thuộc loại sàn.</p></div></div>
<?php endif ?>

<?php foreach ($platforms as $platform): ?>
    <?php
    $channel    = $platform['channel'];
    $connection = $platform['connection'];
    $enabled    = $connection !== null && $connection['is_enabled'];
    $current    = $connection['connector'] ?? array_key_first($connectors);
    ?>
    <div class="card" id="san-<?= e($channel->id) ?>">
        <div class="card__head">
            <div>
                <h3>
                    <?= e($channel->name) ?>
                    <?php if (!$channel->isActive): ?>
                        <span class="badge">Kênh đang tắt</span>
                    <?php elseif ($enabled): ?>
                        <span class="badge badge--green">Đang nhận đơn tự động</span>
                    <?php else: ?>
                        <span class="badge badge--amber">Chưa kết nối: ghi tay đơn</span>
                    <?php endif ?>
                </h3>
                <?php if ($connection !== null): ?>
                    <p>
                        Sửa lần cuối: <?= e($connection['updated_by_name'] ?? '—') ?>, <?= e($time($connection['updated_at'])) ?>.
                        Lần gần nhất sàn gửi tới: <?= e($time($connection['last_event_at'])) ?>.
                    </p>
                <?php endif ?>
            </div>
        </div>

        <form method="post" action="/admin/ket-noi-san/<?= e($channel->id) ?>" autocomplete="off">
            <?= csrf_field() ?>
            <div class="card__body">
                <div class="form-grid">
                    <div class="field">
                        <label for="connector-<?= e($channel->id) ?>">Bộ kết nối</label>
                        <select class="select" id="connector-<?= e($channel->id) ?>" name="connector">
                            <?php foreach ($connectors as $code => $connector): ?>
                                <option value="<?= e($code) ?>" <?= $current === $code ? 'selected' : '' ?>><?= e($connector['label']) ?></option>
                            <?php endforeach ?>
                        </select>
                        <span class="field__hint">Xác thực: <?= e($connectors[$current]['auth'] ?? '') ?>.</span>
                    </div>
                    <div class="field">
                        <span class="field__label">Nhận đơn tự động</span>
                        <label class="check">
                            <input type="checkbox" name="is_enabled" value="1" <?= $enabled ? 'checked' : '' ?>> Bật kết nối với sàn này
                        </label>
                        <span class="field__hint">Tắt: địa chỉ nhận đơn từ chối mọi lần gửi; nhân viên ghi tay đơn sàn ở màn Bán hàng.</span>
                    </div>
                    <?php if ($connection !== null): ?>
                        <div class="field">
                            <label for="webhook-<?= e($channel->id) ?>">Địa chỉ nhận đơn (khai với sàn)</label>
                            <div class="key-once__row" style="margin-top:0">
                                <input class="input key-once__value" type="text" id="webhook-<?= e($channel->id) ?>" readonly value="<?= e($platform['url']) ?>">
                                <button type="button" class="btn" data-copy="#webhook-<?= e($channel->id) ?>"><i class="fa-solid fa-copy"></i> Chép</button>
                            </div>
                            <span class="field__hint">Địa chỉ này công khai trên mạng, nên mỗi lần sàn gửi phải kèm bằng chứng xác thực; sai thì bị từ chối và ghi nhật ký.</span>
                        </div>
                        <div class="field">
                            <label for="secret-<?= e($channel->id) ?>">Khoá bí mật dùng chung</label>
                            <div class="key-once__row" style="margin-top:0">
                                <input class="input key-once__value" type="password" id="secret-<?= e($channel->id) ?>" readonly value="<?= e($connection['secret']) ?>" autocomplete="off">
                                <button type="button" class="btn" data-secret-toggle="#secret-<?= e($channel->id) ?>"><i class="fa-solid fa-eye"></i> Hiện</button>
                                <button type="button" class="btn" data-copy="#secret-<?= e($channel->id) ?>"><i class="fa-solid fa-copy"></i> Chép</button>
                            </div>
                            <label class="check" style="margin-top:8px">
                                <input type="checkbox" name="regenerate" value="1"> Sinh khoá bí mật mới khi lưu
                            </label>
                            <span class="field__hint">Chỉ chủ tiệm xem được. Sinh khoá mới thì khoá cũ hết hiệu lực ngay: phải cập nhật khoá ở phía sàn.</span>
                        </div>
                    <?php else: ?>
                        <div class="field field--full">
                            <span class="field__hint">Lưu lần đầu, hệ thống sinh khoá bí mật dùng chung và hiện địa chỉ nhận đơn để khai với sàn.</span>
                        </div>
                    <?php endif ?>
                </div>
            </div>
            <div class="card__foot">
                <button type="submit" class="btn btn--primary"><i class="fa-solid fa-floppy-disk"></i> Lưu kết nối</button>
            </div>
        </form>

        <?php if ($platform['simulator']): ?>
            <!-- Sàn giả lập (D-06): máy chủ dựng và ký một lần gửi, trình duyệt gửi nó tới địa chỉ nhận đơn như một máy chủ sàn -->
            <div class="card__body platform-sim" data-sim="/admin/ket-noi-san/<?= e($channel->id) ?>/gia-lap">
                <h4 class="platform-sim__title"><i class="fa-solid fa-flask"></i> Sàn giả lập: đóng vai <?= e($channel->name) ?></h4>
                <div class="form-grid">
                    <form class="stack-form" data-sim-form>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="order">
                        <strong>Gửi đơn mới</strong>
                        <label class="field__label" for="simCode-<?= e($channel->id) ?>">Mã đơn sàn</label>
                        <input class="input" type="text" id="simCode-<?= e($channel->id) ?>" name="order_code" maxlength="50" placeholder="Để trống: tự sinh mã mới">
                        <span class="field__hint">Nhập lại một mã đã gửi để thử "sàn gửi lặp": tiệm bỏ qua, không tạo đơn thứ hai.</span>
                        <label class="check"><input type="checkbox" name="unmapped" value="1"> Kèm một món chưa ghép với món của tiệm</label>
                        <label class="check"><input type="checkbox" name="tamper" value="1"> Sửa nội dung sau khi ký (thử đơn giả mạo)</label>
                        <button type="submit" class="btn btn--primary"><i class="fa-solid fa-paper-plane"></i> Gửi đơn tới tiệm</button>
                    </form>
                    <form class="stack-form" data-sim-form>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cancel">
                        <strong>Báo huỷ đơn</strong>
                        <label class="field__label" for="simCancel-<?= e($channel->id) ?>">Mã đơn sàn cần huỷ</label>
                        <input class="input" type="text" id="simCancel-<?= e($channel->id) ?>" name="order_code" maxlength="50" required list="simOpen-<?= e($channel->id) ?>"
                               placeholder="Chọn đơn đang mở hoặc nhập mã">
                        <datalist id="simOpen-<?= e($channel->id) ?>">
                            <?php foreach ($platform['openOrders'] as $open): ?>
                                <option value="<?= e($open['external_code']) ?>"><?= e($open['code']) ?> · <?= e($statusLabels[$open['status']] ?? $open['status']) ?></option>
                            <?php endforeach ?>
                        </datalist>
                        <label class="field__label" for="simReason-<?= e($channel->id) ?>">Lý do</label>
                        <input class="input" type="text" id="simReason-<?= e($channel->id) ?>" name="reason" maxlength="150" placeholder="Khách huỷ trên ứng dụng">
                        <span class="field__hint">Đơn chưa hoàn tất thì tiệm huỷ theo; đơn đã hoàn tất thì tiệm không huỷ, chỉ ghi nhật ký để đối soát.</span>
                        <button type="submit" class="btn btn--danger"><i class="fa-solid fa-ban"></i> Báo huỷ tới tiệm</button>
                    </form>
                </div>
                <div class="platform-sim__result" data-sim-result hidden>
                    <p><strong data-sim-status></strong> <a href="/admin/ket-noi-san#san-<?= e($channel->id) ?>" data-sim-reload>Tải lại để xem sổ trao đổi</a> · <a href="/admin/don-hang">Mở trang Đơn hàng</a></p>
                    <div class="api-doc__code" data-sim-request></div>
                    <div class="api-doc__code" data-sim-response></div>
                </div>
            </div>
        <?php endif ?>

        <?php if ($platform['events']): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr><th>Lúc</th><th>Đơn</th><th>Mã đơn sàn</th><th>Trao đổi</th><th>Kết quả</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($platform['events'] as $event): ?>
                        <tr>
                            <td class="nowrap"><?= e($time($event['created_at'])) ?></td>
                            <td>
                                <a class="table__title" href="/admin/don-hang/<?= e($event['order_id']) ?>"><?= e($event['order_code']) ?></a>
                                <br><small><?= e($statusLabels[$event['order_status']] ?? $event['order_status']) ?></small>
                            </td>
                            <td><?= e($event['external_code']) ?></td>
                            <td>
                                <?= e(PlatformOrderService::EVENT_LABELS[$event['direction']][$event['type']] ?? $event['type']) ?>
                                <?php if ($event['note']): ?><br><small><?= e($event['note']) ?></small><?php endif ?>
                            </td>
                            <td>
                                <?php if ($event['direction'] === 'in'): ?>
                                    <span class="muted">Tiệm đã nhận</span>
                                <?php elseif ((int) $event['delivered'] === 1): ?>
                                    <span class="badge badge--green">Sàn đã nhận</span>
                                <?php else: ?>
                                    <span class="badge badge--amber">Chưa gửi được</span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php elseif ($connection !== null): ?>
            <div class="card__body"><p class="muted" style="margin:0">Chưa có trao đổi nào với sàn này.</p></div>
        <?php endif ?>
    </div>
<?php endforeach ?>

<script src="/js/admin-platform.js" defer></script>
