<?php
namespace App\Services\Account;

use App\Core\ValidationException;

/**
 * Quy tắc dữ liệu và mã bí mật dùng chung của QT-1 (đăng ký, đăng nhập, quên mật khẩu, hồ sơ).
 * Các giới hạn ở đây là định dạng dữ liệu (theo đặc tả UC-1.1, UC-1.4, UC-1.6), không phải tham số chính sách.
 */
class AccountRules
{
    public const WEAK_PASSWORD = 'Mật khẩu cần 8–72 ký tự, có cả chữ và số.';

    /** Email viết thường, đúng dạng, tối đa 150 ký tự. */
    public static function normalizeEmail(string $email): string
    {
        $email = mb_strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            throw new ValidationException('Email không hợp lệ.');
        }
        return $email;
    }

    /** Họ tên 2–100 ký tự. */
    public static function assertFullName(string $fullName): void
    {
        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
            throw new ValidationException('Họ tên phải từ 2 đến 100 ký tự.');
        }
    }

    /** Số điện thoại 10 số, bắt đầu bằng 0. */
    public static function assertPhone(string $phone): void
    {
        if (!preg_match('/^0\d{9}$/', $phone)) {
            throw new ValidationException('Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.');
        }
    }

    /** Mật khẩu 8–72 ký tự, có cả chữ và số (72 là giới hạn của thuật toán băm bcrypt). */
    public static function assertStrongPassword(string $password): void
    {
        if (strlen($password) < 8 || strlen($password) > 72
            || !preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
            throw new ValidationException(self::WEAK_PASSWORD);
        }
    }

    /** Mã ngẫu nhiên đặt trong liên kết gửi qua email (kích hoạt, mở khoá). CSDL chỉ lưu hashSecret() của mã. */
    public static function newToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    /** Băm mã bí mật (mã 6 số, mã trong liên kết) kèm khoá của ứng dụng để lộ CSDL cũng không dò ngược được mã. */
    public static function hashSecret(string $value): string
    {
        return hash_hmac('sha256', $value, (string) env('APP_KEY', ''));
    }
}
