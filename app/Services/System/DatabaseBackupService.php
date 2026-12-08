<?php
namespace App\Services\System;

use App\Core\Database;
use PDO;

/**
 * Sao lưu và khôi phục toàn bộ CSDL, dùng cho bin/db-backup.php và bin/db-restore.php.
 *
 * Bản sao lưu là file SQL nén gzip trong storage/backups/. Thư mục này nằm ngoài public/ nên không tải được
 * qua trình duyệt, và không đưa lên Git vì file chứa dữ liệu khách hàng.
 *
 * Viết bằng PDO thay vì gọi mysqldump để chạy được cả trên hosting không cho chạy lệnh hệ thống.
 * File vẫn là SQL thông thường, nên cũng nhập được bằng phpMyAdmin.
 */
class DatabaseBackupService
{
    /** Số bản sao lưu giữ lại; bản cũ hơn tự xoá khi tạo bản mới. */
    public const KEEP = 10;

    /** Dòng đầu file, dùng để nhận ra file do chính lớp này tạo. */
    private const SIGNATURE = '-- tav-db-backup v1';

    /** Một lệnh INSERT chứa tối đa bấy nhiêu dòng hoặc bấy nhiêu byte, để không vượt max_allowed_packet của MySQL. */
    private const MAX_ROWS_PER_INSERT  = 200;
    private const MAX_BYTES_PER_INSERT = 262144;

    public function dir(): string
    {
        return BASE_PATH . '/storage/backups';
    }

    /** Tạo một bản sao lưu mới và trả về tên file. */
    public function create(): string
    {
        $dir = $this->dir();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Không tạo được thư mục ' . $dir);
        }

        $pdo    = Database::pdo();
        $dbName = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $prefix = preg_replace('/[^A-Za-z0-9_]/', '_', $dbName);
        do {
            $name = $prefix . '-' . date('Ymd-His') . '.sql.gz';
        } while (is_file($dir . '/' . $name) && sleep(1) === 0);

        // Ghi vào file .part rồi mới đổi tên: sao lưu hỏng giữa chừng không để lại file trông như bản hoàn chỉnh
        $partial = $dir . '/' . $name . '.part';
        $gz = gzopen($partial, 'wb6');
        if ($gz === false) {
            throw new \RuntimeException('Không ghi được file trong ' . $dir);
        }

        // Đọc mọi bảng trong cùng một giao dịch để các bảng khớp nhau (đơn hàng và chi tiết đơn)
        // dù website vẫn đang nhận đơn trong lúc sao lưu.
        $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
        // Không nạp cả bảng vào bộ nhớ PHP: đọc từng dòng từ MySQL
        $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $done = false;
        try {
            gzwrite($gz, self::SIGNATURE . ' | CSDL ' . $dbName . ' | ' . date('Y-m-d H:i:s') . "\n"
                . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

            foreach ($this->tableNames($pdo) as $table) {
                $quoted = '`' . str_replace('`', '``', $table) . '`';
                $ddl    = $pdo->query('SHOW CREATE TABLE ' . $quoted);
                $create = $ddl->fetch(PDO::FETCH_NUM)[1];
                $ddl->closeCursor();
                gzwrite($gz, "DROP TABLE IF EXISTS $quoted;\n$create;\n\n");

                $rows  = $pdo->query('SELECT * FROM ' . $quoted);
                $batch = [];
                $bytes = 0;
                while (($row = $rows->fetch(PDO::FETCH_NUM)) !== false) {
                    $values = [];
                    foreach ($row as $value) {
                        $values[] = $value === null ? 'NULL' : $pdo->quote((string) $value);
                    }
                    $line    = '(' . implode(',', $values) . ')';
                    $batch[] = $line;
                    $bytes  += strlen($line);
                    if (count($batch) >= self::MAX_ROWS_PER_INSERT || $bytes >= self::MAX_BYTES_PER_INSERT) {
                        gzwrite($gz, "INSERT INTO $quoted VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                        $bytes = 0;
                    }
                }
                $rows->closeCursor();
                if ($batch) {
                    gzwrite($gz, "INSERT INTO $quoted VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                gzwrite($gz, "\n");
            }
            gzwrite($gz, "SET FOREIGN_KEY_CHECKS = 1;\n");
            $done = true;
        } finally {
            gzclose($gz);
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
            $pdo->exec('COMMIT');
            if (!$done) {
                @unlink($partial);
            }
        }

        if (!rename($partial, $dir . '/' . $name)) {
            @unlink($partial);
            throw new \RuntimeException('Không hoàn tất được file sao lưu ' . $name);
        }

        $this->deleteOldBackups();
        ActivityLog::record('backup.create', null, null, $name . ' (' . $this->readableSize((int) filesize($dir . '/' . $name)) . ')');
        return $name;
    }

    /**
     * Danh sách bản sao lưu đang có, mới nhất trước.
     *
     * @return array<int, array{name: string, size: string, time: int}>
     */
    public function all(): array
    {
        $list = [];
        foreach ($this->filesNewestFirst() as $file) {
            $list[] = ['name' => basename($file), 'size' => $this->readableSize((int) filesize($file)), 'time' => (int) filemtime($file)];
        }
        return $list;
    }

    /**
     * Đường dẫn của bản sao lưu theo tên file, hoặc null nếu không có.
     * Chỉ nhận tên đúng mẫu <csdl>-<ngày>-<giờ>.sql.gz để không đọc nhầm file ngoài storage/backups.
     */
    public function find(string $name): ?string
    {
        if (!preg_match('/^[A-Za-z0-9_]+-\d{8}-\d{6}\.sql\.gz$/', $name)) {
            return null;
        }
        $path = $this->dir() . '/' . $name;
        return is_file($path) ? $path : null;
    }

    /**
     * Đọc file sao lưu và cho biết nó sẽ khôi phục những gì, không chạy câu lệnh nào.
     *
     * @return array{tables: string[], inserts: int}
     */
    public function inspect(string $path): array
    {
        $tables  = [];
        $inserts = 0;
        foreach ($this->statements($path) as $sql) {
            if (preg_match('/^CREATE TABLE `((?:[^`]|``)+)`/', $sql, $match)) {
                $tables[] = str_replace('``', '`', $match[1]);
            } elseif (strncmp($sql, 'INSERT INTO', 11) === 0) {
                $inserts++;
            }
        }
        return ['tables' => $tables, 'inserts' => $inserts];
    }

    /**
     * Khôi phục CSDL từ file sao lưu; trả về số câu lệnh đã chạy.
     *
     * Đây là thao tác phá huỷ: mỗi bảng có trong file bị xoá rồi tạo lại. Lệnh tạo và xoá bảng của MySQL tự commit
     * nên không hoàn tác được; nơi gọi phải sao lưu hiện trạng trước (bin/db-restore.php làm việc này).
     */
    public function restore(string $path): int
    {
        $pdo = Database::pdo();
        $ran = 0;
        try {
            foreach ($this->statements($path) as $sql) {
                $pdo->exec($sql);
                $ran++;
            }
        } finally {
            // File tắt kiểm tra khoá ngoại ở đầu và bật lại ở cuối; nếu lỗi giữa chừng thì vẫn phải bật lại
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        return $ran;
    }

    // ------------------------------------------------------------------

    /** @return string[] tên các bảng thật (không tính view) */
    private function tableNames(PDO $pdo): array
    {
        $result = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
        $names  = $result->fetchAll(PDO::FETCH_COLUMN);
        $result->closeCursor();
        return $names;
    }

    /**
     * Tách file sao lưu thành từng câu lệnh SQL, đọc từng dòng để không nạp cả file vào bộ nhớ.
     *
     * Dựa vào cách create() ghi file: mỗi câu lệnh kết thúc bằng dấu ; ở cuối dòng, và dữ liệu không chứa
     * ký tự xuống dòng thật vì PDO::quote() đã đổi thành \n.
     *
     * @return \Generator<int, string>
     */
    private function statements(string $path): \Generator
    {
        $gz = @gzopen($path, 'rb');
        if ($gz === false) {
            throw new \RuntimeException('Không mở được file ' . basename($path));
        }
        try {
            $first = gzgets($gz);
            if ($first === false || strncmp($first, self::SIGNATURE, strlen(self::SIGNATURE)) !== 0) {
                throw new \RuntimeException('File không phải bản sao lưu do bin/db-backup.php tạo ra.');
            }
            $statement = '';
            while (($line = gzgets($gz)) !== false) {
                $text = rtrim($line, "\r\n");
                if ($statement === '' && ($text === '' || strncmp($text, '--', 2) === 0)) {
                    continue;     // dòng trống hoặc chú thích nằm giữa hai câu lệnh
                }
                $statement .= $line;
                if (substr($text, -1) === ';') {
                    yield rtrim(rtrim($statement), ';');
                    $statement = '';
                }
            }
            if (trim($statement) !== '') {
                throw new \RuntimeException('File sao lưu bị cắt cụt: câu lệnh cuối không kết thúc bằng dấu ;');
            }
        } finally {
            gzclose($gz);
        }
    }

    private function deleteOldBackups(): void
    {
        foreach (array_slice($this->filesNewestFirst(), self::KEEP) as $old) {
            @unlink($old);
        }
    }

    /**
     * Các file sao lưu, mới nhất trước. Sắp theo ngày giờ ghi trong tên file chứ không theo cả tên:
     * nếu tên CSDL từng đổi thì phần tên đứng trước ngày giờ sẽ làm sai thứ tự và xoá nhầm bản mới.
     *
     * @return string[]
     */
    private function filesNewestFirst(): array
    {
        $files = glob($this->dir() . '/*.sql.gz') ?: [];
        $stamp = static function (string $file): string {
            return preg_match('/-(\d{8}-\d{6})\.sql\.gz$/', $file, $match) ? $match[1] : '';
        };
        usort($files, static function (string $a, string $b) use ($stamp): int {
            return strcmp($stamp($b), $stamp($a)) ?: strcmp($b, $a);
        });
        return $files;
    }

    private function readableSize(int $bytes): string
    {
        return $bytes >= 1048576
            ? number_format($bytes / 1048576, 1) . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
