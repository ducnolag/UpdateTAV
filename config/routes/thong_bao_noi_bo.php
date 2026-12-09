<?php
// Route của chuông thông báo nội bộ ở thanh đầu trang quản trị (App\Services\System\Notifier, dùng chung mọi mô-đun).
// Mọi vai trò nội bộ đều có chuông (layout quản trị dùng cho cả /admin và /giao-hang) nên nhóm quyền gồm cả người giao hàng.
// Route tĩnh đặt trước route có {id}.

use App\Controllers\Admin\NotificationController;
use App\Middleware\AdminMiddleware;

$internalAny = [new AdminMiddleware('owner', 'staff', 'warehouse', 'shipper')];

$router->post('/admin/thong-bao/doc-tat-ca', [NotificationController::class, 'readAll'], $internalAny);
$router->post('/admin/thong-bao/{id}/mo',    [NotificationController::class, 'open'],    $internalAny);

unset($internalAny);
