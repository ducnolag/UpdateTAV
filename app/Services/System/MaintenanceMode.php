<?php
namespace App\Services\System;

/**
 * Chế độ bảo trì (UC-7.7, D-69): trong lúc khôi phục CSDL, trang khách và trang quản trị tạm ngưng nhận thao tác ghi
 * để đơn mới không ghi vào giữa chừng. public/index.php kiểm tra cờ này ở mỗi request.
 *
 * Cờ là một file trong storage/backups/ (ngoài thư mục web, không đưa lên Git), không nằm trong CSDL vì chính CSDL
 * đang bị thay. Bật bằng bin/db-restore.php khi khôi phục thật; khôi phục xong thì tự tắt, lỗi giữa chừng thì giữ nguyên.
 * Tắt tay khi cần: php bin/db-restore.php --tat-bao-tri
 */
final class MaintenanceMode
{
    public static function path(): string
    {
        return BASE_PATH . '/storage/backups/.maintenance';
    }

    /** Bật bảo trì. Không ghi được file cờ thì ném lỗi: không được khôi phục khi chưa chặn được thao tác ghi. */
    public static function enable(string $reason): void
    {
        $dir = dirname(self::path());
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException('Không tạo được thư mục ' . $dir);
        }
        $data = json_encode(['reason' => $reason, 'since' => date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE);
        if (file_put_contents(self::path(), $data, LOCK_EX) === false) {
            throw new \RuntimeException('Không bật được chế độ bảo trì (không ghi được file cờ).');
        }
        clearstatcache(true, self::path());
    }

    /** Tắt bảo trì; trả về false nếu file cờ còn đó mà không xoá được. */
    public static function disable(): bool
    {
        $path = self::path();
        if (is_file($path)) {
            @unlink($path);
        }
        clearstatcache(true, $path);
        return !is_file($path);
    }

    public static function isActive(): bool
    {
        return is_file(self::path());
    }

    /** @return array{reason: string, since: string}|null lý do và thời điểm bật; null khi không bảo trì */
    public static function info(): ?array
    {
        if (!self::isActive()) {
            return null;
        }
        $data = json_decode((string) @file_get_contents(self::path()), true);
        return [
            'reason' => is_array($data) && is_string($data['reason'] ?? null) ? $data['reason'] : '',
            'since'  => is_array($data) && is_string($data['since'] ?? null) ? $data['since'] : '',
        ];
    }
}
