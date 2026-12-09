<?php
/**
 * UC-6.4: danh sách đợt flash sale.
 *
 * @var array<int, array> $sales   mỗi đợt: id, name, starts_at, ends_at, item_count, quantity, held_qty, used_qty, state
 * @var array<string, string> $states
 */
$badges = ['running' => 'badge--green', 'upcoming' => 'badge--blue', 'ended' => ''];
$date   = function (string $value): string { return date('d/m/Y H:i', strtotime($value)); };
?>
<div class="page-head">
    <div>
        <h2>Flash sale</h2>
        <p>Đợt bán giá đặc biệt trong một khung giờ, có giới hạn số suất. Chỉ áp cho đơn đặt trên website.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/flash-sale/them"><i class="fa-solid fa-plus"></i> Tạo đợt</a>
    </div>
</div>

<div class="card">
    <?php if (!$sales): ?>
        <div class="empty">
            <i class="fa-solid fa-bolt"></i>
            <p>Chưa có đợt flash sale nào.</p>
            <a class="btn btn--primary" href="/admin/flash-sale/them">Tạo đợt</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Đợt</th>
                    <th>Thời gian</th>
                    <th class="num">Số món</th>
                    <th class="num">Tổng suất</th>
                    <th class="num">Đang giữ</th>
                    <th class="num">Đã dùng</th>
                    <th class="num">Còn lại</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($sales as $sale): ?>
                    <?php $left = max(0, (int) $sale['quantity'] - (int) $sale['held_qty'] - (int) $sale['used_qty']); ?>
                    <tr>
                        <td><a class="table__title" href="/admin/flash-sale/<?= e($sale['id']) ?>/sua"><?= e($sale['name']) ?></a></td>
                        <td class="nowrap"><?= e($date($sale['starts_at'])) ?><br><small>đến <?= e($date($sale['ends_at'])) ?></small></td>
                        <td class="num"><?= e($sale['item_count']) ?></td>
                        <td class="num"><?= e(number_format((int) $sale['quantity'], 0, ',', '.')) ?></td>
                        <td class="num"><?= e(number_format((int) $sale['held_qty'], 0, ',', '.')) ?></td>
                        <td class="num"><?= e(number_format((int) $sale['used_qty'], 0, ',', '.')) ?></td>
                        <td class="num"><?= e(number_format($left, 0, ',', '.')) ?></td>
                        <td><span class="badge <?= e($badges[$sale['state']] ?? '') ?>"><?= e($states[$sale['state']] ?? $sale['state']) ?></span></td>
                        <td class="actions">
                            <a class="btn btn--sm" href="/admin/flash-sale/<?= e($sale['id']) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                            <form class="inline-form" method="post" action="/admin/flash-sale/<?= e($sale['id']) ?>/xoa"
                                  data-confirm="Xoá đợt &quot;<?= e($sale['name']) ?>&quot;? Thao tác này không hoàn tác được."
                                  data-confirm-label="Xoá">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
