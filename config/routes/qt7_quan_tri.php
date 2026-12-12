<?php
// Route của QT-7 Quản trị hệ thống: khoá API (UC-7.8), Web API /api/v1 (UC-7.9), xuất CSV (UC-7.10),
// số liệu tự cập nhật của trang Tổng quan (UC-7.11) và quyền xem khách hàng của nhân viên (UC-7.3).
// File mô-đun: nạp trước các route cũ trong config/routes.php.
//  - /admin/don-hang/xuat-csv, /admin/san-pham/xuat-csv là route tĩnh, đứng trước /admin/don-hang/{id}, /admin/san-pham/{id}/... cũ.
//  - /admin/khach-hang và /admin/khach-hang/{id} khai báo lại ở đây để nhân viên xem, tìm được khách (D-38, D-69);
//    khoá / mở khoá vẫn là route cũ, chỉ chủ tiệm.

use App\Controllers\Admin\ApiKeyController;
use App\Controllers\Admin\CustomerController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ExportController;
use App\Controllers\Api\ApiV1Controller;
use App\Middleware\ApiAuthMiddleware;

// ----- UC-7.9 Web API: chỉ đọc, xác thực bằng khoá API, không dùng phiên và CSRF -----
// Phương thức khác GET bị trả 405 ở public/index.php trước khi tới đây.
$apiMenu   = [new ApiAuthMiddleware('menu')];
$apiOrders = [new ApiAuthMiddleware('orders')];
$apiAny    = [new ApiAuthMiddleware()];
$router->get('/api/v1/thuc-don',        [ApiV1Controller::class, 'menu'],    $apiMenu);
$router->get('/api/v1/mon/{id}',        [ApiV1Controller::class, 'product'], $apiMenu);
$router->get('/api/v1/don-hang',        [ApiV1Controller::class, 'orders'],  $apiOrders);
$router->get('/api/v1/don-hang/{code}', [ApiV1Controller::class, 'order'],   $apiOrders);
$router->get('/api/v1/thong-ke/doanh-thu', [ApiV1Controller::class, 'revenue'], $apiOrders);
// Địa chỉ không tồn tại dưới /api/v1: vẫn kiểm tra khoá rồi trả 404 dạng JSON
$router->get('/api/v1',                 [ApiV1Controller::class, 'notFound'], $apiAny);
$router->get('/api/v1/{a}',             [ApiV1Controller::class, 'notFound'], $apiAny);
$router->get('/api/v1/{a}/{b}',         [ApiV1Controller::class, 'notFound'], $apiAny);
$router->get('/api/v1/{a}/{b}/{c}',     [ApiV1Controller::class, 'notFound'], $apiAny);
unset($apiMenu, $apiOrders, $apiAny);

// ----- UC-7.8 Cấp và thu hồi khoá API: chỉ chủ tiệm -----
$router->get('/admin/khoa-api',                [ApiKeyController::class, 'index'],  $adminOwner);
$router->post('/admin/khoa-api',               [ApiKeyController::class, 'store'],  $adminOwner);
$router->post('/admin/khoa-api/{id}/thu-hoi',  [ApiKeyController::class, 'revoke'], $adminOwner);

// ----- UC-7.10 Xuất CSV: chỉ chủ tiệm -----
$router->get('/admin/don-hang/xuat-csv',  [ExportController::class, 'orders'],   $adminOwner);
$router->get('/admin/san-pham/xuat-csv',  [ExportController::class, 'products'], $adminOwner);
$router->get('/admin/thong-ke/xuat-csv',  [ExportController::class, 'stats'],    $adminOwner);

// ----- UC-7.11 Trang Tổng quan: số liệu các ô theo vai trò, trình duyệt hỏi lại định kỳ -----
$router->get('/admin/tong-quan/so-lieu',  [DashboardController::class, 'data'], $adminStock);

// ----- UC-7.3 Khách hàng: chủ tiệm và nhân viên xem, tìm -----
$router->get('/admin/khach-hang',       [CustomerController::class, 'index'], $adminAll);
$router->get('/admin/khach-hang/{id}',  [CustomerController::class, 'show'],  $adminAll);
