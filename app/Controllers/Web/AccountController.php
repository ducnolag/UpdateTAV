<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Services\Account\AuthService;

class AccountController extends Controller
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function index(): void
    {
        $this->view('account/index', [
            'title' => 'Tài khoản của tôi',
            'user'  => $this->auth->currentUser(),
        ]);
    }

    public function updateProfile(): void
    {
        try {
            $this->auth->updateProfile(Auth::id(), (string) ($_POST['full_name'] ?? ''), (string) ($_POST['phone'] ?? ''));
            flash('success', 'Đã cập nhật hồ sơ.');
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/tai-khoan');
    }

    public function changePassword(): void
    {
        try {
            if (($_POST['new_password'] ?? '') !== ($_POST['new_password_confirm'] ?? '')) {
                throw new ValidationException('Hai mật khẩu mới nhập không khớp.');
            }
            $this->auth->changePassword(Auth::id(), (string) ($_POST['current_password'] ?? ''), (string) $_POST['new_password']);
            flash('success', 'Đã đổi mật khẩu.');
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/tai-khoan');
    }
}
