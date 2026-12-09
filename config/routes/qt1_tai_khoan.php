<?php
// Route mới của QT-1 Tài khoản và truy cập (file mô-đun, xem quy ước ở đầu config/routes.php).
// Các route có sẵn của QT-1 (/dang-nhap, /dang-ky, /dang-xuat, /quen-mat-khau..., /tai-khoan...) vẫn nằm ở config/routes.php.

use App\Controllers\Web\AuthController;
use App\Controllers\Web\CaptchaController;

// Ảnh captcha dùng chung cho mọi form: /captcha/<khoá của form> (App\Services\Shared\Captcha)
$router->get('/captcha/{key}', [CaptchaController::class, 'image']);

// UC-1.1 Đăng ký có xác minh email (D-48): trang báo đã gửi thư, gửi lại thư, liên kết kích hoạt trong thư
$router->get('/dang-ky/da-gui',            [AuthController::class, 'showRegisterSent']);
$router->post('/dang-ky/gui-lai',          [AuthController::class, 'resendActivation']);
$router->get('/dang-ky/kich-hoat/{token}', [AuthController::class, 'activate']);

// UC-1.2 Mở khoá đăng nhập bằng mật khẩu qua liên kết trong email cảnh báo (D-33)
$router->post('/dang-nhap/mo-khoa/gui-lai', [AuthController::class, 'resendUnlock']);
$router->get('/dang-nhap/mo-khoa/{token}',  [AuthController::class, 'unlock']);

// UC-1.4 bước 7-8: màn đặt mật khẩu mới, chỉ mở được sau khi nhập đúng mã ở /quen-mat-khau/xac-nhan
$router->get('/quen-mat-khau/mat-khau-moi',  [AuthController::class, 'showNewPassword']);
$router->post('/quen-mat-khau/mat-khau-moi', [AuthController::class, 'setNewPassword']);
