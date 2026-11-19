<?php
use App\Core\View;
$isRegister = ($panel ?? 'login') === 'register';
?>
<div class="container<?= $isRegister ? ' log-in' : '' ?>">
    <div class="mobile-toggle">
        <button type="button" class="btn<?= $isRegister ? '' : ' active' ?>" onclick="setPanel(false)">Đăng nhập</button>
        <button type="button" class="btn<?= $isRegister ? ' active' : '' ?>" onclick="setPanel(true)">Đăng ký</button>
    </div>

    <div class="container-forms">
        <div class="container-info">
            <div class="info-item">
                <p>Đã có tài khoản?</p>
                <button type="button" class="btn" onclick="toggleForms()">Đăng nhập</button>
            </div>
            <div class="info-item">
                <p>Chưa có tài khoản?</p>
                <button type="button" class="btn" onclick="toggleForms()">Đăng ký</button>
            </div>
        </div>

        <div class="container-form">
            <!-- ĐĂNG NHẬP -->
            <form class="form-item log-in" method="post" action="/dang-nhap">
                <?= csrf_field() ?>
                <h1>Đăng nhập</h1>
                <div class="input-container">
                    <input type="email" name="email" placeholder="Email" value="<?= e(old('email')) ?>" required autocomplete="email" />
                    <i class="fas fa-envelope input-icon"></i>
                </div>
                <div class="password-container">
                    <input type="password" name="password" id="loginPassword" placeholder="Mật khẩu" required autocomplete="current-password" />
                    <i class="fas fa-lock input-icon"></i>
                    <i class="fas fa-eye-slash toggle-password" onclick="togglePasswordVisibility('loginPassword', this)"></i>
                </div>
                <a class="form-link" href="/quen-mat-khau">Quên mật khẩu?</a>
                <?php if (!$isRegister) View::partial('auth/_messages'); else echo '<div class="message"></div>'; ?>
                <button class="btn btn-submit" type="submit">Đăng nhập</button>

                <div class="divider"><span>hoặc</span></div>

                <div class="social-login">
                    <a class="social-btn google" href="/dang-nhap/google">
                        <i class="fab fa-google"></i><span>Đăng nhập với Google</span>
                    </a>
                    <a class="social-btn otp" href="/dang-nhap/otp">
                        <i class="fas fa-envelope-open-text"></i><span>Nhận mã qua email</span>
                    </a>
                </div>
            </form>

            <!-- ĐĂNG KÝ -->
            <form class="form-item sign-up" method="post" action="/dang-ky">
                <?= csrf_field() ?>
                <h1>Đăng ký</h1>
                <div class="input-container">
                    <input type="text" name="full_name" placeholder="Họ và tên" value="<?= e(old('full_name')) ?>" required maxlength="100" autocomplete="name" />
                    <i class="fas fa-user input-icon"></i>
                </div>
                <div class="input-container">
                    <input type="email" name="email" placeholder="Email" value="<?= e(old('reg_email')) ?>" required autocomplete="email" />
                    <i class="fas fa-envelope input-icon"></i>
                </div>
                <div class="input-container">
                    <input type="tel" name="phone" placeholder="Số điện thoại" value="<?= e(old('phone')) ?>" required pattern="0[0-9]{9}" title="10 chữ số, bắt đầu bằng 0" autocomplete="tel" />
                    <i class="fas fa-phone input-icon"></i>
                </div>
                <div class="password-container">
                    <input type="password" name="password" id="rePassword" placeholder="Mật khẩu (từ 8 ký tự, có chữ và số)" required minlength="8" autocomplete="new-password" />
                    <i class="fas fa-lock input-icon"></i>
                    <i class="fas fa-eye-slash toggle-password" onclick="togglePasswordVisibility('rePassword', this)"></i>
                </div>
                <?php if ($isRegister) View::partial('auth/_messages'); else echo '<div class="message"></div>'; ?>
                <button class="btn btn-submit" type="submit">Đăng ký</button>

                <div class="divider"><span>hoặc</span></div>

                <div class="social-login">
                    <a class="social-btn google" href="/dang-nhap/google">
                        <i class="fab fa-google"></i><span>Đăng ký với Google</span>
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>
