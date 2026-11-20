<?php use App\Core\View; page_meta(['title' => 'Đặt lại mật khẩu']); ?>
<div class="auth-card">
  <h1 class="h2 auth-title">Đặt lại mật khẩu</h1>
  <p class="muted auth-sub">Nhập mã 6 số đã gửi tới <strong><?= e($email) ?></strong> và mật khẩu mới. Mã có hiệu lực trong 10 phút.</p>
  <form class="stack-form" method="post" action="/quen-mat-khau/xac-nhan">
    <?= csrf_field() ?>
    <div class="field">
      <label class="label" for="resetCode">Mã xác nhận</label>
      <input class="input code-input" id="resetCode" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
             required autofocus autocomplete="one-time-code" aria-describedby="resetCodeHint">
      <p class="hint" id="resetCodeHint">6 chữ số trong email.</p>
    </div>
    <div class="field">
      <label class="label" for="resetPassword">Mật khẩu mới</label>
      <input class="input" id="resetPassword" type="password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="resetPasswordHint">
      <p class="hint" id="resetPasswordHint">Từ 8 ký tự, có cả chữ và số.</p>
    </div>
    <div class="field">
      <label class="label" for="resetConfirm">Nhập lại mật khẩu mới</label>
      <input class="input" id="resetConfirm" type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
    </div>
    <?php View::partial('auth/_messages') ?>
    <button class="btn btn--lg btn--block" type="submit">Đổi mật khẩu</button>
  </form>
  <form method="post" action="/quen-mat-khau" class="auth-switch">
    <?= csrf_field() ?>
    Chưa nhận được mã? <button class="link" type="submit">Gửi lại</button>
  </form>
  <p class="auth-switch"><a class="link" href="/dang-nhap">Quay lại đăng nhập</a></p>
</div>
