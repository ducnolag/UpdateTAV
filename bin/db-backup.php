<?php
// Sao lưu toàn bộ CSDL thành một file trong storage/backups/ (giữ 10 bản gần nhất, bản cũ hơn tự xoá).
//
//   php bin/db-backup.php
//   Đặt lịch: mỗi ngày một lần, và chạy tay trước mỗi lần cập nhật website.
//
// File sao lưu nằm cùng máy với CSDL, nên hỏng ổ đĩa là mất cả hai: định kỳ chép file ra nơi khác.
// Khôi phục bằng: php bin/db-restore.php <tên file>

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $name = (new App\Services\System\DatabaseBackupService())->create();
} catch (Throwable $e) {
    fwrite(STDERR, 'Sao lưu thất bại: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Đã sao lưu: storage/backups/$name\n";
