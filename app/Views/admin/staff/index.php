<?php
/**
 * @var App\Models\StaffMember[] $members
 * @var array<string, string>    $roles
 * @var int|null                 $currentId  id của người đang đăng nhập
 */
$roleBadges = ['owner' => 'badge--orange', 'warehouse' => 'badge--blue', 'shipper' => 'badge--green'];
?>
<div class="page-head">
    <div>
        <h2>Nhân viên</h2>
        <p>Chủ tiệm có toàn quyền. Nhân viên thấy các màn hình bán hàng, nhân viên kho thấy các màn hình kho, người giao hàng chỉ vào trang Giao hàng.</p>
    </div>
    <div class="page-head__actions">
        <a class="btn btn--primary" href="/admin/nhan-vien/them"><i class="fa-solid fa-user-plus"></i> Thêm nhân viên</a>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>Họ tên</th>
                <th>Điện thoại</th>
                <th>Vai trò</th>
                <th>Chức vụ</th>
                <th class="num">Lương/giờ</th>
                <th>Ngày vào làm</th>
                <th>Trạng thái</th>
                <th class="actions">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($members as $member): ?>
                <?php $isSelf = $member->id === $currentId; ?>
                <tr>
                    <td>
                        <a class="table__title" href="/admin/nhan-vien/<?= e($member->id) ?>/sua"><?= e($member->fullName) ?></a>
                        <?php if ($isSelf): ?><span class="badge badge--blue">Bạn</span><?php endif ?>
                        <br><small><?= e($member->email) ?></small>
                    </td>
                    <td class="nowrap"><?= $member->phone ? e($member->phone) : '<span class="muted">—</span>' ?></td>
                    <td><span class="badge <?= e($roleBadges[$member->role] ?? '') ?>"><?= e($roles[$member->role] ?? $member->role) ?></span></td>
                    <td><?= $member->position ? e($member->position) : '<span class="muted">—</span>' ?></td>
                    <td class="num"><?= e(money($member->hourlyWage)) ?></td>
                    <td class="nowrap"><?= $member->hiredAt ? e(date('d/m/Y', strtotime($member->hiredAt))) : '<span class="muted">—</span>' ?></td>
                    <td>
                        <?php if ($member->isLocked()): ?>
                            <span class="badge badge--red">Đã khoá</span>
                        <?php else: ?>
                            <span class="badge badge--green">Hoạt động</span>
                        <?php endif ?>
                    </td>
                    <td class="actions">
                        <a class="btn btn--sm" href="/admin/nhan-vien/<?= e($member->id) ?>/sua"><i class="fa-solid fa-pen"></i> Sửa</a>
                        <?php if (!$isSelf): ?>
                            <form class="inline-form" method="post" action="/admin/nhan-vien/<?= e($member->id) ?>/khoa"
                                <?php if (!$member->isLocked()): ?>
                                  data-confirm="Khoá tài khoản &quot;<?= e($member->fullName) ?>&quot;? Người này sẽ không đăng nhập được nữa."
                                  data-confirm-label="Khoá"
                                <?php endif ?>>
                                <?= csrf_field() ?>
                                <input type="hidden" name="locked" value="<?= $member->isLocked() ? '0' : '1' ?>">
                                <button type="submit" class="btn btn--sm <?= $member->isLocked() ? '' : 'btn--danger' ?>">
                                    <i class="fa-solid <?= $member->isLocked() ? 'fa-lock-open' : 'fa-lock' ?>"></i>
                                    <?= $member->isLocked() ? 'Mở khoá' : 'Khoá' ?>
                                </button>
                            </form>
                            <form class="inline-form" method="post" action="/admin/nhan-vien/<?= e($member->id) ?>/xoa"
                                  data-confirm="Xoá tài khoản &quot;<?= e($member->fullName) ?>&quot;? Tài khoản đã có lịch sử thao tác sẽ không xoá được, chỉ khoá được."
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
</div>
