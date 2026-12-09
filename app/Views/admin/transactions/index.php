<?php
use App\Core\View;

/**
 * @var array[] $transactions  giao dịch tiền vào chưa khớp: id, provider, provider_txn_id, amount, content, received_at
 * @var array<int, array> $mismatches  theo id giao dịch: mismatch (lý do không tự khớp), order_id, order_code, order_status (đơn hệ thống nhận ra)
 * @var array[] $waiting       đơn đang chờ tiền: id, code, receiver_name, phone, amount, transfer_content, customer_notified_at, created_at
 * @var int $total
 * @var int $page
 * @var int $totalPages
 */
$time = function (string $datetime): string { return date('H:i d/m/Y', strtotime($datetime)); };
$reasons = [
    'no_order'    => 'Không tìm ra đơn theo nội dung',
    'underpaid'   => 'Chuyển thiếu so với tiền đơn',
    'late'        => 'Tiền về sau hạn thanh toán, đơn đã tự huỷ',
    'cancelled'   => 'Tiền về khi đơn đã huỷ',
    'not_pending' => 'Đơn đã được ghi nhận tiền trước đó (khoản thu dư)',
    'amount'      => 'Số tiền cổng báo không khớp tổng đơn',
];
$waitingCodes = array_column($waiting, 'code');
?>
<div class="page-head">
    <div>
        <h2>Giao dịch chưa khớp</h2>
        <p>Tiền đã về nhưng hệ thống không tự ghi cho đơn nào (khách ghi sai hoặc thiếu nội dung, chuyển thiếu tiền, tiền về sau hạn hoặc khi đơn đã huỷ).</p>
    </div>
</div>

<div class="card">
    <?php if (!$transactions): ?>
        <div class="empty">
            <i class="fa-solid fa-money-bill-transfer"></i>
            <p>Không có giao dịch nào đang chờ xử lý.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Thời gian</th>
                    <th class="num">Số tiền</th>
                    <th>Nội dung chuyển khoản</th>
                    <th>Hệ thống nhận ra</th>
                    <th>Gắn vào đơn đang chờ tiền</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <?php
                    $amount   = (int) $transaction['amount'];
                    $info     = $mismatches[(int) $transaction['id']] ?? null;
                    // Đơn hệ thống nhận ra nhưng không còn chờ tiền (đã huỷ...): vẫn cho chọn để ghi nhận tiền về cho đơn đó
                    $extraCode = $info !== null && $info['order_code'] !== null && !in_array($info['order_code'], $waitingCodes, true) ? $info['order_code'] : null;
                    ?>
                    <tr>
                        <td class="nowrap">
                            <?= e($time($transaction['received_at'])) ?>
                            <br><small><?= e($transaction['provider']) ?> #<?= e($transaction['provider_txn_id']) ?></small>
                        </td>
                        <td class="num"><strong><?= e(money($amount)) ?></strong></td>
                        <td><?= e($transaction['content'] ?: '(không có nội dung)') ?></td>
                        <td>
                            <?php if ($info !== null && $info['order_code'] !== null): ?>
                                <a href="/admin/don-hang/<?= e($info['order_id']) ?>"><?= e($info['order_code']) ?></a>
                                <small>(<?= e(App\Models\Order::STATUS_LABELS[$info['order_status']] ?? $info['order_status']) ?>)</small><br>
                            <?php endif ?>
                            <small><?= e($reasons[$info['mismatch'] ?? ''] ?? 'Chưa xác định') ?></small>
                        </td>
                        <td>
                            <?php if (!$waiting && $extraCode === null): ?>
                                <span class="muted">Hiện không có đơn nào đang chờ tiền.</span>
                            <?php else: ?>
                                <form class="attach-form" method="post" action="/admin/giao-dich/<?= e($transaction['id']) ?>/gan"
                                      data-confirm="Gắn giao dịch <?= e(money($amount)) ?> vào đơn đã chọn và xác nhận đơn đó đã thanh toán?"
                                      data-confirm-label="Gắn và xác nhận">
                                    <?= csrf_field() ?>
                                    <select class="select input--sm" name="order_code" required aria-label="Chọn đơn hàng">
                                        <option value="">Chọn đơn…</option>
                                        <?php if ($extraCode !== null): ?>
                                            <option value="<?= e($extraCode) ?>"><?= e($extraCode) ?> · <?= e(mb_strtolower(App\Models\Order::STATUS_LABELS[$info['order_status']] ?? '')) ?> (đơn hệ thống nhận ra)</option>
                                        <?php endif ?>
                                        <?php foreach ($waiting as $order): ?>
                                            <?php $enough = $amount >= (int) $order['amount']; ?>
                                            <option value="<?= e($order['code']) ?>" <?= $enough ? '' : 'disabled' ?>>
                                                <?= e($order['code']) ?> · <?= e(money((int) $order['amount'])) ?> · <?= e($order['receiver_name']) ?>
                                                <?= $order['customer_notified_at'] !== null ? ' · khách đã báo chuyển' : '' ?>
                                                <?= $enough ? '' : ' (giao dịch không đủ tiền)' ?>
                                            </option>
                                        <?php endforeach ?>
                                    </select>
                                    <button type="submit" class="btn btn--sm btn--primary"><i class="fa-solid fa-link"></i> Gắn</button>
                                </form>
                            <?php endif ?>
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
            'baseUrl' => '/admin/giao-dich', 'query' => [], 'unit' => 'giao dịch',
        ]) ?>
    </div>
</div>

<div class="alert alert--info">
    <i class="fa-solid fa-circle-info"></i>
    <span>
        Gắn giao dịch vào đơn nghĩa là xác nhận đơn đó đã thanh toán (đơn "Chờ xác nhận" sẽ chuyển sang "Đã xác nhận").
        Chỉ gắn được khi số tiền giao dịch không ít hơn số tiền của đơn; một giao dịch chỉ gắn vào một đơn.
        Đơn đã huỷ hoặc đã thanh toán thì không xác nhận thanh toán được: giao dịch được giữ ở đây để tiệm xử lý trả lại tiền cho khách.
    </span>
</div>
