<?php use App\Core\View; ?>
<div class="auth-card">
    <h1>Đăng nhập bằng mã email</h1>
    <p class="hint">Nhập email, chúng tôi gửi cho bạn mã 6 số để đăng nhập. Không cần mật khẩu.</p>
    <form method="post" action="/dang-nhap/otp">
        <?= csrf_field() ?>
        <input type="email" name="email" placeholder="Email của bạn" value="<?= e(old('email')) ?>" required autofocus autocomplete="email">
        <?php View::partial('auth/_messages') ?>
        <button class="btn-submit" type="submit">Gửi mã</button>
    </form>
    <div class="auth-links"><a href="/dang-nhap">Quay lại đăng nhập</a></div>
</div>
