<?php
use App\Core\View;
$isRegister = ($panel ?? 'login') === 'register';
page_meta(['title' => $isRegister ? 'Đăng ký' : 'Đăng nhập']);
$eye = static function (string $target): string {
    return '<button type="button" class="icon-btn input-wrap__btn" data-toggle-password="' . $target . '" aria-label="Hiện mật khẩu" aria-pressed="false">'
        . icon('eye') . '</button>';
};
?>
<div class="auth-card" data-auth>
  <div class="auth-tabs" role="tablist" aria-label="Đăng nhập hoặc đăng ký">
    <a class="auth-tab" href="/dang-nhap" role="tab" id="tabLogin" aria-controls="panelLogin" aria-selected="<?= $isRegister ? 'false' : 'true' ?>" data-panel="login">Đăng nhập</a>
    <a class="auth-tab" href="/dang-ky" role="tab" id="tabRegister" aria-controls="panelRegister" aria-selected="<?= $isRegister ? 'true' : 'false' ?>" data-panel="register">Đăng ký</a>
  </div>

  <!-- ĐĂNG NHẬP -->
  <section id="panelLogin" role="tabpanel" aria-labelledby="tabLogin"<?= $isRegister ? ' hidden' : '' ?>>
    <h1 class="h2 auth-title">Chào bạn quay lại</h1>
    <p class="muted auth-sub">Đăng nhập để đặt món và theo dõi đơn.</p>
    <a class="btn btn--ghost btn--block google-btn" href="/dang-nhap/google"><?= icon('log-in') ?> Đăng nhập với Google</a>
    <p class="auth-divider"><span>hoặc dùng email</span></p>
    <form class="stack-form" method="post" action="/dang-nhap">
      <?= csrf_field() ?>
      <div class="field">
        <label class="label" for="loginEmail">Email</label>
        <input class="input" id="loginEmail" type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" inputmode="email">
      </div>
      <div class="field">
        <div class="label-row"><label class="label" for="loginPassword">Mật khẩu</label><a class="link small" href="/quen-mat-khau">Quên mật khẩu?</a></div>
        <div class="input-wrap">
          <input class="input" type="password" name="password" id="loginPassword" required autocomplete="current-password">
          <?= $eye('loginPassword') ?>
        </div>
      </div>
      <?php if (!$isRegister) View::partial('auth/_messages'); ?>
      <button class="btn btn--lg btn--block" type="submit">Đăng nhập</button>
    </form>
    <p class="auth-switch">Chưa có tài khoản? <a class="link" href="/dang-ky" data-panel="register">Đăng ký</a></p>
  </section>

  <!-- ĐĂNG KÝ -->
  <section id="panelRegister" role="tabpanel" aria-labelledby="tabRegister"<?= $isRegister ? '' : ' hidden' ?>>
    <h1 class="h2 auth-title">Tạo tài khoản</h1>
    <p class="muted auth-sub">Một phút là xong, không cần xác nhận email.</p>
    <a class="btn btn--ghost btn--block google-btn" href="/dang-nhap/google"><?= icon('log-in') ?> Đăng ký với Google</a>
    <p class="auth-divider"><span>hoặc điền thông tin</span></p>
    <form class="stack-form" method="post" action="/dang-ky">
      <?= csrf_field() ?>
      <div class="field">
        <label class="label" for="regName">Họ và tên</label>
        <input class="input" id="regName" type="text" name="full_name" value="<?= e(old('full_name')) ?>" required maxlength="100" autocomplete="name">
      </div>
      <div class="field">
        <label class="label" for="regEmail">Email</label>
        <input class="input" id="regEmail" type="email" name="email" value="<?= e(old('reg_email')) ?>" required autocomplete="email" inputmode="email">
      </div>
      <div class="field">
        <label class="label" for="regPhone">Số điện thoại</label>
        <input class="input" id="regPhone" type="tel" name="phone" value="<?= e(old('phone')) ?>" required pattern="0[0-9]{9}" inputmode="tel" autocomplete="tel" aria-describedby="regPhoneHint">
        <p class="hint" id="regPhoneHint">10 chữ số, bắt đầu bằng 0.</p>
      </div>
      <div class="field">
        <label class="label" for="rePassword">Mật khẩu</label>
        <div class="input-wrap">
          <input class="input" type="password" name="password" id="rePassword" required minlength="8" autocomplete="new-password" aria-describedby="rePasswordHint">
          <?= $eye('rePassword') ?>
        </div>
        <p class="hint" id="rePasswordHint">Từ 8 ký tự, có cả chữ và số.</p>
      </div>
      <?php if ($isRegister) View::partial('auth/_messages'); ?>
      <button class="btn btn--lg btn--block" type="submit">Tạo tài khoản</button>
    </form>
    <p class="auth-switch">Đã có tài khoản? <a class="link" href="/dang-nhap" data-panel="login">Đăng nhập</a></p>
  </section>
</div>
