<?php use App\Core\View; ?>
<div class="auth-card">
    <h1>Nhập mã xác nhận</h1>
    <p class="hint">Mã 6 số đã được gửi tới <strong><?= e($email) ?></strong>.<br>Mã có hiệu lực trong 10 phút.</p>
    <form method="post" action="/dang-nhap/otp/xac-nhan">
        <?= csrf_field() ?>
        <input class="code-input" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
               placeholder="••••••" required autofocus autocomplete="one-time-code">
        <?php View::partial('auth/_messages') ?>
        <button class="btn-submit" type="submit">Xác nhận</button>
    </form>
    <form method="post" action="/dang-nhap/otp" class="auth-links">
        <?= csrf_field() ?>
        <input type="hidden" name="resend" value="1">
        Chưa nhận được mã? <button class="btn-link" type="submit">Gửi lại</button>
    </form>
    <div class="auth-links"><a href="/dang-nhap">Quay lại đăng nhập</a></div>
</div>
