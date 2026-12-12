<?php
namespace App\Services\Shared;

/**
 * Giới hạn số lần một việc được làm trong một khoảng thời gian (chống spam form, gọi API dồn dập).
 *
 *  - Theo khoá bất kỳ (ví dụ địa chỉ IP): lưu mốc thời gian trong file nhỏ ở storage/cache/ratelimit,
 *    dùng được cho cả khách chưa có phiên. Khoá được băm nên không lộ IP trong tên file.
 *  - Theo phiên: lưu trong $_SESSION, dùng cho API gọi từ trình duyệt của chính khách.
 */
class RateLimiter
{
    /** Đã có $max lượt trong $seconds giây gần nhất của khoá này chưa (chỉ kiểm tra, không tính lượt). */
    public static function tooMany(string $key, int $max, int $seconds): bool
    {
        $count = 0;
        self::withFile($key, function (array $times) use ($seconds, &$count): array {
            $times = self::recent($times, $seconds);
            $count = count($times);
            return $times;
        });
        return $count >= $max;
    }

    /** Số lượt đã dùng của khoá trong $seconds giây gần nhất (để báo "còn n lượt", D-113). */
    public static function count(string $key, int $seconds): int
    {
        $count = 0;
        self::withFile($key, function (array $times) use ($seconds, &$count): array {
            $times = self::recent($times, $seconds);
            $count = count($times);
            return $times;
        });
        return $count;
    }

    /** Tính thêm một lượt cho khoá. */
    public static function hit(string $key, int $seconds): void
    {
        self::withFile($key, function (array $times) use ($seconds): array {
            $times   = self::recent($times, $seconds);
            $times[] = time();
            return $times;
        });
    }

    /** Theo phiên: còn lượt thì tính thêm một lượt và trả về true; hết lượt trả về false (không tính). */
    public static function attemptInSession(string $key, int $max, int $seconds): bool
    {
        $all   = $_SESSION['_rate'] ?? [];
        $times = self::recent(is_array($all[$key] ?? null) ? $all[$key] : [], $seconds);
        if (count($times) >= $max) {
            $_SESSION['_rate'][$key] = $times;
            return false;
        }
        $times[] = time();
        $_SESSION['_rate'][$key] = $times;
        return true;
    }

    // ------------------------------------------------------------------

    private static function recent(array $times, int $seconds): array
    {
        $since = time() - $seconds;
        return array_values(array_filter($times, function ($t) use ($since): bool {
            return is_int($t) && $t > $since;
        }));
    }

    /** Đọc - sửa - ghi file của khoá trong khi giữ khoá file, để hai request cùng lúc không ghi đè nhau. */
    private static function withFile(string $key, callable $update): void
    {
        $dir = BASE_PATH . '/storage/cache/ratelimit';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            error_log("Không tạo được thư mục giới hạn lượt: $dir");
            return;     // không chặn khách chỉ vì máy chủ không ghi được file
        }
        $handle = @fopen($dir . '/' . sha1($key) . '.json', 'c+');
        if ($handle === false) {
            error_log('Không mở được file giới hạn lượt.');
            return;
        }
        try {
            flock($handle, LOCK_EX);
            $json  = stream_get_contents($handle);
            $times = is_string($json) && $json !== '' ? json_decode($json, true) : [];
            $times = $update(is_array($times) ? $times : []);
            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode(array_values($times)));
            fflush($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
    }
}
