<?php
// Route của mô-đun flash sale (UC-6.4): chủ tiệm quản lý đợt flash sale ở trang quản trị.
// Phía khách không có route riêng: giá flash hiện ngay ở thực đơn, trang món, giỏ hàng và trang thanh toán có sẵn.
// Biến $router, $adminOwner (chỉ chủ tiệm) do config/routes.php chuẩn bị trước khi nạp file này.

use App\Controllers\Admin\FlashSaleController;

$router->get('/admin/flash-sale',            [FlashSaleController::class, 'index'],   $adminOwner);
$router->get('/admin/flash-sale/them',       [FlashSaleController::class, 'create'],  $adminOwner);
$router->post('/admin/flash-sale/them',      [FlashSaleController::class, 'store'],   $adminOwner);
$router->get('/admin/flash-sale/{id}/sua',   [FlashSaleController::class, 'edit'],    $adminOwner);
$router->post('/admin/flash-sale/{id}/sua',  [FlashSaleController::class, 'update'],  $adminOwner);
$router->post('/admin/flash-sale/{id}/xoa',  [FlashSaleController::class, 'destroy'], $adminOwner);
// Dừng đợt đang chạy ngay: giờ kết thúc = bây giờ, ghi nhật ký
$router->post('/admin/flash-sale/{id}/dung', [FlashSaleController::class, 'stop'],    $adminOwner);
