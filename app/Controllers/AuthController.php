<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\ValidationException;
use App\Services\AuthService;
use App\Services\GoogleOAuthService;

class AuthController extends Controller
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    // ---------- Đăng nhập / đăng ký (chung một trang, hai bảng) ----------

    public function showLogin(): void
    {
        $this->showAuthPage('login');
    }

    public function showRegister(): void
    {
        $this->showAuthPage('register');
    }

    private function showAuthPage(string $panel): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        $this->view('auth/login', [
            'title' => $panel === 'login' ? 'Đăng nhập' : 'Đăng ký',
            'panel' => flash('panel') ?? $panel,
        ], 'layouts/auth');
    }

    public function login(): void
    {
        $email = (string) ($_POST['email'] ?? '');
        try {
            $result = $this->auth->loginWithPassword($email, (string) ($_POST['password'] ?? ''));
        } catch (ValidationException $e) {
            $this->fail('/dang-nhap', $e->getMessage(), ['email' => $email], 'login');
        }
        if ($result === 'verify') {
            Session::set('otp_email', mb_strtolower(trim($email)));
            flash('info', 'Tài khoản chưa xác thực email. Chúng tôi vừa gửi mã xác nhận tới email của bạn.');
            redirect('/dang-nhap/otp/xac-nhan');
        }
        $this->redirectAfterLogin();
    }

    public function register(): void
    {
        $input = [
            'full_name' => (string) ($_POST['full_name'] ?? ''),
            'reg_email' => (string) ($_POST['email'] ?? ''),
            'phone'     => (string) ($_POST['phone'] ?? ''),
        ];
        try {
            $this->auth->register($input['full_name'], $input['reg_email'], $input['phone'], (string) ($_POST['password'] ?? ''));
        } catch (ValidationException $e) {
            $this->fail('/dang-ky', $e->getMessage(), $input, 'register');
        } catch (\RuntimeException $e) {
            error_log($e);
            $this->fail('/dang-ky', 'Không gửi được email xác nhận. Vui lòng thử lại sau.', $input, 'register');
        }
        Session::set('otp_email', mb_strtolower(trim($input['reg_email'])));
        flash('info', 'Chúng tôi vừa gửi mã xác nhận tới email của bạn.');
        redirect('/dang-nhap/otp/xac-nhan');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/');
    }

    // ---------- Mã OTP qua email ----------

    public function showOtp(): void
    {
        if (Auth::check()) {
            redirect('/');
        }
        $this->view('auth/otp', ['title' => 'Đăng nhập bằng mã email'], 'layouts/auth');
    }

    public function sendOtp(): void
    {
        $email = (string) ($_POST['email'] ?? Session::get('otp_email', ''));
        $back  = isset($_POST['resend']) ? '/dang-nhap/otp/xac-nhan' : '/dang-nhap/otp';
        try {
            $this->auth->sendLoginCode($email);
        } catch (ValidationException $e) {
            $this->fail($back, $e->getMessage(), ['email' => $email]);
        } catch (\RuntimeException $e) {
            error_log($e);
            $this->fail($back, 'Không gửi được email. Vui lòng thử lại sau.', ['email' => $email]);
        }
        Session::set('otp_email', mb_strtolower(trim($email)));
        flash('info', 'Đã gửi mã xác nhận. Vui lòng kiểm tra hộp thư (kể cả mục Thư rác).');
        redirect('/dang-nhap/otp/xac-nhan');
    }

    public function showVerify(): void
    {
        $email = Session::get('otp_email');
        if (!$email) {
            redirect('/dang-nhap/otp');
        }
        $this->view('auth/verify', ['title' => 'Nhập mã xác nhận', 'email' => $email], 'layouts/auth');
    }

    public function verifyOtp(): void
    {
        $email = Session::get('otp_email');
        if (!$email) {
            redirect('/dang-nhap/otp');
        }
        try {
            $this->auth->verifyLoginCode($email, (string) ($_POST['code'] ?? ''));
        } catch (ValidationException $e) {
            $this->fail('/dang-nhap/otp/xac-nhan', $e->getMessage());
        }
        Session::forget('otp_email');
        $this->redirectAfterLogin();
    }

    // ---------- Google ----------

    public function google(): void
    {
        if (!env('GOOGLE_CLIENT_ID') || !env('GOOGLE_CLIENT_SECRET')) {
            $this->fail('/dang-nhap', 'Chưa cấu hình đăng nhập Google.');
        }
        redirect((new GoogleOAuthService())->authorizationUrl());
    }

    public function googleCallback(): void
    {
        if (isset($_GET['error']) || empty($_GET['code'])) {
            $this->fail('/dang-nhap', 'Bạn đã huỷ đăng nhập bằng Google.');
        }
        try {
            $profile = (new GoogleOAuthService())->fetchProfile((string) $_GET['code'], (string) ($_GET['state'] ?? ''));
            $this->auth->loginWithGoogle($profile);
        } catch (ValidationException $e) {
            $this->fail('/dang-nhap', $e->getMessage());
        }
        $this->redirectAfterLogin();
    }

    // ---------- Quên mật khẩu ----------

    public function showForgot(): void
    {
        $this->view('auth/forgot', ['title' => 'Quên mật khẩu'], 'layouts/auth');
    }

    public function sendReset(): void
    {
        try {
            $this->auth->requestPasswordReset((string) ($_POST['email'] ?? ''));
        } catch (ValidationException $e) {
            $this->fail('/quen-mat-khau', $e->getMessage());
        } catch (\RuntimeException $e) {
            error_log($e);
            $this->fail('/quen-mat-khau', 'Không gửi được email. Vui lòng thử lại sau.');
        }
        // Thông báo giống nhau dù email có tồn tại hay không, để không lộ danh sách tài khoản
        flash('info', 'Nếu email này đã đăng ký, chúng tôi đã gửi hướng dẫn đặt lại mật khẩu. Vui lòng kiểm tra hộp thư.');
        redirect('/quen-mat-khau');
    }

    public function showReset(string $token): void
    {
        if (!$this->auth->isValidResetToken($token)) {
            $this->fail('/quen-mat-khau', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
        }
        $this->view('auth/reset', ['title' => 'Đặt lại mật khẩu', 'token' => $token], 'layouts/auth');
    }

    public function reset(): void
    {
        $token = (string) ($_POST['token'] ?? '');
        try {
            if (($_POST['password'] ?? '') !== ($_POST['password_confirm'] ?? '')) {
                throw new ValidationException('Hai mật khẩu nhập không khớp.');
            }
            $this->auth->resetPassword($token, (string) $_POST['password']);
        } catch (ValidationException $e) {
            $this->fail('/dat-lai-mat-khau/' . rawurlencode($token), $e->getMessage());
        }
        flash('info', 'Đã đổi mật khẩu. Bạn hãy đăng nhập bằng mật khẩu mới.');
        redirect('/dang-nhap');
    }

    // ---------- Dùng chung ----------

    /** Quay lại form kèm thông báo lỗi và dữ liệu đã nhập (không bao giờ điền lại mật khẩu). */
    private function fail(string $to, string $message, array $old = [], ?string $panel = null): void
    {
        flash('error', $message);
        flash('_old', $old);
        if ($panel) {
            flash('panel', $panel);
        }
        redirect($to);
    }

    /** Về trang người dùng định vào trước khi bị yêu cầu đăng nhập; chỉ nhận đường dẫn nội bộ. */
    private function redirectAfterLogin(): void
    {
        $url = (string) Session::get('intended_url', '/');
        Session::forget('intended_url');
        if ($url === '' || $url[0] !== '/' || strncmp($url, '//', 2) === 0) {
            $url = '/';
        }
        redirect($url);
    }
}
