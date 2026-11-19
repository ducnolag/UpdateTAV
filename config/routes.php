<?php
// Khai báo đường dẫn của ứng dụng. $router được tạo trong public/index.php.

use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\CompatController;
use App\Controllers\HomeController;
use App\Middleware\AuthMiddleware;

$router->get('/', [HomeController::class, 'index']);

// ----- Tài khoản -----
$router->get('/dang-nhap',  [AuthController::class, 'showLogin']);
$router->post('/dang-nhap', [AuthController::class, 'login']);
$router->get('/dang-ky',    [AuthController::class, 'showRegister']);
$router->post('/dang-ky',   [AuthController::class, 'register']);
$router->post('/dang-xuat', [AuthController::class, 'logout']);

$router->get('/dang-nhap/google',          [AuthController::class, 'google']);
$router->get('/dang-nhap/google/callback', [AuthController::class, 'googleCallback']);

$router->get('/dang-nhap/otp',           [AuthController::class, 'showOtp']);
$router->post('/dang-nhap/otp',          [AuthController::class, 'sendOtp']);
$router->get('/dang-nhap/otp/xac-nhan',  [AuthController::class, 'showVerify']);
$router->post('/dang-nhap/otp/xac-nhan', [AuthController::class, 'verifyOtp']);

$router->get('/quen-mat-khau',            [AuthController::class, 'showForgot']);
$router->post('/quen-mat-khau',           [AuthController::class, 'sendReset']);
$router->get('/dat-lai-mat-khau/{token}', [AuthController::class, 'showReset']);
$router->post('/dat-lai-mat-khau',        [AuthController::class, 'reset']);

$router->get('/tai-khoan',           [AccountController::class, 'index'],          [AuthMiddleware::class]);
$router->post('/tai-khoan/ho-so',    [AccountController::class, 'updateProfile'],  [AuthMiddleware::class]);
$router->post('/tai-khoan/mat-khau', [AccountController::class, 'changePassword'], [AuthMiddleware::class]);

// ----- Sản phẩm -----
// Router khớp theo thứ tự khai báo: /san-pham/danh-muc/{slug} phải đứng trước /san-pham/{slug}
$router->get('/san-pham',                 [\App\Controllers\ProductController::class, 'index']);
$router->get('/san-pham/danh-muc/{slug}', [\App\Controllers\ProductController::class, 'category']);
$router->get('/san-pham/{slug}',          [\App\Controllers\ProductController::class, 'show']);
// ----- Hết sản phẩm -----

// ----- Giỏ hàng -----
$router->get('/gio-hang',           [\App\Controllers\CartController::class, 'index']);
$router->post('/gio-hang/them',     [\App\Controllers\CartController::class, 'add']);
$router->post('/gio-hang/cap-nhat', [\App\Controllers\CartController::class, 'update']);
$router->post('/gio-hang/xoa',      [\App\Controllers\CartController::class, 'remove']);
$router->post('/gio-hang/xoa-het',  [\App\Controllers\CartController::class, 'clear']);
// ----- Hết giỏ hàng -----

// ----- Tương thích TẠM THỜI với các trang tĩnh cũ, xoá khi chuyển đổi xong -----
$router->get('/index.htm', [HomeController::class, 'index']);
$router->get('/data/product.json', [CompatController::class, 'productJson']);
$router->get('/src/components/header.htm', [CompatController::class, 'header']);
