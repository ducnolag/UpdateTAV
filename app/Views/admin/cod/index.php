<?php
use App\Core\View;

/**
 * Trang Tiền COD (UC-2.20): chọn người giao, xem các đơn COD đã giao xong chưa bàn giao, nhập số tiền thực nhận và bấm "Đã nhận";
 * bên dưới là lịch sử bàn giao và tiền còn treo.
 *
 * @var array<int, array{id: int, full_name: string, phone: ?string, status: string, held: int, orders: int}> $shippers
 * @var array|null $shipper     người giao đang chọn (một phần tử của $shippers); null: chưa chọn
 * @var array<int, array{id: int, code: string, receiver_name: ?string, amount: int, delivered_at: ?string}> $pending
 * @var int        $expected    tổng tiền phải nộp của các đơn đang liệt kê
 * @var array[]    $history     các phiếu bàn giao (lọc theo người đang chọn nếu có)
 * @var int        $total
 * @var int        $page
 * @var int        $totalPages
 * @var array{held: int, shortage: int, surplus: int} $outstanding tiền còn treo
 * @var int        $reasonMin   độ dài tối thiểu của lý do chênh lệch
 * @var array|null $newSlip     phiếu vừa ghi: handover, orders
 */
$time = function (?string $datetime): string { return $datetime ? date('H:i d/m/Y', strtotime($datetime)) : '—'; };
$diff = function (int $difference): string {
    return $difference === 0 ? 'Đủ' : ($difference < 0 ? 'Thiếu ' : 'Thừa ') . money(abs($difference));
};
?>
<div class="page-head">
    <div>
        <h2>Tiền COD</h2>
        <p>Cuối ca người giao mang tiền các đơn COD đã giao xong về quầy. Đếm tiền, nhập số thực nhận rồi bấm "Đã nhận".</p>
    </div>
</div>

<?php if ($newSlip !== null): ?>
    <div class="alert alert--info" role="status">
        <i class="fa-solid fa-print"></i>
        <span>
            Phiếu bàn giao #<?= e($newSlip['handover']['id']) ?> của <?= e($newSlip['handover']['shipper_name']) ?> đã được ghi.
            <a href="/admin/tien-cod/phieu/<?= e($newSlip['handover']['id']) ?>" target="_blank" rel="noopener"><strong>In phiếu</strong></a>
        </span>
    </div>
<?php endif ?>

<div class="stat-grid">
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-sack-dollar"></i></span>
        <span>
            <span class="stat__value stat__value--money"><?= e(money($outstanding['held'])) ?></span>
            <span class="stat__label">Người giao đang giữ, chưa bàn giao</span>
        </span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-circle-minus"></i></span>
        <span>
            <span class="stat__value stat__value--money"><?= e(money($outstanding['shortage'])) ?></span>
            <span class="stat__label">Tổng tiền thiếu của các phiếu đã ghi</span>
        </span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-circle-plus"></i></span>
        <span>
            <span class="stat__value stat__value--money"><?= e(money($outstanding['surplus'])) ?></span>
            <span class="stat__label">Tổng tiền thừa của các phiếu đã ghi</span>
        </span>
    </div>
</div>

<div class="form-layout">
    <div>
        <div class="card">
            <div class="card__head">
                <h3><?= $shipper === null ? 'Chọn người giao' : 'Đơn COD chưa bàn giao của ' . e($shipper['full_name']) ?></h3>
                <?php if ($shipper !== null): ?><a class="btn btn--sm" href="/admin/tien-cod">Chọn người khác</a><?php endif ?>
            </div>
            <?php if ($shipper === null): ?>
                <?php if (!$shippers): ?>
                    <div class="empty">
                        <i class="fa-solid fa-motorcycle"></i>
                        <p>Chưa có tài khoản người giao hàng nào.</p>
                    </div>
                <?php else: ?>
                    <div class="table-wrap">
                        <table class="table table--fit">
                            <thead>
                            <tr>
                                <th>Người giao</th>
                                <th class="num">Đơn chưa bàn giao</th>
                                <th class="num">Tiền đang giữ</th>
                                <th class="actions">Thao tác</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($shippers as $row): ?>
                                <tr>
                                    <td>
                                        <span class="table__title"><?= e($row['full_name']) ?></span>
                                        <?php if ($row['status'] === 'locked'): ?><span class="badge badge--red">Đã khoá</span><?php endif ?>
                                        <?php if ($row['phone']): ?><br><small><?= e($row['phone']) ?></small><?php endif ?>
                                    </td>
                                    <td class="num"><?= e($row['orders']) ?></td>
                                    <td class="num"><strong><?= e(money($row['held'])) ?></strong></td>
                                    <td class="actions">
                                        <a class="btn btn--sm <?= $row['held'] > 0 ? 'btn--primary' : '' ?>" href="/admin/tien-cod?nguoi-giao=<?= e($row['id']) ?>">Chọn</a>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif ?>
            <?php elseif (!$pending): ?>
                <div class="empty">
                    <i class="fa-solid fa-circle-check"></i>
                    <p><?= e($shipper['full_name']) ?> không còn giữ tiền COD nào.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table table--fit">
                        <thead>
                        <tr>
                            <th>Đơn</th>
                            <th>Khách</th>
                            <th>Giao xong lúc</th>
                            <th class="num">Tiền COD</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($pending as $row): ?>
                            <tr>
                                <td><a class="table__title" href="/admin/don-hang/<?= e($row['id']) ?>"><?= e($row['code']) ?></a></td>
                                <td><?= e($row['receiver_name'] ?: 'Khách') ?></td>
                                <td class="nowrap"><?= e($time($row['delivered_at'])) ?></td>
                                <td class="num"><?= e(money($row['amount'])) ?></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <th colspan="3">Tổng phải nộp (<?= e(count($pending)) ?> đơn)</th>
                            <th class="num"><?= e(money($expected)) ?></th>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div>
        <?php if ($shipper !== null && $pending): ?>
            <div class="card">
                <div class="card__head"><h3>Nhận tiền</h3></div>
                <div class="card__body">
                    <!-- admin.js tính chênh lệch = thực nhận - tổng phải nộp và bắt buộc lý do khi lệch -->
                    <form method="post" action="/admin/tien-cod" class="stack-form" id="codForm"
                          data-expected="<?= e($expected) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="shipper_id" value="<?= e($shipper['id']) ?>">
                        <?php foreach ($pending as $row): ?>
                            <input type="hidden" name="order_ids[]" value="<?= e($row['id']) ?>">
                        <?php endforeach ?>

                        <dl class="detail-list">
                            <dt>Người giao</dt>
                            <dd><?= e($shipper['full_name']) ?></dd>
                            <dt>Tổng phải nộp</dt>
                            <dd><?= e(money($expected)) ?></dd>
                        </dl>

                        <label class="field__label" for="codAmount">Số tiền thực nhận <span class="req">*</span></label>
                        <input class="input input--num" type="text" inputmode="numeric" id="codAmount" name="amount" required
                               autocomplete="off" placeholder="Ví dụ: <?= e(number_format($expected, 0, ',', '.')) ?>" value="<?= e(old('amount')) ?>">
                        <span class="field__hint" id="codDiff" aria-live="polite">Chênh lệch = thực nhận − tổng phải nộp.</span>

                        <label class="field__label" for="codNote">Lý do chênh lệch</label>
                        <textarea class="textarea" id="codNote" name="note" rows="2" minlength="<?= e($reasonMin) ?>" maxlength="200"
                                  placeholder="Bắt buộc khi tiền thiếu hoặc thừa"><?= e(old('note')) ?></textarea>
                        <span class="field__hint">Tiền thiếu hoặc thừa thì phải ghi lý do; phiếu thiếu tiền do chủ tiệm xử lý sau.</span>

                        <button type="submit" class="btn btn--primary btn--block"><i class="fa-solid fa-hand-holding-dollar"></i> Đã nhận</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="card">
                <div class="card__head"><h3>Nhận tiền</h3></div>
                <div class="card__body">
                    <p class="muted"><?= $shipper === null ? 'Chọn một người giao để xem các đơn COD chưa bàn giao.' : 'Không có đơn nào cần bàn giao.' ?></p>
                </div>
            </div>
        <?php endif ?>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <h3>Lịch sử bàn giao<?= $shipper !== null ? ' của ' . e($shipper['full_name']) : '' ?></h3>
    </div>
    <?php if (!$history): ?>
        <div class="empty">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <p>Chưa có phiếu bàn giao nào.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Phiếu</th>
                    <th>Người giao</th>
                    <th>Người nhận</th>
                    <th class="num">Số đơn</th>
                    <th class="num">Phải nộp</th>
                    <th class="num">Thực nhận</th>
                    <th>Chênh lệch</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($history as $row): ?>
                    <?php $difference = (int) $row['difference']; ?>
                    <tr>
                        <td>#<?= e($row['id']) ?><br><small class="nowrap"><?= e($time($row['created_at'])) ?></small></td>
                        <td><?= e($row['shipper_name']) ?></td>
                        <td><?= e($row['received_by_name'] ?? '—') ?></td>
                        <td class="num"><?= e($row['orders']) ?></td>
                        <td class="num"><?= e(money((int) $row['expected_amount'])) ?></td>
                        <td class="num"><strong><?= e(money((int) $row['received_amount'])) ?></strong></td>
                        <td>
                            <span class="badge <?= $difference === 0 ? 'badge--green' : ($difference < 0 ? 'badge--red' : 'badge--amber') ?>"><?= e($diff($difference)) ?></span>
                            <?php if ($row['note']): ?><br><small><?= e($row['note']) ?></small><?php endif ?>
                        </td>
                        <td class="actions">
                            <a class="btn btn--sm" href="/admin/tien-cod/phieu/<?= e($row['id']) ?>" target="_blank" rel="noopener"><i class="fa-solid fa-print"></i> In phiếu</a>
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
            'baseUrl' => '/admin/tien-cod', 'query' => ['nguoi-giao' => $shipper['id'] ?? null], 'unit' => 'phiếu',
        ]) ?>
    </div>
</div>
