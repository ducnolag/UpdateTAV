<?php
namespace App\Core;

/** Chống giả mạo yêu cầu (CSRF): mỗi form POST phải gửi kèm token của phiên. */
class Csrf
{
    public static function token(): string
    {
        if (!Session::get('_csrf')) {
            Session::set('_csrf', bin2hex(random_bytes(32)));
        }
        return Session::get('_csrf');
    }

    public static function verify(): void
    {
        $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($sent) || !hash_equals(self::token(), $sent)) {
            http_response_code(419);
            exit('Phiên làm việc đã hết hạn, vui lòng tải lại trang.');
        }
    }
}
