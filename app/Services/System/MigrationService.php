<?php
namespace App\Services\System;

use App\Core\Database;
use PDO;

/**
 * Cập nhật lược đồ CSDL bằng các file SQL trong database/migrations/, dùng cho bin/migrate.php.
 *
 * Mỗi file tên NNN_<mo-dun>_<mo-ta>.sql (NNN là 3 chữ số) được áp đúng một lần, theo thứ tự tên file;
 * file đã áp ghi vào bảng schema_migrations. File thêm sau nhưng có số nhỏ hơn file đã áp vẫn được áp
 * (xét theo "chưa có trong bảng", không theo số lớn nhất), nên các mô-đun thêm file độc lập với nhau.
 *
 * MySQL tự commit sau mỗi lệnh DDL nên một file lỗi giữa chừng KHÔNG huỷ được các lệnh đã chạy trước đó.
 * Vì vậy mỗi file nên chỉ chứa một thay đổi, hoặc viết sao cho chạy lại được (CREATE TABLE IF NOT EXISTS,
 * ALTER ... MODIFY, INSERT IGNORE...).
 */
class MigrationService
{
    public const TABLE = 'schema_migrations';

    /** Tên file hợp lệ: 3 chữ số, gạch dưới, rồi chữ thường không dấu / số, nối bằng "_" hoặc "-". */
    private const FILE_PATTERN = '/^\d{3}_[a-z0-9]+(?:[_-][a-z0-9]+)*\.sql$/';

    /** Số giây chờ khoá khi một tiến trình khác đang chạy migrate. */
    private const LOCK_TIMEOUT = 30;

    public function dir(): string
    {
        return BASE_PATH . '/database/migrations';
    }

    /** @return string[] tên các file migration hợp lệ, theo thứ tự áp */
    public function files(): array
    {
        $names = [];
        foreach (glob($this->dir() . '/*.sql') ?: [] as $path) {
            $name = basename($path);
            if (preg_match(self::FILE_PATTERN, $name)) {
                $names[] = $name;
            }
        }
        sort($names, SORT_STRING);
        return $names;
    }

    /** @return string[] file .sql trong thư mục nhưng đặt tên sai quy ước (sẽ không được áp) */
    public function invalidFiles(): array
    {
        $names = [];
        foreach (glob($this->dir() . '/*.sql') ?: [] as $path) {
            $name = basename($path);
            if (!preg_match(self::FILE_PATTERN, $name)) {
                $names[] = $name;
            }
        }
        sort($names, SORT_STRING);
        return $names;
    }

    public function tableExists(): bool
    {
        return (bool) Database::run(
            'SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
            [self::TABLE]
        )->fetchColumn();
    }

    public function ensureTable(): void
    {
        Database::pdo()->exec(
            'CREATE TABLE IF NOT EXISTS ' . self::TABLE . ' (
               filename   VARCHAR(190) NOT NULL PRIMARY KEY,
               applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
        );
    }

    /** @return array<string, string> tên file => thời điểm áp (rỗng nếu chưa có bảng schema_migrations) */
    public function applied(): array
    {
        if (!$this->tableExists()) {
            return [];
        }
        return Database::run('SELECT filename, applied_at FROM ' . self::TABLE . ' ORDER BY filename')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    /** @return string[] file chưa áp, theo thứ tự sẽ áp */
    public function pending(): array
    {
        return array_values(array_diff($this->files(), array_keys($this->applied())));
    }

    /**
     * Hiện trạng, chỉ đọc (không tạo bảng).
     *
     * @return array{applied: array<string, string>, pending: string[], missing: string[], invalid: string[]}
     *         missing: đã ghi là đã áp nhưng file không còn trong thư mục
     */
    public function status(): array
    {
        $files   = $this->files();
        $applied = $this->applied();
        return [
            'applied' => $applied,
            'pending' => array_values(array_diff($files, array_keys($applied))),
            'missing' => array_values(array_diff(array_keys($applied), $files)),
            'invalid' => $this->invalidFiles(),
        ];
    }

    /**
     * Áp mọi file chưa áp. Giữ khoá GET_LOCK suốt lúc chạy để hai tiến trình không áp chồng nhau.
     * Gặp file lỗi thì dừng ngay, không ghi file đó là đã áp và ném RuntimeException kèm câu lệnh lỗi.
     *
     * @param callable|null $report nhận (string $file, string $state) với $state là 'start' hoặc 'done'
     * @return string[] các file vừa áp
     */
    public function migrate(?callable $report = null): array
    {
        $pdo  = Database::pdo();
        // Tên khoá của GET_LOCK dùng chung cho cả máy chủ CSDL nên phải kèm tên CSDL
        $lock = 'migrate:' . $pdo->query('SELECT DATABASE()')->fetchColumn();

        if ((int) Database::run('SELECT GET_LOCK(?, ?)', [$lock, self::LOCK_TIMEOUT])->fetchColumn() !== 1) {
            throw new \RuntimeException('Một tiến trình khác đang cập nhật CSDL (chờ quá ' . self::LOCK_TIMEOUT . ' giây). Hãy chạy lại sau.');
        }
        try {
            $this->ensureTable();
            $done = [];
            // Đọc danh sách SAU khi có khoá: tiến trình vừa nhả khoá có thể đã áp xong các file này
            foreach ($this->pending() as $file) {
                if ($report !== null) {
                    $report($file, 'start');
                }
                $this->apply($file);
                Database::run('INSERT INTO ' . self::TABLE . ' (filename, applied_at) VALUES (?, NOW())', [$file]);
                $done[] = $file;
                if ($report !== null) {
                    $report($file, 'done');
                }
            }
            return $done;
        } finally {
            Database::run('SELECT RELEASE_LOCK(?)', [$lock])->fetchColumn();
        }
    }

    /** Chạy lần lượt từng câu lệnh của một file. */
    private function apply(string $file): void
    {
        $sql = file_get_contents($this->dir() . '/' . $file);
        if ($sql === false) {
            throw new \RuntimeException("Không đọc được file $file.");
        }
        $pdo = Database::pdo();
        foreach (self::statements($sql) as $index => $statement) {
            try {
                $result = $pdo->query($statement);
                if ($result !== false) {
                    $result->closeCursor();
                }
            } catch (\PDOException $e) {
                $message = "File $file lỗi ở câu lệnh thứ " . ($index + 1) . ":\n\n" . $statement . "\n\nLỗi CSDL: " . $e->getMessage() . "\n\n"
                    . 'File này CHƯA được ghi là đã áp.';
                if ($index > 0) {
                    $message .= " $index câu lệnh đứng trước trong file đã chạy và không tự huỷ được (DDL): "
                        . 'sửa file cho chạy lại được hoặc xử lý tay phần đã chạy rồi chạy lại.';
                }
                throw new \RuntimeException($message, 0, $e);
            }
        }
    }

    /**
     * Tách nội dung file SQL thành từng câu lệnh theo dấu ";", bỏ qua dấu ";" nằm trong chuỗi, tên trong dấu `...`
     * và chú thích (-- ..., # ..., /* ... *\/). Không hỗ trợ lệnh DELIMITER (thủ tục, trigger nhiều câu lệnh).
     *
     * @return string[]
     */
    public static function statements(string $sql): array
    {
        if (preg_match('/^\s*DELIMITER\b/mi', $sql)) {
            throw new \RuntimeException('File migration không được dùng lệnh DELIMITER.');
        }
        $statements = [];
        $current    = '';
        $length     = strlen($sql);

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            // Chú thích tới hết dòng: "-- " (sau hai gạch phải là khoảng trắng hoặc hết dòng) và "#"
            if ($char === '#' || ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2])))) {
                $end = strpos($sql, "\n", $i);
                $i   = $end === false ? $length : $end - 1;
                continue;
            }
            // Chú thích khối
            if ($char === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $i   = $end === false ? $length : $end + 1;
                $current .= ' ';
                continue;
            }
            // Chuỗi và tên đặt trong dấu nháy: chép nguyên tới dấu nháy đóng
            if ($char === "'" || $char === '"' || $char === '`') {
                $current .= $char;
                for ($i++; $i < $length; $i++) {
                    $current .= $sql[$i];
                    if ($sql[$i] === '\\' && $char !== '`' && $i + 1 < $length) {
                        $current .= $sql[++$i];         // ký tự được thoát bằng dấu \
                    } elseif ($sql[$i] === $char) {
                        if (($sql[$i + 1] ?? '') === $char) {
                            $current .= $sql[++$i];     // hai dấu nháy liền nhau = một dấu nháy trong chuỗi
                        } else {
                            break;
                        }
                    }
                }
                continue;
            }
            if ($char === ';') {
                if (trim($current) !== '') {
                    $statements[] = trim($current);
                }
                $current = '';
                continue;
            }
            $current .= $char;
        }
        if (trim($current) !== '') {
            $statements[] = trim($current);
        }
        return $statements;
    }
}
