<?php
use App\Core\View;

/**
 * @var App\Models\Coupon[] $coupons
 * @var int    $total
 * @var int    $page
 * @var int    $totalPages
 * @var string $keyword
 * @var string $now  thời điểm hiện tại 'Y-m-d H:i:s'
 */
$states = [
    'running'   => ['Đang chạy', 'badge--green'],
    'upcoming'  => ['Chưa bắt đầu', 'badge--blue'],
    'expired'   => ['Hết hạn', ''],
    'exhausted' => ['Hết lượt', 'badge--amber'],
    'off'       => ['Đang tắt', ''],
];
$date = function (string $value): string { return date('d/m/Y H:i', strtotime($value)); };
$back = '/admin/ma-giam-gia' . ($keyword !== '' || $page > 1
    ? '?' . http_build_query(array_filter(['q' => $keyword, 'trang' => $page > 1 ? $page : null])) : '');
?>
<div class="page-head">
    <div>
        <h2>Mã giảm giá</h2>
        <p>Mã do khách nhập khi đặt hàng. Mã đã có lượt dùng chỉ tắt được, không xoá được.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/ma-giam-gia/them"><i class="fa-solid fa-plus"></i> Thêm mã</a>
    </div>
</div>

<form class="toolbar" method="get" action="/admin/ma-giam-gia">
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="50" placeholder="Mã hoặc mô tả" value="<?= e($keyword) ?>">
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-magnifying-glass"></i> Tìm</button>
    <?php if ($keyword !== ''): ?><a class="btn" href="/admin/ma-giam-gia">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$coupons): ?>
        <div class="empty">
            <i class="fa-solid fa-ticket"></i>
            <p><?= $keyword !== '' ? 'Không có mã nào khớp từ khoá.' : 'Chưa có mã giảm giá nào.' ?></p>
            <a class="btn btn--primary" href="/admin/ma-giam-gia/them">Thêm mã giảm giá</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Mã</th>
                    <th>Ưu đãi</th>
                    <th class="num">Đơn tối thiểu</th>
                    <th class="num">Đã dùng</th>
                    <th>Thời gian</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($coupons as $coupon): ?>
                    <?php [$stateLabel, $stateClass] = $states[$coupon->state($now)]; ?>
                    <tr>
                        <td>
                            <a class="table__title" href="/admin/ma-giam-gia/<?= e($coupon->id) ?>/sua"><?= e($coupon->code) ?></a>
                            <?php if ($coupon->description !== ''): ?><br><small><?= e($coupon->description) ?></small><?php endif ?>
                        </td>
                        <td>
                            <?= e($coupon->valueLabel()) ?>
                            <?php if ($coupon->newCustomerOnly): ?><br><span class="badge badge--blue">Khách mới</span><?php endif ?>
                            <?php if ($coupon->pointsCost !== null): ?><br><span class="badge badge--orange">Đổi <?= e(number_format($coupon->pointsCost, 0, ',', '.')) ?> điểm</span><?php endif ?>
                        </td>
                        <td class="num"><?= e(money($coupon->minOrder)) ?></td>
                        <td class="num">
                            <?= e(number_format($coupon->usedCount, 0, ',', '.')) ?><span class="muted"> / <?= $coupon->usageLimit === null ? '∞' : e(number_format($coupon->usageLimit, 0, ',', '.')) ?></span>
                            <br><small><?= e($coupon->perUserLimit) ?> lượt/khách</small>
                        </td>
                        <td class="nowrap"><?= e($date($coupon->startsAt)) ?><br><small>đến <?= e($date($coupon->endsAt)) ?></small></td>
                        <td><span class="badge <?= e($stateClass) ?>"><?= e($stateLabel) ?></span></td>
                        <td class="actions">
                            <form class="inline-form" method="post" action="/admin/ma-giam-gia/<?= e($coupon->id) ?>/bat-tat">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <input type="hidden" name="active" value="<?= $coupon->isActive ? '0' : '1' ?>">
                                <button type="submit" class="btn btn--sm"><?= $coupon->isActive ? 'Tắt' : 'Bật' ?></button>
                            </form>
                            <a class="btn btn--sm" href="/admin/ma-giam-gia/<?= e($coupon->id) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                            <form class="inline-form" method="post" action="/admin/ma-giam-gia/<?= e($coupon->id) ?>/xoa"
                                  data-confirm="Xoá mã &quot;<?= e($coupon->code) ?>&quot;? Thao tác này không hoàn tác được."
                                  data-confirm-label="Xoá">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <button type="submit" class="btn btn--sm btn--danger" title="Xoá"><i class="fa-solid fa-trash"></i></button>
                            </form>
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
            'baseUrl' => '/admin/ma-giam-gia', 'query' => ['q' => $keyword], 'unit' => 'mã giảm giá',
        ]) ?>
    </div>
</div>
