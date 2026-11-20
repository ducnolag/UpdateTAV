<?php
/** @var App\Models\User $user */
$success = flash('success');
$error   = flash('error');
page_meta(['title' => 'Tài khoản của tôi', 'css' => ['/css/account.css'], 'noindex' => true]);
?>
<?php App\Core\View::partial('account/_head', ['heading' => 'Tài khoản của tôi', 'active' => 'profile', 'success' => $success, 'error' => $error]) ?>

<div class="wrap page-body account-grid">
  <section class="card" aria-labelledby="profileTitle">
    <h2 class="card__title" id="profileTitle">Hồ sơ</h2>
    <form method="post" action="/tai-khoan/ho-so" class="stack-form">
      <?= csrf_field() ?>
      <div class="field">
        <label class="label" for="accEmail">Email</label>
        <input class="input" id="accEmail" type="email" value="<?= e($user->email) ?>" disabled aria-describedby="accEmailHint">
        <p class="hint" id="accEmailHint">Email dùng để đăng nhập, không đổi được.</p>
      </div>
      <div class="field">
        <label class="label" for="accName">Họ và tên</label>
        <input class="input" id="accName" type="text" name="full_name" value="<?= e($user->fullName) ?>" required maxlength="100" autocomplete="name">
      </div>
      <div class="field">
        <label class="label" for="accPhone">Số điện thoại</label>
        <input class="input" id="accPhone" type="tel" name="phone" value="<?= e($user->phone) ?>" pattern="0[0-9]{9}" inputmode="tel" autocomplete="tel" aria-describedby="accPhoneHint">
        <p class="hint" id="accPhoneHint">10 chữ số, bắt đầu bằng 0.</p>
      </div>
      <button type="submit" class="btn">Lưu thay đổi</button>
    </form>
  </section>

  <section class="card" aria-labelledby="pwTitle">
    <h2 class="card__title" id="pwTitle"><?= $user->hasPassword() ? 'Đổi mật khẩu' : 'Tạo mật khẩu' ?></h2>
    <form method="post" action="/tai-khoan/mat-khau" class="stack-form">
      <?= csrf_field() ?>
      <?php if ($user->hasPassword()): ?>
        <div class="field">
          <label class="label" for="pwCurrent">Mật khẩu hiện tại</label>
          <input class="input" id="pwCurrent" type="password" name="current_password" required autocomplete="current-password">
        </div>
      <?php else: ?>
        <p class="callout"><?= icon('info') ?><span>Bạn đang đăng nhập bằng Google. Tạo thêm mật khẩu để đăng nhập bằng email.</span></p>
      <?php endif ?>
      <div class="field">
        <label class="label" for="pwNew">Mật khẩu mới</label>
        <input class="input" id="pwNew" type="password" name="new_password" required minlength="8" autocomplete="new-password" aria-describedby="pwNewHint">
        <p class="hint" id="pwNewHint">Từ 8 ký tự, có cả chữ và số.</p>
      </div>
      <div class="field">
        <label class="label" for="pwConfirm">Nhập lại mật khẩu mới</label>
        <input class="input" id="pwConfirm" type="password" name="new_password_confirm" required minlength="8" autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn--ghost">Cập nhật mật khẩu</button>
    </form>
  </section>

  <section class="card member-card" aria-labelledby="memberTitle">
    <h2 class="card__title" id="memberTitle">Thành viên</h2>
    <dl class="member-stats">
      <div><dt>Điểm tích luỹ</dt><dd class="num"><?= e(number_format($user->points, 0, ',', '.')) ?></dd></div>
      <div><dt>Tổng chi tiêu</dt><dd class="num"><?= e(money($user->totalSpent)) ?></dd></div>
    </dl>
    <div class="member-links">
      <a class="btn btn--ghost btn--block" href="/tai-khoan/don-hang"><?= icon('receipt') ?> Đơn hàng của tôi</a>
      <a class="btn btn--ghost btn--block" href="/tai-khoan/diem"><?= icon('gift') ?> Đổi điểm lấy mã</a>
    </div>
  </section>
</div>
