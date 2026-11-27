<?php
namespace App\Core;

/**
 * Đọc/ghi cookie với cấu hình an toàn mặc định.
 *
 * Cookie nằm ở máy khách nên KHÔNG BAO GIỜ chứa dữ liệu nhạy cảm hay dữ liệu quyết định tiền
 * (giá, số lượng...). Website chỉ dùng cookie cho:
 *  - tav_cart: mã ngẫu nhiên của giỏ hàng khách vãng lai (nội dung giỏ nằm trong CSDL);
 *  - tav_email: ghi nhớ email ở form đăng nhập (khách tự chọn).
 *
 * HttpOnly: JavaScript không đọc được (chống XSS lấy cắp). SameSite=Lax: không gửi kèm request
 * POST từ website khác (giảm CSRF). Secure: chỉ gửi qua HTTPS khi website chạy HTTPS.
 */
class Cookie
{
    public static function get(string $name): ?string
    {
        $value = $_COOKIE[$name] ?? null;
        return is_string($value) && $value !== '' ? $value : null;
    }

    /** @param int $days số ngày lưu; 0 = cookie phiên (mất khi đóng trình duyệt) */
    public static function set(string $name, string $value, int $days = 30, bool $httpOnly = true): void
    {
        $_COOKIE[$name] = $value;
        if (headers_sent()) {
            return;
        }
        setcookie($name, $value, [
            'expires'  => $days > 0 ? time() + $days * 86400 : 0,
            'path'     => '/',
            'secure'   => self::https(),
            'httponly' => $httpOnly,
            'samesite' => 'Lax',
        ]);
    }

    /** Xoá cookie: đặt hạn về quá khứ để trình duyệt bỏ đi. */
    public static function forget(string $name): void
    {
        unset($_COOKIE[$name]);
        if (headers_sent()) {
            return;
        }
        setcookie($name, '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => self::https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function https(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    }
}
