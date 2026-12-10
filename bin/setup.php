<?php
// Cài đặt CSDL cho một máy mới bằng một lệnh: tạo CSDL, dựng lược đồ kèm dữ liệu ban đầu, áp các file cập nhật.
//
//   php bin/setup.php                               cài CSDL (đủ bảng, thực đơn, khuyến mãi, nội dung ban đầu)
//   php bin/setup.php --owner <email> "<Họ tên>"    như trên, rồi tạo tài khoản chủ tiệm (mật khẩu in ra một lần)
//
// Các bước (bước nào xong rồi thì bỏ qua):
//   1. Tạo CSDL có tên ở DB_NAME trong .env nếu chưa có.
//   2. Chạy database/schema.sql trên CSDL trống: tạo mọi bảng, nạp dữ liệu danh mục và dữ liệu ban đầu của tiệm
//      (dòng CREATE DATABASE / USE trong file bị bỏ qua: tên CSDL lấy theo .env).
//   3. Áp mọi file trong database/migrations/ chưa được áp, tức các thay đổi có sau mốc schema.sql (như php bin/migrate.php).
//
// Lệnh này CHỈ dành cho CSDL mới. CSDL đã có bảng thì bước 2 bị bỏ qua; CSDL đã có tài khoản hoặc đơn hàng thì lệnh
// cũng không tự cập nhật lược đồ: muốn cập nhật thì sao lưu (php bin/db-backup.php) rồi chạy php bin/migrate.php.
// Mã thoát: 0 khi xong, 1 khi có lỗi.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Services\System\MigrationService;

$args  = array_slice($argv, 1);
$owner = null;
if ($args !== []) {
    if (count($args) !== 3 || $args[0] !== '--owner') {
        fwrite(STDERR, "Cách dùng: php bin/setup.php [--owner <email> \"<Họ tên>\"]\n");
        exit(1);
    }
    $owner = [$args[1], $args[2]];
}

$stop = static function (string $message): void {
    fwrite(STDERR, "\nCài đặt dừng lại.\n$message\n");
    exit(1);
};

/** Chạy một lệnh PHP khác của dự án, in kết quả của nó ra màn hình; trả về mã thoát. */
$runScript = static function (string $relativePath, array $arguments = []): int {
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(BASE_PATH . '/' . $relativePath);
    foreach ($arguments as $argument) {
        $command .= ' ' . escapeshellarg($argument);
    }
    passthru($command, $code);
    return $code;
};

try {
    // ---------------------------------------------------------------- 1. CSDL
    $name = env('DB_NAME', 'tiem_an_vat');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        $stop("Tên CSDL \"$name\" (DB_NAME trong .env) chỉ được gồm chữ không dấu, số và dấu gạch dưới.");
    }
    $server = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', env('DB_HOST', '127.0.0.1'), env('DB_PORT', '3306')),
        env('DB_USER', 'root'),
        env('DB_PASS', ''),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $server->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $server = null;
    $pdo    = Database::pdo();
    echo "1. CSDL $name: sẵn sàng.\n";

    // ---------------------------------------------------------------- 2. Lược đồ và dữ liệu ban đầu
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('users', $tables, true)) {
        echo "2. Lược đồ: CSDL đã có bảng, bỏ qua database/schema.sql.\n";
    } elseif ($tables !== []) {
        $stop("CSDL $name đã có " . count($tables) . ' bảng nhưng thiếu bảng users, không rõ đang ở trạng thái nào. '
            . 'Hãy dùng một CSDL trống (đổi DB_NAME trong .env) rồi chạy lại.');
    } else {
        $sql = file_get_contents(BASE_PATH . '/database/schema.sql');
        if ($sql === false) {
            $stop('Không đọc được database/schema.sql.');
        }
        $count = 0;
        foreach (MigrationService::statements($sql) as $statement) {
            if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
                continue;
            }
            try {
                $result = $pdo->query($statement);
                if ($result !== false) {
                    $result->closeCursor();
                }
            } catch (PDOException $e) {
                $stop("database/schema.sql lỗi ở câu lệnh:\n\n$statement\n\nLỗi CSDL: " . $e->getMessage()
                    . "\n\nCác bảng tạo trước đó vẫn còn. Xoá CSDL $name (hoặc đổi DB_NAME) rồi chạy lại.");
            }
            $count++;
        }
        echo '2. Lược đồ: đã chạy database/schema.sql (' . $count . ' câu lệnh), CSDL có '
            . count($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)) . ' bảng, '
            . (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() . " món trong thực đơn.\n";
    }

    // CSDL đang dùng thật (đã có tài khoản hoặc đơn hàng): không đụng tới
    $inUse = (int) $pdo->query('SELECT (SELECT COUNT(*) FROM users) + (SELECT COUNT(*) FROM orders)')->fetchColumn() > 0;

    // ---------------------------------------------------------------- 3. File cập nhật
    $migrations = new MigrationService();
    if ($migrations->unappliedBaseline() !== []) {
        $stop(MigrationService::unappliedMessage($migrations->unappliedBaseline()));
    }
    $pending = $migrations->pending();
    if ($pending === []) {
        echo "3. File cập nhật: không có file nào cần áp.\n";
    } elseif ($inUse) {
        $stop("CSDL $name đang có dữ liệu (tài khoản hoặc đơn hàng) và còn " . count($pending) . ' file cập nhật chưa áp. '
            . "Lệnh cài đặt không tự cập nhật CSDL đang dùng.\nHãy sao lưu rồi cập nhật: php bin/db-backup.php, sau đó php bin/migrate.php");
    } else {
        foreach ($migrations->invalidFiles() as $file) {
            echo "   Bỏ qua $file: tên sai quy ước NNN_<mo-dun>_<mo-ta>.sql\n";
        }
        $done = $migrations->migrate();
        echo '3. File cập nhật: đã áp ' . count($done) . " file trong database/migrations.\n";
    }

    // ---------------------------------------------------------------- Chủ tiệm
    if ($owner !== null) {
        echo "\n";
        if ($runScript('bin/create-owner.php', $owner) !== 0) {
            $stop('Chưa tạo được tài khoản chủ tiệm (xem thông báo ở trên).');
        }
    } elseif ((int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")->fetchColumn() === 0) {
        echo "\nChưa có tài khoản chủ tiệm. Tạo bằng: php bin/create-owner.php <email> \"<Họ tên>\"\n";
    }

    echo "\nCài đặt xong. Kiểm tra lại: php bin/check-system.php\n"
        . "Chạy web: php -S localhost:8000 -t public public/index.php\n";
} catch (Throwable $e) {
    $stop($e->getMessage());
}
