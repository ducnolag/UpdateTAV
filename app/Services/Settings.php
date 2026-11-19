<?php
namespace App\Services;

use App\Core\Database;

/**
 * Cấu hình chung của cửa hàng (bảng settings), chủ tiệm sửa trong trang quản trị.
 * Mọi khoá hợp lệ và giá trị mặc định được khai báo ở DEFAULTS để các mô-đun dùng thống nhất.
 */
class Settings
{
    public const DEFAULTS = [
        // Thông tin cửa hàng
        'store_name'    => 'Tiệm Ăn Vặt Ngon Nhất Thế Giới',
        'store_phone'   => '0343130254',
        'store_email'   => 'tavntg@gmail.com',
        'store_address' => '',
        // Giờ nhận đơn online (HH:MM); giờ đóng nhỏ hơn giờ mở nghĩa là qua nửa đêm
        'open_time'     => '10:30',
        'close_time'    => '04:00',
        // Tài khoản nhận chuyển khoản, dùng để sinh mã VietQR (để trống: chưa bật thanh toán QR)
        'bank_bin'          => '',      // mã BIN ngân hàng theo NAPAS, ví dụ MB Bank: 970422
        'bank_name'         => '',
        'bank_account_no'   => '',
        'bank_account_name' => '',
        'payment_expire_minutes' => '15',   // thời gian chờ chuyển khoản của một đơn
        // Tích điểm: mỗi loyalty_spend_per_point đồng của đơn hoàn tất được 1 điểm (0: tắt tích điểm)
        'loyalty_spend_per_point' => '10000',
    ];

    private static ?array $cache = null;

    public static function get(string $key): string
    {
        if (self::$cache === null) {
            self::$cache = Database::run('SELECT `key`, `value` FROM settings')->fetchAll(\PDO::FETCH_KEY_PAIR);
        }
        return (string) (self::$cache[$key] ?? self::DEFAULTS[$key] ?? '');
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    /** Chỉ nhận các khoá đã khai báo trong DEFAULTS. */
    public static function set(string $key, string $value): void
    {
        if (!array_key_exists($key, self::DEFAULTS)) {
            throw new \InvalidArgumentException("Khoá cấu hình không hợp lệ: $key");
        }
        Database::run(
            'INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)',
            [$key, $value]
        );
        self::$cache = null;
    }
}
