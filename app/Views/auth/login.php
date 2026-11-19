<?php
/**
 * Đăng nhập và đăng ký dùng chung view: /dang-nhap hiện form đăng nhập, /dang-ky hiện form đăng ký.
 * Chuyển qua lại bằng liên kết thường nên không cần JS.
 * @var string $panel 'login' hoặc 'register'
 */
$isRegister = ($panel ?? 'login') === 'register';

// Lấy thông báo ra trước để biết có lỗi hay không (ô nhập sẽ trỏ aria-describedby tới thông báo lỗi)
ob_start();
\App\Core\View::partial('auth/_messages');
$messages = ob_get_clean();
$hasError = strpos($messages, 'id="form-error"') !== false;
$describe = $hasError ? ' aria-describedby="form-error" aria-invalid="true"' : '';

page_meta($isRegister
    ? ['title' => 'Đăng ký tài khoản', 'description' => 'Tạo tài khoản để đặt món, theo dõi đơn hàng và tích điểm tại Tiệm Ăn Vặt Ngon Nhất Thế Giới.', 'canonical' => '/dang-ky']
    : ['title' => 'Đăng nhập', 'description' => 'Đăng nhập để đặt món và theo dõi đơn hàng tại Tiệm Ăn Vặt Ngon Nhất Thế Giới.', 'canonical' => '/dang-nhap']);

// Logo chữ G chính thức của Google, giữ nguyên màu
$googleIcon = '<svg class="ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23z"/><path fill="#FBBC05" d="M5.84 14.09a6.6 6.6 0 0 1 0-4.18V7.07H2.18a11 11 0 0 0 0 9.86l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 0 0 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"/></svg>';
?>
<div class="auth-card">
<?php if (!$isRegister): ?>
    <h1 class="h1">Đăng nhập</h1>
    <p class="text-2">Chưa có tài khoản? <a class="link" href="/dang-ky">Đăng ký</a></p>

    <form class="auth-form" method="post" action="/dang-nhap">
        <?= csrf_field() ?>
        <?= $messages ?>
        <div class="field">
            <label class="field__label" for="loginEmail">Email</label>
            <input class="input" type="email" id="loginEmail" name="email" value="<?= e(old('email')) ?>" required autocomplete="email"<?= $describe ?>>
        </div>
        <div class="field">
            <label class="field__label" for="loginPassword">Mật khẩu</label>
            <div class="input-wrap">
                <input class="input" type="password" name="password" id="loginPassword" required autocomplete="current-password"<?= $describe ?>>
                <button type="button" class="input-wrap__btn" data-toggle-password="loginPassword" aria-label="Hiện mật khẩu" aria-pressed="false" hidden><?= icon('eye') ?></button>
            </div>
        </div>
        <p class="auth-form__aside"><a class="link" href="/quen-mat-khau">Quên mật khẩu?</a></p>
        <button class="btn btn--primary btn--block" type="submit">Đăng nhập</button>
    </form>

    <p class="auth-or"><span>hoặc</span></p>
    <a class="btn btn--block" href="/dang-nhap/google"><?= $googleIcon ?> Đăng nhập với Google</a>
<?php else: ?>
    <h1 class="h1">Đăng ký</h1>
    <p class="text-2">Đã có tài khoản? <a class="link" href="/dang-nhap">Đăng nhập</a></p>

    <form class="auth-form" method="post" action="/dang-ky">
        <?= csrf_field() ?>
        <?= $messages ?>
        <div class="field">
            <label class="field__label" for="regName">Họ và tên</label>
            <input class="input" type="text" id="regName" name="full_name" value="<?= e(old('full_name')) ?>" required maxlength="100" autocomplete="name"<?= $describe ?>>
        </div>
        <div class="field">
            <label class="field__label" for="regEmail">Email</label>
            <input class="input" type="email" id="regEmail" name="email" value="<?= e(old('reg_email')) ?>" required autocomplete="email"<?= $describe ?>>
        </div>
        <div class="field">
            <label class="field__label" for="regPhone">Số điện thoại</label>
            <input class="input" type="tel" id="regPhone" name="phone" value="<?= e(old('phone')) ?>" required pattern="0[0-9]{9}"
                   title="10 chữ số, bắt đầu bằng 0" autocomplete="tel" inputmode="numeric"
                   aria-describedby="regPhoneHint<?= $hasError ? ' form-error' : '' ?>">
            <p class="field__hint" id="regPhoneHint">10 chữ số, bắt đầu bằng 0. Tiệm gọi số này khi giao hàng.</p>
        </div>
        <div class="field">
            <label class="field__label" for="rePassword">Mật khẩu</label>
            <div class="input-wrap">
                <input class="input" type="password" name="password" id="rePassword" required minlength="8" autocomplete="new-password"
                       aria-describedby="rePasswordHint<?= $hasError ? ' form-error' : '' ?>">
                <button type="button" class="input-wrap__btn" data-toggle-password="rePassword" aria-label="Hiện mật khẩu" aria-pressed="false" hidden><?= icon('eye') ?></button>
            </div>
            <p class="field__hint" id="rePasswordHint">Từ 8 ký tự, có cả chữ và số.</p>
        </div>
        <button class="btn btn--primary btn--block" type="submit">Đăng ký</button>
    </form>

    <p class="auth-or"><span>hoặc</span></p>
    <a class="btn btn--block" href="/dang-nhap/google"><?= $googleIcon ?> Đăng ký với Google</a>
<?php endif ?>
</div>
