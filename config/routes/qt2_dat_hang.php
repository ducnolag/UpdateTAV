<?php
// Route của cụm đặt hàng và giỏ QT-2. Các route /gio-hang, /gio-hang/them..., /thanh-toan vẫn ở config/routes.php;
// ở đây chỉ thêm route mới của UC-2.4 Đặt một phần giỏ hàng (không trùng dạng với route cũ nào).

use App\Controllers\Web\CartController;

// UC-2.4: gửi các dòng đã tích ở trang giỏ hàng (chế độ chọn một phần: /gio-hang?chon=1) rồi sang /thanh-toan?chon=1.
// Khách chưa đăng nhập cũng tích chọn được; /thanh-toan mới bắt đăng nhập (D-19).
$router->post('/gio-hang/thanh-toan', [CartController::class, 'checkout']);
