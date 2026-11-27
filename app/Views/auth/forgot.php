<?php use App\Core\View; ?>
<div class="auth-card">
    <h1>Quên mật khẩu</h1>
    <p class="hint">Nhập email đã đăng ký, chúng tôi sẽ gửi mã 6 số để bạn đặt lại mật khẩu.</p>
    <form method="post" action="/quen-mat-khau">
        <?= csrf_field() ?>
        <input type="email" name="email" placeholder="Email của bạn" value="<?= e(old('email')) ?>" required autofocus autocomplete="email">
        <?php View::partial('auth/_captcha', ['form' => 'forgot']) ?>
        <?php View::partial('auth/_messages') ?>
        <button class="btn-submit" type="submit">Gửi mã</button>
    </form>
    <div class="auth-links"><a href="/dang-nhap">Quay lại đăng nhập</a></div>
</div>
