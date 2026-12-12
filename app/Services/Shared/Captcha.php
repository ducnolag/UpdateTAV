<?php
namespace App\Services\Shared;

use App\Core\ValidationException;
use App\Services\System\Settings;

/**
 * Captcha ảnh dùng chung cho mọi form (đăng ký, đăng nhập, quên mật khẩu, liên hệ...).
 * Tự chứa: không gọi dịch vụ ngoài, không cần thư viện ảnh (ảnh là SVG vẽ từ phông điểm ảnh 5x7).
 *
 * Quy tắc (UC-1.1): chữ ngẫu nhiên, dùng một lần, hết hạn sau Settings 'captcha_ttl_minutes' (mặc định 5 phút).
 * Mã nằm trong phiên, mỗi form một KHOÁ riêng ('register', 'login', 'forgot', 'contact'...) để các form không giẫm lên nhau.
 *
 * CÁCH DÙNG
 *  1. Trong view của form (bên trong thẻ <form>), chèn ô captcha:
 *         <?php App\Core\View::partial('shared/captcha', ['key' => 'contact']) ?>
 *     Partial in ảnh (<img src="/captcha/contact">), ô nhập name="captcha" và nút "Đổi mã khác".
 *     Tuỳ chọn: 'name' (tên ô nhập, mặc định 'captcha'), 'id' (id ô nhập, mặc định 'captcha_<key>').
 *     Mỗi lần ảnh được tải là một mã mới; không cần route hay controller riêng (route /captcha/{key} đã có sẵn).
 *  2. Khi nhận form (controller hoặc service), kiểm tra TRƯỚC các bước khác:
 *         Captcha::assertValid('contact', $_POST['captcha'] ?? '');   // sai: ném ValidationException('Mã captcha không đúng.')
 *     hoặc tự xử lý:
 *         if (!Captcha::check('contact', $_POST['captcha'] ?? '')) { ... Captcha::ERROR ... }
 *     Mỗi mã chỉ kiểm tra được MỘT lần (đúng hay sai đều bị huỷ). Sau khi báo lỗi, form hiện lại sẽ tải ảnh mới,
 *     nên chỉ cần quay lại trang form như bình thường. Không phân biệt chữ hoa, chữ thường.
 *  3. Khoá: chữ thường, số, gạch dưới, tối đa 30 ký tự. Thêm form mới chỉ cần chọn một khoá mới.
 */
class Captcha
{
    /** Câu báo khi nhập sai, thiếu hoặc mã đã hết hạn (UC-1.2, UC-1.4). */
    public const ERROR = 'Mã captcha không đúng.';

    /** Sai captcha liên tiếp MAX_FAILS lần trên cùng một form thì form đó bị khoá BLOCK_MINUTES phút trong phiên này (D-105). */
    public const MAX_FAILS     = 5;
    public const BLOCK_MINUTES = 10;
    private const FAILS_KEY    = '_captcha_fails';

    public const WIDTH  = 170;
    public const HEIGHT = 56;

    private const SESSION_KEY = '_captcha';
    private const LENGTH      = 5;
    private const MAX_KEYS    = 12;          // số form cùng giữ mã trong một phiên, chặn phiên phình to
    private const KEY_PATTERN = '/^[a-z][a-z0-9_]{0,29}$/';

    /** Phông 5x7: mỗi ký tự 7 hàng, mỗi hàng 5 bit. Bỏ các ký tự dễ nhầm (0/O/D, 1/I/L, B/8, S/5, Z/2, V/U...). */
    private const GLYPHS = [
        'A' => [0b01110, 0b10001, 0b10001, 0b11111, 0b10001, 0b10001, 0b10001],
        'C' => [0b01110, 0b10001, 0b10000, 0b10000, 0b10000, 0b10001, 0b01110],
        'E' => [0b11111, 0b10000, 0b10000, 0b11110, 0b10000, 0b10000, 0b11111],
        'F' => [0b11111, 0b10000, 0b10000, 0b11110, 0b10000, 0b10000, 0b10000],
        'H' => [0b10001, 0b10001, 0b10001, 0b11111, 0b10001, 0b10001, 0b10001],
        'K' => [0b10001, 0b10010, 0b10100, 0b11000, 0b10100, 0b10010, 0b10001],
        'M' => [0b10001, 0b11011, 0b10101, 0b10101, 0b10001, 0b10001, 0b10001],
        'N' => [0b10001, 0b11001, 0b10101, 0b10011, 0b10001, 0b10001, 0b10001],
        'P' => [0b11110, 0b10001, 0b10001, 0b11110, 0b10000, 0b10000, 0b10000],
        'R' => [0b11110, 0b10001, 0b10001, 0b11110, 0b10100, 0b10010, 0b10001],
        'T' => [0b11111, 0b00100, 0b00100, 0b00100, 0b00100, 0b00100, 0b00100],
        'U' => [0b10001, 0b10001, 0b10001, 0b10001, 0b10001, 0b10001, 0b01110],
        'W' => [0b10001, 0b10001, 0b10001, 0b10101, 0b10101, 0b11011, 0b10001],
        'X' => [0b10001, 0b10001, 0b01010, 0b00100, 0b01010, 0b10001, 0b10001],
        'Y' => [0b10001, 0b10001, 0b01010, 0b00100, 0b00100, 0b00100, 0b00100],
        '2' => [0b01110, 0b10001, 0b00001, 0b00010, 0b00100, 0b01000, 0b11111],
        '3' => [0b11110, 0b00001, 0b00001, 0b01110, 0b00001, 0b00001, 0b11110],
        '4' => [0b00010, 0b00110, 0b01010, 0b10010, 0b11111, 0b00010, 0b00010],
        '6' => [0b00110, 0b01000, 0b10000, 0b11110, 0b10001, 0b10001, 0b01110],
        '7' => [0b11111, 0b00001, 0b00010, 0b00100, 0b01000, 0b01000, 0b01000],
        '9' => [0b01110, 0b10001, 0b10001, 0b01111, 0b00001, 0b00010, 0b01100],
    ];

    public static function validKey(string $key): bool
    {
        return (bool) preg_match(self::KEY_PATTERN, $key);
    }

    /**
     * Tạo mã MỚI cho form $key (mã cũ của form đó hết hiệu lực) và trả về ảnh SVG của mã.
     * Được gọi bởi route /captcha/{key}; không cần gọi trực tiếp.
     */
    public static function image(string $key): string
    {
        if (!self::validKey($key)) {
            throw new \InvalidArgumentException('Khoá captcha không hợp lệ.');
        }
        $alphabet = array_keys(self::GLYPHS);
        $code     = '';
        for ($i = 0; $i < self::LENGTH; $i++) {
            $code .= $alphabet[random_int(0, count($alphabet) - 1)];
        }

        $all = $_SESSION[self::SESSION_KEY] ?? [];
        $all = is_array($all) ? $all : [];
        unset($all[$key]);
        $all[$key] = ['code' => $code, 'expires' => time() + max(1, Settings::int('captcha_ttl_minutes')) * 60];
        if (count($all) > self::MAX_KEYS) {
            $all = array_slice($all, -self::MAX_KEYS, null, true);
        }
        $_SESSION[self::SESSION_KEY] = $all;

        return self::draw($code);
    }

    /**
     * Người dùng nhập đúng mã đang có của form $key và mã còn hạn?
     * Gọi xong thì mã bị huỷ dù đúng hay sai (dùng một lần).
     */
    public static function check(string $key, $input): bool
    {
        if (self::blockedSeconds($key) > 0) {
            unset($_SESSION[self::SESSION_KEY][$key]);
            return false;
        }
        $entry = $_SESSION[self::SESSION_KEY][$key] ?? null;
        unset($_SESSION[self::SESSION_KEY][$key]);

        $ok = is_array($entry) && is_string($input) && isset($entry['code'], $entry['expires'])
            && (int) $entry['expires'] >= time();
        if ($ok) {
            $input = strtoupper(preg_replace('/\s+/', '', $input));
            $ok    = $input !== '' && hash_equals((string) $entry['code'], $input);
        }
        self::countFail($key, $ok);
        return $ok;
    }

    /** Như check() nhưng ném ValidationException: self::ERROR khi sai, blockedMessage() khi form đang bị khoá. */
    public static function assertValid(string $key, $input): void
    {
        if (self::blockedSeconds($key) > 0) {
            throw new ValidationException(self::blockedMessage($key));
        }
        if (!self::check($key, $input)) {
            if (self::blockedSeconds($key) > 0) {
                throw new ValidationException(self::blockedMessage($key));
            }
            $left = self::MAX_FAILS - (int) ($_SESSION[self::FAILS_KEY][$key]['fails'] ?? 0);
            throw new ValidationException(self::ERROR . ' Bạn còn ' . max(1, $left) . ' lần thử; sai đủ ' . self::MAX_FAILS
                . ' lần, form này sẽ bị khoá ' . self::BLOCK_MINUTES . ' phút.');
        }
    }

    /** Form $key còn bị khoá bao nhiêu giây vì sai captcha nhiều lần (0 = không khoá). */
    public static function blockedSeconds(string $key): int
    {
        $until = (int) ($_SESSION[self::FAILS_KEY][$key]['until'] ?? 0);
        return max(0, $until - time());
    }

    public static function blockedMessage(string $key): string
    {
        $minutes = (int) ceil(self::blockedSeconds($key) / 60);
        return 'Bạn đã nhập sai captcha ' . self::MAX_FAILS . ' lần. Vui lòng thử lại sau ' . max(1, $minutes) . ' phút.';
    }

    /** Đếm lần sai liên tiếp của form; đủ MAX_FAILS thì đặt mốc khoá; đúng thì xoá bộ đếm. */
    private static function countFail(string $key, bool $ok): void
    {
        if ($ok) {
            unset($_SESSION[self::FAILS_KEY][$key]);
            return;
        }
        $fails = (int) ($_SESSION[self::FAILS_KEY][$key]['fails'] ?? 0) + 1;
        $_SESSION[self::FAILS_KEY][$key] = [
            'fails' => $fails,
            'until' => $fails >= self::MAX_FAILS ? time() + self::BLOCK_MINUTES * 60 : 0,
        ];
        if ($fails >= self::MAX_FAILS) {
            $_SESSION[self::FAILS_KEY][$key]['fails'] = 0;   // hết hạn khoá thì đếm lại từ đầu
        }
    }

    // ------------------------------------------------------------------

    /**
     * Vẽ mã thành SVG: mỗi điểm ảnh của ký tự là một hình bốn cạnh đã xoay / nghiêng / xê dịch ngẫu nhiên,
     * gộp chung vào một <path> theo thứ tự xáo trộn (trong mã SVG không có chữ nào của mã), thêm nét và chấm nhiễu.
     */
    private static function draw(string $code): string
    {
        $w     = self::WIDTH;
        $h     = self::HEIGHT;
        $cell  = 5.0;                                  // cạnh một điểm ảnh của phông
        $slot  = ($w - 16) / strlen($code);            // bề rộng dành cho mỗi ký tự
        $quads = [];

        foreach (str_split($code) as $index => $char) {
            $angle = deg2rad(random_int(-12, 12));
            $skew  = random_int(-18, 18) / 100;
            $scale = random_int(78, 92) / 100;
            $cx    = 8 + $slot * $index + $slot / 2 + random_int(-2, 2);
            $cy    = $h / 2 + random_int(-5, 5);
            $cos   = cos($angle);
            $sin   = sin($angle);

            foreach (self::GLYPHS[$char] as $row => $bits) {
                for ($col = 0; $col < 5; $col++) {
                    if (!($bits & (1 << (4 - $col)))) {
                        continue;
                    }
                    // Toạ độ điểm ảnh so với tâm ký tự (ô 5x7), hơi chờm sang ô bên để nét liền nhau
                    $x0 = ($col - 2.5) * $cell;
                    $y0 = ($row - 3.5) * $cell;
                    $points = [];
                    foreach ([[0, 0], [1, 0], [1, 1], [0, 1]] as [$dx, $dy]) {
                        $x = ($x0 + $dx * ($cell + 0.6)) * $scale;
                        $y = ($y0 + $dy * ($cell + 0.6)) * $scale;
                        $x += $y * $skew;
                        $points[] = round($cx + $x * $cos - $y * $sin, 1) . ' ' . round($cy + $x * $sin + $y * $cos, 1);
                    }
                    $quads[] = 'M' . implode('L', $points) . 'Z';
                }
            }
        }
        shuffle($quads);

        $lines = '';
        for ($i = 0; $i < 3; $i++) {
            $lines .= sprintf(
                '<path d="M%d %d C%d %d %d %d %d %d" fill="none" stroke="%s" stroke-width="%.1f" stroke-linecap="round"/>',
                random_int(0, 12), random_int(6, $h - 6),
                random_int(30, 70), random_int(0, $h), random_int(90, 130), random_int(0, $h),
                random_int($w - 12, $w), random_int(6, $h - 6),
                $i % 2 === 0 ? '#e8590c' : '#3d2c22',
                random_int(8, 12) / 10
            );
        }
        $dots = '';
        for ($i = 0; $i < 22; $i++) {
            $dots .= sprintf(
                '<circle cx="%d" cy="%d" r="%.1f" fill="%s"/>',
                random_int(2, $w - 2), random_int(2, $h - 2), random_int(6, 13) / 10,
                $i % 3 === 0 ? '#e8590c' : '#6b5a4e'
            );
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '" role="img">'
            . '<rect width="100%" height="100%" rx="8" fill="#fff6ec"/>'
            . $dots
            . '<path d="' . implode('', $quads) . '" fill="#1c1410"/>'
            . $lines
            . '</svg>';
    }
}
