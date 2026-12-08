<?php
namespace App\Services\Shared;

use App\Core\ValidationException;

/**
 * Chuẩn hoá và kiểm tra dữ liệu nhập từ các form trang quản trị.
 * Mọi hàm nhận giá trị thô từ $_POST (có thể thiếu hoặc là mảng) và ném ValidationException
 * kèm tên trường bằng tiếng Việt, để các service không phải lặp lại cùng một đoạn kiểm tra.
 */
final class AdminInput
{
    /** Giới hạn trên cho mọi số tiền nhập tay (100 triệu đồng) - đủ cho tiệm và nằm trong INT UNSIGNED. */
    public const MAX_MONEY = 100000000;

    /** Một dòng chữ: bỏ ký tự điều khiển và khoảng trắng thừa, kiểm tra độ dài. */
    public static function text($value, string $label, int $min, int $max): string
    {
        $text = self::raw($value, $label);
        $text = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text));
        return self::checkLength($text, $label, $min, $max);
    }

    /** Đoạn văn nhiều dòng (mô tả sản phẩm): giữ xuống dòng, bỏ các ký tự điều khiển khác. */
    public static function multiline($value, string $label, int $max): string
    {
        $text = self::raw($value, $label);
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', ' ', $text));
        return self::checkLength($text, $label, 0, $max);
    }

    public static function int($value, string $label, int $min, int $max): int
    {
        $text = is_string($value) || is_int($value) ? trim((string) $value) : '';
        if ($text === '') {
            throw new ValidationException("Vui lòng nhập $label.");
        }
        if (!preg_match('/^-?\d{1,10}$/', $text)) {
            throw new ValidationException(self::ucfirst($label) . ' phải là số nguyên.');
        }
        $number = (int) $text;
        if ($number < $min || $number > $max) {
            throw new ValidationException(
                self::ucfirst($label) . ' phải từ ' . self::number($min) . ' đến ' . self::number($max) . '.'
            );
        }
        return $number;
    }

    /** Ô để trống trả về null (cột cho phép NULL: "không giới hạn", "không có"). */
    public static function nullableInt($value, string $label, int $min, int $max): ?int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }
        return self::int($value, $label, $min, $max);
    }

    /** Số tiền VND nguyên; chấp nhận dấu ngăn cách hàng nghìn kiểu "25.000" hoặc "25,000". */
    public static function money($value, string $label, int $min = 0, int $max = self::MAX_MONEY): int
    {
        return self::int(self::stripThousands($value), $label, $min, $max);
    }

    public static function nullableMoney($value, string $label, int $min = 0, int $max = self::MAX_MONEY): ?int
    {
        return self::nullableInt(self::stripThousands($value), $label, $min, $max);
    }

    /** Ô đánh dấu: có gửi lên và khác "0" là bật. */
    public static function bool($value): bool
    {
        return is_string($value) && $value !== '' && $value !== '0';
    }

    /** @param string[] $allowed */
    public static function choice($value, array $allowed, string $label): string
    {
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            throw new ValidationException(self::ucfirst($label) . ' không hợp lệ.');
        }
        return $value;
    }

    /** Ngày giờ từ ô datetime-local ("2026-11-20T08:30") -> 'Y-m-d H:i:s'. */
    public static function dateTime($value, string $label): string
    {
        $text = is_string($value) ? trim($value) : '';
        if ($text === '') {
            throw new ValidationException("Vui lòng nhập $label.");
        }
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $date = \DateTime::createFromFormat('!' . $format, $text);
            // So lại chuỗi để loại ngày không có thật như 31/02 (PHP tự cộng dồn sang tháng sau)
            if ($date !== false && $date->format($format) === $text) {
                $year = (int) $date->format('Y');
                if ($year < 2000 || $year > 2100) {
                    break;
                }
                return $date->format('Y-m-d H:i:s');
            }
        }
        throw new ValidationException(self::ucfirst($label) . ' không hợp lệ.');
    }

    /** Ngày 'Y-m-d'; để trống trả về null. */
    public static function nullableDate($value, string $label): ?string
    {
        $text = is_string($value) ? trim($value) : '';
        if ($text === '') {
            return null;
        }
        $date = \DateTime::createFromFormat('!Y-m-d', $text);
        if ($date === false || $date->format('Y-m-d') !== $text) {
            throw new ValidationException(self::ucfirst($label) . ' không hợp lệ.');
        }
        return $text;
    }

    /** Giờ trong ngày 'HH:MM' (chấp nhận cả 'HH:MM:SS'); trả về 'HH:MM'. Để trống trả về null. */
    public static function nullableTime($value, string $label): ?string
    {
        $text = is_string($value) ? trim($value) : '';
        if ($text === '') {
            return null;
        }
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::[0-5]\d)?$/', $text, $m)) {
            throw new ValidationException(self::ucfirst($label) . ' phải có dạng GG:PP, ví dụ 10:30.');
        }
        return $m[1] . ':' . $m[2];
    }

    /**
     * Slug cho URL: để trống thì sinh từ $name bằng slugify(); nhập tay thì phải đúng dạng chữ-thường-không-dấu.
     */
    public static function slug($value, string $name, int $max): string
    {
        $slug = is_string($value) ? trim($value) : '';
        if ($slug === '') {
            $slug = mb_substr(slugify($name), 0, $max);
            $slug = trim($slug, '-');
        }
        if ($slug === '' || strlen($slug) > $max || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new ValidationException(
                'Đường dẫn (slug) chỉ gồm chữ thường không dấu, số và dấu gạch ngang, tối đa ' . $max . ' ký tự.'
            );
        }
        return $slug;
    }

    public static function email($value): string
    {
        $email = is_string($value) ? mb_strtolower(trim($value)) : '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            throw new ValidationException('Email không hợp lệ.');
        }
        return $email;
    }

    /** Số điện thoại di động Việt Nam 10 số; để trống trả về null. */
    public static function nullablePhone($value): ?string
    {
        $phone = is_string($value) ? trim($value) : '';
        if ($phone === '') {
            return null;
        }
        if (!preg_match('/^0\d{9}$/', $phone)) {
            throw new ValidationException('Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.');
        }
        return $phone;
    }

    /** Cùng luật mật khẩu với AuthService: 8-72 ký tự, có cả chữ và số. */
    public static function password($value): string
    {
        $password = is_string($value) ? $value : '';
        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new ValidationException('Mật khẩu phải từ 8 đến 72 ký tự.');
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            throw new ValidationException('Mật khẩu phải có cả chữ và số.');
        }
        return $password;
    }

    // ------------------------------------------------------------------

    private static function raw($value, string $label): string
    {
        if ($value === null) {
            return '';
        }
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            throw new ValidationException(self::ucfirst($label) . ' chứa ký tự không hợp lệ.');
        }
        return $value;
    }

    private static function checkLength(string $text, string $label, int $min, int $max): string
    {
        $length = mb_strlen($text);
        if ($length === 0 && $min > 0) {
            throw new ValidationException("Vui lòng nhập $label.");
        }
        if ($length < $min || $length > $max) {
            throw new ValidationException(
                $min > 0
                    ? self::ucfirst($label) . " phải từ $min đến $max ký tự."
                    : self::ucfirst($label) . " tối đa $max ký tự."
            );
        }
        return $text;
    }

    private static function stripThousands($value)
    {
        if (is_string($value) && preg_match('/^\s*\d{1,3}(?:[.,]\d{3})+\s*$/', $value)) {
            return str_replace(['.', ','], '', $value);
        }
        return $value;
    }

    private static function number(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    private static function ucfirst(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }
}
