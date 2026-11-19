<?php
use App\Core\View;

/**
 * @var array[] $transactions  giao dịch tiền vào chưa khớp: id, provider, provider_txn_id, amount, content, received_at
 * @var array[] $waiting       đơn đang chờ tiền: id, code, receiver_name, phone, amount, transfer_content, customer_notified_at, created_at
 * @var int $total
 * @var int $page
 * @var int $totalPages
 */
$time = function (string $datetime): string { return date('H:i d/m/Y', strtotime($datetime)); };
?>
<div class="page-head">
    <div>
        <h2>Giao dịch chưa khớp</h2>
        <p>Tiền đã về tài khoản nhưng hệ thống không tự nhận ra đơn nào (khách ghi sai hoặc thiếu nội dung, chuyển thiếu tiền, chuyển sau khi đơn hết hạn).</p>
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
                    <th>Gắn vào đơn đang chờ tiền</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($transactions as $transaction): ?>
                    <?php $amount = (int) $transaction['amount']; ?>
                    <tr>
                        <td class="nowrap">
                            <?= e($time($transaction['received_at'])) ?>
                            <br><small><?= e($transaction['provider']) ?> #<?= e($transaction['provider_txn_id']) ?></small>
                        </td>
                        <td class="num"><strong><?= e(money($amount)) ?></strong></td>
                        <td><?= e($transaction['content'] ?: '(không có nội dung)') ?></td>
                        <td>
                            <?php if (!$waiting): ?>
                                <span class="muted">Hiện không có đơn nào đang chờ tiền.</span>
                            <?php else: ?>
                                <form class="attach-form" method="post" action="/admin/giao-dich/<?= e($transaction['id']) ?>/gan"
                                      data-confirm="Gắn giao dịch <?= e(money($amount)) ?> vào đơn đã chọn và xác nhận đơn đó đã thanh toán?"
                                      data-confirm-label="Gắn và xác nhận">
                                    <?= csrf_field() ?>
                                    <select class="select input--sm" name="order_code" required aria-label="Chọn đơn hàng">
                                        <option value="">Chọn đơn…</option>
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
        Chỉ gắn được khi số tiền giao dịch không ít hơn số tiền của đơn. Đơn đã hết hạn và bị huỷ thì không gắn được:
        hãy liên hệ khách để hoàn tiền hoặc để khách đặt lại.
    </span>
</div>
