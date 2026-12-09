<?php
// Cập nhật lược đồ CSDL: áp các file SQL trong database/migrations/ chưa được áp.
//
//   php bin/migrate.php            áp mọi file chưa áp, theo thứ tự tên file, in ra từng file
//   php bin/migrate.php --status   chỉ liệt kê file đã áp / chưa áp (không đổi gì)
//
// Cài mới: import database/schema.sql rồi chạy lệnh này. Cập nhật mã nguồn: sao lưu (php bin/db-backup.php) rồi chạy lệnh này.
// database/schema.sql giữ nguyên; MỌI thay đổi lược đồ từ nay là một file mới trong database/migrations/.
//
// Quy ước tên file: NNN_<mo-dun>_<mo-ta>.sql - NNN là 3 chữ số, phần còn lại là chữ thường không dấu, số, "_" hoặc "-".
// Ví dụ: 400_qt3_ban_tai_quay_gan_khach.sql. File đã áp thì KHÔNG sửa nữa: cần đổi tiếp thì thêm file mới.
//
// Dải số dành sẵn cho từng mô-đun (để các nhóm thêm file không trùng số, không phụ thuộc thứ tự của nhau):
//   10x        nền chung (vai trò, trạng thái đơn, cơ chế dùng chung)
//   20x        QT-1 Tài khoản và truy cập
//   30x - 34x  QT-2 Bán hàng online
//   40x        QT-3 Bán tại quầy và kênh sàn
//   50x        QT-4 Sau bán và chăm sóc khách hàng
//   60x        QT-5 Vận hành kho và sản phẩm
//   70x        QT-6 Khuyến mãi và nội dung
//   80x        QT-7 Quản trị hệ thống
//
// Một file lỗi thì lệnh dừng ngay, in câu lệnh lỗi và KHÔNG ghi file đó là đã áp. MySQL tự commit sau mỗi lệnh DDL,
// nên mỗi file chỉ nên chứa một thay đổi hoặc viết sao cho chạy lại được (xem App\Services\System\MigrationService).
// Mã thoát: 0 khi xong, 1 khi có lỗi.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\System\MigrationService;

$args = array_slice($argv, 1);
if ($args !== [] && $args !== ['--status']) {
    fwrite(STDERR, "Cách dùng: php bin/migrate.php [--status]\n");
    exit(1);
}

$migrations = new MigrationService();

try {
    if ($args === ['--status']) {
        $status = $migrations->status();

        echo 'Đã áp (' . count($status['applied']) . "):\n";
        foreach ($status['applied'] as $file => $appliedAt) {
            echo "  $file   $appliedAt\n";
        }
        echo 'Chưa áp (' . count($status['pending']) . "):\n";
        foreach ($status['pending'] as $file) {
            echo "  $file\n";
        }
        if ($status['missing']) {
            echo "Đã áp nhưng không còn file trong database/migrations/:\n  " . implode("\n  ", $status['missing']) . "\n";
        }
        if ($status['invalid']) {
            echo "Bỏ qua vì tên sai quy ước NNN_<mo-dun>_<mo-ta>.sql:\n  " . implode("\n  ", $status['invalid']) . "\n";
        }
        exit(0);
    }

    if (!Database::run("SHOW TABLES LIKE 'users'")->fetchColumn()) {
        fwrite(STDERR, "CSDL chưa có các bảng nền. Hãy import database/schema.sql trước rồi chạy lại.\n");
        exit(1);
    }
    foreach ($migrations->invalidFiles() as $file) {
        echo "Bỏ qua $file: tên sai quy ước NNN_<mo-dun>_<mo-ta>.sql\n";
    }

    $done = $migrations->migrate(static function (string $file, string $state): void {
        echo $state === 'start' ? "Đang áp $file ... " : "xong\n";
    });
    echo $done ? 'Đã áp ' . count($done) . " file.\n" : "CSDL đã mới nhất, không có file nào cần áp.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "\nCập nhật CSDL thất bại.\n" . $e->getMessage() . "\n");
    exit(1);
}
