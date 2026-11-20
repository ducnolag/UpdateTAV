<?php
/** @var App\Models\User $user */
$success = flash('success');
$error   = flash('error');
?>
<link rel="stylesheet" href="/css/account.css">
<section class="account-page">
  <div class="account-wrap">
    <h1>Tài khoản của tôi</h1>
    <?php App\Core\View::partial('account/_nav', ['active' => 'profile']) ?>

    <?php if ($success): ?><div class="account-alert ok" role="status"><?= e($success) ?></div><?php endif ?>
    <?php if ($error): ?><div class="account-alert err" role="alert"><?= e($error) ?></div><?php endif ?>

    <div class="account-grid">
      <div class="account-card">
        <h2>Hồ sơ</h2>
        <form method="post" action="/tai-khoan/ho-so">
          <?= csrf_field() ?>
          <label>Email
            <input type="email" value="<?= e($user->email) ?>" disabled>
          </label>
          <label>Họ và tên
            <input type="text" name="full_name" value="<?= e($user->fullName) ?>" required maxlength="100">
          </label>
          <label>Số điện thoại
            <input type="tel" name="phone" value="<?= e($user->phone) ?>" pattern="0[0-9]{9}" title="10 chữ số, bắt đầu bằng 0">
          </label>
          <button type="submit">Lưu thay đổi</button>
        </form>
      </div>

      <div class="account-card">
        <h2><?= $user->hasPassword() ? 'Đổi mật khẩu' : 'Tạo mật khẩu' ?></h2>
        <form method="post" action="/tai-khoan/mat-khau">
          <?= csrf_field() ?>
          <?php if ($user->hasPassword()): ?>
            <label>Mật khẩu hiện tại
              <input type="password" name="current_password" required autocomplete="current-password">
            </label>
          <?php else: ?>
            <p class="account-note">Tài khoản của bạn đang đăng nhập bằng Google. Bạn có thể tạo thêm mật khẩu.</p>
          <?php endif ?>
          <label>Mật khẩu mới
            <input type="password" name="new_password" required minlength="8" autocomplete="new-password">
          </label>
          <label>Nhập lại mật khẩu mới
            <input type="password" name="new_password_confirm" required minlength="8" autocomplete="new-password">
          </label>
          <button type="submit">Cập nhật mật khẩu</button>
        </form>
      </div>

      <div class="account-card">
        <h2>Thành viên</h2>
        <p>Điểm tích luỹ: <strong><?= number_format($user->points, 0, ',', '.') ?></strong></p>
        <p>Tổng chi tiêu: <strong><?= money($user->totalSpent) ?></strong></p>
        <p><a href="/tai-khoan/don-hang" class="account-link"><i class="fa-solid fa-receipt"></i> Đơn hàng của tôi</a></p>
        <p><a href="/tai-khoan/diem" class="account-link"><i class="fa-solid fa-star"></i> Điểm &amp; ưu đãi</a></p>
      </div>
    </div>
  </div>
</section>
