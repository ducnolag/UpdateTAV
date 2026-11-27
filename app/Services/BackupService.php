<?php
namespace App\Services;

use App\Core\Database;
use App\Core\ValidationException;
use PDO;

/**
 * Sao lưu CSDL thành file .sql.gz trong storage/backups (thư mục không lộ ra web).
 *
 * Viết bằng PHP thuần (PDO + gzip) thay vì gọi lệnh mysqldump, vì hosting cPanel thường không cho chạy lệnh hệ thống.
 * File sao lưu gồm lệnh tạo bảng + dữ liệu, phục hồi bằng phpMyAdmin (Import) hoặc:
 *   gunzip < file.sql.gz | mysql -u root tiem_an_vat
 *
 * Quy tắc: giữ KEEP bản gần nhất, bản cũ hơn tự xoá; nên chép thêm ra nơi khác (Google Drive...) theo quy tắc 3-2-1.
 */
class BackupService
{
    public const KEEP = 10;
    private const ROWS_PER_INSERT = 200;

    public function dir(): string
    {
        return BASE_PATH . '/storage/backups';
    }

    /** Tạo bản sao lưu mới; trả về tên file. */
    public function create(): string
    {
        $dir = $this->dir();
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Không tạo được thư mục ' . $dir);
        }
        $db   = (string) Database::run('SELECT DATABASE()')->fetchColumn();
        $name = $db . '-' . date('Ymd-His') . '.sql.gz';
        $path = $dir . '/' . $name;

        $gz = gzopen($path, 'wb6');
        if ($gz === false) {
            throw new \RuntimeException('Không ghi được file ' . $path);
        }
        try {
            gzwrite($gz, "-- Sao lưu CSDL $db lúc " . date('Y-m-d H:i:s') . "\n"
                . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

            $pdo    = Database::pdo();
            $tables = $pdo->query('SHOW FULL TABLES WHERE Table_type = \'BASE TABLE\'')->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $quoted = '`' . str_replace('`', '``', $table) . '`';
                $create = $pdo->query('SHOW CREATE TABLE ' . $quoted)->fetch(PDO::FETCH_NUM)[1];
                gzwrite($gz, "DROP TABLE IF EXISTS $quoted;\n$create;\n\n");

                // Đọc từng dòng (không nạp cả bảng vào bộ nhớ), gom nhiều dòng vào một lệnh INSERT
                $stmt  = $pdo->query('SELECT * FROM ' . $quoted, PDO::FETCH_NUM);
                $batch = [];
                while (($row = $stmt->fetch(PDO::FETCH_NUM)) !== false) {
                    $batch[] = '(' . implode(',', array_map(static function ($v) use ($pdo): string {
                        return $v === null ? 'NULL' : $pdo->quote((string) $v);
                    }, $row)) . ')';
                    if (count($batch) >= self::ROWS_PER_INSERT) {
                        gzwrite($gz, "INSERT INTO $quoted VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                if ($batch) {
                    gzwrite($gz, "INSERT INTO $quoted VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                gzwrite($gz, "\n");
            }
            gzwrite($gz, "SET FOREIGN_KEY_CHECKS = 1;\n");
        } finally {
            gzclose($gz);
        }

        $this->prune();
        ActivityLog::record('backup.create', null, null, $name . ' (' . $this->size(filesize($path)) . ')');
        return $name;
    }

    /** @return array<int, array{name: string, size: string, time: string}> mới nhất trước */
    public function all(): array
    {
        $files = glob($this->dir() . '/*.sql.gz') ?: [];
        rsort($files, SORT_STRING);
        return array_map(function (string $file): array {
            return ['name' => basename($file), 'size' => $this->size((int) filesize($file)), 'time' => date('H:i d/m/Y', (int) filemtime($file))];
        }, $files);
    }

    /** Đường dẫn file theo tên; chỉ nhận tên đúng mẫu để không bị lợi dụng đọc file khác (../../.env). */
    public function path(string $name): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+-\d{8}-\d{6}\.sql\.gz$/', $name) || !is_file($this->dir() . '/' . $name)) {
            throw new ValidationException('Không tìm thấy bản sao lưu.');
        }
        return $this->dir() . '/' . $name;
    }

    private function prune(): void
    {
        $files = glob($this->dir() . '/*.sql.gz') ?: [];
        rsort($files, SORT_STRING);
        foreach (array_slice($files, self::KEEP) as $old) {
            @unlink($old);
        }
    }

    private function size(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
