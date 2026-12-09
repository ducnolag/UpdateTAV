<?php use App\Core\View; page_meta(['title' => 'Quên mật khẩu']); ?>
<div class="auth-card">
  <h1 class="h2 auth-title">Quên mật khẩu</h1>
  <p class="auth-sub">Nhập email đã đăng ký, tiệm gửi mã 6 số để bạn đặt lại mật khẩu.</p>
  <form class="stack-form" method="post" action="/quen-mat-khau">
    <?= csrf_field() ?>
    <div class="field">
      <label class="label" for="forgotEmail">Email</label>
      <input class="input" id="forgotEmail" type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="150" autofocus autocomplete="email" inputmode="email">
    </div>
    <?php View::partial('shared/captcha', ['key' => 'forgot', 'id' => 'forgotCaptcha']) ?>
    <?php View::partial('auth/_messages') ?>
    <button class="btn btn--lg btn--block" type="submit">Gửi mã</button>
  </form>
  <p class="auth-switch"><a class="link" href="/dang-nhap">Quay lại đăng nhập</a></p>
</div>
