<?php
// Khôi phục CSDL từ một bản sao lưu trong storage/backups/ (do bin/db-backup.php tạo).
//
//   php bin/db-restore.php                      -> liệt kê các bản sao lưu đang có
//   php bin/db-restore.php <tên file>           -> chạy thử (mặc định): chỉ in ra những bảng sẽ bị thay, không sửa CSDL
//   php bin/db-restore.php <tên file> --apply   -> khôi phục thật
//
// Khôi phục thật sẽ XOÁ rồi tạo lại mọi bảng có trong file. Trước khi làm, script tự sao lưu hiện trạng
// vào storage/backups/ để còn đường quay lại.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\System\ActivityLog;
use App\Services\System\DatabaseBackupService;

$backups = new DatabaseBackupService();
$args    = array_slice($argv, 1);
$apply   = in_array('--apply', $args, true);
$names   = array_values(array_filter($args, static function (string $arg): bool {
    return $arg !== '--apply';
}));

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
    fwrite(STDERR, 'Lỗi: ' . $e->getMessage() . "\n");
    exit(1);
}

printf("Bản sao lưu %s gồm %d bảng, %d lệnh nạp dữ liệu.\n", basename($source), count($plan['tables']), $plan['inserts']);

if (!$apply) {
    echo 'Các bảng sẽ bị xoá và tạo lại: ' . implode(', ', $plan['tables']) . "\n";
    echo "Đây là chạy thử, CSDL chưa bị sửa. Thêm --apply để khôi phục thật.\n";
    exit(0);
}

// Chép file nguồn ra chỗ tạm trước: bước sao lưu hiện trạng bên dưới chỉ giữ 10 bản mới nhất,
// nên khi khôi phục từ bản cũ nhất thì chính file nguồn có thể bị xoá.
$copy = tempnam(sys_get_temp_dir(), 'tav-restore-');
if ($copy === false || !copy($source, $copy)) {
    fwrite(STDERR, "Không chép được file sao lưu ra thư mục tạm.\n");
    exit(1);
}

$safety = null;
try {
    $safety = $backups->create();
    echo "Đã sao lưu hiện trạng trước khi khôi phục: storage/backups/$safety\n";

    $ran = $backups->restore($copy);
    ActivityLog::record('backup.restore', null, null, basename($source));
    echo "Đã khôi phục xong ($ran câu lệnh). Nếu cần quay lại: php bin/db-restore.php $safety --apply\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Khôi phục thất bại giữa chừng: ' . $e->getMessage() . "\n");
    if ($safety !== null) {
        fwrite(STDERR, "CSDL có thể đang dở dang. Quay lại hiện trạng cũ: php bin/db-restore.php $safety --apply\n");
    }
    exit(1);
} finally {
    @unlink($copy);
}
