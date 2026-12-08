<?php
// Huỷ các đơn chuyển khoản đã quá hạn thanh toán (trả lại lượt dùng mã giảm giá).
// Website tự làm việc này mỗi khi đơn được mở; script dùng để dọn cả những đơn không ai mở lại.
// Chạy: php bin/expire-payments.php   (có thể đặt lịch chạy mỗi vài phút)

if (PHP_SAPI !== 'cli') {
    exit("Chỉ chạy bằng dòng lệnh.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

$expired = (new App\Services\Order\OrderService())->expireOverduePayments();

echo date('Y-m-d H:i:s') . " - Đã cho hết hạn $expired yêu cầu thanh toán.\n";
