<?php use App\Core\View; ?>
<div class="auth-card">
    <h1>Đặt lại mật khẩu</h1>
    <p class="hint">Mật khẩu mới từ 8 ký tự, có cả chữ và số.</p>
    <form method="post" action="/dat-lai-mat-khau">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <input type="password" name="password" placeholder="Mật khẩu mới" required minlength="8" autofocus autocomplete="new-password">
        <input type="password" name="password_confirm" placeholder="Nhập lại mật khẩu mới" required minlength="8" autocomplete="new-password">
        <?php View::partial('auth/_messages') ?>
        <button class="btn-submit" type="submit">Đổi mật khẩu</button>
    </form>
</div>
