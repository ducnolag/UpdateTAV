<?php
// Route của QT-5 Vận hành kho và sản phẩm: yêu cầu nhập hàng (UC-5.8), sửa phiếu nhập bị từ chối (UC-5.5),
// duyệt yêu cầu thay đổi kho (UC-5.9), nhãn món (UC-5.2), nhập bảng giá từ CSV (UC-5.7).
// File mô-đun: nạp trước các route cũ trong config/routes.php (các màn kho và sản phẩm có sẵn vẫn khai báo ở đó).
// Các route dưới đây không trùng dạng với route cũ: /admin/kho/nhap-hang/{id}/sua có thêm một đoạn so với
// /admin/kho/nhap-hang/{id}; /admin/san-pham/nhap-gia-csv/... không khớp /admin/san-pham/{id}/sua|xoa.
// Nhóm quyền: $adminOwner = chỉ chủ tiệm; $adminWarehouse = chủ tiệm + nhân viên kho (D-12).

use App\Controllers\Admin\ApprovalController;
use App\Controllers\Admin\InventoryController;
use App\Controllers\Admin\PriceImportController;
use App\Controllers\Admin\StockRequestController;
use App\Controllers\Admin\TagController;

// UC-5.9 Duyệt yêu cầu thay đổi kho: chỉ chủ tiệm duyệt
$router->get('/admin/kho/duyet',                [ApprovalController::class, 'index'],   $adminOwner);
$router->post('/admin/kho/duyet/{id}/duyet',    [ApprovalController::class, 'approve'], $adminOwner);
$router->post('/admin/kho/duyet/{id}/tu-choi',  [ApprovalController::class, 'reject'],  $adminOwner);
// Người lập xem kết quả duyệt và lý do từ chối
$router->get('/admin/kho/yeu-cau-cua-toi',      [ApprovalController::class, 'mine'],    $adminWarehouse);

// UC-5.8 Yêu cầu nhập hàng (đường dẫn tĩnh đứng trước đường dẫn có {id})
$router->get('/admin/kho/yeu-cau-nhap',           [StockRequestController::class, 'index'],  $adminWarehouse);
$router->get('/admin/kho/yeu-cau-nhap/them',      [StockRequestController::class, 'create'], $adminWarehouse);
$router->post('/admin/kho/yeu-cau-nhap/them',     [StockRequestController::class, 'store'],  $adminWarehouse);
$router->get('/admin/kho/yeu-cau-nhap/{id}',      [StockRequestController::class, 'show'],   $adminWarehouse);
$router->get('/admin/kho/yeu-cau-nhap/{id}/sua',  [StockRequestController::class, 'edit'],   $adminWarehouse);
$router->post('/admin/kho/yeu-cau-nhap/{id}/sua', [StockRequestController::class, 'update'], $adminWarehouse);

// UC-5.5 Phiếu nhập bị từ chối: người lập sửa rồi gửi lại
$router->get('/admin/kho/nhap-hang/{id}/sua',     [InventoryController::class, 'editPurchase'],   $adminWarehouse);
$router->post('/admin/kho/nhap-hang/{id}/sua',    [InventoryController::class, 'updatePurchase'], $adminWarehouse);

// UC-5.7 Nhập bảng giá từ file CSV: chỉ chủ tiệm
$router->get('/admin/san-pham/nhap-gia-csv',                [PriceImportController::class, 'index'],    $adminOwner);
$router->get('/admin/san-pham/nhap-gia-csv/mau',            [PriceImportController::class, 'template'], $adminOwner);
$router->post('/admin/san-pham/nhap-gia-csv',               [PriceImportController::class, 'upload'],   $adminOwner);
$router->get('/admin/san-pham/nhap-gia-csv/{id}',           [PriceImportController::class, 'show'],     $adminOwner);
$router->post('/admin/san-pham/nhap-gia-csv/{id}/ap-dung',  [PriceImportController::class, 'apply'],    $adminOwner);

// UC-5.2 Danh sách nhãn món: chỉ chủ tiệm (gắn / bỏ nhãn cho món nằm ở form sửa sản phẩm)
$router->get('/admin/nhan',             [TagController::class, 'index'],   $adminOwner);
$router->post('/admin/nhan/them',       [TagController::class, 'store'],   $adminOwner);
$router->get('/admin/nhan/{id}/sua',    [TagController::class, 'edit'],    $adminOwner);
$router->post('/admin/nhan/{id}/sua',   [TagController::class, 'update'],  $adminOwner);
$router->post('/admin/nhan/{id}/xoa',   [TagController::class, 'destroy'], $adminOwner);
