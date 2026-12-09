<?php
// Route của trang Giao hàng (/giao-hang) dành cho người giao hàng (UC-2.17 - UC-2.20).
// File mô-đun: được config/routes.php nạp trước các route cũ; dùng được $router và các biến nhóm khai báo ở đầu file đó
// ($auth, $adminOwner, $adminAll, $adminWarehouse, $adminStock, $shipper). Không gán lại các biến nhóm này.
//
// $shipper = [new App\Middleware\ShipperMiddleware()]: người giao hàng và chủ tiệm; vai trò khác nhận trang 403.

use App\Controllers\Shipper\DeliveryController;

$router->get('/giao-hang', [DeliveryController::class, 'index'], $shipper);

// UC-2.18 Nhận và giao đơn: người giao chỉ thao tác được đơn đang phân công cho mình (kiểm tra ở DeliveryService).
// Route tĩnh (/giao-hang/ca) đặt trước route có tham số.
$router->post('/giao-hang/ca',                       [DeliveryController::class, 'shift'],    $shipper);
$router->get('/giao-hang/don/{id}',                  [DeliveryController::class, 'show'],     $shipper);
$router->post('/giao-hang/don/{id}/da-lay-hang',     [DeliveryController::class, 'pickUp'],   $shipper);
$router->post('/giao-hang/don/{id}/giao-thanh-cong', [DeliveryController::class, 'complete'], $shipper);
$router->post('/giao-hang/don/{id}/giao-that-bai',   [DeliveryController::class, 'failed'],   $shipper);
