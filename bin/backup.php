<?php
// Sao lưu CSDL vào storage/backups (giữ 10 bản gần nhất).
// Chạy tay:   php bin/backup.php
// Đặt lịch:   cPanel > Cron Jobs, mỗi ngày 2 giờ sáng:  0 2 * * * php /home/<user>/website/bin/backup.php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$name = (new App\Services\BackupService())->create();
echo "Đã sao lưu: storage/backups/$name\n";
App\Core\Database::close();
