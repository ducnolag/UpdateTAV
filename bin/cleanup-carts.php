<?php
// Xoá giỏ hàng của khách vãng lai không dùng quá 30 ngày (cookie tav_cart của họ cũng đã hết hạn).
// Chạy:      php bin/cleanup-carts.php
// Đặt lịch:  mỗi ngày một lần (cPanel > Cron Jobs).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$deleted = (new App\Repositories\CartRepository())->purgeStaleGuestCarts(30);
echo "Đã xoá $deleted giỏ hàng vãng lai bị bỏ quên.\n";
App\Core\Database::close();
