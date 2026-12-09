<?php
// Route của QT-3 Bán tại quầy và kênh sàn: tìm tài khoản khách ở quầy (UC-3.1), đơn sàn tự động (UC-3.3):
// điểm nhận đơn do sàn gọi, các nút trên đơn sàn, bảng ghép mã món, kết nối từng sàn và sàn giả lập.
// File mô-đun: nạp trước các route cũ trong config/routes.php (màn Bán hàng, tính tiền, Tổng kết sàn vẫn là route cũ ở đó).
//  - /admin/don-hang/{id}/nhan-don ... là route có tham số nhưng khác đuôi với các route cũ của đơn hàng nên không che nhau.

use App\Controllers\Admin\PlatformController;
use App\Controllers\Admin\PosController;
use App\Controllers\Web\PlatformWebhookController;

// ----- UC-3.3 Điểm nhận đơn do sàn gọi tới: không phiên, không CSRF; tự xác thực theo bộ kết nối của sàn (D-51) -----
$router->post('/webhook/san/{code}', [PlatformWebhookController::class, 'receive'], [], false);

// ----- UC-3.1 Bán tại quầy: tính lại tiền ở máy chủ theo giá niêm yết sau mỗi thay đổi, tìm tài khoản khách theo số điện thoại (JSON) -----
// /admin/ban-hang/tinh-tien khai báo lại ở đây (đứng trước route cũ cùng địa chỉ): quầy không còn khuyến mãi hay mã giảm giá (D-28).
$router->post('/admin/ban-hang/tinh-tien', [PosController::class, 'preview'],   $adminAll);
$router->post('/admin/ban-hang/tim-khach', [PosController::class, 'customers'], $adminAll);

// ----- UC-3.3 Thao tác của nhân viên trên đơn sàn nhận tự động -----
$router->post('/admin/don-hang/{id}/nhan-don',        [PlatformController::class, 'accept'],   $adminAll);
$router->post('/admin/don-hang/{id}/san-sang',        [PlatformController::class, 'ready'],    $adminAll);
$router->post('/admin/don-hang/{id}/da-giao-tai-xe',  [PlatformController::class, 'handover'], $adminAll);
$router->post('/admin/don-hang/{id}/ghep-mon',        [PlatformController::class, 'mapItem'],  $adminAll);

// ----- UC-3.3 Bảng ghép mã món trên sàn với món của tiệm: chủ tiệm và nhân viên -----
$router->get('/admin/ghep-mon-san',            [PlatformController::class, 'maps'],      $adminAll);
$router->post('/admin/ghep-mon-san',           [PlatformController::class, 'saveMap'],   $adminAll);
$router->post('/admin/ghep-mon-san/{id}/xoa',  [PlatformController::class, 'deleteMap'], $adminAll);

// ----- UC-3.3 Kết nối từng sàn và sàn giả lập (D-06): chỉ chủ tiệm -----
$router->get('/admin/ket-noi-san',                 [PlatformController::class, 'index'],    $adminOwner);
$router->post('/admin/ket-noi-san/{id}',           [PlatformController::class, 'save'],     $adminOwner);
$router->post('/admin/ket-noi-san/{id}/gia-lap',   [PlatformController::class, 'simulate'], $adminOwner);
