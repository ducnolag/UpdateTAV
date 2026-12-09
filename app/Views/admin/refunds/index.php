<?php
use App\Core\View;

/**
 * Sổ hoàn tiền (UC-2.16; dùng chung với sự cố UC-4.10, D-86).
 *
 * @var App\Models\Refund[]   $refunds    kèm mã đơn, tên người lập và người xác nhận kết quả
 * @var string                $status     bộ lọc đang chọn: '' | 'open' | một trạng thái
 * @var array<string, string> $statuses   Refund::STATUS_LABELS
 * @var int                   $openCount  số khoản đang giữ hoặc chờ đối soát
 * @var bool                  $isOwner
 * @var int $total
 * @var int $page
 * @var int $totalPages
 */
$time    = function (?string $datetime): string { return $datetime ? date('H:i d/m/Y', strtotime($datetime)) : '—'; };
$badges  = ['held' => 'badge--amber', 'reconcile' => 'badge--urgent', 'refunded' => 'badge--green', 'released' => ''];
$sources = ['order' => 'Đơn đã huỷ', 'incident' => 'Sự cố'];
$tabs    = ['' => 'Tất cả', 'open' => 'Chờ xử lý'] + $statuses;
$back    = '/admin/hoan-tien' . ($status !== '' || $page > 1 ? '?' . http_build_query(array_filter(['trang-thai' => $status, 'trang' => $page > 1 ? $page : null])) : '');
?>
<div class="page-head">
    <div>
        <h2>Sổ hoàn tiền</h2>
        <p>Mỗi khoản hoàn được giữ và cấp mã trước khi chi; chỉ ghi "Đã hoàn" khi xác nhận đã chi thành công. Hệ thống chỉ ghi sổ, không tự chuyển tiền.</p>
    </div>
</div>

<nav class="tabs" aria-label="Lọc theo trạng thái">
    <?php foreach ($tabs as $code => $label): ?>
        <a class="tabs__item<?= $status === $code ? ' is-active' : '' ?>" href="/admin/hoan-tien<?= $code === '' ? '' : '?trang-thai=' . e($code) ?>">
            <?= e($label) ?><?php if ($code === 'open'): ?> <span class="tabs__count"><?= e($openCount) ?></span><?php endif ?>
        </a>
    <?php endforeach ?>
</nav>

<div class="card">
    <?php if (!$refunds): ?>
        <div class="empty">
            <i class="fa-solid fa-rotate-left"></i>
            <p>Chưa có khoản hoàn nào<?= $status === '' ? '' : ' ở trạng thái này' ?>. Lập khoản hoàn ở trang chi tiết của đơn đã huỷ.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Mã khoản hoàn</th>
                    <th>Đơn</th>
                    <th class="num">Số tiền</th>
                    <th>Hình thức</th>
                    <th>Trạng thái</th>
                    <th>Người lập</th>
                    <th>Kết quả chi</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($refunds as $refund): ?>
                    <tr>
                        <td class="nowrap">
                            <code><?= e($refund->code) ?></code>
                            <br><small><?= e($sources[$refund->source] ?? $refund->source) ?></small>
                        </td>
                        <td class="nowrap"><a href="/admin/don-hang/<?= e($refund->orderId) ?>#hoan-tien"><?= e($refund->orderCode) ?></a></td>
                        <td class="num"><strong><?= e(money($refund->amount)) ?></strong></td>
                        <td>
                            <?= e($refund->methodLabel()) ?>
                            <?php if ($refund->note): ?><br><small><?= e($refund->note) ?></small><?php endif ?>
                        </td>
                        <td><span class="badge <?= e($badges[$refund->status] ?? '') ?>"><?= e($refund->statusLabel()) ?></span></td>
                        <td>
                            <?= e($refund->createdByName ?? '—') ?>
                            <br><small><?= e($time($refund->createdAt)) ?></small>
                        </td>
                        <td>
                            <?php if ($refund->isOpen()): ?>
                                <?php View::partial('admin/refunds/_actions', ['refund' => $refund, 'back' => $back, 'isOwner' => $isOwner]) ?>
                            <?php else: ?>
                                <?= e($refund->resolvedByName ?? '—') ?> · <?= e($time($refund->resolvedAt)) ?>
                                <?php if ($refund->reference): ?><br><small>Chứng từ: <?= e($refund->reference) ?></small><?php endif ?>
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
            'baseUrl' => '/admin/hoan-tien', 'query' => ['trang-thai' => $status], 'unit' => 'khoản hoàn',
        ]) ?>
    </div>
</div>
