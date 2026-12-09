<?php
// Sao lưu toàn bộ CSDL thành một file trong storage/backups/ (giữ 10 bản gần nhất, bản cũ hơn tự xoá; UC-7.7).
//
//   php bin/db-backup.php
//   Đặt lịch (tác vụ hẹn giờ của máy chủ): mỗi ngày một lần lúc 03:00, ngoài giờ nhận đơn; và chạy tay trước mỗi lần cập nhật website.
//
// Mỗi lúc chỉ một lệnh sao lưu / khôi phục chạy: đang có lệnh khác thì báo "Đang có tác vụ khác chạy. Hãy đợi xong." và dừng (mã thoát 2).
// File sao lưu nằm cùng máy với CSDL, nên hỏng ổ đĩa là mất cả hai: định kỳ chép file ra nơi khác.
// Khôi phục bằng: php bin/db-restore.php <tên file>

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\System\BackupBusyException;
use App\Services\System\DatabaseBackupService;

try {
    $name = (new DatabaseBackupService())->create();
} catch (BackupBusyException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(2);
} catch (Throwable $e) {
    fwrite(STDERR, 'Sao lưu thất bại: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Đã sao lưu: storage/backups/$name\n";
