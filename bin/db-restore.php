<?php
// Khôi phục CSDL từ một bản sao lưu trong storage/backups/ (do bin/db-backup.php tạo; UC-7.7).
//
//   php bin/db-restore.php                      -> liệt kê các bản sao lưu đang có
//   php bin/db-restore.php <tên file>           -> chạy thử (mặc định): chỉ in ra những bảng sẽ bị thay, không sửa CSDL
//   php bin/db-restore.php <tên file> --apply   -> khôi phục thật
//   php bin/db-restore.php --tat-bao-tri        -> tắt chế độ bảo trì bằng tay (sau khi đã tự xử lý xong sự cố)
//
// Khôi phục thật sẽ XOÁ rồi tạo lại mọi bảng có trong file. Script bật chế độ bảo trì (website tạm ngưng nhận thao tác ghi),
// tự sao lưu hiện trạng vào storage/backups/ để còn đường quay lại, nạp bản cũ rồi tắt bảo trì.
// Lỗi giữa chừng lúc nạp: chế độ bảo trì ĐƯỢC GIỮ, script in ra lệnh quay lại bản an toàn.
// Mỗi lúc chỉ một lệnh sao lưu / khôi phục chạy: đang có lệnh khác thì báo "Đang có tác vụ khác chạy. Hãy đợi xong." và dừng (mã thoát 2).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\System\BackupBusyException;
use App\Services\System\DatabaseBackupService;
use App\Services\System\MaintenanceMode;
use App\Services\System\RestoreFailedException;

$backups = new DatabaseBackupService();
$args    = array_slice($argv, 1);
$apply   = in_array('--apply', $args, true);
$turnOff = in_array('--tat-bao-tri', $args, true);
$names   = array_values(array_filter($args, static function (string $arg): bool {
    return $arg !== '--apply' && $arg !== '--tat-bao-tri';
}));

// Lệnh khôi phục cũng lấy khoá tác vụ, kể cả khi chỉ liệt kê hay chạy thử (D-69)
try {
    $locked = $backups->acquireLock();
} catch (Throwable $e) {
    fwrite(STDERR, 'Lỗi: ' . $e->getMessage() . "\n");
    exit(1);
}
if (!$locked) {
    fwrite(STDERR, DatabaseBackupService::BUSY_MESSAGE . "\n");
    exit(2);
}

if ($turnOff) {
    if (!MaintenanceMode::isActive()) {
        echo "Chế độ bảo trì đang tắt.\n";
        exit(0);
    }
    if (!MaintenanceMode::disable()) {
        fwrite(STDERR, 'Không tắt được chế độ bảo trì: hãy xoá file ' . MaintenanceMode::path() . "\n");
        exit(1);
    }
    echo "Đã tắt chế độ bảo trì.\n";
    exit(0);
}

// Không nêu tên file (hoặc nêu thừa): liệt kê để người dùng chọn
if (count($names) !== 1) {
    $all = $backups->all();
    if (!$all) {
        echo "Chưa có bản sao lưu nào trong storage/backups/. Tạo bằng: php bin/db-backup.php\n";
    } else {
        echo "Các bản sao lưu đang có (mới nhất trước):\n";
        foreach ($all as $backup) {
            printf("  %-45s %8s   %s\n", $backup['name'], $backup['size'], date('H:i d/m/Y', $backup['time']));
        }
        echo "Cách dùng: php bin/db-restore.php <tên file> [--apply]\n";
    }
    if (MaintenanceMode::isActive()) {
        echo "Lưu ý: website đang ở chế độ bảo trì (một lần khôi phục trước chưa xong).\n";
    }
    exit(count($names) === 0 ? 0 : 1);
}

$source = $backups->find(basename($names[0]));
if ($source === null) {
    fwrite(STDERR, "Không tìm thấy bản sao lưu \"{$names[0]}\" trong storage/backups/.\n");
    exit(1);
}

try {
    $plan = $backups->inspect($source);
} catch (RuntimeException $e) {
    // File không đúng hoặc bị cắt cụt: báo lỗi, không khôi phục
    fwrite(STDERR, 'Lỗi: ' . $e->getMessage() . "\nKhông khôi phục.\n");
    exit(1);
}

printf("Bản sao lưu %s gồm %d bảng, %d lệnh nạp dữ liệu.\n", basename($source), count($plan['tables']), $plan['inserts']);

if (!$apply) {
    echo 'Các bảng sẽ bị xoá và tạo lại: ' . implode(', ', $plan['tables']) . "\n";
    echo "Đây là chạy thử, CSDL chưa bị sửa. Thêm --apply để khôi phục thật.\n";
    exit(0);
}

echo "Bật chế độ bảo trì, sao lưu hiện trạng rồi nạp bản sao...\n";
try {
    $result = $backups->applyRestore($source);
} catch (BackupBusyException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(2);
} catch (RestoreFailedException $e) {
    if (!$e->databaseTouched()) {
        fwrite(STDERR, 'Khôi phục thất bại trước khi nạp: ' . $e->getMessage() . "\n");
        fwrite(STDERR, "CSDL chưa bị sửa, chế độ bảo trì đã tắt.\n");
        exit(1);
    }
    fwrite(STDERR, 'Khôi phục thất bại giữa chừng: ' . $e->getMessage() . "\n");
    fwrite(STDERR, "CSDL có thể đang dở dang nên chế độ bảo trì ĐƯỢC GIỮ: website tạm ngưng nhận thao tác ghi.\n");
    fwrite(STDERR, 'Quay lại bản an toàn (hiện trạng trước khi khôi phục): php bin/db-restore.php ' . $e->safetyBackup() . " --apply\n");
    fwrite(STDERR, "Lệnh trên chạy xong sẽ tự tắt bảo trì. Tự xử lý cách khác thì tắt bằng: php bin/db-restore.php --tat-bao-tri\n");
    exit(1);
}

echo "Đã sao lưu hiện trạng trước khi khôi phục: storage/backups/{$result['safety']}\n";
echo "Đã khôi phục xong ({$result['statements']} câu lệnh), đã tắt chế độ bảo trì. Nếu cần quay lại: php bin/db-restore.php {$result['safety']} --apply\n";
