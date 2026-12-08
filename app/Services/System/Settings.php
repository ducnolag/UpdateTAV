<?php
namespace App\Services\System;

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
        'store_address' => '68 Ngõ Trung Tiền, P. Khâm Thiên, Q. Đống Đa, Hà Nội, Việt Nam',
        // Liên hệ và mạng xã hội (trang Liên hệ, chân trang, trợ lý trả lời tự động); để trống thì không hiện
        'store_phone_2'        => '19001533',
        'store_map_embed_url'  => 'https://www.google.com/maps?q=68%20Ng%C3%B5%20Trung%20Ti%E1%BB%81n%20H%C3%A0%20N%E1%BB%99i&t=k&z=17&output=embed',
        'social_facebook'      => 'https://www.facebook.com/profile.php?id=61584098903755',
        'social_instagram'     => 'https://www.instagram.com/tiem_an_vat_ngon_nhat_the_gioi/',
        'social_tiktok'        => 'https://www.tiktok.com/@tiemanvatntg?lang=en',
        // Giờ nhận đơn online (HH:MM); giờ đóng nhỏ hơn giờ mở nghĩa là qua nửa đêm
        'open_time'     => '10:30',
        'close_time'    => '04:00',
        // Tài khoản nhận chuyển khoản, dùng để sinh mã VietQR (để trống: chưa bật thanh toán QR)
        'bank_bin'          => '',      // mã BIN ngân hàng theo NAPAS, ví dụ MB Bank: 970422
        'bank_name'         => '',
        'bank_account_no'   => '',
        'bank_account_name' => '',
        'payment_expire_minutes' => '15',   // thời gian chờ chuyển khoản của một đơn
        // Ảnh mã QR nhận tiền có sẵn của tiệm (ví dụ mã QR MoMo). Có ảnh này thì trang thanh toán hiện ảnh
        // khi khách chọn "Quét mã QR của tiệm (MoMo)"; nhân viên là người xác nhận tiền đã về.
        'payment_qr_image'   => '',
        'payment_qr_title'   => 'MÌ TRỘN',
        'payment_qr_caption' => 'Mì trộn ngon nhất thế giới',
        // Thông tin in trên hoá đơn
        'receipt_title'  => 'MI TRON NGON NHAT THE GIOI',
        'receipt_phones' => '0843.373.274 - 0705.518.416',
        'receipt_footer' => 'Hi vọng bạn sẽ có một trải nghiệm tuyệt vời cùng MTNNTG <3',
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
