<?php
namespace App\Middleware;

use App\Core\Auth;
use App\Core\Session;
use App\Models\User;

/**
 * Cổng vào khu vực nội bộ, nhận danh sách vai trò được phép:
 *   new AdminMiddleware('owner')               chỉ chủ tiệm
 *   new AdminMiddleware('owner', 'staff')      chủ tiệm + nhân viên
 *   new AdminMiddleware('warehouse')           nhân viên kho (và chủ tiệm)
 *
 * Chủ tiệm luôn có mọi quyền của các vai trò khác, nên luôn được đi tiếp dù có được liệt kê hay không.
 * Khách chưa đăng nhập -> /dang-nhap; vai trò không được phép (kể cả người giao hàng mở /admin) -> trang 403
 * "Bạn không có quyền xem trang này". Trang /giao-hang dùng lớp con ShipperMiddleware.
 *
 * Session chỉ nhớ vai trò lúc đăng nhập. Với khu vực nội bộ như vậy là chưa đủ: nhân viên vừa bị khoá
 * hoặc bị đổi vai trò vẫn còn phiên cũ. Vì thế mỗi request đọc lại tài khoản từ CSDL
 * rồi mới kiểm tra vai trò bằng RoleMiddleware (khoá / đổi vai trò có hiệu lực ngay lần bấm kế tiếp).
 */
class AdminMiddleware
{
    private array $roles;

    public function __construct(string ...$roles)
    {
        if (!in_array(User::ROLE_OWNER, $roles, true)) {
            $roles[] = User::ROLE_OWNER;
        }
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
