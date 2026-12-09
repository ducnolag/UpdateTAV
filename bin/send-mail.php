<?php
// Gửi các thư còn nằm trong hàng chờ (bảng mail_queue): thư biên nhận thanh toán (UC-2.8), email báo trạng thái đơn (UC-2.12).
// Bình thường website tự gửi ngay sau khi trả phản hồi của request vừa xếp thư; script này gửi nốt những thư còn sót
// (request bị ngắt giữa chừng, máy chủ khởi động lại). Thư gửi lỗi không được gửi lại, chỉ ghi nhật ký.
// Chạy: php bin/send-mail.php   (có thể đặt lịch chạy mỗi vài phút)

if (PHP_SAPI !== 'cli') {
    exit("Chỉ chạy bằng dòng lệnh.\n");
}

require dirname(__DIR__) . '/app/bootstrap.php';

$queue  = new App\Services\Shared\MailQueue();
$result = $queue->process();

echo date('Y-m-d H:i:s') . sprintf(
    " - Đã gửi %d thư, lỗi %d, bỏ qua %d; còn %d thư chờ.\n",
    $result['sent'],
    $result['failed'],
    $result['skipped'],
    $queue->pendingCount()
);
