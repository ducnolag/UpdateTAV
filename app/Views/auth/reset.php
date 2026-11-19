<?php use App\Core\View; ?>
<div class="auth-card">
    <h1>Đặt lại mật khẩu</h1>
    <p class="hint">Nhập mã 6 số đã gửi tới <strong><?= e($email) ?></strong> và mật khẩu mới.<br>Mã có hiệu lực trong 10 phút.</p>
    <form method="post" action="/quen-mat-khau/xac-nhan">
        <?= csrf_field() ?>
        <input class="code-input" type="text" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
               placeholder="••••••" required autofocus autocomplete="one-time-code">
        <input type="password" name="password" placeholder="Mật khẩu mới (từ 8 ký tự, có chữ và số)" required minlength="8" autocomplete="new-password">
        <input type="password" name="password_confirm" placeholder="Nhập lại mật khẩu mới" required minlength="8" autocomplete="new-password">
        <?php View::partial('auth/_messages') ?>
        <button class="btn-submit" type="submit">Đổi mật khẩu</button>
    </form>
    <form method="post" action="/quen-mat-khau" class="auth-links">
        <?= csrf_field() ?>
        Chưa nhận được mã? <button class="btn-link" type="submit">Gửi lại</button>
    </form>
    <div class="auth-links"><a href="/dang-nhap">Quay lại đăng nhập</a></div>
</div>
