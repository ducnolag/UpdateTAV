<?php
/**
 * UC-6.4: danh sách đợt flash sale.
 *
 * @var array<int, array> $sales   mỗi đợt: id, name, starts_at, ends_at, item_count, quantity, held_qty, used_qty, has_orders, state
 * @var array<string, string> $states
 * @var int $now  giờ máy chủ lúc dựng trang (time())
 */
use App\Services\Promotion\AdminFlashSaleService;

$now = $now ?? time();
$badges = ['running' => 'badge--green', 'upcoming' => 'badge--blue', 'ended' => ''];
$date   = function (string $value): string { return date('d/m/Y H:i', strtotime($value)); };
$schedules = $schedules ?? [];
?>
<div class="page-head">
    <div>
        <h2>Flash sale</h2>
        <p>Đợt bán giá đặc biệt trong một khung giờ, có giới hạn số suất. Chỉ áp cho đơn đặt trên website.</p>
        <p>Suất đang giữ thuộc đơn chưa hoàn tất; đơn huỷ hợp lệ trả lại suất. Đơn hoàn tất chuyển suất sang đã dùng. Số còn lại là tổng suất trừ hai phần này.</p>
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
                        <td class="nowrap"><?= e($date($sale['starts_at'])) ?><br><small>đến <?= e($date($sale['ends_at'])) ?></small><?php if (isset($schedules[(int) $sale['id']])): ?><br><small class="muted"><i class="fa-solid fa-repeat" aria-hidden="true"></i> <?= e($schedules[(int) $sale['id']]['text']) ?></small><?php endif ?></td>
                        <td class="num"><?= e($sale['item_count']) ?></td>
                        <td class="num"><?= e(number_format((int) $sale['quantity'], 0, ',', '.')) ?></td>
                        <td class="num"><?= e(number_format((int) $sale['held_qty'], 0, ',', '.')) ?></td>
                        <td class="num"><?= e(number_format((int) $sale['used_qty'], 0, ',', '.')) ?></td>
                        <td class="num"><?= e(number_format($left, 0, ',', '.')) ?></td>
                        <?php $leftText = AdminFlashSaleService::timeLeftText($sale, $now); ?>
                        <td>
                            <span class="badge <?= e($badges[$sale['state']] ?? '') ?>"><?= e($states[$sale['state']] ?? $sale['state']) ?></span>
                            <?php if ($leftText !== ''): ?><br><small class="muted nowrap"><?= e($leftText) ?></small><?php endif ?>
                            <?php if ($sale['state'] === 'running' && $left <= 0 && (int) $sale['quantity'] > 0): ?><br><small class="muted">Đã hết suất: khách đang mua giá thường.</small><?php endif ?>
                        </td>
                        <td class="actions">
                            <a class="btn btn--sm" href="/admin/flash-sale/<?= e($sale['id']) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                            <?php if ($sale['state'] === 'running'): ?>
                                <form class="inline-form" method="post" action="/admin/flash-sale/<?= e($sale['id']) ?>/dung"
                                      data-confirm="Dừng đợt &quot;<?= e($sale['name']) ?>&quot;? Giá flash tắt ngay. Đơn đã đặt giữ giá flash; giỏ của khách sẽ về giá thường."
                                      data-confirm-label="Dừng ngay">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--sm" title="Dừng đợt ngay (giờ kết thúc = bây giờ)"><i class="fa-solid fa-stop"></i> Dừng ngay</button>
                                </form>
                            <?php endif ?>
                            <?php if (!empty($sale['has_orders']) || (int) $sale['held_qty'] + (int) $sale['used_qty'] > 0): ?>
                                <button type="button" class="btn btn--sm btn--danger" disabled
                                        title="Đợt này đã có đơn đặt theo giá flash nên không xoá được. Muốn dừng đợt, hãy sửa giờ kết thúc."><i class="fa-solid fa-trash"></i></button>
                            <?php else: ?>
                                <form class="inline-form" method="post" action="/admin/flash-sale/<?= e($sale['id']) ?>/xoa"
                                      data-confirm="Xoá đợt &quot;<?= e($sale['name']) ?>&quot;?<?= $sale['state'] === 'ended' ? '' : ' Khách sẽ không còn thấy giá flash của ' . e($sale['item_count']) . ' món.' ?> Thao tác này không hoàn tác được."
                                      data-confirm-label="Xoá">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
