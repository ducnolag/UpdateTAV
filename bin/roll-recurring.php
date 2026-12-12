<?php
// Dời mã giảm giá, khuyến mãi tự động và flash sale có lịch lặp sang đợt kế tiếp khi đợt hiện tại đã kết thúc.
// Website tự làm việc này khi có người mở trang ưu đãi, giỏ hàng, thanh toán hoặc trang quản trị ưu đãi; script dùng để
// đợt mới (nhất là flash sale) mở đúng giờ cả khi không ai truy cập.
// Chạy: php bin/roll-recurring.php   (có thể đặt lịch chạy mỗi vài phút)

if (PHP_SAPI !== 'cli') {
    exit("Chỉ chạy bằng dòng lệnh.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

$count = App\Services\Promotion\RecurringPromotionService::rollDue(true);

echo date('Y-m-d H:i:s') . " - Đã xử lý $count lịch lặp đến hạn.\n";
