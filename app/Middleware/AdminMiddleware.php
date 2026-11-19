<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Session;

/**
 * Cổng vào trang quản trị: new AdminMiddleware('owner') hoặc new AdminMiddleware('owner', 'staff').
 *
 * Session chỉ nhớ vai trò lúc đăng nhập. Với trang quản trị như vậy là chưa đủ: nhân viên vừa bị khoá
 * hoặc bị hạ quyền vẫn còn phiên cũ. Vì thế mỗi request quản trị đọc lại tài khoản từ CSDL
 * rồi mới kiểm tra vai trò bằng RoleMiddleware.
 */
class AdminMiddleware
{
    private array $roles;

    public function __construct(string ...$roles)
    {
        $this->roles = $roles;
    }

    public function handle(): void
    {
        // AuthMiddleware đã đọc lại tài khoản từ CSDL và đăng xuất nếu tài khoản bị khoá/bị xoá
        (new AuthMiddleware())->handle();

        $user = AuthMiddleware::user();
        if ($user !== null && $user->role !== Auth::role()) {
            Session::set('user_role', $user->role);
        }

        (new RoleMiddleware(...$this->roles))->handle();
    }
}
