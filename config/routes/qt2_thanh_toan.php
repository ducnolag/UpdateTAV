<?php
// Route của cụm thanh toán, hoàn tiền và email QT-2: cổng VNPAY (UC-2.7), tắt / bật email trạng thái đơn (UC-2.12),
// hoàn tiền theo sổ hoàn tiền (UC-2.16). File mô-đun: nạp trước các route cũ trong config/routes.php.
// Các route chuyển khoản VietQR (UC-2.5: /don-hang/{code}/da-chuyen-khoan, /webhook/ngan-hang/sepay) và xác nhận giao dịch
// (UC-2.15: /admin/don-hang/{id}/xac-nhan-thanh-toan, /admin/giao-dich) vẫn khai báo ở config/routes.php.

use App\Controllers\Admin\RefundController;
use App\Controllers\Web\NotificationController;
use App\Controllers\Web\PaymentController;

// UC-2.7 Cổng VNPAY. Hai route nhận kết quả là GET theo chuẩn VNPAY: xác thực bằng chữ ký HMAC-SHA512, không dùng phiên đăng nhập.
$router->get('/thanh-toan/vnpay/ket-qua', [PaymentController::class, 'returned']);     // trình duyệt của khách quay về
$router->get('/webhook/vnpay/ipn',        [PaymentController::class, 'ipn']);          // máy chủ VNPAY báo kết quả (IPN)
$router->post('/don-hang/{code}/vnpay',   [PaymentController::class, 'start'], $auth); // "Thanh toán qua VNPAY" / "Thử lại"

// UC-2.12 Khách tắt / bật email báo trạng thái đơn trong hồ sơ
$router->post('/tai-khoan/thong-bao', [NotificationController::class, 'update'], $auth);

// UC-2.16 Hoàn tiền: giữ khoản trước khi chi, xác nhận kết quả theo mã khoản hoàn, sổ hoàn tiền (chủ tiệm + nhân viên)
$router->get('/admin/hoan-tien',                [RefundController::class, 'index'],   $adminAll);
$router->post('/admin/hoan-tien/{id}/ket-qua',  [RefundController::class, 'resolve'], $adminAll);
$router->post('/admin/don-hang/{id}/hoan-tien', [RefundController::class, 'store'],   $adminAll);
