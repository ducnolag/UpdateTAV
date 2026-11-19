<?php
// Khai báo đường dẫn của ứng dụng. $router được tạo trong public/index.php.

use App\Controllers\CompatController;
use App\Controllers\HomeController;

$router->get('/', [HomeController::class, 'index']);

// Tương thích với các trang tĩnh cũ trong lúc chuyển đổi
$router->get('/index.htm', [HomeController::class, 'index']);
$router->get('/data/product.json', [CompatController::class, 'productJson']);
