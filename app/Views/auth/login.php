<?php
/**
 * Trang Đăng nhập / Đăng ký (hai bảng trên cùng một trang), chỉ hiện cho người chưa đăng nhập.
 *
 * @var string $panel         'login' | 'register'
 * @var bool   $loginCaptcha  form đăng nhập phải hiện captcha (từ lần sai thứ 3, UC-1.2)
 */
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

  <!-- ĐĂNG NHẬP (UC-1.2) -->
  <section id="panelLogin" role="tabpanel" aria-labelledby="tabLogin"<?= $isRegister ? ' hidden' : '' ?>>
    <h1 class="h2 auth-title">Chào bạn quay lại</h1>
    <p class="auth-sub">Đăng nhập để đặt món nhanh và tích điểm.</p>
    <form class="stack-form" method="post" action="/dang-nhap">
      <?= csrf_field() ?>
      <div class="field">
        <label class="label" for="loginEmail">Email</label>
        <input class="input" id="loginEmail" type="email" name="email" value="<?= e(old('email')) ?>" required maxlength="150" autocomplete="email" inputmode="email">
      </div>
      <div class="field">
        <div class="label-row"><label class="label" for="loginPassword">Mật khẩu</label><a class="link small" href="/quen-mat-khau">Quên mật khẩu?</a></div>
        <div class="input-wrap">
          <input class="input" type="password" name="password" id="loginPassword" required autocomplete="current-password">
          <?= $eye('loginPassword') ?>
        </div>
        <?php if (!empty($loginStatus['fails'])): ?>
          <p class="hint auth-quota" id="loginQuota">Đã sai <?= (int) $loginStatus['fails'] ?>/<?= (int) $loginStatus['max'] ?> lần với email này<?= $loginStatus['left'] > 0
            ? ', còn ' . (int) $loginStatus['left'] . ' lần thử; sai đủ ' . (int) $loginStatus['max'] . ' lần sẽ khoá đăng nhập bằng mật khẩu, mở khoá qua email'
            : '; đăng nhập bằng mật khẩu đã khoá, hãy mở khoá qua email hoặc dùng Google' ?>.</p>
        <?php endif ?>
      </div>
      <?php if (!empty($loginCaptcha)) View::partial('shared/captcha', ['key' => 'login', 'id' => 'loginCaptcha']); ?>
      <?php if (!$isRegister) View::partial('auth/_messages'); ?>
      <button class="btn btn--lg btn--block" type="submit">Đăng nhập</button>
    </form>
    <p class="auth-divider"><span>hoặc</span></p>
    <a class="btn btn--ghost btn--block google-btn" href="/dang-nhap/google"><span class="google-btn__g" aria-hidden="true"><svg viewBox="0 0 48 48" width="20" height="20"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.4 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.7 6c4.5-4.2 6.9-10.3 6.9-17.7z"/><path fill="#FBBC05" d="M10.5 28.7A14.5 14.5 0 0 1 9.7 24c0-1.6.3-3.2.8-4.7l-7.9-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.3 0 11.7-2.1 15.6-5.8l-7.7-6c-2.1 1.4-4.8 2.3-7.9 2.3-6.3 0-11.6-3.9-13.5-9.5l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg></span>Tiếp tục với Google</a>
    <p class="auth-switch">Chưa có tài khoản? <a class="link" href="/dang-ky" data-panel="register">Đăng ký</a></p>
  </section>

  <!-- ĐĂNG KÝ (UC-1.1) -->
  <section id="panelRegister" role="tabpanel" aria-labelledby="tabRegister"<?= $isRegister ? '' : ' hidden' ?>>
    <h1 class="h2 auth-title">Tạo tài khoản</h1>
    <p class="auth-sub">Điền thông tin bên dưới, hoặc đăng ký nhanh bằng Google ở cuối trang.</p>
    <form class="stack-form" method="post" action="/dang-ky">
      <?= csrf_field() ?>
      <div class="field">
        <label class="label" for="regName">Họ và tên</label>
        <input class="input" id="regName" type="text" name="full_name" value="<?= e(old('full_name')) ?>" required minlength="2" maxlength="100" autocomplete="name">
      </div>
      <div class="field">
        <label class="label" for="regEmail">Email</label>
        <input class="input" id="regEmail" type="email" name="email" value="<?= e(old('reg_email')) ?>" required maxlength="150" autocomplete="email" inputmode="email" aria-describedby="regEmailHint">
        <p class="hint" id="regEmailHint">Tiệm gửi thư kích hoạt tới email này.</p>
      </div>
      <div class="field">
        <label class="label" for="regPhone">Số điện thoại</label>
        <input class="input" id="regPhone" type="tel" name="phone" value="<?= e(old('phone')) ?>" required pattern="0[0-9]{9}" maxlength="10" inputmode="tel" autocomplete="tel" aria-describedby="regPhoneHint">
        <p class="hint" id="regPhoneHint">10 chữ số, bắt đầu bằng 0.</p>
      </div>
      <div class="field">
        <label class="label" for="rePassword">Mật khẩu</label>
        <div class="input-wrap">
          <input class="input" type="password" name="password" id="rePassword" required minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="rePasswordHint">
          <?= $eye('rePassword') ?>
        </div>
        <p class="hint" id="rePasswordHint">8–72 ký tự, có cả chữ và số.</p>
      </div>
      <div class="field">
        <label class="label" for="rePasswordConfirm">Nhập lại mật khẩu</label>
        <div class="input-wrap">
          <input class="input" type="password" name="password_confirm" id="rePasswordConfirm" required minlength="8" maxlength="72" autocomplete="new-password">
          <?= $eye('rePasswordConfirm') ?>
        </div>
      </div>
      <?php View::partial('shared/captcha', ['key' => 'register', 'id' => 'regCaptcha']) ?>
      <?php if ($isRegister) View::partial('auth/_messages'); ?>
      <button class="btn btn--lg btn--block" type="submit">Đăng ký</button>
    </form>
    <p class="auth-divider"><span>hoặc</span></p>
    <a class="btn btn--ghost btn--block google-btn" href="/dang-nhap/google"><span class="google-btn__g" aria-hidden="true"><svg viewBox="0 0 48 48" width="20" height="20"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.4 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.7 6c4.5-4.2 6.9-10.3 6.9-17.7z"/><path fill="#FBBC05" d="M10.5 28.7A14.5 14.5 0 0 1 9.7 24c0-1.6.3-3.2.8-4.7l-7.9-6.1A24 24 0 0 0 0 24c0 3.9.9 7.5 2.6 10.8l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.3 0 11.7-2.1 15.6-5.8l-7.7-6c-2.1 1.4-4.8 2.3-7.9 2.3-6.3 0-11.6-3.9-13.5-9.5l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg></span>Đăng ký với Google</a>
    <p class="auth-switch">Đã có tài khoản? <a class="link" href="/dang-nhap" data-panel="login">Đăng nhập</a></p>
  </section>
</div>
