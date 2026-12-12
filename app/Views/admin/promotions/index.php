<?php
/**
 * @var App\Models\Promotion[] $promotions
 * @var array<string, string>  $types
 * @var string $now  thời điểm hiện tại 'Y-m-d H:i:s'
 */
$states = [
    'running'  => ['Đang chạy', 'badge--green'],
    'upcoming' => ['Chưa bắt đầu', 'badge--blue'],
    'expired'  => ['Hết hạn', ''],
    'off'      => ['Đang tắt', ''],
];
$date = function (string $value): string { return date('d/m/Y H:i', strtotime($value)); };
$clock = substr($now, 11, 8);       // giờ hiện tại 'HH:MM:SS' để xét khung giờ trong ngày
$schedules = $schedules ?? [];
?>
<div class="page-head">
    <div>
        <h2>Khuyến mãi tự áp dụng</h2>
        <p>Chương trình tự giảm giá khi khách đặt hàng, không cần nhập mã.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/khuyen-mai/them"><i class="fa-solid fa-plus"></i> Thêm chương trình</a>
    </div>
</div>

<div class="card">
    <?php if (!$promotions): ?>
        <div class="empty">
            <i class="fa-solid fa-bullhorn"></i>
            <p>Chưa có chương trình khuyến mãi nào.</p>
            <a class="btn btn--primary" href="/admin/khuyen-mai/them">Thêm chương trình</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Chương trình</th>
                    <th>Nội dung</th>
                    <th>Khung giờ</th>
                    <th>Thời gian</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($promotions as $promotion): ?>
                    <?php
                    $state = $promotion->state($now);
                    [$stateLabel, $stateClass] = $states[$state];
                    // Đang chạy theo ngày nhưng giờ này nằm ngoài khung giờ: đơn đặt lúc này chưa được giảm
                    $offHours = $state === 'running' && !$promotion->isWithinDailyWindow($clock);
                    ?>
                    <tr>
                        <td>
                            <a class="table__title" href="/admin/khuyen-mai/<?= e($promotion->id) ?>/sua"><?= e($promotion->name) ?></a>
                            <br><small><?= e($types[$promotion->type] ?? $promotion->type) ?></small>
                        </td>
                        <td>
                            Giảm <strong><?= e($promotion->discountPercent) ?>%</strong> danh mục <?= e($promotion->targetCategoryName) ?>
                            <?php if ($promotion->type === 'buy_x_discount_y'): ?>
                                <br><small>khi mua kèm danh mục <?= e($promotion->triggerCategoryName) ?></small>
                            <?php endif ?>
                        </td>
                        <td class="nowrap">
                            <?php if ($promotion->hasDailyWindow()): ?>
                                <?= e(substr($promotion->dailyStart, 0, 5)) ?> - <?= e(substr($promotion->dailyEnd, 0, 5)) ?>
                                <?php if ($promotion->dailyEnd < $promotion->dailyStart): ?><br><small>qua nửa đêm</small><?php endif ?>
                            <?php else: ?>
                                <span class="muted">Cả ngày</span>
                            <?php endif ?>
                        </td>
                        <td class="nowrap"><?= e($date($promotion->startsAt)) ?><br><small>đến <?= e($date($promotion->endsAt)) ?></small><?php if (isset($schedules[$promotion->id])): ?><br><small class="muted"><i class="fa-solid fa-repeat" aria-hidden="true"></i> <?= e($schedules[$promotion->id]['text']) ?></small><?php endif ?></td>
                        <td>
                            <span class="badge <?= e($stateClass) ?>"><?= e($stateLabel) ?></span>
                            <?php if ($offHours): ?><br><small class="muted">ngoài khung giờ, đơn đặt lúc này chưa được giảm</small><?php endif ?>
                        </td>
                        <td class="actions">
                            <form class="inline-form" method="post" action="/admin/khuyen-mai/<?= e($promotion->id) ?>/bat-tat"
                                  data-confirm="<?= $promotion->isActive
                                      ? 'Tắt chương trình &quot;' . e($promotion->name) . '&quot;? Đơn đặt từ lúc này không còn được giảm theo chương trình; đơn đã đặt giữ nguyên số tiền đã giảm.'
                                      : 'Bật chương trình &quot;' . e($promotion->name) . '&quot;? Chương trình tự giảm cho đơn trên website khi đúng ngày, khung giờ và danh mục.' ?>" data-confirm-label="<?= $promotion->isActive ? 'Tắt' : 'Bật' ?> chương trình">
                                <?= csrf_field() ?>
                                <input type="hidden" name="active" value="<?= $promotion->isActive ? '0' : '1' ?>">
                                <button type="submit" class="btn btn--sm"><?= $promotion->isActive ? 'Tắt' : 'Bật' ?></button>
                            </form>
                            <a class="btn btn--sm" href="/admin/khuyen-mai/<?= e($promotion->id) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                            <form class="inline-form" method="post" action="/admin/khuyen-mai/<?= e($promotion->id) ?>/xoa"
                                  data-confirm="Xoá chương trình &quot;<?= e($promotion->name) ?>&quot;? Đơn mới không còn được giảm; đơn đã đặt giữ nguyên số tiền đã giảm. Thao tác này không hoàn tác được."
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
