<?php
// Nâng cấp cấu trúc CSDL đang chạy lên phiên bản mới mà KHÔNG mất dữ liệu.
// Chạy:  php database/migrate.php
//
// Mỗi thay đổi cấu trúc là một file database/migrations/NNN_ten.sql, chạy đúng một lần theo thứ tự tên file.
// Bảng schema_migrations ghi lại file nào đã chạy. CSDL tạo mới từ database/schema.sql đã có sẵn cấu trúc
// mới nhất và đã đánh dấu mọi migration là "đã chạy", nên lệnh này không làm gì thêm.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

Database::run(
    'CREATE TABLE IF NOT EXISTS schema_migrations (
        name       VARCHAR(100) PRIMARY KEY,
        applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB'
);
$applied = array_flip(Database::run('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN));

$files = glob(__DIR__ . '/migrations/*.sql') ?: [];
sort($files, SORT_STRING);

$ran = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (isset($applied[$name])) {
        continue;
    }
    echo "Đang chạy $name ... ";
    // Bỏ dòng chú thích "-- ..." rồi tách câu lệnh theo dấu ; ở cuối dòng
    $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($file));
    $statements = array_filter(array_map('trim', preg_split('/;\s*$/m', $sql)), 'strlen');
    try {
        foreach ($statements as $statement) {
            Database::pdo()->exec($statement);
        }
    } catch (PDOException $e) {
        // Lệnh DDL của MySQL tự commit nên không hoàn tác được: báo rõ câu lỗi để xử lý tay
        echo "LỖI\n";
        fwrite(STDERR, $e->getMessage() . "\nCâu lệnh: " . mb_substr($statement, 0, 300) . "\n");
        exit(1);
    }
    Database::run('INSERT INTO schema_migrations (name) VALUES (?)', [$name]);
    echo "xong\n";
    $ran++;
}

echo $ran === 0 ? "CSDL đã ở phiên bản mới nhất.\n" : "Đã chạy $ran migration.\n";
Database::close();
