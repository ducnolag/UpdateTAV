<?php
/**
 * UC-1.4 bước 5-6: màn nhập mã 6 số. Mã đúng mới sang màn đặt mật khẩu mới (auth/new_password).
 * Bên dưới là form "Gửi lại mã" (email giữ nguyên, phải nhập lại captcha).
 *
 * @var string $email
 * @var int    $ttlMinutes  thời hạn của mã (phút)
 */
use App\Core\View;
page_meta(['title' => 'Đặt lại mật khẩu']);
?>
<div class="auth-card">
  <h1 class="h2 auth-title">Nhập mã xác nhận</h1>
  <p class="auth-sub">Nhập mã 6 số đã gửi tới <strong><?= e($email) ?></strong>. Mã có hiệu lực trong <?= (int) $ttlMinutes ?> phút.</p>
  <?php View::partial('auth/_messages') ?>
  <form class="stack-form auth-actions" method="post" action="/quen-mat-khau/xac-nhan">
    <?= csrf_field() ?>
    <div class="field">
      <label class="label" for="resetCode">Mã xác nhận</label>
      <input class="input code-input" id="resetCode" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
             required autofocus autocomplete="one-time-code" aria-describedby="resetCodeHint">
      <p class="hint" id="resetCodeHint">6 chữ số trong email.</p>
    </div>
    <button class="btn btn--lg btn--block" type="submit">Xác nhận mã</button>
  </form>

  <p class="auth-divider"><span>chưa nhận được mã?</span></p>
  <form class="stack-form" method="post" action="/quen-mat-khau">
    <?= csrf_field() ?>
    <input type="hidden" name="resend" value="1">
    <?php View::partial('shared/captcha', ['key' => 'forgot_resend', 'id' => 'resendCaptcha']) ?>
    <button class="btn btn--ghost btn--block" type="submit">Gửi lại mã</button>
  </form>
  <p class="auth-switch"><a class="link" href="/dang-nhap">Quay lại đăng nhập</a></p>
</div>
