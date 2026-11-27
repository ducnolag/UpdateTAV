<?php
namespace App\Core;

use PDO;

/** Một kết nối PDO dùng chung. Luôn dùng prepared statement thật để chống SQL injection. */
class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                env('DB_HOST', '127.0.0.1'),
                env('DB_PORT', '3306'),
                env('DB_NAME', 'tiem_an_vat')
            );
            self::$pdo = new PDO($dsn, env('DB_USER', 'root'), env('DB_PASS', ''), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }

    /**
     * Chạy câu lệnh có tham số và trả về statement.
     *
     * Chống SQL injection: câu SQL chỉ chứa dấu giữ chỗ (? hoặc :ten), dữ liệu người dùng KHÔNG BAO GIỜ
     * được ghép vào chuỗi SQL mà gắn riêng bằng bindValue() kèm kiểu dữ liệu. Vì ATTR_EMULATE_PREPARES = false,
     * MySQL nhận câu lệnh và dữ liệu tách biệt (prepared statement thật), nên dữ liệu không thể bị hiểu thành lệnh.
     *
     * @param array $params danh sách theo thứ tự cho dấu ?, hoặc mảng ['ten' => giá trị] cho dấu :ten
     */
    public static function run(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        foreach ($params as $key => $value) {
            // Dấu ? đánh số từ 1; tham số có tên thì thêm dấu ':' nếu chưa có
            $placeholder = is_int($key) ? $key + 1 : (str_starts_with($key, ':') ? $key : ':' . $key);
            $stmt->bindValue($placeholder, is_bool($value) ? (int) $value : $value, self::paramType($value));
        }
        $stmt->execute();
        return $stmt;
    }

    /** Kiểu tham số PDO tương ứng với kiểu dữ liệu PHP. */
    private static function paramType($value): int
    {
        if ($value === null) {
            return PDO::PARAM_NULL;
        }
        if (is_int($value) || is_bool($value)) {
            return PDO::PARAM_INT;
        }
        return PDO::PARAM_STR;
    }

    /**
     * Đóng kết nối: huỷ đối tượng PDO để giải phóng kết nối tới MySQL ngay, không giữ kết nối treo.
     * Gọi tự động cuối mỗi request (register_shutdown_function trong app/bootstrap.php) và cuối các script CLI.
     * Website không dùng kết nối bền (PDO::ATTR_PERSISTENT) nên đóng là trả kết nối về cho MySQL.
     */
    public static function close(): void
    {
        if (self::$pdo !== null && self::$pdo->inTransaction()) {
            self::$pdo->rollBack();   // giao dịch dở dang (do lỗi giữa chừng) không được để treo khoá dòng
        }
        self::$pdo = null;
    }
}
