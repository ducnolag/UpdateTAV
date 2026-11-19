<?php
use App\Core\View;

/** @var string $email */
page_meta(['title' => 'Đặt lại mật khẩu', 'description' => 'Nhập mã 6 số và mật khẩu mới.', 'canonical' => '/quen-mat-khau/xac-nhan']);
?>
<div class="auth-card">
    <h1 class="h1">Đặt lại mật khẩu</h1>
    <p class="text-2">Nhập mã 6 số đã gửi tới <strong><?= e($email) ?></strong>. Mã dùng được trong 10 phút.</p>
    <form class="auth-form" method="post" action="/quen-mat-khau/xac-nhan">
        <?= csrf_field() ?>
        <?php View::partial('auth/_messages') ?>
        <div class="field">
            <label class="field__label" for="resetCode">Mã 6 số</label>
            <input class="input code-input" type="text" id="resetCode" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                   required autofocus autocomplete="one-time-code">
        </div>
        <div class="field">
            <label class="field__label" for="resetPassword">Mật khẩu mới</label>
            <div class="input-wrap">
                <input class="input" type="password" id="resetPassword" name="password" required minlength="8" autocomplete="new-password" aria-describedby="resetPasswordHint">
                <button type="button" class="input-wrap__btn" data-toggle-password="resetPassword" aria-label="Hiện mật khẩu" aria-pressed="false" hidden><?= icon('eye') ?></button>
            </div>
            <p class="field__hint" id="resetPasswordHint">Từ 8 ký tự, có cả chữ và số.</p>
        </div>
        <div class="field">
            <label class="field__label" for="resetPassword2">Nhập lại mật khẩu mới</label>
            <input class="input" type="password" id="resetPassword2" name="password_confirm" required minlength="8" autocomplete="new-password">
        </div>
        <button class="btn btn--primary btn--block" type="submit">Đổi mật khẩu</button>
    </form>
    <form method="post" action="/quen-mat-khau" class="auth-foot">
        <?= csrf_field() ?>
        Chưa nhận được mã? <button class="auth-linkbtn link" type="submit">Gửi lại</button>
    </form>
    <p class="auth-foot"><a class="link" href="/dang-nhap">Quay lại đăng nhập</a></p>
</div>
