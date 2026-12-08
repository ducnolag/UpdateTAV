<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Core\ValidationException;
use App\Services\Account\AuthService;
use App\Services\Account\GoogleOAuthService;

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
            $this->auth->loginWithPassword($email, (string) ($_POST['password'] ?? ''));
        } catch (ValidationException $e) {
            $this->fail('/dang-nhap', $e->getMessage(), ['email' => $email], 'login');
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
        }
        $this->redirectAfterLogin();
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/');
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

    // ---------- Quên mật khẩu: nhập email -> nhận mã 6 số -> nhập mã và mật khẩu mới ----------

    public function showForgot(): void
    {
        $this->view('auth/forgot', ['title' => 'Quên mật khẩu'], 'layouts/auth');
    }

    public function sendResetCode(): void
    {
        $email = (string) ($_POST['email'] ?? Session::get('reset_email', ''));
        try {
            $this->auth->requestPasswordReset($email);
        } catch (ValidationException $e) {
            $this->fail('/quen-mat-khau', $e->getMessage(), ['email' => $email]);
        }
        Session::set('reset_email', mb_strtolower(trim($email)));
        // Thông báo giống nhau dù email có tồn tại hay không, để không lộ danh sách tài khoản
        flash('info', 'Nếu email này đã đăng ký, mã đặt lại mật khẩu đã được gửi. Vui lòng kiểm tra hộp thư (kể cả mục Thư rác).');
        redirect('/quen-mat-khau/xac-nhan');
    }

    public function showReset(): void
    {
        $email = Session::get('reset_email');
        if (!$email) {
            redirect('/quen-mat-khau');
        }
        $this->view('auth/reset', ['title' => 'Đặt lại mật khẩu', 'email' => $email], 'layouts/auth');
    }

    public function reset(): void
    {
        $email = Session::get('reset_email');
        if (!$email) {
            redirect('/quen-mat-khau');
        }
        try {
            if (($_POST['password'] ?? '') !== ($_POST['password_confirm'] ?? '')) {
                throw new ValidationException('Hai mật khẩu nhập không khớp.');
            }
            $this->auth->resetPasswordWithCode($email, (string) ($_POST['code'] ?? ''), (string) $_POST['password']);
        } catch (ValidationException $e) {
            $this->fail('/quen-mat-khau/xac-nhan', $e->getMessage());
        }
        Session::forget('reset_email');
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
