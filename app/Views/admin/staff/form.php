<?php
/**
 * @var App\Models\StaffMember|null $member  null: thêm mới
 * @var array<string, string>       $roles   4 vai trò nội bộ: mã => nhãn (StaffMember::ROLES)
 * @var int|null                    $currentId  id của người đang đăng nhập
 */
require BASE_PATH . '/app/Views/admin/partials/form_helpers.php';

$isEdit = $member !== null;
$isSelf = $isEdit && $member->id === $currentId;
$action = $isEdit ? '/admin/nhan-vien/' . $member->id . '/sua' : '/admin/nhan-vien/them';
$role   = $val('role', $member->role ?? 'staff');
?>
<div class="page-head">
    <div>
        <h2><?= $isEdit ? 'Sửa nhân viên' : 'Thêm nhân viên' ?></h2>
        <?php if ($isEdit): ?><p><?= e($member->fullName) ?> - <?= e($member->email) ?></p><?php endif ?>
    </div>
    <div class="page-head__actions">
        <a class="btn" href="/admin/nhan-vien"><i class="fa-solid fa-arrow-left"></i> Về danh sách</a>
    </div>
</div>

<form method="post" action="<?= e($action) ?>" class="card" autocomplete="off">
    <?= csrf_field() ?>
    <div class="card__head"><h3>Thông tin tài khoản</h3></div>
    <div class="card__body">
        <div class="form-grid">
            <div class="field">
                <label for="full_name">Họ tên <span class="req">*</span></label>
                <input class="input" type="text" id="full_name" name="full_name" maxlength="100" required
                       value="<?= e($val('full_name', $member->fullName ?? '')) ?>">
            </div>
            <div class="field">
                <label for="email">Email đăng nhập <span class="req">*</span></label>
                <input class="input" type="email" id="email" name="email" maxlength="150" required
                       value="<?= e($val('email', $member->email ?? '')) ?>">
            </div>
            <div class="field">
                <label for="phone">Số điện thoại</label>
                <input class="input" type="tel" id="phone" name="phone" maxlength="10" pattern="0[0-9]{9}"
                       value="<?= e($val('phone', $member->phone ?? '')) ?>">
            </div>
            <div class="field">
                <label for="role">Vai trò <span class="req">*</span></label>
                <?php if ($isSelf): ?>
                    <!-- Không tự hạ quyền của chính mình: khoá ô chọn, vẫn gửi giá trị cũ -->
                    <input type="hidden" name="role" value="<?= e($member->role) ?>">
                    <input class="input" type="text" id="role" value="<?= e($roles[$member->role] ?? $member->role) ?>" readonly>
                    <span class="field__hint">Bạn không thể tự đổi vai trò của chính mình.</span>
                <?php else: ?>
                    <select class="select" id="role" name="role" required>
                        <?php foreach ($roles as $code => $label): ?>
                            <option value="<?= e($code) ?>" <?= $role === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach ?>
                    </select>
                    <span class="field__hint">Nhân viên: xử lý đơn, bán tại quầy. Nhân viên kho: chỉ các màn hình kho. Người giao hàng: chỉ trang Giao hàng, không vào trang quản trị. Chủ tiệm: toàn quyền, kể cả quản lý nhân viên và cấu hình.</span>
                <?php endif ?>
            </div>
            <div class="field">
                <label for="position">Chức vụ</label>
                <input class="input" type="text" id="position" name="position" maxlength="100" placeholder="Ví dụ: Thu ngân, Pha chế"
                       value="<?= e($val('position', $member->position ?? '')) ?>">
            </div>
            <div class="field">
                <label for="hourly_wage">Lương theo giờ (đ)</label>
                <input class="input input--num" type="number" id="hourly_wage" name="hourly_wage" min="0" max="10000000" step="1"
                       value="<?= e($val('hourly_wage', $member->hourlyWage ?? 0)) ?>">
            </div>
            <div class="field">
                <label for="hired_at">Ngày vào làm</label>
                <input class="input" type="date" id="hired_at" name="hired_at"
                       value="<?= e($val('hired_at', $isEdit ? ($member->hiredAt ?? '') : date('Y-m-d'))) ?>">
            </div>
            <?php if (!$isEdit): ?>
                <div class="field">
                    <label for="password">Mật khẩu ban đầu <span class="req">*</span></label>
                    <input class="input" type="text" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
                    <span class="field__hint">Ít nhất 8 ký tự, có cả chữ và số. Nhân viên nên đổi mật khẩu sau lần đăng nhập đầu.</span>
                </div>
            <?php endif ?>
        </div>
    </div>
    <div class="card__foot">
        <div class="form-actions">
            <button type="submit" class="btn btn--primary">
                <i class="fa-solid fa-floppy-disk"></i> <?= $isEdit ? 'Lưu thông tin' : 'Tạo tài khoản' ?>
            </button>
            <a class="btn" href="/admin/nhan-vien">Huỷ</a>
        </div>
    </div>
</form>

<?php if ($isEdit): ?>
    <form method="post" action="/admin/nhan-vien/<?= e($member->id) ?>/mat-khau" class="card" autocomplete="off"
          data-confirm="Đặt mật khẩu mới cho &quot;<?= e($member->fullName) ?>&quot;? Mật khẩu cũ sẽ không dùng được nữa."
          data-confirm-label="Đặt mật khẩu">
        <?= csrf_field() ?>
        <div class="card__head">
            <div>
                <h3>Đặt lại mật khẩu</h3>
                <p>Dùng khi nhân viên quên mật khẩu. Ít nhất 8 ký tự, có cả chữ và số.</p>
            </div>
        </div>
        <div class="card__body">
            <div class="form-grid">
                <div class="field">
                    <label for="new_password">Mật khẩu mới <span class="req">*</span></label>
                    <input class="input" type="password" id="new_password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
                </div>
                <div class="field">
                    <label for="password_confirm">Nhập lại mật khẩu mới <span class="req">*</span></label>
                    <input class="input" type="password" id="password_confirm" name="password_confirm" minlength="8" maxlength="72" required autocomplete="new-password">
                </div>
            </div>
        </div>
        <div class="card__foot">
            <button type="submit" class="btn"><i class="fa-solid fa-key"></i> Đặt mật khẩu mới</button>
        </div>
    </form>
<?php endif ?>
