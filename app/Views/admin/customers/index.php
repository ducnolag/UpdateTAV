<?php
use App\Core\View;

/**
 * @var App\Models\CustomerAccount[] $customers
 * @var int         $total
 * @var int         $page
 * @var int         $totalPages
 * @var string      $keyword
 * @var string|null $status
 * @var array<string, string> $statuses
 * @var bool        $restricted  true: người xem là nhân viên (email đã che bớt; không có tổng chi tiêu, nút Khoá / Mở khoá)
 */
$query  = ['q' => $keyword, 'trang-thai' => $status];
$params = array_filter($query + ['trang' => $page > 1 ? $page : null], function ($v): bool { return $v !== null && $v !== ''; });
$back   = '/admin/khach-hang' . ($params ? '?' . http_build_query($params) : '');
?>
<div class="page-head">
    <div>
        <h2>Khách hàng</h2>
        <p>Tài khoản bị khoá không đăng nhập được; dữ liệu đơn hàng và điểm vẫn được giữ.</p>
    </div>
    <?php if (!$restricted): ?>
        <div class="page-head__actions">
            <a class="btn" href="/admin/hang-thanh-vien"><i class="fa-solid fa-medal"></i> Hạng thành viên</a>
        </div>
    <?php endif ?>
</div>

<form class="toolbar" method="get" action="/admin/khach-hang">
    <div class="field field--grow">
        <label for="q">Tìm kiếm</label>
        <input class="input" type="search" id="q" name="q" maxlength="100" placeholder="Tên, email hoặc số điện thoại" value="<?= e($keyword) ?>">
    </div>
    <div class="field">
        <label for="filterStatus">Trạng thái</label>
        <select class="select" id="filterStatus" name="trang-thai">
            <option value="">Tất cả</option>
            <?php foreach ($statuses as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $status === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach ?>
        </select>
    </div>
    <button type="submit" class="btn btn--primary"><i class="fa-solid fa-magnifying-glass"></i> Tìm</button>
    <?php if ($keyword !== '' || $status !== null): ?><a class="btn" href="/admin/khach-hang">Bỏ lọc</a><?php endif ?>
</form>

<div class="card">
    <?php if (!$customers): ?>
        <div class="empty">
            <i class="fa-solid fa-users"></i>
            <p><?= $keyword !== '' || $status !== null ? 'Không có khách hàng nào khớp bộ lọc.' : 'Chưa có khách hàng nào đăng ký.' ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>Khách hàng</th>
                    <th>Điện thoại</th>
                    <th>Hạng</th>
                    <th class="num">Điểm</th>
                    <?php if (!$restricted): ?><th class="num">Tổng chi tiêu</th><?php endif ?>
                    <th>Ngày đăng ký</th>
                    <th>Trạng thái</th>
                    <th class="actions">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td>
                            <a class="table__title" href="/admin/khach-hang/<?= e($customer->id) ?>"><?= e($customer->fullName) ?></a>
                            <br><small><?= e($customer->email) ?></small>
                        </td>
                        <td class="nowrap"><?= $customer->phone ? e($customer->phone) : '<span class="muted">—</span>' ?></td>
                        <td><?= $customer->tierName ? e($customer->tierName) : '<span class="muted">—</span>' ?></td>
                        <td class="num"><?= e(number_format($customer->points, 0, ',', '.')) ?></td>
                        <?php if (!$restricted): ?><td class="num"><?= e(money($customer->totalSpent)) ?></td><?php endif ?>
                        <td class="nowrap"><?= e(date('d/m/Y', strtotime($customer->createdAt))) ?></td>
                        <td>
                            <?php if ($customer->isLocked()): ?>
                                <span class="badge badge--red">Bị khoá</span>
                            <?php elseif (!$customer->emailVerified): ?>
                                <span class="badge badge--amber">Chưa xác thực</span>
                            <?php else: ?>
                                <span class="badge badge--green">Hoạt động</span>
                            <?php endif ?>
                        </td>
                        <td class="actions">
                            <a class="btn btn--sm" href="/admin/khach-hang/<?= e($customer->id) ?>">Xem</a>
                            <?php if (!$restricted): ?>
                            <form class="inline-form" method="post" action="/admin/khach-hang/<?= e($customer->id) ?>/khoa"
                                <?php if (!$customer->isLocked()): ?>
                                  data-confirm="Khoá tài khoản &quot;<?= e($customer->fullName) ?>&quot;? Khách sẽ không đăng nhập được cho tới khi bạn mở khoá."
                                  data-confirm-label="Khoá"
                                <?php endif ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="_back" value="<?= e($back) ?>">
                                <input type="hidden" name="locked" value="<?= $customer->isLocked() ? '0' : '1' ?>">
                                <button type="submit" class="btn btn--sm <?= $customer->isLocked() ? '' : 'btn--danger' ?>">
                                    <i class="fa-solid <?= $customer->isLocked() ? 'fa-lock-open' : 'fa-lock' ?>"></i>
                                    <?= $customer->isLocked() ? 'Mở khoá' : 'Khoá' ?>
                                </button>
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
            'baseUrl' => '/admin/khach-hang', 'query' => $query, 'unit' => 'khách hàng',
        ]) ?>
    </div>
</div>
