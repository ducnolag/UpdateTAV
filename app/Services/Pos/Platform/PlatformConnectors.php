<?php
namespace App\Services\Pos\Platform;

/**
 * Danh sách bộ kết nối sàn đang có. Bản đồ án chỉ có sàn giả lập (D-06); bộ kết nối thật của GrabFood (mã truy cập)
 * và ShopeeFood (qua phần mềm trung gian) được thêm vào đây khi tiệm được sàn cấp quyền và có tài liệu đối tác (D-51).
 */
class PlatformConnectors
{
    /** @return array<string, PlatformConnector> mã bộ kết nối => bộ kết nối */
    public static function all(): array
    {
        $mock = new MockPlatformConnector();
        return [$mock->code() => $mock];
    }

    public static function find(string $code): ?PlatformConnector
    {
        return self::all()[$code] ?? null;
    }
}
