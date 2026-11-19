<?php
use App\Core\View;

page_meta(['title' => 'Quên mật khẩu', 'description' => 'Nhận mã 6 số qua email để đặt lại mật khẩu tài khoản Tiệm Ăn Vặt Ngon Nhất Thế Giới.', 'canonical' => '/quen-mat-khau']);
?>
<div class="auth-card">
    <h1 class="h1">Quên mật khẩu</h1>
    <p class="text-2">Nhập email đã đăng ký. Tiệm gửi mã 6 số để bạn đặt lại mật khẩu.</p>
    <form class="auth-form" method="post" action="/quen-mat-khau">
        <?= csrf_field() ?>
        <?php View::partial('auth/_messages') ?>
        <div class="field">
            <label class="field__label" for="forgotEmail">Email</label>
            <input class="input" type="email" id="forgotEmail" name="email" value="<?= e(old('email')) ?>" required autofocus autocomplete="email">
        </div>
        <button class="btn btn--primary btn--block" type="submit">Gửi mã</button>
    </form>
    <p class="auth-foot"><a class="link" href="/dang-nhap">Quay lại đăng nhập</a></p>
</div>
