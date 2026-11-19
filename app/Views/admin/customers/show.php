<?php
/**
 * @var App\Models\CustomerAccount $customer
 * @var int     $orderCount
 * @var array[] $addresses  receiver_name, phone, address_line, zone_name, is_default
 * @var bool    $hasGoogle
 */
$login = [];
if ($customer->hasPassword) {
    $login[] = 'Mật khẩu';
}
if ($hasGoogle) {
    $login[] = 'Google';
}
?>
<div class="page-head">
    <div>
        <h2><?= e($customer->fullName) ?></h2>
        <p><?= e($customer->email) ?></p>
    </div>
    <div class="page-head__actions">
        <form class="inline-form" method="post" action="/admin/khach-hang/<?= e($customer->id) ?>/khoa"
            <?php if (!$customer->isLocked()): ?>
              data-confirm="Khoá tài khoản &quot;<?= e($customer->fullName) ?>&quot;? Khách sẽ không đăng nhập được cho tới khi bạn mở khoá."
              data-confirm-label="Khoá"
            <?php endif ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="_back" value="show">
            <input type="hidden" name="locked" value="<?= $customer->isLocked() ? '0' : '1' ?>">
            <button type="submit" class="btn <?= $customer->isLocked() ? 'btn--primary' : 'btn--danger' ?>">
                <i class="fa-solid <?= $customer->isLocked() ? 'fa-lock-open' : 'fa-lock' ?>"></i>
                <?= $customer->isLocked() ? 'Mở khoá tài khoản' : 'Khoá tài khoản' ?>
            </button>
        </form>
        <a class="btn" href="/admin/khach-hang"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-medal"></i></span>
        <span><span class="stat__value" style="font-size:18px"><?= e($customer->tierName ?? '—') ?></span><span class="stat__label">Hạng thành viên</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-star"></i></span>
        <span><span class="stat__value"><?= e(number_format($customer->points, 0, ',', '.')) ?></span><span class="stat__label">Điểm đang có</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-coins"></i></span>
        <span><span class="stat__value" style="font-size:18px"><?= e(money($customer->totalSpent)) ?></span><span class="stat__label">Tổng chi tiêu (đơn hoàn tất)</span></span>
    </div>
    <div class="stat">
        <span class="stat__icon"><i class="fa-solid fa-receipt"></i></span>
        <span><span class="stat__value"><?= e(number_format($orderCount, 0, ',', '.')) ?></span><span class="stat__label">Đơn hàng đã đặt</span></span>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>Thông tin tài khoản</h3></div>
    <div class="card__body">
        <dl class="detail-list">
            <dt>Họ tên</dt><dd><?= e($customer->fullName) ?></dd>
            <dt>Email</dt>
            <dd>
                <?= e($customer->email) ?>
                <?php if (!$customer->emailVerified): ?><span class="badge badge--amber">Chưa xác thực</span><?php endif ?>
            </dd>
            <dt>Số điện thoại</dt><dd><?= $customer->phone ? e($customer->phone) : '—' ?></dd>
            <dt>Cách đăng nhập</dt><dd><?= $login ? e(implode(', ', $login)) : '—' ?></dd>
            <dt>Ngày đăng ký</dt><dd><?= e(date('d/m/Y H:i', strtotime($customer->createdAt))) ?></dd>
            <dt>Trạng thái</dt>
            <dd>
                <?php if ($customer->isLocked()): ?>
                    <span class="badge badge--red">Đã khoá</span>
                <?php else: ?>
                    <span class="badge badge--green">Hoạt động</span>
                <?php endif ?>
            </dd>
        </dl>
    </div>
</div>

<div class="card">
    <div class="card__head"><h3>Địa chỉ nhận hàng</h3></div>
    <?php if (!$addresses): ?>
        <div class="empty"><p>Khách chưa lưu địa chỉ nào.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Người nhận</th><th>Điện thoại</th><th>Địa chỉ</th><th>Khu vực</th></tr></thead>
                <tbody>
                <?php foreach ($addresses as $address): ?>
                    <tr>
                        <td>
                            <?= e($address['receiver_name']) ?>
                            <?php if ($address['is_default']): ?><span class="badge badge--orange">Mặc định</span><?php endif ?>
                        </td>
                        <td class="nowrap"><?= e($address['phone']) ?></td>
                        <td><?= e($address['address_line']) ?></td>
                        <td><?= e($address['zone_name']) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
