<?php
// Route quản trị của cụm xử lý đơn và giao hàng QT-2: phân công người giao (UC-2.17), xử lý đơn giao thất bại (UC-2.19),
// bàn giao tiền COD (UC-2.20). Chủ tiệm và nhân viên ($adminAll). Route của trang Giao hàng (người giao) ở giao_hang.php.
// File mô-đun: nạp trước các route cũ trong config/routes.php; các route dưới đây không trùng dạng với route cũ
// (/admin/don-hang/{id}/<việc> có thêm một đoạn so với /admin/don-hang/{id}).

use App\Controllers\Admin\CodHandoverController;
use App\Controllers\Admin\OrderController;

// UC-2.17 Phân công người giao
$router->post('/admin/don-hang/{id}/phan-cong',     [OrderController::class, 'assign'],         $adminAll);
$router->post('/admin/don-hang/{id}/tai-xe-ngoai',  [OrderController::class, 'assignExternal'], $adminAll);
// Sửa hãng, tài xế và phí thuê của tài xế ngoài (trước khi đơn hoàn tất)
$router->post('/admin/don-hang/{id}/tai-xe-ngoai/cap-nhat', [OrderController::class, 'updateExternal'], $adminAll);
// Nhân viên ghi giao thất bại thay cho tài xế ngoài (đơn của người giao của quán: người giao tự báo ở /giao-hang)
$router->post('/admin/don-hang/{id}/giao-that-bai', [OrderController::class, 'deliveryFailed'], $adminAll);

// UC-2.19 Xử lý đơn giao thất bại
$router->post('/admin/don-hang/{id}/giao-lai',      [OrderController::class, 'redeliver'],      $adminAll);
$router->post('/admin/don-hang/{id}/ket-thuc',      [OrderController::class, 'endDelivery'],    $adminAll);

// UC-2.20 Bàn giao tiền COD
$router->get('/admin/tien-cod',                     [CodHandoverController::class, 'index'],    $adminAll);
$router->post('/admin/tien-cod',                    [CodHandoverController::class, 'store'],    $adminAll);
$router->get('/admin/tien-cod/phieu/{id}',          [CodHandoverController::class, 'slip'],     $adminAll);
