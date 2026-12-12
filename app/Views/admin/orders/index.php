<?php
use App\Core\View;

/**
 * @var array<int, array{order: App\Models\Order, notified_at: ?string, payment_state: ?string}> $rows
 * @var array<int, array{names: string, quantity: int}> $summaries  tóm tắt món theo id đơn
 * @var int   $total
 * @var int   $page
 * @var int   $totalPages
 * @var array $filter        status, channel_id, payment_method, payment_status, from, to, keyword, awaiting
 * @var array<string, int>    $statusCounts   số đơn theo trạng thái (theo các bộ lọc khác)
 * @var array<int, App\Models\SalesChannel> $channels
 * @var array<string, string> $statuses
 * @var array<string, string> $paymentMethods
 * @var array<string, string> $paymentStatuses
 * @var array $pulse         pending, notified, latest_id, failed
 */
$statusBadges  = [
    'pending' => 'badge--amber', 'confirmed' => 'badge--blue', 'preparing' => 'badge--blue',
    'shipping' => 'badge--orange', 'completed' => 'badge--green', 'cancelled' => 'badge--red', 'failed' => 'badge--red',
];
$paymentBadges = ['unpaid' => '', 'paid' => 'badge--green', 'refunded' => 'badge--blue'];

// Tham số URL của bộ lọc hiện tại (không gồm trạng thái và số trang)
$base = [
    'kenh'          => $filter['channel_id'],
    'thanh-toan'    => $filter['payment_method'],
    'tt-thanh-toan' => $filter['payment_status'],
    'tu'            => $filter['from'],
    'den'           => $filter['to'],
    'q'             => $filter['keyword'],
    'cho-kiem-tra'  => $filter['awaiting'] ? '1' : null,
];
$clean = function (array $params): array {
    return array_filter($params, function ($v): bool { return $v !== null && $v !== ''; });
};
$url = function (array $params) use ($clean): string {
    $params = $clean($params);
    return '/admin/don-hang' . ($params ? '?' . http_build_query($params) : '');
};
$query    = $base + ['trang-thai' => $filter['status']];
$back     = $url($query + ['trang' => $page > 1 ? $page : null]);
$allCount = array_sum($statusCounts);
$filtered = (bool) $clean($query);
$time     = function (string $datetime): string { return date('H:i d/m/Y', strtotime($datetime)); };
?>
<div class="page-head">
    <div>
        <h2>Đơn hàng</h2>
        <p>Đơn giao thất bại và đơn khách báo đã chuyển khoản luôn nằm trên cùng để xử lý trước.</p>
    </div>
    <div class="page-head__actions">
        <?php if (($adminRole ?? '') === 'owner'): // UC-7.10: chỉ chủ tiệm xuất CSV, theo đúng bộ lọc đang xem ?>
            <a class="btn" href="/admin/don-hang/xuat-csv<?= e(($qs = http_build_query(array_filter($query, static function ($v): bool { return $v !== null && $v !== ''; }))) === '' ? '' : '?' . $qs) ?>" data-export><i class="fa-solid fa-file-csv"></i> Xuất CSV</a>
        <?php endif ?>
        <a class="btn btn--primary" href="/admin/ban-hang"><i class="fa-solid fa-cash-register"></i> Bán tại quầy</a>
    </div>
</div>

<!-- Thanh "Đơn mới": admin.js hiện thanh này (kèm tiếng báo) khi có đơn mới hoặc có khách vừa báo chuyển khoản -->
<div class="alert alert--warn order-new" id="orderNewBar" hidden role="status">
    <i class="fa-solid fa-bell"></i>
    <span><strong>Đơn mới</strong> — <a href="<?= e($back) ?>">tải lại</a> để xem.</span>
</div>

<?php if (($pulse['failed'] ?? 0) > 0 && $filter['status'] !== 'failed'): ?>
    <div class="alert alert--error">
        <i class="fa-solid fa-triangle-exclamation"></i>
        <span>
            Có <strong><?= e($pulse['failed']) ?></strong> đơn giao thất bại đang chờ xử lý (gọi khách, giao lại hoặc kết thúc đơn).
            <a href="/admin/don-hang?trang-thai=failed">Xem các đơn này</a>
        </span>
    </div>
<?php endif ?>

<?php if ($pulse['notified'] > 0 && !$filter['awaiting']): ?>
    <div class="alert alert--warn">
        <i class="fa-solid fa-money-bill-transfer"></i>
        <span>
            Có <strong><?= e($pulse['notified']) ?></strong> đơn khách báo đã chuyển khoản, đang chờ kiểm tra tiền.
            <a href="/admin/don-hang?cho-kiem-tra=1">Xem các đơn này</a>
        </span>
    </div>
<?php endif ?>

<nav class="tabs" aria-label="Lọc theo trạng thái">
    <a class="tabs__item<?= $filter['status'] === null ? ' is-active' : '' ?>" href="<?= e($url($base)) ?>">
        Tất cả <span class="tabs__count"><?= e($allCount) ?></span>
    </a>
    <?php foreach ($statuses as $code => $label): ?>
        <a class="tabs__item<?= $filter['status'] === $code ? ' is-active' : '' ?>" href="<?= e($url($base + ['trang-thai' => $code])) ?>">
            <?= e($label) ?> <span class="tabs__count"><?= e($statusCounts[$code] ?? 0) ?></span>
        </a>
    <?php endforeach ?>
</nav>

<form class="toolbar" method="get" action="/admin/don-hang">
    <?php if ($filter['status'] !== null): ?><input type="hidden" name="trang-thai" value="<?= e($filter['status']) ?>"><?php endif ?>
    <?php if ($filter['awaiting']): ?><input type="hidden" name="cho-kiem-tra" value="1"><?php endif ?>
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Mã đơn, số điện thoại, tên người nhận" value="<?= e($filter['keyword']) ?>">
    </div>
    <div class="field">
        <label for="filterChannel">Kênh bán</label>
        <select class="select" id="filterChannel" name="kenh">
            <option value="">Tất cả</option>
            <?php foreach ($channels as $channel): ?>
                <option value="<?= e($channel->id) ?>" <?= $filter['channel_id'] === $channel->id ? 'selected' : '' ?>><?= e($channel->name) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="field">
        <label for="filterMethod">Thanh toán</label>
        <select class="select" id="filterMethod" name="thanh-toan">
            <option value="">Tất cả</option>
            <?php foreach ($paymentMethods as $code => $label): ?>
                <?php if ($code === 'vnpay') { continue; } ?>
                <option value="<?= e($code) ?>" <?= $filter['payment_method'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="field">
        <label for="filterPaid">Tình trạng tiền</label>
        <select class="select" id="filterPaid" name="tt-thanh-toan">
            <option value="">Tất cả</option>
            <?php foreach ($paymentStatuses as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $filter['payment_status'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <div class="field">
        <label for="filterFrom">Từ ngày</label>
        <input class="input" type="date" id="filterFrom" name="tu" value="<?= e($filter['from']) ?>">
    </div>
    <div class="field">
        <label for="filterTo">Đến ngày</label>
        <input class="input" type="date" id="filterTo" name="den" value="<?= e($filter['to']) ?>">
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-filter"></i> Lọc</button>
    <?php if ($filtered): ?><a class="btn" href="/admin/don-hang">Bỏ lọc</a><?php endif ?>
</form>

<div class="card" id="orderList">
    <?php if (!$rows): ?>
        <div class="empty">
            <i class="fa-solid fa-receipt"></i>
            <p><?= $filtered ? 'Không có đơn hàng nào khớp bộ lọc.' : 'Chưa có đơn hàng nào.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--orders">
                <thead>
                <tr>
                    <th>Đơn hàng</th>
                    <th>Khách</th>
                    <th class="hide-sm">Món</th>
                    <th class="num">Tổng tiền</th>
                    <th>Thanh toán</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $order    = $row['order'];
                    $notified = $row['notified_at'] !== null;
                    $summary  = $summaries[$order->id] ?? ['names' => '', 'quantity' => 0];
                    // Đơn chuyển khoản còn chờ tiền: việc duy nhất làm được là xác nhận đã nhận tiền (hoặc huỷ ở trang chi tiết)
                    $awaitingMoney = $row['payment_state'] === 'pending' && $order->status !== 'cancelled';
                    $failedOrder   = $order->status === 'failed';
                    ?>
                    <tr class="<?= $notified || $failedOrder ? 'row--urgent' : '' ?>">
                        <td>
                            <a class="table__title" href="/admin/don-hang/<?= e($order->id) ?>"><?= e($order->code) ?></a>
                            <?php if ($order->channelCode !== 'web'): ?><span class="badge"><?= e($order->channelName) ?></span><?php endif ?>
                            <br><small class="nowrap"><?= e($time($order->createdAt)) ?></small>
                            <?php if ($order->externalCode): ?><br><small>Mã sàn: <?= e($order->externalCode) ?></small><?php endif ?>
                            <?php if ($order->viaApi): // UC-3.3: đơn sàn nhận tự động ?>
                                <br><small><i class="fa-solid fa-plug"></i> Nhận tự động từ sàn</small>
                                <?php if ($order->unmappedCount > 0 && !in_array($order->status, ['completed', 'cancelled'], true)): ?>
                                    <br><span class="badge badge--urgent" title="Món trên sàn chưa gắn với món của tiệm: mở đơn để ghép tay">
                                        <i class="fa-solid fa-link-slash"></i> <?= e($order->unmappedCount) ?> món chưa ghép
                                    </span>
                                <?php endif ?>
                            <?php endif ?>
                        </td>
                        <td>
                            <?= e($order->receiverName ?: 'Khách lẻ') ?>
                            <?php if ($order->phone): ?><br><small><?= e($order->phone) ?></small><?php endif ?>
                            <?php if ($order->channelCode === 'web'): ?>
                                <br><small><?= $order->isDelivery() ? 'Giao hàng' : ($order->isDineIn() ? 'Tại quán' . ($order->tableNumber !== null && $order->tableNumber !== '' ? ' · bàn ' . e($order->tableNumber) : '') : 'Đến lấy') ?></small>
                            <?php endif ?>
                        </td>
                        <td class="hide-sm">
                            <span class="order-items-summary" title="<?= e($summary['names']) ?>"><?= e($summary['names']) ?></span>
                            <small><?= e($summary['quantity']) ?> phần</small>
                        </td>
                        <td class="num"><strong><?= e(money($order->total)) ?></strong></td>
                        <td>
                            <span class="badge <?= e($paymentBadges[$order->paymentStatus] ?? '') ?>"><?= e($order->paymentStatusLabel()) ?></span>
                            <br><small><?= e($order->paymentMethod === 'bank_qr' ? 'Chuyển khoản VietQR' : ($order->paymentMethod === 'momo_qr' ? 'QR của tiệm' : ($order->paymentMethod === 'cod' && $order->isDelivery() ? 'COD' : $order->paymentMethodLabel()))) ?></small>
                            <?php if ($notified): ?>
                                <br><span class="badge badge--urgent" title="Khách báo lúc <?= e($time($row['notified_at'])) ?>">
                                    <i class="fa-solid fa-money-bill-transfer"></i> Khách báo đã chuyển khoản
                                </span>
                            <?php elseif ($awaitingMoney): ?>
                                <br><small>Đang chờ khách chuyển khoản</small>
                            <?php endif ?>
                        </td>
                        <td>
                            <span class="badge <?= e($statusBadges[$order->status] ?? '') ?>"><?= e($order->statusLabel()) ?></span>
                            <?php if ($failedOrder): ?>
                                <br><small><?= e(App\Services\Order\DeliveryService::failReasonLabel($order->failureReason, $order->failureNote)) ?></small>
                                <br><small>Đã giao lại <?= e($order->redeliveryCount) ?> lần</small>
                            <?php elseif ($order->isDelivery() && in_array($order->status, ['preparing', 'shipping'], true)): ?>
                                <br><small><?= $order->shipperId !== null ? e($order->shipperName ?? 'Người giao') : ($order->externalDriver ? e($order->externalCarrierLabel()) : 'Chưa phân công người giao') ?></small>
                            <?php elseif ($order->viaApi && $order->status === 'preparing'): ?>
                                <br><small><?= $order->platformReadyAt !== null ? 'Đã sẵn sàng, chờ tài xế sàn' : 'Đang làm món' ?></small>
                            <?php endif ?>
                        </td>
                        <td class="actions">
                            <?php if ($awaitingMoney): ?>
                                <form class="inline-form" method="post" action="/admin/don-hang/<?= e($order->id) ?>/xac-nhan-thanh-toan"
                                      data-confirm="Xác nhận ĐÃ NHẬN <?= e(money($order->total)) ?> cho đơn <?= e($order->code) ?>? Hãy chắc chắn tiền đã về tài khoản của tiệm."
                                      data-confirm-label="Đã nhận tiền">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_back" value="<?= e($back) ?>">
                                    <button type="submit" class="btn btn--sm <?= $notified ? 'btn--primary' : '' ?>">
                                        <i class="fa-solid fa-circle-check"></i> Đã nhận tiền
                                    </button>
                                </form>
                            <?php elseif ($order->viaApi && in_array($order->status, ['pending', 'preparing'], true)): ?>
                                <?php
                                // UC-3.3: đơn sàn nhận tự động đi theo Nhận đơn -> Sẵn sàng -> Đã giao tài xế
                                $platformStep = $order->status === 'pending'
                                    ? ['nhan-don', 'fa-check', 'Nhận đơn']
                                    : ($order->platformReadyAt === null ? ['san-sang', 'fa-bell-concierge', 'Sẵn sàng'] : ['da-giao-tai-xe', 'fa-motorcycle', 'Đã giao tài xế']);
                                ?>
                                <?php if ($platformStep[0] === 'da-giao-tai-xe' && $order->unmappedCount > 0): ?>
                                    <a class="btn btn--sm btn--primary" href="/admin/don-hang/<?= e($order->id) ?>#mon-trong-don"><i class="fa-solid fa-link"></i> Ghép món</a>
                                <?php else: ?>
                                    <form class="inline-form" method="post" action="/admin/don-hang/<?= e($order->id) ?>/<?= e($platformStep[0]) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="_back" value="<?= e($back) ?>">
                                        <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid <?= e($platformStep[1]) ?>"></i> <?= e($platformStep[2]) ?></button>
                                    </form>
                                <?php endif ?>
                            <?php elseif ($order->status === 'pending'): ?>
                                <form class="inline-form" method="post" action="/admin/don-hang/<?= e($order->id) ?>/trang-thai">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_back" value="<?= e($back) ?>">
                                    <input type="hidden" name="status" value="confirmed">
                                    <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid fa-check"></i> Xác nhận</button>
                                </form>
                            <?php elseif ($failedOrder): ?>
                                <a class="btn btn--sm btn--primary" href="/admin/don-hang/<?= e($order->id) ?>"><i class="fa-solid fa-phone"></i> Xử lý</a>
                            <?php endif ?>
                            <a class="btn btn--sm btn--icon" href="/admin/don-hang/<?= e($order->id) ?>" title="Xem chi tiết đơn <?= e($order->code) ?>"
                               aria-label="Xem chi tiết đơn <?= e($order->code) ?>"><i class="fa-solid fa-chevron-right"></i></a>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
    <div class="card__foot">
        <?php View::partial('admin/partials/pagination', [
            'page' => $page, 'totalPages' => $totalPages, 'total' => $total,
            'baseUrl' => '/admin/don-hang', 'query' => $query, 'unit' => 'đơn hàng',
        ]) ?>
    </div>
</div>
