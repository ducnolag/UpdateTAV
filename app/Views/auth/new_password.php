<?php
/**
 * UC-1.4 bước 7-8: màn đặt mật khẩu mới, chỉ mở sau khi đã nhập đúng mã ở màn trước (auth/reset).
 *
 * @var string $email
 */
use App\Core\View;
page_meta(['title' => 'Đặt lại mật khẩu']);
?>
<div class="auth-card">
  <h1 class="h2 auth-title">Đặt mật khẩu mới</h1>
  <p class="auth-sub">Mã xác nhận đúng. Nhập mật khẩu mới cho tài khoản <strong><?= e($email) ?></strong>.</p>
  <form class="stack-form" method="post" action="/quen-mat-khau/mat-khau-moi">
    <?= csrf_field() ?>
    <div class="field">
      <label class="label" for="resetPassword">Mật khẩu mới</label>
      <input class="input" id="resetPassword" type="password" name="password" required minlength="8" maxlength="72" autofocus autocomplete="new-password" aria-describedby="resetPasswordHint">
      <p class="hint" id="resetPasswordHint">8–72 ký tự, có cả chữ và số.</p>
    </div>
    <div class="field">
      <label class="label" for="resetConfirm">Nhập lại mật khẩu mới</label>
      <input class="input" id="resetConfirm" type="password" name="password_confirm" required minlength="8" maxlength="72" autocomplete="new-password">
    </div>
    <?php View::partial('auth/_messages') ?>
    <button class="btn btn--lg btn--block" type="submit">Đổi mật khẩu</button>
  </form>
  <p class="auth-switch"><a class="link" href="/quen-mat-khau/xac-nhan">Quay lại nhập mã</a> · <a class="link" href="/dang-nhap">Quay lại đăng nhập</a></p>
</div>
