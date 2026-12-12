<?php
/** @var App\Models\MembershipTier[] $tiers  từ hạng thấp tới hạng cao */
?>
<div class="page-head">
    <div>
        <h2>Hạng thành viên</h2>
        <p>Khách được xếp vào hạng cao nhất có mức chi tiêu tối thiểu không vượt quá tổng chi tiêu của họ.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/khach-hang"><i class="fa-solid fa-users"></i> Khách hàng</a>
        <a class="btn btn--primary" href="/admin/hang-thanh-vien/them"><i class="fa-solid fa-plus"></i> Thêm hạng</a>
    </div>
</div>

<div class="card">
    <?php if (!$tiers): ?>
        <div class="empty">
            <i class="fa-solid fa-medal"></i>
            <p>Chưa có hạng thành viên nào.</p>
            <a class="btn btn--primary" href="/admin/hang-thanh-vien/them">Thêm hạng</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Tên hạng</th>
                    <th class="num">Chi tiêu tối thiểu</th>
                    <th class="num">Chiết khấu</th>
                    <th class="num">Chiết khấu tối đa</th>
                    <th class="num">Số khách</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($tiers as $i => $tier): ?>
                    <?php
                    // Danh sách xếp từ thấp tới cao: khách của hạng bị xoá về hạng đứng ngay trước
                    $lower = $i > 0 ? $tiers[$i - 1] : null;
                    $moveNote = $tier->memberCount === 0
                        ? 'Hiện không có khách nào ở hạng này.'
                        : number_format($tier->memberCount, 0, ',', '.') . ' khách đang ở hạng này sẽ về hạng '
                          . ($lower !== null ? '"' . $lower->name . '" (hạng thấp hơn gần nhất)' : 'thấp hơn gần nhất') . '.';
                    ?>
                    <tr>
                        <td>
                            <a class="table__title" href="/admin/hang-thanh-vien/<?= e($tier->id) ?>/sua"><?= e($tier->name) ?></a>
                            <?php if ($tier->isBase()): ?><span class="badge badge--blue">Hạng nền</span><?php endif ?>
                        </td>
                        <td class="num"><?= e(money($tier->minSpent)) ?></td>
                        <td class="num"><?= e($tier->discountPercent) ?>%</td>
                        <td class="num"><?= $tier->maxDiscount === null ? '<span class="muted">Không giới hạn</span>' : e(money($tier->maxDiscount)) ?></td>
                        <td class="num"><?= e(number_format($tier->memberCount, 0, ',', '.')) ?></td>
                        <td class="actions">
                            <a class="btn btn--sm" href="/admin/hang-thanh-vien/<?= e($tier->id) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                            <?php if (!$tier->isBase()): ?>
                                <form class="inline-form" method="post" action="/admin/hang-thanh-vien/<?= e($tier->id) ?>/xoa"
                                      data-confirm="Xoá hạng &quot;<?= e($tier->name) ?>&quot;? <?= e($moveNote) ?> Thao tác này không hoàn tác được."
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
