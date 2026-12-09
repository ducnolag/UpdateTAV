<?php
namespace App\Middleware;

use App\Models\User;

/**
 * Cổng vào trang Giao hàng (/giao-hang): người giao hàng, và chủ tiệm (chủ tiệm có mọi quyền của các vai trò khác).
 * Kiểm tra giống AdminMiddleware: đọc lại tài khoản từ CSDL ở mỗi request, vai trò khác -> trang 403.
 * Dùng trong route: [ShipperMiddleware::class] hoặc biến nhóm $shipper khai báo ở đầu config/routes.php.
 */
class ShipperMiddleware extends AdminMiddleware
{
    public function __construct()
    {
        parent::__construct(User::ROLE_SHIPPER);
    }
}
