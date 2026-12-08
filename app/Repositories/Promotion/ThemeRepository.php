<?php
namespace App\Repositories\Promotion;


use App\Repositories\System\AdminRepository;
use App\Core\Database;

/**
 * SQL của phần Giao diện: các dòng "theme.*" trong bảng settings (khoá => giá trị).
 * Khoá luôn đến từ App\Services\Promotion\ThemeRegistry, không nhận trực tiếp từ form.
 */
class ThemeRepository extends AdminRepository
{
    /** @return array<string, string> khoá đầy đủ (kèm tiền tố) => giá trị */
    public function all(string $prefix): array
    {
        return Database::run(
            'SELECT `key`, `value` FROM settings WHERE `key` LIKE ?',
            [$this->likePrefix($prefix)]
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }

    public function save(string $key, string $value): void
    {
        Database::run(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [$key, $value]
        );
    }

    public function delete(string $key): void
    {
        Database::run('DELETE FROM settings WHERE `key` = ?', [$key]);
    }

    private function likePrefix(string $prefix): string
    {
        return addcslashes($prefix, '\\%_') . '%';
    }
}
