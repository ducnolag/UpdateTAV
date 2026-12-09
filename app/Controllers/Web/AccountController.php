<?php
namespace App\Controllers\Web;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\ValidationException;
use App\Models\User;
use App\Services\Account\AuthService;

/** UC-1.6 Quản lý hồ sơ, đổi mật khẩu: trang /tai-khoan dùng chung cho khách hàng và mọi vai trò nội bộ. */
class AccountController extends Controller
{
    private AuthService $auth;

    public function __construct()
    {
        $this->auth = new AuthService();
    }

    public function index(): void
    {
        $user       = $this->auth->currentUser();
        $isCustomer = $user->role === User::ROLE_CUSTOMER;
        $this->view('account/index', [
            'title'         => 'Tài khoản của tôi',
            'user'          => $user,
            // Thẻ Thành viên (hạng, điểm) chỉ dành cho khách hàng; vai trò nội bộ không có hạng thành viên (D-47)
            'isCustomer'    => $isCustomer,
            'tierName'      => $isCustomer ? $this->auth->tierName($user->id) : null,
            'phoneRequired' => $this->auth->phoneRequired($user),
        ]);
    }

    public function updateProfile(): void
    {
        $input = [
            'full_name' => (string) ($_POST['full_name'] ?? ''),
            'phone'     => (string) ($_POST['phone'] ?? ''),
        ];
        try {
            $this->auth->updateProfile(Auth::id(), $input['full_name'], $input['phone']);
            flash('success', 'Đã cập nhật hồ sơ.');
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
            flash('_old', $input);      // giữ nội dung đã nhập
        }
        redirect('/tai-khoan');
    }

    public function changePassword(): void
    {
        try {
            $this->auth->changePassword(
                Auth::id(),
                (string) ($_POST['current_password'] ?? ''),
                (string) ($_POST['new_password'] ?? ''),
                (string) ($_POST['new_password_confirm'] ?? '')
            );
            flash('success', 'Đã đổi mật khẩu.');
        } catch (ValidationException $e) {
            flash('error', $e->getMessage());
        }
        redirect('/tai-khoan');
    }
}
