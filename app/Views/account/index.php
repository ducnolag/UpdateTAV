<?php
/**
 * Tài khoản: phần đầu là "thẻ thành viên" (điểm, chi tiêu, lối sang đơn hàng), bên dưới là hai form.
 * @var App\Models\User $user
 */
$success = flash('success');
$error   = flash('error');

page_meta([
    'title'       => 'Tài khoản của tôi',
    'description' => 'Hồ sơ, mật khẩu và điểm thành viên của bạn tại Tiệm Ăn Vặt Ngon Nhất Thế Giới.',
    'noindex'     => true,
    'css'         => ['/css/account.css'],
]);
?>
<div class="wrap account">
  <header class="account__head">
    <h1 class="h1">Tài khoản</h1>
    <p class="text-2"><?= e($user->fullName) ?> · <?= e($user->email) ?></p>
  </header>

  <?php if ($success): ?><p class="alert alert--ok" role="status"><?= icon('circle-check') ?> <?= e($success) ?></p><?php endif ?>
  <?php if ($error): ?><p class="alert alert--err" role="alert" id="form-error"><?= icon('circle-alert') ?> <?= e($error) ?></p><?php endif ?>

  <section class="member" aria-labelledby="member-title">
    <h2 class="sr-only" id="member-title">Thành viên</h2>
    <dl class="member__stats">
      <div>
        <dt>Điểm tích luỹ</dt>
        <dd class="num"><?= e(number_format($user->points, 0, ',', '.')) ?></dd>
      </div>
      <div>
        <dt>Tổng chi tiêu</dt>
        <dd class="num"><?= e(money($user->totalSpent)) ?></dd>
      </div>
    </dl>
    <a class="btn btn--dark" href="/tai-khoan/don-hang"><?= icon('receipt') ?> Đơn hàng của tôi</a>
  </section>

  <div class="account__forms">
    <section aria-labelledby="profile-title">
      <h2 class="h3" id="profile-title">Hồ sơ</h2>
      <form method="post" action="/tai-khoan/ho-so">
        <?= csrf_field() ?>
        <div class="field">
          <label class="field__label" for="accEmail">Email <small>không đổi được</small></label>
          <input class="input" type="email" id="accEmail" value="<?= e($user->email) ?>" disabled>
        </div>
        <div class="field">
          <label class="field__label" for="accName">Họ và tên</label>
          <input class="input" type="text" id="accName" name="full_name" value="<?= e($user->fullName) ?>" required maxlength="100" autocomplete="name">
        </div>
        <div class="field">
          <label class="field__label" for="accPhone">Số điện thoại</label>
          <input class="input" type="tel" id="accPhone" name="phone" value="<?= e($user->phone) ?>" pattern="0[0-9]{9}"
                 title="10 chữ số, bắt đầu bằng 0" autocomplete="tel" inputmode="numeric" aria-describedby="accPhoneHint">
          <p class="field__hint" id="accPhoneHint">10 chữ số, bắt đầu bằng 0.</p>
        </div>
        <button class="btn" type="submit">Lưu hồ sơ</button>
      </form>
    </section>

    <section aria-labelledby="password-title">
      <h2 class="h3" id="password-title"><?= $user->hasPassword() ? 'Đổi mật khẩu' : 'Tạo mật khẩu' ?></h2>
      <form method="post" action="/tai-khoan/mat-khau">
        <?= csrf_field() ?>
        <?php if ($user->hasPassword()): ?>
          <div class="field">
            <label class="field__label" for="accCurrent">Mật khẩu hiện tại</label>
            <input class="input" type="password" id="accCurrent" name="current_password" required autocomplete="current-password">
          </div>
        <?php else: ?>
          <p class="text-2 small">Bạn đang đăng nhập bằng Google. Tạo thêm mật khẩu nếu muốn đăng nhập bằng email.</p>
        <?php endif ?>
        <div class="field">
          <label class="field__label" for="accNew">Mật khẩu mới</label>
          <input class="input" type="password" id="accNew" name="new_password" required minlength="8" autocomplete="new-password" aria-describedby="accNewHint">
          <p class="field__hint" id="accNewHint">Từ 8 ký tự, có cả chữ và số.</p>
        </div>
        <div class="field">
          <label class="field__label" for="accNew2">Nhập lại mật khẩu mới</label>
          <input class="input" type="password" id="accNew2" name="new_password_confirm" required minlength="8" autocomplete="new-password">
        </div>
        <button class="btn" type="submit">Cập nhật mật khẩu</button>
      </form>
    </section>
  </div>
</div>
